<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Core\Locking\Exception\LockAcquireWouldBlockException;
use TYPO3\CMS\Core\Locking\{LockFactory, LockingStrategyInterface};

final readonly class Worker
{
    /** Hosts that tell TYPO3 about new releases. T3 Ops judges releases, so no site has to ask. */
    public const RELEASE_HOSTS = '/^(?:get|extensions)\.typo3\.org$/iD';

    /** A repair reports after every record. No sign for this long means that its process is gone. */
    private const REPAIR_SILENCE = 600;
    private const REPAIR_MAX_WAIT = 7200;

    public function __construct(private Registry $registry, private Store $store, private LockFactory $locks, private LoggerInterface $logger) {}

    public function work(bool $refresh = false): int
    {
        $original = $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler'] ?? [];
        try {
            // A foreign status provider or a redirect may also attempt a release lookup.
            $guard = static fn(callable $next) => static function ($request, $options) use ($next) {
                if (preg_match(self::RELEASE_HOSTS, rtrim($request->getUri()->getHost(), '.'))) {
                    throw new ConnectException('Release lookup is disabled during collection.', $request);
                }
                return $next($request, $options);
            };
            if ($original instanceof HandlerStack) {
                $stack = clone $original;
                $stack->push($guard);
            } else {
                $stack = [...$original, self::class => $guard];
            }
            $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler'] = $stack;
            $checked = $this->alone('t3ops-worker', fn() => $this->check($refresh));
            if ($refresh) {
                return $checked === null ? 2 : 0;
            }
            // A link scan can take an hour. It must never hold up the checks, the metrics or the sign of life.
            $queued = $this->alone('t3ops-queue', fn() => $this->processQueue());
            return $checked === false || $queued === false ? 1 : 0;
        } finally {
            $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler'] = $original;
        }
    }

    /** False when something failed, null when another process is at it. */
    private function alone(string $name, callable $task): ?bool
    {
        $mode = LockingStrategyInterface::LOCK_CAPABILITY_EXCLUSIVE | LockingStrategyInterface::LOCK_CAPABILITY_NOBLOCK;
        $lock = $this->locks->createLocker($name, $mode);
        try {
            if (!$lock->acquire($mode)) {
                return null;
            }
        } catch (LockAcquireWouldBlockException) {
            return null;
        }
        try {
            return $task();
        } finally {
            $lock->release();
        }
    }

    private function check(bool $force): bool
    {
        // Every waiting "Check now" gets the same answer.
        $requests = $this->store->jobs()->select(['id'], Store::RUNS, ['kind' => 'checks.run', 'status' => 'queued'])->fetchFirstColumn();
        $this->registry->refresh($force || $requests);
        foreach ($requests as $id) {
            $this->store->jobs()->update(Store::RUNS, ['started_at' => time()], ['id' => $id]);
            $this->execute($id);
        }
        $complete = true;
        try {
            $this->registry->collectMetrics();
        } catch (\Throwable $error) {
            $this->logger->error('T3 Ops could not collect the metrics', ['exception' => $error]);
            $this->store->write('@metrics', []);
            $complete = false;
        }
        $this->store->prune();
        $this->store->write('@worker', ['time' => time()]);
        return $complete;
    }

    private function processQueue(): bool
    {
        $db = $this->store->jobs();
        $complete = true;
        // A running row under an exclusive lock is an interrupted job. Never replay a possible write.
        // The lock belongs to one release. After an update the previous one may still be at a repair.
        $gone = "status = 'running' AND (kind <> 'links.repair' OR updated_at < ?)";
        foreach ($db->fetchFirstColumn('SELECT id FROM tx_t3ops_run WHERE ' . $gone, [time() - self::REPAIR_SILENCE]) as $id) {
            $this->fail($id, 'interrupted');
            $complete = false;
        }
        // Nobody expects a change to the content long after they asked for it.
        $late = "status = 'queued' AND kind = 'links.repair' AND created_at < ?";
        foreach ($db->fetchFirstColumn('SELECT id FROM tx_t3ops_run WHERE ' . $late, [time() - self::REPAIR_MAX_WAIT]) as $id) {
            $this->fail($id, 'expired');
            $complete = false;
        }
        // One scan a day, at night when possible. A waiting scan is enough, however old it is.
        // After a failure two more attempts, an hour apart. A scan can be long, so not all day.
        $hour = (int)date('G');
        $age = $hour >= 1 && $hour < 5 ? 43200 : 129600;
        $scans = $db->fetchAllAssociative("SELECT status, updated_at FROM tx_t3ops_run WHERE kind = 'links.scan' AND (status = 'queued' OR created_at > ?)", [time() - $age]);
        $failed = array_filter($scans, static fn(array $scan) => $scan['status'] === 'failed');
        if ($failed === $scans && count($failed) < 3 && max([0, ...array_column($failed, 'updated_at')]) < time() - 3600) {
            $this->registry->requestRun('links.scan', [], (string)Uuid::v4(), 'worker');
        }
        $waiting = $db->fetchFirstColumn("SELECT id FROM tx_t3ops_run WHERE status = 'queued' AND kind <> 'checks.run' ORDER BY created_at LIMIT 10");
        foreach ($waiting as $id) {
            if ($db->update(Store::RUNS, ['status' => 'running', 'started_at' => time(), 'updated_at' => time()], ['id' => $id, 'status' => 'queued']) === 1) {
                $complete = $this->execute($id) && $complete;
            }
        }
        return $complete;
    }

    private function execute(string $id): bool
    {
        $start = hrtime(true);
        try {
            $result = $this->registry->execute($this->store->get($id));
            $this->store->save($id, 'done', $result, (int)((hrtime(true) - $start) / 1e6));
            return true;
        } catch (\Throwable $error) {
            // The reason stays on this server. The API answers with one word.
            $this->logger->error('T3 Ops action {id} failed', ['id' => $id, 'exception' => $error]);
            $this->fail($id, match ($error->getCode()) {
                403 => 'scope_missing', 409 => 'conflict', 422 => 'unprocessable', default => 'internal',
            });
            return false;
        }
    }

    private function fail(string $id, string $reason): void
    {
        $job = $this->store->get($id);
        $result = $job['result'] + ['error' => $reason];
        if ($job['kind'] === 'links.scan') {
            $this->store->write('@links', ['failed' => true]);
            $this->registry->refresh(true, true);
        }
        if ($job['kind'] === 'links.repair') {
            $preview = $this->store->get($job['payload']['input']['token']);
            $result += ['requestId' => $id, 'results' => []];
            $done = array_column($result['results'], 'id');
            foreach ($preview['payload']['findings'] ?? [] as $finding) {
                if (!in_array($finding['id'], $done, true)) {
                    $result['results'][] = ['id' => $finding['id'], 'status' => 'failed',
                        'message' => $reason === 'expired' ? 'Not started within two hours. Nothing was changed.'
                            : 'No confirmation. Check the TYPO3 history before trying again.'];
                }
            }
        }
        $this->store->save($id, 'failed', $result, max(0, time() - $job['started_at']) * 1000);
    }
}
