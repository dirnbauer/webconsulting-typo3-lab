<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

/**
 * Reads the relations the cleanup checks for orphans out of a TCA array.
 *
 * Inline children (type inline and type file without MM) point at their parent
 * with foreign_field, and name the parent table in foreign_table_field when
 * several tables share the child table. A child table used by several parents
 * without a table field (Content Blocks collections of one element use
 * foreign_table_parent_uid alone) belongs to whichever of them has the uid, so
 * those parents are grouped: a child is an orphan only when none of them has
 * its parent.
 *
 * MM tables connect uid_local and uid_foreign. Which table each side means
 * comes from the column that owns the MM table: the owning table is the local
 * side, foreign_table (or allowed) the foreign side; with MM_opposite_field the
 * column is the opposite end and the sides swap. A side the cleanup cannot pin
 * to one table, and that has no tablenames value to say it, is never judged.
 */
final class RelationMap
{
    /**
     * Inline relations, grouped by child table, pointer field and table field.
     *
     * @param array<mixed> $tca
     * @return list<array{child: string, foreignField: string, tableField: string, parents: list<string>}>
     */
    public static function inlineRelations(array $tca): array
    {
        $groups = [];
        foreach ($tca as $table => $definition) {
            if (!is_string($table) || !is_array($definition) || !is_array($definition['columns'] ?? null)) {
                continue;
            }
            foreach ($definition['columns'] as $column) {
                $config = is_array($column) && is_array($column['config'] ?? null) ? $column['config'] : [];
                $type = $config['type'] ?? '';
                if (($type !== 'inline' && $type !== 'file') || isset($config['MM'])) {
                    continue;
                }
                $child = $config['foreign_table'] ?? ($type === 'file' ? 'sys_file_reference' : '');
                $foreignField = $config['foreign_field'] ?? ($type === 'file' ? 'uid_foreign' : '');
                $tableField = $config['foreign_table_field'] ?? ($type === 'file' ? 'tablenames' : '');
                if (!is_string($child) || $child === '' || !is_string($foreignField) || $foreignField === '' || !is_string($tableField)) {
                    continue;
                }
                $key = $child . '|' . $foreignField . '|' . $tableField;
                $groups[$key] ??= ['child' => $child, 'foreignField' => $foreignField, 'tableField' => $tableField, 'parents' => []];
                if (!in_array($table, $groups[$key]['parents'], true)) {
                    $groups[$key]['parents'][] = $table;
                }
            }
        }
        foreach ($groups as &$group) {
            sort($group['parents']);
        }
        unset($group);
        ksort($groups);

        return array_values($groups);
    }

    /**
     * Sides of every MM table: which table uid_local and uid_foreign point to.
     * '*' among the foreign tables means "any table, named in tablenames".
     *
     * @param array<mixed> $tca
     * @return array<string, array{local: list<string>, foreign: list<string>}>
     */
    public static function mmTables(array $tca): array
    {
        $sides = [];
        foreach ($tca as $table => $definition) {
            if (!is_string($table) || !is_array($definition) || !is_array($definition['columns'] ?? null)) {
                continue;
            }
            foreach ($definition['columns'] as $column) {
                $config = is_array($column) && is_array($column['config'] ?? null) ? $column['config'] : [];
                $mm = $config['MM'] ?? null;
                if (!is_string($mm) || $mm === '') {
                    continue;
                }
                $others = self::targetTables($config);
                $sides[$mm] ??= ['local' => [], 'foreign' => []];
                if (is_string($config['MM_opposite_field'] ?? null) && $config['MM_opposite_field'] !== '') {
                    // This column is the opposite end: the target table owns uid_local.
                    $sides[$mm]['local'] = array_merge($sides[$mm]['local'], $others);
                    $sides[$mm]['foreign'][] = $table;
                } else {
                    $sides[$mm]['local'][] = $table;
                    $sides[$mm]['foreign'] = array_merge($sides[$mm]['foreign'], $others);
                }
            }
        }
        foreach ($sides as &$side) {
            $side['local'] = array_values(array_unique($side['local']));
            $side['foreign'] = array_values(array_unique($side['foreign']));
            sort($side['local']);
            sort($side['foreign']);
        }
        unset($side);
        ksort($sides);

        return $sides;
    }

    /**
     * Relations by which a row of one table refers to rows of other tables
     * (or its own): what a row that stays needs to keep (step a, finding 1 of
     * the 2026-12-05 review). A select, category or group field without MM
     * stores the uids in the row ("csv"; a group field with several allowed
     * tables stores table_uid); one with MM keeps them in the MM table ("mm",
     * this row on side "own", the target on side "other"); an inline field
     * without foreign_field stores the child uids in the row.
     *
     * Not references in this sense:
     * - inline and file fields with foreign_field: there the child points to
     *   its parent; a child goes with its parent, and a kept child keeps its
     *   parent (inlineRelations(), the "ancestors");
     * - the structural fields TYPO3 itself manages (language, translation
     *   pointer and source, original uid, versioning): a translation follows
     *   its original, not the other way round;
     * - fields that may point to any table (allowed = '*', such as a
     *   category's item list): they list every record that uses the category,
     *   so every deleted element with a category would stay forever;
     * - the mirror side of an MM relation (MM_opposite_field, such as a blog
     *   author's posts or a record's categories): it shows the owning side's
     *   rows backwards; followed, a live author would keep every deleted post
     *   forever. The owning side (pages.authors) is followed;
     * - a mirror that does not say so (isUndeclaredMirror()): an MM field whose
     *   MM_match_fields name, as "fieldname", a field of one of its target
     *   tables that uses the same MM table. The rows are written by that
     *   field; this one only reads them back. The blog's sys_category.posts
     *   (fieldname "categories" of pages) is one: followed, a live category
     *   kept every deleted blog post that had it (rehearsal on production's
     *   data, 2026-12-05: 20 pages).
     *
     * @param array<mixed> $tca
     * @return list<array{table: string, field: string, type: string, targets: list<string>, mm: string, own: string, other: string, match: array<string, string>}>
     */
    public static function references(array $tca): array
    {
        $references = [];
        $mmColumns = self::mmColumns($tca);
        foreach ($tca as $table => $definition) {
            if (!is_string($table) || !is_array($definition) || !is_array($definition['columns'] ?? null)) {
                continue;
            }
            $ctrl = is_array($definition['ctrl'] ?? null) ? $definition['ctrl'] : [];
            $structural = [];
            foreach (['languageField', 'transOrigPointerField', 'translationSource', 'origUid', 'transOrigDiffSourceField'] as $key) {
                if (is_string($ctrl[$key] ?? null) && $ctrl[$key] !== '') {
                    $structural[$ctrl[$key]] = true;
                }
            }
            foreach ($definition['columns'] as $field => $column) {
                $field = (string)$field;
                $config = is_array($column) && is_array($column['config'] ?? null) ? $column['config'] : [];
                $type = $config['type'] ?? '';
                if (isset($structural[$field]) || str_starts_with($field, 't3ver_')
                    || !in_array($type, ['select', 'category', 'group', 'inline', 'file'], true)
                ) {
                    continue;
                }
                $mm = is_string($config['MM'] ?? null) ? $config['MM'] : '';
                if (($type === 'inline' || $type === 'file') && $mm === '' && (($config['foreign_field'] ?? '') !== '' || $type === 'file')) {
                    continue;
                }
                $targets = $type === 'file' ? ['sys_file_reference'] : self::targetTables($config);
                if ($targets === [] || in_array('*', $targets, true)) {
                    continue;
                }
                $match = [];
                foreach (is_array($config['MM_match_fields'] ?? null) ? $config['MM_match_fields'] : [] as $matchField => $matchValue) {
                    if (is_string($matchField) && is_scalar($matchValue)) {
                        $match[$matchField] = (string)$matchValue;
                    }
                }
                $opposite = is_string($config['MM_opposite_field'] ?? null) && $config['MM_opposite_field'] !== '';
                if ($mm !== '' && ($opposite || self::isUndeclaredMirror($table, $field, $mm, $targets, $match, $mmColumns))) {
                    continue;
                }
                $references[] = [
                    'table' => $table,
                    'field' => $field,
                    'type' => $mm === '' ? 'csv' : 'mm',
                    'targets' => $targets,
                    'mm' => $mm,
                    'own' => $mm === '' ? '' : ($opposite ? 'uid_foreign' : 'uid_local'),
                    'other' => $mm === '' ? '' : ($opposite ? 'uid_local' : 'uid_foreign'),
                    'match' => $match,
                ];
            }
        }

        return $references;
    }

    /**
     * Whether an MM field without MM_opposite_field only reads rows another
     * field writes: its MM_match_fields name a "fieldname" that is a field of
     * one of its target tables, other than itself, using the same MM table.
     * Decided from TCA alone, for any extension.
     *
     * @param list<string> $targets
     * @param array<string, string> $match
     * @param array<string, array<string, array<string, true>>> $mmColumns MM table => table => field => true
     */
    public static function isUndeclaredMirror(string $table, string $field, string $mm, array $targets, array $match, array $mmColumns): bool
    {
        $writer = $match['fieldname'] ?? '';
        if ($writer === '') {
            return false;
        }
        foreach ($targets as $target) {
            if (isset($mmColumns[$mm][$target][$writer]) && !($target === $table && $writer === $field)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Every field that uses an MM table, by MM table and table.
     *
     * @param array<mixed> $tca
     * @return array<string, array<string, array<string, true>>>
     */
    public static function mmColumns(array $tca): array
    {
        $columns = [];
        foreach ($tca as $table => $definition) {
            if (!is_string($table) || !is_array($definition) || !is_array($definition['columns'] ?? null)) {
                continue;
            }
            foreach ($definition['columns'] as $field => $column) {
                $config = is_array($column) && is_array($column['config'] ?? null) ? $column['config'] : [];
                $mm = $config['MM'] ?? null;
                if (($config['type'] ?? '') === 'category' && !is_string($mm)) {
                    // type category brings its MM table along (TCA preparation fills it in later).
                    $mm = 'sys_category_record_mm';
                }
                if (is_string($mm) && $mm !== '') {
                    $columns[$mm][$table][(string)$field] = true;
                }
            }
        }

        return $columns;
    }

    /**
     * The one table a side points to, or null when it is ambiguous.
     *
     * @param list<string> $tables
     */
    public static function singleTable(array $tables): ?string
    {
        return count($tables) === 1 && $tables[0] !== '*' ? $tables[0] : null;
    }

    /**
     * @param array<mixed> $config
     * @return list<string>
     */
    private static function targetTables(array $config): array
    {
        $type = $config['type'] ?? '';
        $value = $type === 'group' ? ($config['allowed'] ?? '') : ($config['foreign_table'] ?? ($type === 'category' ? 'sys_category' : ''));
        if (!is_string($value) || $value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn(string $table): bool => $table !== ''));
    }
}
