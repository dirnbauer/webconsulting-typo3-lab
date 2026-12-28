<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Webconsulting\T3ops\Check\{Area, AsCheck, NextStep, Result, State, StoredResult};

final readonly class Registry
{
    public function __construct(
        private Store $store,
        private ServiceProviderInterface $checks,
        private Checks\Reports $reports,
        private Inventory\Collector $collector,
        private Pairing $pairing,
        private Links\Actions $links,
        private Metrics $metrics,
        private LoggerInterface $logger,
    ) {}

    private function definitions(): iterable
    {
        foreach ($this->checks->getProvidedServices() as $service => $class) {
            $check = (new \ReflectionClass($class))->getAttributes(AsCheck::class)[0]->newInstance();
            if ($class === Checks\Search::class && !\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::isLoaded('solr')) {
                continue;
            }
            yield $check->id => [$check, fn() => $this->checks->get($service)->run()];
        }
        yield from $this->reports->definitions();
    }

    /** @return list<StoredResult> */
    public function results(?Area $area = null): array
    {
        $rows = $this->store->rows();
        $results = [];
        foreach ($this->definitions() as $id => [$check]) {
            if (!$area || $check->area === $area) {
                $results[] = Store::read($check, $rows[$id] ?? null, time());
            }
        }
        usort($results, static fn(StoredResult $a, StoredResult $b) =>
            [-$a->state()->rank(), $a->check->area->value, $a->check->id] <=> [-$b->state()->rank(), $b->check->area->value, $b->check->id]);
        return $results;
    }

    public function refresh(bool $force = false, bool $linksOnly = false): void
    {
        $rows = $this->store->rows();
        // PHP cannot catch a fatal error, a timeout or a kill. Skip that check for ten minutes, so it cannot stop the others again.
        // The link checks alone are refreshed by another process after a scan. They leave the marker to the worker.
        $crashed = $linksOnly ? null : ($this->store->snapshot('@running')['id'] ?? null);
        if (!$linksOnly && ($crashed === '@inventory' || $force || ($rows['@inventory']['checked_at'] ?? 0) + 600 <= time())) {
            try {
                if ($crashed === '@inventory') {
                    throw new \RuntimeException('The previous attempt never finished.');
                }
                $this->store->write('@running', ['id' => '@inventory']);
                $this->store->write('@inventory', $this->collector->collect());
            } catch (\Throwable $error) {
                $this->logger->error('T3 Ops could not collect the inventory', ['exception' => $error]);
                $this->store->write('@inventory', ['schema' => 1, 'complete' => false, 'reportedAt' => gmdate('c')]);
            }
        }
        foreach ($this->definitions() as $id => [$check, $run]) {
            if ($linksOnly && !in_array($id, ['links.scan', 'links.broken'], true)) {
                continue;
            }
            $previous = $rows[$id] ?? null;
            if ($id === $crashed) {
                $this->store->record($check, new Result(State::Unknown, 'crashed', next: new NextStep('worker')), $previous);
                continue;
            }
            $wait = str_contains($previous['payload'] ?? '', '"message":"crashed"') ? min(600, $check->ttl) : $check->ttl;
            if (!$force && ($previous['checked_at'] ?? 0) + $wait > time()) {
                continue;
            }
            if (!$linksOnly) {
                $this->store->write('@running', ['id' => $id]);
            }
            try {
                $this->store->record($check, $run(), $previous);
            } catch (\Throwable $error) {
                $failed = Store::unknown($error);
                // Once, not every few minutes until someone has fixed it.
                if (!$previous || Store::read($check, $previous, time())->result->evidence !== $failed->evidence) {
                    $this->logger->error('T3 Ops check {check} failed', ['check' => $id, 'exception' => $error]);
                }
                $this->store->record($check, $failed, $previous);
            }
        }
        if (!$linksOnly) {
            $this->store->write('@running', []);
        }
    }

    public function inventory(): array
    {
        $data = $this->store->snapshot('@inventory') ?: ['schema' => 1, 'complete' => false];
        if (strtotime($data['reportedAt'] ?? '') < time() - 1200) {
            $data['complete'] = false;
        }
        return $data;
    }

    public function collectMetrics(): void
    {
        if (in_array('metrics', $this->pairing->current()['scopes'] ?? [], true)) {
            $this->metrics->collect();
        }
    }

    public function metrics(): string
    {
        return $this->metrics->render();
    }

    public function requestRun(string $action, array $input, string $id, string $actor): Run
    {
        $scope = Pairing::ACTIONS[$action] ?? throw new \InvalidArgumentException('Unknown action', 404);
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id) || strlen($actor) > 255) {
            throw new \InvalidArgumentException('Invalid id or actor', 400);
        }
        if ($scope === 'repair' && !in_array('repair', $this->pairing->current()['scopes'] ?? [], true)) {
            throw new \RuntimeException('Not permitted', 403);
        }
        if ($action === 'links.repair' && trim($actor) === '') {
            throw new \InvalidArgumentException('Actor required', 403);
        }
        ksort($input);
        $payload = compact('input', 'actor') + ['stamp' => $this->pairing->stamp()];
        if ($existing = $this->store->get($id)) {
            if ($existing['kind'] !== $action || $existing['payload'] !== $payload) {
                throw new \RuntimeException('Conflicting request', 409);
            }
            return Run::fromRow($existing);
        }
        $this->links->validate($action, $input);
        if ($action === 'links.scan' && $this->store->jobs()->fetchOne(
            "SELECT 1 FROM tx_t3ops_run WHERE kind = 'links.scan' AND status IN ('queued', 'running')"
        )) {
            throw new \RuntimeException('rate_limited', 429);
        }
        if ($action === 'links.repair') {
            return Run::fromRow($this->links->queueRepair($id, $payload));
        }
        if (in_array($action, ['links.targets', 'links.preview'], true)) {
            // A person waits for the answer, and no content changes. Everything else is left to the worker.
            try {
                $result = $this->links->execute(['id' => $id, 'kind' => $action, 'payload' => $payload]);
            } catch (\RuntimeException $error) {
                // The scope was granted. TYPO3 refused this one record.
                throw $error->getCode() === 403 ? new \RuntimeException($error->getMessage(), 422, $error) : $error;
            }
            return Run::fromRow($this->store->put($id, $action, $payload, 'done', $result));
        }
        return Run::fromRow($this->store->put($id, $action, $payload));
    }

    public function execute(array $job): array
    {
        $this->pairing->assertCurrent($job);
        if ($job['kind'] === 'checks.run') {
            return ['checked' => count($this->results())];
        }
        if (Pairing::ACTIONS[$job['kind']] === 'repair' && !in_array('repair', $this->pairing->current()['scopes'] ?? [], true)) {
            throw new \RuntimeException('Not permitted', 403);
        }
        $result = $this->links->execute($job);
        if ($job['kind'] === 'links.scan') {
            $this->refresh(true, true);
        }
        return $result;
    }

    public function run(string $id): ?Run
    {
        $row = $this->store->get($id);
        if (!$row || !isset(Pairing::ACTIONS[$row['kind']])) {
            return null;
        }
        $this->pairing->assertCurrent($row);
        return Run::fromRow($row);
    }

    public function workerLastRun(): ?int
    {
        return $this->store->snapshot('@worker')['time'] ?? null;
    }

    public function isPaired(): bool
    {
        $config = $this->pairing->current();
        return isset($config['key']) && hash_equals($config['instance'], $this->pairing->instance());
    }
}
