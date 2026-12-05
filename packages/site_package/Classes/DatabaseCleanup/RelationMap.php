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
        $value = $type === 'group' ? ($config['allowed'] ?? '') : ($config['foreign_table'] ?? '');
        if (!is_string($value) || $value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn(string $table): bool => $table !== ''));
    }
}
