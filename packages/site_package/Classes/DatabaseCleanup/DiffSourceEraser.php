<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

/**
 * Empties the translation diff source that CleanupPlanner::diffSources()
 * selected, by SQL in chunks of uids. Not a record edit: no DataHandler, so
 * no sys_history, no sys_log, no tstamp; only the one field changes.
 */
final class DiffSourceEraser
{
    public function __construct(
        private readonly CleanupPlanner $planner,
        private readonly int $chunkSize = 500,
    ) {}

    /**
     * @param array<string, array{field: string, empty: ?string, condition: string, rows: int, bytes: int, versions: int}> $tables
     * @return array<string, int> rows emptied per table
     */
    public function erase(array $tables): array
    {
        $emptied = [];
        foreach ($tables as $table => $info) {
            $connection = $this->planner->connection($table);
            $value = $info['empty'] === null ? 'NULL' : $connection->quote($info['empty']);
            $update = 'UPDATE ' . $this->planner->quote($table, $table)
                . ' SET ' . $this->planner->quote($table, $info['field']) . ' = ' . $value
                . ' WHERE ' . $this->planner->quote($table, 'uid') . ' IN (%s) AND ' . $info['condition'];
            $emptied[$table] = 0;
            // The condition is checked again per chunk: a row that changed
            // since the plan (a new version, say) is left alone.
            foreach (array_chunk($this->planner->uids($table, $info['condition']), max(1, $this->chunkSize)) as $chunk) {
                $emptied[$table] += (int)$connection->executeStatement(sprintf($update, implode(',', $chunk)));
            }
        }

        return $emptied;
    }
}
