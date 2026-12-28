<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

use Webconsulting\T3ops\Store;

final readonly class Actions
{
    public function __construct(private Store $store, private Scanner $scanner, private Repair $repair) {}

    public function validate(string $action, array $input): void
    {
        $required = match ($action) {
            'links.preview' => ['checkId', 'ids', 'replacement'],
            'links.repair' => ['token'],
            'links.targets' => ['checkId', 'findingId', 'query'],
            default => [],
        };
        if (count($input) !== count($required)) {
            throw new \InvalidArgumentException('Invalid input', 422);
        }
        foreach ($required as $key) {
            $value = $input[$key] ?? null;
            if ($key === 'ids') {
                if (!is_array($value) || !array_is_list($value) || !$value || count($value) > 200
                    || !array_all($value, static fn($id) => is_string($id) && preg_match('/^[a-f0-9]{64}$/D', $id))) {
                    throw new \InvalidArgumentException('Invalid selection', 422);
                }
            } elseif (!is_string($value) || !match ($key) {
                'query' => mb_strlen($value) >= 2 && mb_strlen($value) <= 100,
                'replacement' => $value !== '' && strlen($value) <= 4000,
                'checkId' => preg_match('/^[\w-]{1,64}$/D', $value),
                default => preg_match('/^[a-f0-9]{64}$/D', $value),
            }) {
                throw new \InvalidArgumentException('Invalid argument', 422);
            }
        }
    }

    public function queueRepair(string $id, array $payload): array
    {
        return $this->repair->queue($id, $payload);
    }

    public function execute(array $job): array
    {
        $input = $job['payload']['input'];
        $user = $GLOBALS['BE_USER'] ?? null;
        $language = $GLOBALS['LANG'] ?? null;
        try {
            return match ($job['kind']) {
                'links.scan' => $this->scan($job['id']),
                'links.targets' => ['targets' => $this->repair->targets($input['checkId'], $input['findingId'], $input['query'])],
                'links.preview' => $this->repair->preview($input['checkId'], $input['ids'], $input['replacement']),
                'links.repair' => $this->repair->execute($job),
            };
        } finally {
            $GLOBALS['BE_USER'] = $user;
            $GLOBALS['LANG'] = $language;
        }
    }

    private function scan(string $id): array
    {
        $snapshot = $this->scanner->scan($id);
        $counts = array_count_values(array_column($snapshot['findings'], 'state'));
        // Broken links first. Editors see only their own pages, so a short list could hide what they need to fix.
        $items = array_map(static fn(array $finding) => array_intersect_key($finding, array_flip(['id', 'state', 'type', 'target', 'source'])), $snapshot['findings']);
        usort($items, static fn(array $a, array $b) => $a['state'] <=> $b['state']);
        $this->store->write('@links', [
            'checkedAt' => time(), 'broken' => $counts['broken'] ?? 0, 'needsReview' => $counts['review'] ?? 0,
            'sites' => count($snapshot['sites']), 'closedSites' => $snapshot['closedSites'], 'excludedFields' => $snapshot['excludedFields'],
            'excludedRecords' => $snapshot['excludedRecords'], 'items' => array_slice($items, 0, 2000),
        ]);
        return $snapshot;
    }
}
