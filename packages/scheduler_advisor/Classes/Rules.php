<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

final class Rules
{
    /** Unknown conditions fail closed. Only sites with multiple enabled languages qualify.
     * @param array<string, mixed> $when
     * @param array<string, mixed> $facts
     */
    public static function matches(array $when, array $facts): bool
    {
        foreach ($when as $condition => $value) {
            $matches = match ($condition) {
                'extension' => isset($facts['extensions'][$value]),
                'setting' => (string)($facts['settings'][$when['extension']][$value[0]] ?? '') === (string)$value[1],
                'multilingual', 'mailSpool' => $facts[$condition] === $value,
                'perSolrSite' => $facts['solrSites'] !== [],
                'cacheBackends' => $facts['backends'] !== [],
                default => false,
            };
            if (!$matches) {
                return false;
            }
        }
        return true;
    }

    /** Existing schedules count even if their frequency, retention or enabled state differs.
     * @param array<string, mixed> $job
     * @param list<array<string, mixed>> $records
     * @return array<string, mixed>|null
     */
    public static function existing(array $job, array $records): ?array
    {
        foreach ($records as $record) {
            if ($record['tasktype'] !== $job['type']) {
                continue;
            }
            $params = json_decode($record['parameters'] ?? '', true) ?: [];
            $target = $job['parameters'] ?? [];
            if (isset($target['selected_tables']) && !$record['all_tables'] && empty($params['allTables'])
                && ($params['table'] ?? $params['selected_tables'] ?? $record['selected_tables']) !== $target['selected_tables']) {
                continue;
            }
            if (isset($target['rootPageId']) && (int)($params['rootPageId'] ?? 0) !== $target['rootPageId']) {
                continue;
            }
            return $record;
        }
        return null;
    }
}
