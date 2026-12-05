<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Rows (exact COUNT) and size (data plus indexes, from information_schema) of
 * tables on the default connection.
 */
class TableMetrics
{
    public function __construct(private readonly ConnectionPool $connectionPool) {}

    /**
     * Every base table of the default connection.
     *
     * @return array<string, array{rows: int, bytes: int}>
     */
    public function all(): array
    {
        $connection = $this->connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $tables = $connection->createSchemaManager()->listTableNames();
        sort($tables);

        return $this->measure($tables);
    }

    /**
     * @param list<string> $tables
     * @return array<string, array{rows: int, bytes: int}>
     */
    public function measure(array $tables): array
    {
        $bytes = $this->bytes();
        $metrics = [];
        foreach ($tables as $table) {
            $connection = $this->connectionPool->getConnectionForTable($table);
            try {
                $rows = $connection->executeQuery('SELECT COUNT(*) FROM ' . $connection->quoteIdentifier($table))->fetchOne();
            } catch (\Throwable) {
                // Dropped meanwhile.
                continue;
            }
            $metrics[$table] = ['rows' => is_numeric($rows) ? (int)$rows : 0, 'bytes' => $bytes[$table] ?? 0];
        }

        return $metrics;
    }

    /**
     * @return array<string, int>
     */
    private function bytes(): array
    {
        $connection = $this->connectionPool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        try {
            $rows = $connection->executeQuery(
                'SELECT table_name AS t, data_length + index_length AS b FROM information_schema.tables'
                . ' WHERE table_schema = DATABASE() AND table_type = \'BASE TABLE\''
            )->fetchAllAssociative();
        } catch (\Throwable) {
            return [];
        }
        $bytes = [];
        foreach ($rows as $row) {
            $table = $row['t'] ?? ($row['T'] ?? ($row['TABLE_NAME'] ?? null));
            $size = $row['b'] ?? ($row['B'] ?? 0);
            if (is_string($table)) {
                $bytes[$table] = is_numeric($size) ? (int)$size : 0;
            }
        }

        return $bytes;
    }

    public static function megabytes(int $bytes): string
    {
        return number_format($bytes / 1048576, 2, '.', '');
    }
}
