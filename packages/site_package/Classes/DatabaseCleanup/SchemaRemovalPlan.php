<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

/**
 * What the cleanup drops in step "schema": the "remove" suggestions of TYPO3's
 * schema analyser (SchemaMigrator::getUpdateSuggestions($statements, true)),
 * read into tables, columns and indexes.
 *
 * TYPO3 removes in two rounds: first it renames a table or column nobody
 * declares to zzz_deleted_<name> ("change_table", "change"), a later round
 * drops what carries that prefix ("drop_table", "drop"). The cleanup does
 * both rounds at once: it drops the original name, or the zzz_deleted_ name
 * where the first round already happened.
 *
 * A column is kept when the TCA of its table declares it, even though no SQL
 * does: TCA alone is enough for TYPO3 to read and write it. A protected table
 * (ProtectedTables) in the list stops the whole step; that decision belongs
 * to a person.
 */
final class SchemaRemovalPlan
{
    public const RENAME_PREFIX = 'zzz_deleted_';

    /**
     * @param array<string, array{connection: string, table: string, origin: string}> $tables keyed by table
     * @param array<string, array{connection: string, columns: list<string>, indexes: list<string>}> $alterations keyed by table
     * @param array<string, list<string>> $keptColumns table => columns that TCA declares
     * @param list<string> $protectedHits
     * @param list<string> $unrecognised statements the plan does not understand (never executed)
     */
    private function __construct(
        public readonly array $tables,
        public readonly array $alterations,
        public readonly array $keptColumns,
        public readonly array $protectedHits,
        public readonly array $unrecognised,
    ) {}

    /**
     * @param array<mixed> $suggestions connection name => action => [hash => SQL] (as SchemaMigrator returns them)
     * @param array<string, list<string>> $declaredColumns table => column names declared in TCA
     */
    public static function fromSuggestions(array $suggestions, array $declaredColumns): self
    {
        $tables = [];
        $alterations = [];
        $kept = [];
        $protected = [];
        $unrecognised = [];

        foreach ($suggestions as $connection => $actions) {
            if (!is_array($actions)) {
                continue;
            }
            $connection = (string)$connection;
            foreach (['change_table', 'drop_table', 'change', 'drop'] as $action) {
                $statements = $actions[$action] ?? [];
                if (!is_array($statements)) {
                    continue;
                }
                foreach ($statements as $statement) {
                    if (!is_string($statement)) {
                        continue;
                    }
                    $item = self::parse($action, $statement);
                    if ($item === null) {
                        $unrecognised[] = $statement;
                        continue;
                    }
                    [$kind, $table, $name] = $item;
                    if (ProtectedTables::isProtectedPhysicalName($table)) {
                        $protected[] = $statement;
                        continue;
                    }
                    if ($kind === 'table') {
                        $tables[$table] = ['connection' => $connection, 'table' => $table, 'origin' => $action];
                        continue;
                    }
                    $alterations[$table] ??= ['connection' => $connection, 'columns' => [], 'indexes' => []];
                    if ($kind === 'index') {
                        $alterations[$table]['indexes'][] = $name;
                        continue;
                    }
                    $declaredName = ProtectedTables::stripRenamePrefix($name);
                    if (in_array($declaredName, $declaredColumns[$table] ?? [], true)) {
                        $kept[$table][] = $name;
                        continue;
                    }
                    $alterations[$table]['columns'][] = $name;
                }
            }
        }

        // A table that is dropped needs no ALTER.
        foreach (array_keys($tables) as $table) {
            unset($alterations[$table]);
        }
        foreach ($alterations as $table => $alteration) {
            if ($alteration['columns'] === [] && $alteration['indexes'] === []) {
                unset($alterations[$table]);
                continue;
            }
            $alterations[$table]['columns'] = array_values(array_unique($alteration['columns']));
            $alterations[$table]['indexes'] = array_values(array_unique($alteration['indexes']));
            sort($alterations[$table]['columns']);
            sort($alterations[$table]['indexes']);
        }
        ksort($tables);
        ksort($alterations);
        ksort($kept);

        return new self($tables, $alterations, $kept, $protected, $unrecognised);
    }

    public function isEmpty(): bool
    {
        return $this->tables === [] && $this->alterations === [];
    }

    public function columnCount(): int
    {
        return array_sum(array_map(static fn(array $alteration): int => count($alteration['columns']), $this->alterations));
    }

    public function indexCount(): int
    {
        return array_sum(array_map(static fn(array $alteration): int => count($alteration['indexes']), $this->alterations));
    }

    /**
     * @return array{0: string, 1: string, 2: string}|null [kind (table|column|index), table, name]
     */
    private static function parse(string $action, string $statement): ?array
    {
        $identifier = '`?([A-Za-z0-9_]+)`?';
        $statement = trim($statement);
        switch ($action) {
            case 'change_table':
                if (preg_match('/^ALTER TABLE ' . $identifier . ' RENAME TO ' . $identifier . '$/i', $statement, $m) === 1
                    && $m[2] === self::RENAME_PREFIX . $m[1]
                ) {
                    return ['table', $m[1], $m[1]];
                }
                return null;
            case 'drop_table':
                if (preg_match('/^DROP TABLE ' . $identifier . '$/i', $statement, $m) === 1
                    && str_starts_with($m[1], self::RENAME_PREFIX)
                ) {
                    return ['table', $m[1], $m[1]];
                }
                return null;
            case 'change':
                if (preg_match('/^ALTER TABLE ' . $identifier . ' CHANGE (?:COLUMN )?' . $identifier . ' ' . $identifier . '\s/i', $statement . ' ', $m) === 1
                    && $m[3] === self::RENAME_PREFIX . $m[2]
                ) {
                    return ['column', $m[1], $m[2]];
                }
                return null;
            case 'drop':
                if (preg_match('/^ALTER TABLE ' . $identifier . ' DROP (?:COLUMN )?' . $identifier . '$/i', $statement, $m) === 1
                    && str_starts_with($m[2], self::RENAME_PREFIX)
                ) {
                    return ['column', $m[1], $m[2]];
                }
                if (preg_match('/^DROP INDEX ' . $identifier . ' ON ' . $identifier . '$/i', $statement, $m) === 1) {
                    return ['index', $m[2], $m[1]];
                }
                return null;
        }

        return null;
    }
}
