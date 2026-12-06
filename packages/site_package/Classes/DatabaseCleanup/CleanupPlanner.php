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

    /** Rounds of "a kept row keeps what it needs" before the plan is final. */
    private const KEEP_ROUNDS = 25;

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
     * Step "deleted": every row with the TCA delete flag set, and what goes
     * along with it.
     *
     * Kept, and listed with the reason:
     * - rows of "never" tables; deleted parents with live children in a
     *   protected table (protectedChildrenOf());
     * - deleted pages with a protected row, a live page or a kept record on
     *   them or below them (DataHandler removes a page with its whole subtree);
     * - every row the removal would take (flagged or taken along) that a row
     *   which stays refers to, through a TCA relation (references()), with
     *   its inline ancestors, its original and its live record
     *   (keptByReference: a kept Powermail field keeps its page and form).
     *
     * "cascade" is what the removal takes in total: the flagged rows, every
     * row on the removed pages, inline children and file references,
     * translations (DataHandler marks them deleted, step b removes them) and
     * versions, recursively, and the MM rows of all of them.
     *
     * @return array{
     *     records: array<string, list<int>>,
     *     pages: list<int>,
     *     keptPages: array<int, string>,
     *     keptRecords: array<string, string>,
     *     keptTables: array<string, array{rows: int, reason: string}>,
     *     keptByReference: array<string, array{uids: list<int>, reasons: array<string, int>}>,
     *     cascade: array{rows: array<string, list<int>>, mm: array<string, int>},
     *     leftToOrphans: array<string, int>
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

        // A flagged translation whose original no longer exists is left to step b
        // (translationsWithoutOriginal() removes it by SQL): DataHandler does not
        // delete a translation without its original and reports nothing
        // (rehearsal on production's data: 30 page translations, step a exit 1).
        $leftToOrphans = [];
        foreach ($records as $table => $uids) {
            $orphaned = $this->translationsOfMissingOriginals($table, $uids);
            if ($orphaned !== []) {
                $records[$table] = array_values(array_diff($uids, $orphaned));
                $leftToOrphans[$table] = count($orphaned);
                if ($records[$table] === []) {
                    unset($records[$table]);
                }
            }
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

        $deletedPages = [];
        $blocked = [];
        $tree = null;
        if ($this->tableExists('pages')) {
            $deletedField = $this->softDeleteTables()['pages'] ?? 'deleted';
            $deletedPages = $this->uids('pages', $this->quote('pages', $deletedField) . ' <> 0');
            $orphaned = $this->translationsOfMissingOriginals('pages', $deletedPages);
            if ($orphaned !== []) {
                $deletedPages = array_values(array_diff($deletedPages, $orphaned));
                $leftToOrphans['pages'] = count($orphaned);
            }
            if ($deletedPages !== []) {
                $tree = $this->pageTree();
                $blocked = $this->blockedPages();
                // A live page below a deleted one stays with its content, and
                // so does the deleted page above it (review S1).
                foreach ($this->uids('pages', $this->quote('pages', $deletedField) . ' = 0') as $live) {
                    $blocked[$live] = isset($blocked[$live]) ? $blocked[$live] . ', live page' : 'live page';
                }
            }
        }

        $kept = [];
        $pages = ['deletable' => [], 'kept' => []];
        $cascade = ['rows' => [], 'mm' => []];
        for ($round = 0; $round < self::KEEP_ROUNDS; $round++) {
            $pages = $tree !== null ? $tree->splitDeletable($deletedPages, $blocked) : ['deletable' => [], 'kept' => []];
            $cascade = $this->cascade($records, $pages['deletable']);
            $new = [];
            foreach ($this->referencedRows($cascade['rows']) as $table => $referenced) {
                foreach ($referenced as $uid => $referrers) {
                    if (!isset($kept[$table][$uid])) {
                        $new[$table][$uid] = $referrers;
                    }
                }
            }
            if ($new === []) {
                break;
            }
            $closure = self::asSets($cascade['rows']);
            foreach ($new as $table => $referenced) {
                foreach ($referenced as $uid => $referrers) {
                    $kept[$table][$uid] = $referrers;
                    foreach ($this->ancestors($table, $uid) as [$ancestorTable, $ancestorUid]) {
                        if (isset($closure[$ancestorTable][$ancestorUid]) && !isset($kept[$ancestorTable][$ancestorUid])) {
                            $kept[$ancestorTable][$ancestorUid] = ['ancestor of a kept ' . $table . ' row' => 1];
                        }
                    }
                }
            }
            foreach ($kept as $table => $rows) {
                if (isset($records[$table])) {
                    $records[$table] = array_values(array_diff($records[$table], array_keys($rows)));
                    if ($records[$table] === []) {
                        unset($records[$table]);
                    }
                }
                foreach ($this->pids($table, array_keys($rows)) as $uid => $pid) {
                    $page = $table === 'pages' ? $uid : $pid;
                    if ($page > 0) {
                        $note = sprintf('kept %s %d (referred to)', $table, $uid);
                        if (!str_contains($blocked[$page] ?? '', $note)) {
                            $blocked[$page] = isset($blocked[$page]) ? $blocked[$page] . ', ' . $note : $note;
                        }
                    }
                }
            }
        }

        $keptByReference = [];
        foreach ($kept as $table => $rows) {
            $uids = array_keys($rows);
            sort($uids);
            $reasons = [];
            foreach ($rows as $referrers) {
                foreach ($referrers as $referrer => $count) {
                    $reasons[$referrer] = ($reasons[$referrer] ?? 0) + $count;
                }
            }
            ksort($reasons);
            $keptByReference[$table] = ['uids' => $uids, 'reasons' => $reasons];
        }
        ksort($records);
        ksort($keptRecords);
        ksort($keptTables);
        ksort($keptByReference);

        return [
            'records' => $records,
            'pages' => $pages['deletable'],
            'keptPages' => $pages['kept'],
            'keptRecords' => $keptRecords,
            'keptTables' => $keptTables,
            'keptByReference' => $keptByReference,
            'cascade' => $cascade,
            'leftToOrphans' => $leftToOrphans,
        ];
    }

    /**
     * Those of $uids that are translations (transOrigPointerField > 0) whose
     * original row does not exist, workspace versions excluded, as step b's
     * translationsWithoutOriginal() finds them.
     *
     * @param list<int> $uids
     * @return list<int>
     */
    public function translationsOfMissingOriginals(string $table, array $uids): array
    {
        $ctrl = is_array($this->tca[$table]['ctrl'] ?? null) ? $this->tca[$table]['ctrl'] : [];
        $pointer = $ctrl['transOrigPointerField'] ?? null;
        if ($uids === [] || !is_string($pointer) || $pointer === '' || !$this->tableExists($table) || !$this->hasColumn($table, $pointer)) {
            return [];
        }
        $condition = $this->quote($table, $pointer) . ' > 0 AND ' . $this->quote($table, $pointer)
            . ' NOT IN (SELECT ' . $this->quote($table, 'uid') . ' FROM ' . $this->quote($table, $table) . ')';
        if ($this->hasColumn($table, 't3ver_wsid')) {
            $condition .= ' AND ' . $this->quote($table, 't3ver_wsid') . ' = 0';
        }
        $found = [];
        foreach (array_chunk($uids, 1000) as $chunk) {
            $found = array_merge($found, $this->uids($table, $this->quote($table, 'uid') . ' IN (' . implode(',', $chunk) . ') AND ' . $condition));
        }

        return $found;
    }

    /**
     * Everything DataHandler (and the passes after it) removes when the
     * given records and pages go: the rows themselves, every row on the
     * pages and their subpages, inline children and file references,
     * translations and versions, recursively; and per MM table the rows that
     * name one of them.
     *
     * @param array<string, list<int>> $records
     * @param list<int> $pages deleted pages that go (their subtrees go too)
     * @return array{rows: array<string, list<int>>, mm: array<string, int>}
     */
    public function cascade(array $records, array $pages): array
    {
        $rows = [];
        $queue = [];
        $add = static function (string $table, array $uids) use (&$rows, &$queue): void {
            foreach ($uids as $uid) {
                if ($uid > 0 && !isset($rows[$table][$uid])) {
                    $rows[$table][$uid] = true;
                    $queue[$table][$uid] = true;
                }
            }
        };
        foreach ($records as $table => $uids) {
            $add($table, $uids);
        }
        if ($pages !== [] && $this->tableExists('pages')) {
            $tree = $this->pageTree();
            $subtree = [];
            foreach ($pages as $page) {
                foreach ($tree->subtree($page) as $uid) {
                    $subtree[$uid] = true;
                }
            }
            $subtree = array_keys($subtree);
            $add('pages', $subtree);
            foreach ($this->tcaTables() as $table) {
                if ($table !== 'pages' && $this->tableExists($table) && $this->hasColumn($table, 'pid')) {
                    $add($table, $this->uidsIn($table, 'pid', $subtree));
                }
            }
        }
        $inline = RelationMap::inlineRelations($this->tca);
        while ($queue !== []) {
            $table = array_key_first($queue);
            $uids = array_keys($queue[$table]);
            unset($queue[$table]);
            // DataHandler deletes a live record's live children only; children
            // that are versions stay with their workspace (rehearsal on
            // production's data, finding 6: 7 such rows were counted, then kept).
            // A version's children go with its discard.
            $versionParents = $this->tableExists($table) && $this->hasColumn($table, 't3ver_wsid')
                ? $this->uidsIn($table, 'uid', $uids, $this->quote($table, 't3ver_wsid') . ' <> 0')
                : [];
            $liveParents = array_values(array_diff($uids, $versionParents));
            foreach ($inline as $relation) {
                $child = $relation['child'];
                if (!in_array($table, $relation['parents'], true) || !$this->tableExists($child) || !$this->hasColumn($child, $relation['foreignField'])) {
                    continue;
                }
                $extra = '';
                if ($relation['tableField'] !== '' && $this->hasColumn($child, $relation['tableField'])) {
                    $extra = $this->quote($child, $relation['tableField']) . ' = ' . $this->literal($child, $table);
                }
                if ($this->hasColumn($child, 't3ver_wsid')) {
                    $liveOnly = $this->quote($child, 't3ver_wsid') . ' = 0';
                    $add($child, $this->uidsIn($child, $relation['foreignField'], $liveParents, $extra !== '' ? $extra . ' AND ' . $liveOnly : $liveOnly));
                    $add($child, $this->uidsIn($child, $relation['foreignField'], $versionParents, $extra));
                } else {
                    $add($child, $this->uidsIn($child, $relation['foreignField'], $uids, $extra));
                }
            }
            $ctrl = is_array($this->tca[$table]['ctrl'] ?? null) ? $this->tca[$table]['ctrl'] : [];
            $pointer = $ctrl['transOrigPointerField'] ?? null;
            if (is_string($pointer) && $pointer !== '' && $this->tableExists($table) && $this->hasColumn($table, $pointer)) {
                $add($table, $this->uidsIn($table, $pointer, $uids));
            }
            if ($this->tableExists($table) && $this->hasColumn($table, 't3ver_oid')) {
                $add($table, $this->uidsIn($table, 't3ver_oid', $uids));
            }
        }

        $mm = [];
        foreach (RelationMap::mmTables($this->tca) as $mmTable => $sides) {
            if (ProtectedTables::isProtected($mmTable) || !$this->tableExists($mmTable)
                || !$this->hasColumn($mmTable, 'uid_local') || !$this->hasColumn($mmTable, 'uid_foreign')
            ) {
                continue;
            }
            $conditions = [];
            $local = RelationMap::singleTable($sides['local']);
            if ($local !== null && isset($rows[$local])) {
                $conditions[] = $this->quote($mmTable, 'uid_local') . ' IN (' . implode(',', array_keys($rows[$local])) . ')';
            }
            if ($this->hasColumn($mmTable, 'tablenames')) {
                foreach ($rows as $table => $set) {
                    $conditions[] = '(' . $this->quote($mmTable, 'tablenames') . ' = ' . $this->literal($mmTable, $table)
                        . ' AND ' . $this->quote($mmTable, 'uid_foreign') . ' IN (' . implode(',', array_keys($set)) . '))';
                }
                $foreign = RelationMap::singleTable($sides['foreign']);
                if ($foreign !== null && isset($rows[$foreign])) {
                    $conditions[] = '(' . $this->quote($mmTable, 'tablenames') . ' = ' . $this->literal($mmTable, '')
                        . ' AND ' . $this->quote($mmTable, 'uid_foreign') . ' IN (' . implode(',', array_keys($rows[$foreign])) . '))';
                }
            } else {
                $foreign = RelationMap::singleTable($sides['foreign']);
                if ($foreign !== null && isset($rows[$foreign])) {
                    $conditions[] = $this->quote($mmTable, 'uid_foreign') . ' IN (' . implode(',', array_keys($rows[$foreign])) . ')';
                }
            }
            if ($conditions !== []) {
                $count = $this->count($mmTable, '(' . implode(' OR ', $conditions) . ')');
                if ($count > 0) {
                    $mm[$mmTable] = $count;
                }
            }
        }
        $result = [];
        foreach ($rows as $table => $set) {
            $uids = array_keys($set);
            sort($uids);
            $result[$table] = $uids;
        }
        ksort($result);
        ksort($mm);

        return ['rows' => $result, 'mm' => $mm];
    }

    /**
     * Rows among $rows that a row outside $rows refers to (references()),
     * with the referring table.field and how many rows refer.
     *
     * @param array<string, list<int>> $rows rows that would go
     * @return array<string, array<int, array<string, int>>> table => uid => "table.field" => referring rows
     */
    public function referencedRows(array $rows): array
    {
        $going = self::asSets($rows);
        $kept = [];
        $csv = [];
        foreach (RelationMap::references($this->tca) as $reference) {
            $targets = array_values(array_filter($reference['targets'], static fn(string $target): bool => isset($going[$target])));
            $table = $reference['table'];
            if ($targets === [] || !$this->tableExists($table)) {
                continue;
            }
            if ($reference['type'] === 'csv') {
                if ($this->hasColumn($table, $reference['field'])) {
                    $csv[$table][$reference['field']] = $reference['targets'];
                }
                continue;
            }
            $mmTable = $reference['mm'];
            if (!$this->tableExists($mmTable) || !$this->hasColumn($mmTable, $reference['own']) || !$this->hasColumn($mmTable, $reference['other'])) {
                continue;
            }
            $match = $reference['match'];
            if ($reference['own'] === 'uid_foreign' && !isset($match['tablenames']) && $this->hasColumn($mmTable, 'tablenames')) {
                $match['tablenames'] = $table;
            }
            foreach ($targets as $target) {
                $condition = $this->quote($mmTable, $reference['other']) . ' IN (' . implode(',', array_keys($going[$target])) . ')';
                foreach ($match as $field => $value) {
                    if ($this->hasColumn($mmTable, $field)) {
                        $condition .= ' AND ' . $this->quote($mmTable, $field) . ' = ' . $this->literal($mmTable, $value);
                    }
                }
                if ($reference['other'] === 'uid_foreign' && count($reference['targets']) > 1 && $this->hasColumn($mmTable, 'tablenames')) {
                    $condition .= ' AND ' . $this->quote($mmTable, 'tablenames') . ' = ' . $this->literal($mmTable, $target);
                }
                $pairs = $this->connection($mmTable)->executeQuery(
                    'SELECT ' . $this->quote($mmTable, $reference['own']) . ' AS o, ' . $this->quote($mmTable, $reference['other']) . ' AS t FROM '
                    . $this->quote($mmTable, $mmTable) . ' WHERE ' . $condition
                )->fetchAllAssociative();
                $owners = array_values(array_unique(array_map(static fn(array $pair): int => self::int($pair['o'] ?? 0), $pairs)));
                $existing = array_flip($this->uidsIn($table, 'uid', $owners));
                foreach ($pairs as $pair) {
                    $owner = self::int($pair['o'] ?? 0);
                    $uid = self::int($pair['t'] ?? 0);
                    if (isset($existing[$owner]) && !isset($going[$table][$owner])) {
                        $key = $table . '.' . $reference['field'];
                        $kept[$target][$uid][$key] = ($kept[$target][$uid][$key] ?? 0) + 1;
                    }
                }
            }
        }
        foreach ($csv as $table => $fields) {
            $columns = array_keys($fields);
            $filled = implode(' OR ', array_map(
                fn(string $field): string => '(' . $this->quote($table, $field) . ' IS NOT NULL AND CAST(' . $this->quote($table, $field) . ' AS CHAR) NOT IN (\'\', \'0\'))',
                $columns,
            ));
            $result = $this->connection($table)->executeQuery(
                'SELECT ' . $this->quote($table, 'uid') . ', ' . implode(', ', array_map(fn(string $field): string => $this->quote($table, $field), $columns))
                . ' FROM ' . $this->quote($table, $table) . ' WHERE ' . $filled
            );
            while ($row = $result->fetchAssociative()) {
                $referrer = self::int($row['uid'] ?? 0);
                if (isset($going[$table][$referrer])) {
                    continue;
                }
                foreach ($fields as $field => $targets) {
                    $value = $row[$field] ?? '';
                    foreach (explode(',', is_scalar($value) ? (string)$value : '') as $entry) {
                        [$target, $uid] = self::parseRelationEntry(trim($entry), $targets);
                        if ($target !== null && isset($going[$target][$uid])) {
                            $key = $table . '.' . $field;
                            $kept[$target][$uid][$key] = ($kept[$target][$uid][$key] ?? 0) + 1;
                        }
                    }
                }
            }
        }
        ksort($kept);

        return $kept;
    }

    /**
     * What a kept row needs to stay meaningful: its inline parents (up the
     * chain), its original (translations) and its live record (versions).
     *
     * @return list<array{0: string, 1: int}>
     */
    public function ancestors(string $table, int $uid): array
    {
        $found = [];
        $queue = [[$table, $uid]];
        $inline = RelationMap::inlineRelations($this->tca);
        while ($queue !== []) {
            [$current, $currentUid] = array_shift($queue);
            if (!$this->tableExists($current)) {
                continue;
            }
            $row = $this->connection($current)->executeQuery(
                'SELECT * FROM ' . $this->quote($current, $current) . ' WHERE ' . $this->quote($current, 'uid') . ' = ' . $currentUid
            )->fetchAssociative();
            if (!is_array($row)) {
                continue;
            }
            $parents = [];
            foreach ($inline as $relation) {
                if ($relation['child'] !== $current || self::int($row[$relation['foreignField']] ?? 0) <= 0) {
                    continue;
                }
                $named = $relation['tableField'] !== '' && is_string($row[$relation['tableField']] ?? null) ? $row[$relation['tableField']] : '';
                foreach ($named !== '' ? [$named] : $relation['parents'] as $parent) {
                    $parents[] = [$parent, self::int($row[$relation['foreignField']])];
                }
            }
            $ctrl = is_array($this->tca[$current]['ctrl'] ?? null) ? $this->tca[$current]['ctrl'] : [];
            $pointer = $ctrl['transOrigPointerField'] ?? null;
            if (is_string($pointer) && self::int($row[$pointer] ?? 0) > 0) {
                $parents[] = [$current, self::int($row[$pointer])];
            }
            if (self::int($row['t3ver_oid'] ?? 0) > 0) {
                $parents[] = [$current, self::int($row['t3ver_oid'])];
            }
            foreach ($parents as [$parent, $parentUid]) {
                $key = $parent . ':' . $parentUid;
                if (!isset($found[$key]) && isset($this->tca[$parent]) && $this->tableExists($parent)) {
                    $found[$key] = [$parent, $parentUid];
                    $queue[] = [$parent, $parentUid];
                }
            }
        }

        return array_values($found);
    }

    /**
     * Records among $records that must stay because a row that stays refers
     * to them (or to a row they are an ancestor of): the rule of
     * deletedRecords() for the plain passes of step b.
     *
     * @param array<string, list<int>> $records
     * @return array{records: array<string, list<int>>, kept: array<string, array{uids: list<int>, reasons: array<string, int>}>}
     */
    public function withoutReferenced(array $records): array
    {
        $referenced = $this->referencedRows($records);
        if ($referenced === []) {
            return ['records' => $records, 'kept' => []];
        }
        $going = self::asSets($records);
        $kept = [];
        foreach ($referenced as $table => $rows) {
            foreach ($rows as $uid => $referrers) {
                $kept[$table][$uid] = $referrers;
                foreach ($this->ancestors($table, $uid) as [$ancestorTable, $ancestorUid]) {
                    if (isset($going[$ancestorTable][$ancestorUid])) {
                        $kept[$ancestorTable][$ancestorUid] ??= ['ancestor of a kept ' . $table . ' row' => 1];
                    }
                }
            }
        }
        $summary = [];
        foreach ($kept as $table => $rows) {
            $records[$table] = array_values(array_diff($records[$table] ?? [], array_keys($rows)));
            if ($records[$table] === []) {
                unset($records[$table]);
            }
            $reasons = [];
            foreach ($rows as $referrers) {
                foreach ($referrers as $referrer => $count) {
                    $reasons[$referrer] = ($reasons[$referrer] ?? 0) + $count;
                }
            }
            $uids = array_keys($rows);
            sort($uids);
            $summary[$table] = ['uids' => $uids, 'reasons' => $reasons];
        }
        ksort($summary);

        return ['records' => $records, 'kept' => $summary];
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
     * Records whose page does not exist at all go (pid points nowhere).
     * Records on a page that exists but does not reach a root, and such pages
     * themselves, stay and are listed for a person to decide (review finding
     * 10): such a page can still serve as a storage folder by uid, and its
     * records are live. cleanup:orphanrecords would remove them.
     *
     * @return array{
     *     pages: list<int>,
     *     records: array<string, list<int>>,
     *     reported: array<string, array{rows: int, reason: string}>,
     *     disconnected: array<string, list<int>>
     * }
     */
    public function recordsOnMissingPages(): array
    {
        if (!$this->tableExists('pages')) {
            return ['pages' => [], 'records' => [], 'reported' => [], 'disconnected' => []];
        }
        $pidByUid = $this->pidByUid();
        $connected = $this->pageTree()->connected();
        $disconnected = [];
        foreach (array_keys($pidByUid) as $uid) {
            if (!isset($connected[$uid])) {
                $disconnected['pages'][] = $uid;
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
                $pid = self::int($row['pid'] ?? 0);
                if (isset($connected[$pid])) {
                    continue;
                }
                if (isset($pidByUid[$pid])) {
                    $disconnected[$table][] = self::int($row['uid'] ?? 0);
                } else {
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
        foreach ($disconnected as $table => $uids) {
            sort($uids);
            $disconnected[$table] = $uids;
            $reported[$table . ' (on a page that does not reach a root)'] = [
                'rows' => count($uids),
                'reason' => 'the page exists; a person decides (cleanup:orphanrecords would remove ' . ($table === 'pages' ? 'these pages' : 'these rows') . ')',
            ];
        }
        ksort($disconnected);
        ksort($reported);

        return ['pages' => [], 'records' => $records, 'reported' => $reported, 'disconnected' => $disconnected];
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
        // A recent lock whose backend user has no live session: nobody can
        // be editing, but for two hours the record still says "<name> is
        // editing" to everyone else (a session that ended without closing
        // the record, a deleted user, an editor that never released its lock).
        if ($this->tableExists('sys_lockedrecords') && $this->hasColumn('sys_lockedrecords', 'userid')
            && $this->tableExists('be_sessions') && $this->hasColumn('be_sessions', 'ses_userid') && $this->hasColumn('be_sessions', 'ses_tstamp')
        ) {
            $plans[] = $this->conditionPlan(
                'sys_lockedrecords',
                'Record locks of backend users without a live session',
                $this->quote('sys_lockedrecords', 'tstamp') . ' >= ' . ($now - 7200)
                . ' AND ' . $this->quote('sys_lockedrecords', 'userid') . ' > 0'
                . ' AND ' . $this->quote('sys_lockedrecords', 'userid') . ' NOT IN (SELECT ' . $this->quote('be_sessions', 'ses_userid')
                . ' FROM ' . $this->quote('be_sessions', 'be_sessions') . ' WHERE ' . $this->quote('be_sessions', 'ses_tstamp') . ' >= ' . ($now - $backendSessionTimeout) . ')'
            );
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

    /**
     * Uids of rows whose $column is one of $values (chunked).
     *
     * @param list<int> $values
     * @return list<int>
     */
    public function uidsIn(string $table, string $column, array $values, string $extra = ''): array
    {
        $uids = [];
        foreach (array_chunk(array_values(array_unique(array_filter($values, static fn(int $value): bool => $value > 0))), 5000) as $chunk) {
            $uids = array_merge($uids, $this->uids(
                $table,
                $this->quote($table, $column) . ' IN (' . implode(',', $chunk) . ')' . ($extra !== '' ? ' AND ' . $extra : '')
            ));
        }
        sort($uids);

        return array_values(array_unique($uids));
    }

    /**
     * @param list<int> $uids
     * @return array<int, int> uid => pid
     */
    public function pids(string $table, array $uids): array
    {
        $pids = [];
        if ($uids === [] || !$this->tableExists($table) || !$this->hasColumn($table, 'pid')) {
            return $pids;
        }
        foreach (array_chunk($uids, 5000) as $chunk) {
            $rows = $this->connection($table)->executeQuery(
                'SELECT ' . $this->quote($table, 'uid') . ' AS u, ' . $this->quote($table, 'pid') . ' AS p FROM ' . $this->quote($table, $table)
                . ' WHERE ' . $this->quote($table, 'uid') . ' IN (' . implode(',', $chunk) . ')'
            );
            while ($row = $rows->fetchAssociative()) {
                $pids[self::int($row['u'] ?? 0)] = self::int($row['p'] ?? 0);
            }
        }

        return $pids;
    }

    /**
     * @param array<string, list<int>> $rows
     * @return array<string, array<int, true>>
     */
    public static function asSets(array $rows): array
    {
        return array_map(static fn(array $uids): array => array_fill_keys($uids, true), $rows);
    }

    /**
     * One entry of a relation field: "12" (the only target table) or
     * "tx_table_12" (one of several).
     *
     * @param list<string> $targets
     * @return array{0: ?string, 1: int}
     */
    public static function parseRelationEntry(string $entry, array $targets): array
    {
        if ($entry === '') {
            return [null, 0];
        }
        if (ctype_digit($entry)) {
            return count($targets) === 1 ? [$targets[0], (int)$entry] : [null, 0];
        }
        foreach ($targets as $target) {
            $prefix = $target . '_';
            if (str_starts_with($entry, $prefix) && ctype_digit(substr($entry, strlen($prefix)))) {
                return [$target, (int)substr($entry, strlen($prefix))];
            }
        }

        return [null, 0];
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
