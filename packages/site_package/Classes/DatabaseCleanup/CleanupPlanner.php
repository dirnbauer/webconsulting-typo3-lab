<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Decides which rows each cleanup step removes. Read-only: nothing here
 * changes the database, so a dry run and the run that acts see the same plan.
 *
 * Works on the TCA array (as $GLOBALS['TCA'] holds it after bootstrap) and on
 * plain SQL through the connection of each table, without restrictions: the
 * cleanup has to see deleted rows, versions and rows on deleted pages.
 */
class CleanupPlanner
{
    /** Tables step "deleted" leaves to other steps. */
    private const HANDLED_ELSEWHERE = [
        'pages' => 'pages are removed last, subpages first',
        'sys_workspace' => 'step workspaces discards their versions first',
    ];

    /** Child tables the orphan pass reports but never removes. */
    private const NEVER_ORPHANED = ['pages', 'tt_content'];

    /** @var array<string, bool> */
    private array $existingTables = [];

    /** @var array<string, array<string, bool>> column name (lower case) => whether it may be NULL */
    private array $columns = [];

    /** @var array<mixed> */
    private readonly array $tca;

    /**
     * @param array<mixed>|null $tca defaults to $GLOBALS['TCA']
     */
    public function __construct(private readonly ConnectionPool $connectionPool, ?array $tca = null)
    {
        $globalTca = $GLOBALS['TCA'] ?? [];
        $this->tca = $tca ?? (is_array($globalTca) ? $globalTca : []);
    }

    /**
     * @return array<mixed>
     */
    public function tca(): array
    {
        return $this->tca;
    }

    /**
     * Step "deleted": every row with the TCA delete flag set.
     *
     * @return array{
     *     records: array<string, list<int>>,
     *     pages: list<int>,
     *     keptPages: array<int, string>,
     *     keptRecords: array<string, string>,
     *     keptTables: array<string, array{rows: int, reason: string}>
     * }
     */
    public function deletedRecords(): array
    {
        $records = [];
        $keptRecords = [];
        $keptTables = [];
        foreach ($this->softDeleteTables() as $table => $deletedField) {
            if (isset(self::HANDLED_ELSEWHERE[$table])) {
                continue;
            }
            $uids = $this->uids($table, $this->quote($table, $deletedField) . ' <> 0');
            if ($uids === []) {
                continue;
            }
            if (ProtectedTables::isNeverTouched($table)) {
                $keptTables[$table] = ['rows' => count($uids), 'reason' => ProtectedTables::reason($table)];
                continue;
            }
            $records[$table] = $uids;
        }

        // A deleted parent takes its inline children along. Children in a
        // protected table that are still live keep their parent.
        foreach ($this->protectedChildrenOf($records) as $key => $reason) {
            [$table, $uid] = explode(':', $key);
            $records[$table] = array_values(array_diff($records[$table] ?? [], [(int)$uid]));
            if ($records[$table] === []) {
                unset($records[$table]);
            }
            $keptRecords[$key] = $reason;
        }

        $pages = ['deletable' => [], 'kept' => []];
        if ($this->tableExists('pages')) {
            $deletedField = $this->softDeleteTables()['pages'] ?? 'deleted';
            $deletedPages = $this->uids('pages', $this->quote('pages', $deletedField) . ' <> 0');
            if ($deletedPages !== []) {
                $pages = $this->pageTree()->splitDeletable($deletedPages, $this->blockedPages());
            }
        }
        ksort($records);
        ksort($keptRecords);
        ksort($keptTables);

        return [
            'records' => $records,
            'pages' => $pages['deletable'],
            'keptPages' => $pages['kept'],
            'keptRecords' => $keptRecords,
            'keptTables' => $keptTables,
        ];
    }

    /**
     * Inline children (and file references) whose parent row does not exist.
     *
     * @return array{records: array<string, list<int>>, reported: array<string, array{rows: int, reason: string}>}
     */
    public function orphanChildren(): array
    {
        $records = [];
        $reported = [];
        foreach (RelationMap::inlineRelations($this->tca) as $relation) {
            $child = $relation['child'];
            $foreignField = $relation['foreignField'];
            $tableField = $relation['tableField'];
            if (!$this->tableExists($child) || !$this->hasColumn($child, $foreignField)) {
                continue;
            }
            $uids = [];
            if ($tableField !== '' && $this->hasColumn($child, $tableField)) {
                foreach ($this->distinctValues($child, $tableField, $this->quote($child, $foreignField) . ' > 0') as $parentTable) {
                    if ($parentTable === '') {
                        continue;
                    }
                    $condition = $this->quote($child, $tableField) . ' = ' . $this->literal($child, $parentTable)
                        . ' AND ' . $this->quote($child, $foreignField) . ' > 0';
                    if (isset($this->tca[$parentTable]) && $this->tableExists($parentTable)) {
                        $condition .= ' AND ' . $this->quote($child, $foreignField) . ' NOT IN (SELECT ' . $this->quote($parentTable, 'uid') . ' FROM ' . $this->quote($parentTable, $parentTable) . ')';
                    }
                    $uids = array_merge($uids, $this->uids($child, $condition));
                }
            } else {
                $condition = $this->quote($child, $foreignField) . ' > 0';
                foreach ($relation['parents'] as $parentTable) {
                    if ($this->tableExists($parentTable)) {
                        $condition .= ' AND ' . $this->quote($child, $foreignField) . ' NOT IN (SELECT ' . $this->quote($parentTable, 'uid') . ' FROM ' . $this->quote($parentTable, $parentTable) . ')';
                    }
                }
                $uids = $this->uids($child, $condition);
            }
            if ($uids === []) {
                continue;
            }
            // Versions belong to their workspace (step c), whose parent may be
            // a version that the live table does not show the same way.
            if ($this->hasColumn($child, 't3ver_wsid')) {
                $versions = [];
                foreach (array_chunk($uids, 1000) as $chunk) {
                    $versions = array_merge($versions, $this->uids(
                        $child,
                        $this->quote($child, 'uid') . ' IN (' . implode(',', $chunk) . ') AND ' . $this->quote($child, 't3ver_wsid') . ' <> 0'
                    ));
                }
                if ($versions !== []) {
                    $uids = array_values(array_diff($uids, $versions));
                    $key = $child . ' (workspace versions)';
                    $reported[$key]['rows'] = ($reported[$key]['rows'] ?? 0) + count($versions);
                    $reported[$key]['reason'] = 'versions in a live workspace stay; step c removes only versions of deleted workspaces';
                }
                if ($uids === []) {
                    continue;
                }
            }
            if (ProtectedTables::isProtected($child) || in_array($child, self::NEVER_ORPHANED, true)) {
                $reported[$child]['rows'] = ($reported[$child]['rows'] ?? 0) + count($uids);
                $reported[$child]['reason'] = ProtectedTables::isProtected($child)
                    ? ProtectedTables::reason($child)
                    : 'a ' . $child . ' row is never removed as somebody\'s child';
                continue;
            }
            $records[$child] = array_values(array_unique(array_merge($records[$child] ?? [], $uids)));
        }
        foreach ($records as &$uids) {
            sort($uids);
        }
        unset($uids);
        ksort($records);
        ksort($reported);

        return ['records' => $records, 'reported' => $reported];
    }

    /**
     * Pages whose chain of parents does not reach the root, and records whose
     * pid is not such a connected page: cleanup:orphanrecords semantics.
     *
     * @return array{pages: list<int>, records: array<string, list<int>>, reported: array<string, array{rows: int, reason: string}>}
     */
    public function recordsOnMissingPages(): array
    {
        if (!$this->tableExists('pages')) {
            return ['pages' => [], 'records' => [], 'reported' => []];
        }
        $tree = $this->pageTree();
        $connected = $tree->connected();
        $orphanPages = [];
        foreach ($this->pidByUid() as $uid => $pid) {
            if (!isset($connected[$uid])) {
                $orphanPages[] = $uid;
            }
        }
        $records = [];
        $reported = [];
        foreach ($this->tcaTables() as $table) {
            if ($table === 'pages' || !$this->tableExists($table) || !$this->hasColumn($table, 'pid')) {
                continue;
            }
            $uids = [];
            $rows = $this->connection($table)->executeQuery(
                'SELECT ' . $this->quote($table, 'uid') . ', ' . $this->quote($table, 'pid') . ' FROM ' . $this->quote($table, $table)
                . ' WHERE ' . $this->quote($table, 'pid') . ' > 0'
            );
            while ($row = $rows->fetchAssociative()) {
                if (!isset($connected[self::int($row['pid'] ?? 0)])) {
                    $uids[] = self::int($row['uid'] ?? 0);
                }
            }
            if ($uids === []) {
                continue;
            }
            if (ProtectedTables::isProtected($table)) {
                $reported[$table] = ['rows' => count($uids), 'reason' => ProtectedTables::reason($table)];
                continue;
            }
            sort($uids);
            $records[$table] = $uids;
        }
        sort($orphanPages);

        return ['pages' => $orphanPages, 'records' => $records, 'reported' => $reported];
    }

    /**
     * Translations whose original record does not exist. A reseed soft-deletes
     * the default-language record and leaves its translations live; once the
     * original is removed, they point nowhere (cleanup:deletedrecords leaves
     * them as well). Versions stay with their workspace.
     *
     * @return array{records: array<string, list<int>>, reported: array<string, array{rows: int, reason: string}>}
     */
    public function translationsWithoutOriginal(): array
    {
        $records = [];
        $reported = [];
        foreach ($this->tca as $table => $definition) {
            $ctrl = is_string($table) && is_array($definition) && is_array($definition['ctrl'] ?? null) ? $definition['ctrl'] : [];
            $pointer = $ctrl['transOrigPointerField'] ?? null;
            if (!is_string($table) || !is_string($pointer) || $pointer === '' || !$this->tableExists($table) || !$this->hasColumn($table, $pointer)) {
                continue;
            }
            $condition = $this->quote($table, $pointer) . ' > 0 AND ' . $this->quote($table, $pointer)
                . ' NOT IN (SELECT ' . $this->quote($table, 'uid') . ' FROM ' . $this->quote($table, $table) . ')';
            if ($this->hasColumn($table, 't3ver_wsid')) {
                $condition .= ' AND ' . $this->quote($table, 't3ver_wsid') . ' = 0';
            }
            $uids = $this->uids($table, $condition);
            if ($uids === []) {
                continue;
            }
            if (ProtectedTables::isProtected($table)) {
                $reported[$table] = ['rows' => count($uids), 'reason' => ProtectedTables::reason($table)];
                continue;
            }
            $records[$table] = $uids;
        }
        ksort($records);
        ksort($reported);

        return ['records' => $records, 'reported' => $reported];
    }

    /**
     * File references whose file (sys_file) does not exist.
     *
     * @return list<int>
     */
    public function fileReferencesWithoutFile(): array
    {
        if (!$this->tableExists('sys_file_reference') || !$this->tableExists('sys_file')) {
            return [];
        }

        return $this->uids(
            'sys_file_reference',
            $this->quote('sys_file_reference', 'uid_local') . ' NOT IN (SELECT ' . $this->quote('sys_file', 'uid') . ' FROM ' . $this->quote('sys_file', 'sys_file') . ')'
        );
    }

    /**
     * MM rows whose local or foreign record does not exist. Each entry is one
     * DELETE: rows of the MM table matching the condition.
     *
     * @return list<array{table: string, side: string, target: string, condition: string, rows: int}>
     */
    public function mmOrphans(): array
    {
        $plans = [];
        foreach (RelationMap::mmTables($this->tca) as $mmTable => $sides) {
            if (ProtectedTables::isProtected($mmTable) || !$this->tableExists($mmTable)
                || !$this->hasColumn($mmTable, 'uid_local') || !$this->hasColumn($mmTable, 'uid_foreign')
            ) {
                continue;
            }
            $local = RelationMap::singleTable($sides['local']);
            if ($local !== null) {
                $plans[] = $this->mmPlan($mmTable, 'uid_local', $local, '');
            }
            if ($this->hasColumn($mmTable, 'tablenames')) {
                foreach ($this->distinctValues($mmTable, 'tablenames', '1 = 1') as $target) {
                    if ($target !== '') {
                        $plans[] = $this->mmPlan($mmTable, 'uid_foreign', $target, $target);
                    }
                }
                $foreign = RelationMap::singleTable($sides['foreign']);
                if ($foreign !== null) {
                    $plans[] = $this->mmPlan($mmTable, 'uid_foreign', $foreign, '', true);
                }
            } else {
                $foreign = RelationMap::singleTable($sides['foreign']);
                if ($foreign !== null) {
                    $plans[] = $this->mmPlan($mmTable, 'uid_foreign', $foreign, '');
                }
            }
        }

        return array_values(array_filter($plans, static fn(array $plan): bool => $plan['rows'] > 0));
    }

    /**
     * Workspaces: deleted ones go with their versions, versions of workspaces
     * that do not exist at all go too, live workspaces stay and are listed.
     *
     * @return array{
     *     deleted: array<int, string>,
     *     versions: array<string, list<int>>,
     *     kept: array<int, array{title: string, versions: array<string, int>}>
     * }
     */
    public function workspaces(): array
    {
        $deleted = [];
        $kept = [];
        if ($this->tableExists('sys_workspace')) {
            $rows = $this->connection('sys_workspace')->executeQuery(
                'SELECT uid, title, deleted FROM ' . $this->quote('sys_workspace', 'sys_workspace') . ' ORDER BY uid'
            );
            while ($row = $rows->fetchAssociative()) {
                $uid = self::int($row['uid'] ?? 0);
                $title = is_scalar($row['title'] ?? null) ? (string)$row['title'] : '';
                if (self::int($row['deleted'] ?? 0) !== 0) {
                    $deleted[$uid] = $title;
                } else {
                    $kept[$uid] = ['title' => $title, 'versions' => []];
                }
            }
        }
        $versions = [];
        foreach ($this->workspaceTables() as $table) {
            $rows = $this->connection($table)->executeQuery(
                'SELECT ' . $this->quote($table, 'uid') . ', ' . $this->quote($table, 't3ver_wsid') . ' FROM ' . $this->quote($table, $table)
                . ' WHERE ' . $this->quote($table, 't3ver_wsid') . ' <> 0 ORDER BY ' . $this->quote($table, 'uid')
            );
            while ($row = $rows->fetchAssociative()) {
                $workspace = self::int($row['t3ver_wsid'] ?? 0);
                if (isset($kept[$workspace])) {
                    $kept[$workspace]['versions'][$table] = ($kept[$workspace]['versions'][$table] ?? 0) + 1;
                    continue;
                }
                $versions[$table][] = self::int($row['uid'] ?? 0);
            }
        }
        ksort($versions);

        return ['deleted' => $deleted, 'versions' => $versions, 'kept' => $kept];
    }

    /**
     * Transient rows: each entry is one DELETE with a condition, or a list of
     * uids (processed files whose file is gone).
     *
     * @param list<int> $processedFilesWithoutFile from the core's CleanUpLocalProcessedFilesService
     * @return list<array{label: string, table: string, condition: string, rows: int}>
     */
    public function transient(int $now, array $processedFilesWithoutFile = [], int $backendSessionTimeout = 28800, int $frontendSessionLifetime = 86400): array
    {
        $targets = [
            ['tx_abilities_trace', 'Abilities traces older than 30 days', 'crdate', $now - 30 * 86400],
            ['sys_lockedrecords', 'Record locks older than two hours (TYPO3 ignores them)', 'tstamp', $now - 7200],
            ['be_sessions', 'Expired backend sessions', 'ses_tstamp', $now - $backendSessionTimeout],
            ['fe_sessions', 'Expired frontend sessions', 'ses_tstamp', $now - $frontendSessionLifetime],
            ['sys_preview', 'Expired workspace preview links', 'endtime', $now],
        ];
        $plans = [];
        foreach ($targets as [$table, $label, $column, $limit]) {
            if (!$this->tableExists($table) || !$this->hasColumn($table, $column)) {
                continue;
            }
            $plans[] = $this->conditionPlan($table, $label, $this->quote($table, $column) . ' < ' . $limit);
        }
        if ($this->tableExists('sys_redirect') && $this->hasColumn('sys_redirect', 'deleted')) {
            $plans[] = $this->conditionPlan('sys_redirect', 'Redirects already marked deleted', $this->quote('sys_redirect', 'deleted') . ' <> 0');
        }
        if ($this->tableExists('sys_file_processedfile') && $this->tableExists('sys_file')) {
            $plans[] = $this->conditionPlan(
                'sys_file_processedfile',
                'Processed files whose original file record is gone',
                $this->quote('sys_file_processedfile', 'original') . ' NOT IN (SELECT ' . $this->quote('sys_file', 'uid') . ' FROM ' . $this->quote('sys_file', 'sys_file') . ')'
            );
            $processedFilesWithoutFile = array_values(array_filter($processedFilesWithoutFile, static fn(int $uid): bool => $uid > 0));
            if ($processedFilesWithoutFile !== []) {
                $plans[] = $this->conditionPlan(
                    'sys_file_processedfile',
                    'Processed file records whose file is missing on disk (cleanup:localprocessedfiles)',
                    $this->quote('sys_file_processedfile', 'uid') . ' IN (' . implode(',', $processedFilesWithoutFile) . ')'
                );
            }
        }

        return array_values(array_filter($plans, static fn(array $plan): bool => $plan['rows'] > 0));
    }

    /**
     * Step "diffsource": the translation diff source of every table whose TCA
     * names a transOrigDiffSourceField (l10n_diffsource, l18n_diffsource).
     *
     * DataHandler stores in it, per translation, the original record as it was
     * when the translation was made (on localize: every column of it, as JSON),
     * so FormEngine can show what changed in the original since. Emptying it
     * loses that comparison and nothing else; DataHandler writes it again on
     * the next translation and on the next save of a translation.
     *
     * "Empty" is what TYPO3 itself leaves in a record without diff source: NULL
     * (the column TYPO3 generates is `mediumblob DEFAULT NULL`), or '' for a
     * column that may not be NULL. Workspace versions keep theirs (as in every
     * other step, versions belong to their workspace); protected tables are
     * listed and left alone.
     *
     * @return array{
     *     tables: array<string, array{field: string, empty: ?string, condition: string, rows: int, bytes: int, versions: int}>,
     *     kept: array<string, array{rows: int, reason: string}>
     * }
     */
    public function diffSources(): array
    {
        $tables = [];
        $kept = [];
        foreach ($this->tca as $table => $definition) {
            $field = is_string($table) && is_array($definition) && is_array($definition['ctrl'] ?? null)
                ? ($definition['ctrl']['transOrigDiffSourceField'] ?? null)
                : null;
            if (!is_string($table) || !is_string($field) || $field !== trim($field) || $field === ''
                || !$this->tableExists($table) || !$this->hasColumn($table, $field)
            ) {
                continue;
            }
            $quoted = $this->quote($table, $field);
            $filled = $quoted . ' IS NOT NULL AND ' . $quoted . ' <> ' . $this->literal($table, '');
            if (ProtectedTables::isProtected($table)) {
                $rows = $this->count($table, $filled);
                if ($rows > 0) {
                    $kept[$table] = ['rows' => $rows, 'reason' => ProtectedTables::reason($table)];
                }
                continue;
            }
            $condition = $filled;
            $versions = 0;
            if ($this->hasColumn($table, 't3ver_wsid')) {
                $condition .= ' AND ' . $this->quote($table, 't3ver_wsid') . ' = 0';
                $versions = $this->count($table, $filled . ' AND ' . $this->quote($table, 't3ver_wsid') . ' <> 0');
            }
            $measured = $this->connection($table)->executeQuery(
                'SELECT COUNT(*) AS r, SUM(LENGTH(' . $quoted . ')) AS b FROM ' . $this->quote($table, $table) . ' WHERE ' . $condition
            )->fetchAssociative();
            $rows = self::int($measured['r'] ?? 0);
            if ($rows === 0 && $versions === 0) {
                continue;
            }
            $tables[$table] = [
                'field' => $field,
                'empty' => $this->isNullable($table, $field) ? null : '',
                'condition' => $condition,
                'rows' => $rows,
                'bytes' => self::int($measured['b'] ?? 0),
                'versions' => $versions,
            ];
        }
        uasort($tables, static fn(array $a, array $b): int => [$b['bytes'], $b['rows']] <=> [$a['bytes'], $a['rows']]);
        ksort($kept);

        return ['tables' => $tables, 'kept' => $kept];
    }

    /**
     * Reference-index rows that point from or to a row that does not exist,
     * or from a row marked deleted. A cheap SQL view of what
     * referenceindex:update would remove; the full check walks every relation
     * of every record and takes far too long for a dry run here (tt_content
     * carries some 400 inline columns).
     *
     * @return array<string, array{condition: string, rows: int}> "from table" / "to table" => DELETE condition and rows
     */
    public function staleReferenceIndexRows(): array
    {
        if (!$this->tableExists('sys_refindex')) {
            return [];
        }
        $stale = [];
        foreach (['tablename' => 'recuid', 'ref_table' => 'ref_uid'] as $tableColumn => $uidColumn) {
            foreach ($this->distinctValues('sys_refindex', $tableColumn, '1 = 1') as $table) {
                if ($table === '' || str_starts_with($table, '_')) {
                    continue;
                }
                $condition = $this->quote('sys_refindex', $tableColumn) . ' = ' . $this->literal('sys_refindex', $table);
                if ($this->tableExists($table) && $this->hasColumn($table, 'uid')) {
                    $existing = 'SELECT ' . $this->quote($table, 'uid') . ' FROM ' . $this->quote($table, $table);
                    $deletedField = $this->softDeleteTables()[$table] ?? null;
                    if ($tableColumn === 'tablename' && $deletedField !== null) {
                        $existing .= ' WHERE ' . $this->quote($table, $deletedField) . ' = 0';
                    }
                    $condition .= ' AND ' . $this->quote('sys_refindex', $uidColumn) . ' NOT IN (' . $existing . ')';
                }
                $rows = $this->count('sys_refindex', $condition);
                if ($rows > 0) {
                    $stale[($tableColumn === 'tablename' ? 'from ' : 'to ') . $table] = ['condition' => $condition, 'rows' => $rows];
                }
            }
        }
        uasort($stale, static fn(array $a, array $b): int => $b['rows'] <=> $a['rows']);

        return $stale;
    }

    /**
     * Tables of TCA that carry a soft-delete flag, with its field.
     *
     * @return array<string, string>
     */
    public function softDeleteTables(): array
    {
        $tables = [];
        foreach ($this->tca as $table => $definition) {
            $field = is_string($table) && is_array($definition) && is_array($definition['ctrl'] ?? null) ? ($definition['ctrl']['delete'] ?? null) : null;
            if (is_string($table) && is_string($field) && $field !== '' && $this->tableExists($table) && $this->hasColumn($table, $field)) {
                $tables[$table] = $field;
            }
        }
        ksort($tables);

        return $tables;
    }

    /**
     * Column names TCA declares, per table.
     *
     * @return array<string, list<string>>
     */
    public function declaredColumns(): array
    {
        $declared = [];
        foreach ($this->tca as $table => $definition) {
            if (is_string($table) && is_array($definition) && is_array($definition['columns'] ?? null)) {
                $declared[$table] = array_values(array_map('strval', array_keys($definition['columns'])));
            }
        }

        return $declared;
    }

    public function tableExists(string $table): bool
    {
        if (!isset($this->existingTables[$table])) {
            $this->existingTables[$table] = $this->connection($table)->createSchemaManager()->tablesExist([$table]);
        }

        return $this->existingTables[$table];
    }

    public function hasColumn(string $table, string $column): bool
    {
        if (!isset($this->columns[$table])) {
            $this->columns[$table] = [];
            if ($this->tableExists($table)) {
                foreach ($this->connection($table)->createSchemaManager()->listTableColumns($table) as $definition) {
                    $this->columns[$table][strtolower($definition->getName())] = !$definition->getNotnull();
                }
            }
        }

        return isset($this->columns[$table][strtolower($column)]);
    }

    public function isNullable(string $table, string $column): bool
    {
        return $this->hasColumn($table, $column) && $this->columns[$table][strtolower($column)];
    }

    /**
     * Forget what is known about tables and columns (after a step dropped some).
     */
    public function reset(): void
    {
        $this->existingTables = [];
        $this->columns = [];
    }

    public function connection(string $table): Connection
    {
        return $this->connectionPool->getConnectionForTable($table);
    }

    public function quote(string $table, string $identifier): string
    {
        return $this->connection($table)->quoteIdentifier($identifier);
    }

    /**
     * @return list<int>
     */
    public function uids(string $table, string $condition): array
    {
        $uids = $this->connection($table)->executeQuery(
            'SELECT ' . $this->quote($table, 'uid') . ' FROM ' . $this->quote($table, $table) . ' WHERE ' . $condition . ' ORDER BY ' . $this->quote($table, 'uid')
        )->fetchFirstColumn();

        return array_map(self::int(...), $uids);
    }

    public function count(string $table, string $condition): int
    {
        return self::int($this->connection($table)->executeQuery(
            'SELECT COUNT(*) FROM ' . $this->quote($table, $table) . ' WHERE ' . $condition
        )->fetchOne());
    }

    /**
     * @return list<string>
     */
    private function tcaTables(): array
    {
        $tables = array_values(array_filter(array_keys($this->tca), 'is_string'));
        sort($tables);

        return $tables;
    }

    /**
     * @return list<string>
     */
    private function workspaceTables(): array
    {
        $tables = [];
        foreach ($this->tca as $table => $definition) {
            if (is_string($table) && is_array($definition) && is_array($definition['ctrl'] ?? null)
                && !empty($definition['ctrl']['versioningWS'])
                && $this->tableExists($table) && $this->hasColumn($table, 't3ver_wsid')
            ) {
                $tables[] = $table;
            }
        }
        sort($tables);

        return $tables;
    }

    /**
     * @return array<int, int>
     */
    private function pidByUid(): array
    {
        $pidByUid = [];
        $rows = $this->connection('pages')->executeQuery('SELECT uid, pid FROM ' . $this->quote('pages', 'pages'));
        while ($row = $rows->fetchAssociative()) {
            $pidByUid[self::int($row['uid'] ?? 0)] = self::int($row['pid'] ?? 0);
        }

        return $pidByUid;
    }

    private function pageTree(): PageTree
    {
        return new PageTree($this->pidByUid());
    }

    /**
     * Pages on which a protected row lives: any row of a "never" table, a
     * live row of a "deleted-only" table. DataHandler removes every record
     * of every TCA table on a page it removes.
     *
     * @return array<int, string>
     */
    private function blockedPages(): array
    {
        $blocked = [];
        foreach ($this->tcaTables() as $table) {
            $policy = ProtectedTables::policy($table);
            if ($policy === null || !$this->tableExists($table) || !$this->hasColumn($table, 'pid')) {
                continue;
            }
            $condition = $this->quote($table, 'pid') . ' > 0';
            $deletedField = $this->softDeleteTables()[$table] ?? null;
            if ($policy === ProtectedTables::DELETED_ONLY && $deletedField !== null) {
                $condition .= ' AND ' . $this->quote($table, $deletedField) . ' = 0';
            }
            $rows = $this->connection($table)->executeQuery(
                'SELECT ' . $this->quote($table, 'pid') . ', COUNT(*) AS c FROM ' . $this->quote($table, $table) . ' WHERE ' . $condition . ' GROUP BY ' . $this->quote($table, 'pid')
            );
            while ($row = $rows->fetchAssociative()) {
                $pid = self::int($row['pid'] ?? 0);
                $note = sprintf('%d row(s) of %s (%s)', self::int($row['c'] ?? 0), $table, ProtectedTables::reason($table));
                $blocked[$pid] = isset($blocked[$pid]) ? $blocked[$pid] . ', ' . $note : $note;
            }
        }

        return $blocked;
    }

    /**
     * Deleted parents with live children in a protected table.
     *
     * @param array<string, list<int>> $records
     * @return array<string, string> "table:uid" => reason
     */
    private function protectedChildrenOf(array $records): array
    {
        $kept = [];
        foreach (RelationMap::inlineRelations($this->tca) as $relation) {
            $child = $relation['child'];
            $policy = ProtectedTables::policy($child);
            if ($policy === null || !$this->tableExists($child) || !$this->hasColumn($child, $relation['foreignField'])) {
                continue;
            }
            foreach ($relation['parents'] as $parent) {
                $uids = $records[$parent] ?? [];
                if ($uids === []) {
                    continue;
                }
                $condition = $this->quote($child, $relation['foreignField']) . ' IN (' . implode(',', $uids) . ')';
                if ($relation['tableField'] !== '' && $this->hasColumn($child, $relation['tableField'])) {
                    $condition .= ' AND ' . $this->quote($child, $relation['tableField']) . ' = ' . $this->literal($child, $parent);
                }
                $deletedField = $this->softDeleteTables()[$child] ?? null;
                if ($policy === ProtectedTables::DELETED_ONLY && $deletedField !== null) {
                    $condition .= ' AND ' . $this->quote($child, $deletedField) . ' = 0';
                }
                $rows = $this->connection($child)->executeQuery(
                    'SELECT ' . $this->quote($child, $relation['foreignField']) . ' AS parent, COUNT(*) AS c FROM ' . $this->quote($child, $child)
                    . ' WHERE ' . $condition . ' GROUP BY ' . $this->quote($child, $relation['foreignField'])
                );
                while ($row = $rows->fetchAssociative()) {
                    $kept[$parent . ':' . self::int($row['parent'] ?? 0)] = sprintf(
                        '%d live child row(s) in %s (%s)',
                        self::int($row['c'] ?? 0),
                        $child,
                        ProtectedTables::reason($child)
                    );
                }
            }
        }

        return $kept;
    }

    /**
     * @return list<string>
     */
    private function distinctValues(string $table, string $column, string $condition): array
    {
        $values = $this->connection($table)->executeQuery(
            'SELECT DISTINCT ' . $this->quote($table, $column) . ' FROM ' . $this->quote($table, $table) . ' WHERE ' . $condition
        )->fetchFirstColumn();
        $values = array_map(static fn(mixed $value): string => is_scalar($value) ? (string)$value : '', $values);
        sort($values);

        return $values;
    }

    /**
     * @return array{table: string, side: string, target: string, condition: string, rows: int}
     */
    private function mmPlan(string $mmTable, string $side, string $target, string $tablenames, bool $onlyWithoutTablenames = false): array
    {
        $condition = '1 = 1';
        if ($tablenames !== '') {
            $condition = $this->quote($mmTable, 'tablenames') . ' = ' . $this->literal($mmTable, $tablenames);
        } elseif ($onlyWithoutTablenames) {
            $condition = $this->quote($mmTable, 'tablenames') . ' = ' . $this->literal($mmTable, '');
        }
        // A target that is no TCA table or no longer exists has no rows, so
        // every MM row that names it is an orphan.
        if (isset($this->tca[$target]) && $this->tableExists($target)) {
            $condition .= ' AND ' . $this->quote($mmTable, $side) . ' NOT IN (SELECT ' . $this->quote($target, 'uid') . ' FROM ' . $this->quote($target, $target) . ')';
        }

        return [
            'table' => $mmTable,
            'side' => $side,
            'target' => $target,
            'condition' => $condition,
            'rows' => $this->count($mmTable, $condition),
        ];
    }

    /**
     * @return array{label: string, table: string, condition: string, rows: int}
     */
    private function conditionPlan(string $table, string $label, string $condition): array
    {
        return ['label' => $label, 'table' => $table, 'condition' => $condition, 'rows' => $this->count($table, $condition)];
    }

    private function literal(string $table, string $value): string
    {
        return $this->connection($table)->quote($value);
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int)$value : 0;
    }
}
