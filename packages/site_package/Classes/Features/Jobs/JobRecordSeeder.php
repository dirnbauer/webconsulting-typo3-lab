<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\RelationHandler;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Brings the records of SampleJobs into one folder through DataHandler and
 * writes only what differs. The registry remembers the uid of every record
 * under its key; only those records are ever deleted.
 *
 * @phpstan-import-type Row from SampleJobs
 */
final readonly class JobRecordSeeder
{
    private const string REGISTRY_NAMESPACE = 'sitepackage_jobs';
    private const string REGISTRY_KEY = 'records';

    /** What tells two records of a table apart when the registry is empty. */
    private const array NATURAL_KEYS = [
        'sys_category' => 'title',
        SampleJobs::POSTING => 'slug',
        SampleJobs::CONTACT => 'email',
        SampleJobs::LOCATION => 'name',
        SampleJobs::REQUIREMENT => 'name',
        SampleJobs::STATUS => 'name',
        SampleJobs::APPLICATION => 'email',
    ];

    public function __construct(
        private ConnectionPool $pool,
        private Registry $registry,
    ) {}

    /**
     * @param array<string, Row> $rows
     * @return array{created: int, updated: int, deleted: int, uids: array<string, int>}
     */
    public function seed(array $rows, int $folder, bool $dryRun): array
    {
        $uids = $this->existing($rows, $folder);
        $created = count($rows) - count($uids);

        // The default language first: the translations need its uids.
        [$data, $placeholders] = $this->defaultLanguage($rows, $uids, $folder);
        $updated = array_sum(array_map(count(...), $data)) - $created;
        if (!$dryRun) {
            foreach ($this->write($data) as $placeholder => $uid) {
                if (isset($placeholders[$placeholder])) {
                    $uids[$placeholders[$placeholder]] = $uid;
                }
            }
        }

        $translations = $this->translations($rows, $uids, $folder);
        foreach ($translations as $records) {
            foreach (array_keys($records) as $id) {
                is_int($id) ? $updated++ : $created++;
            }
        }
        $obsolete = $this->obsolete($rows, $folder);
        if ($dryRun) {
            foreach ($rows as $key => $row) {
                $created += isset($uids[$key]) ? 0 : count($row['translations']);
            }
        } else {
            $this->write($translations, $obsolete);
            $this->registry->set(self::REGISTRY_NAMESPACE, self::REGISTRY_KEY, $uids);
        }

        return ['created' => $created, 'updated' => $updated, 'deleted' => array_sum(array_map(count(...), $obsolete)), 'uids' => $uids];
    }

    /**
     * @param array<string, Row> $rows
     * @return array<string, int>
     */
    private function existing(array $rows, int $folder): array
    {
        $known = $this->known();
        $result = [];
        foreach ($rows as $key => $row) {
            $record = isset($known[$key]) ? $this->record($row['table'], ['uid' => $known[$key], 'pid' => $folder]) : null;
            $natural = self::NATURAL_KEYS[$row['table']];
            $record ??= $this->record($row['table'], ['pid' => $folder, 'sys_language_uid' => 0, $natural => $row['fields'][$natural]]);
            if ($record !== null) {
                $result[$key] = (int)$record['uid'];
            }
        }

        return $result;
    }

    /**
     * @param array<string, Row> $rows
     * @param array<string, int> $uids
     * @return array{array<string, array<int|string, array<string, int|string>>>, array<string, string>}
     */
    private function defaultLanguage(array $rows, array $uids, int $folder): array
    {
        $data = [];
        $placeholders = [];
        $previous = [];
        foreach ($rows as $key => $row) {
            $table = $row['table'];
            $id = $uids[$key] ?? self::placeholder($key);
            $fields = $row['fields'];
            foreach ($row['relations'] as $field => $targets) {
                $fields[$field] = implode(',', array_map(static fn(string $target): int|string => $uids[$target] ?? self::placeholder($target), $targets));
            }
            if (is_int($id)) {
                $changed = $this->changed($table, $id, $fields, array_keys($row['relations']));
                if ($changed !== []) {
                    $data[$table][$id] = $changed;
                }
            } else {
                // Behind the previous record, so the list keeps the order of the source.
                $data[$table][$id] = ['pid' => isset($previous[$table]) ? '-' . $previous[$table] : $folder, 'sys_language_uid' => 0] + $fields;
                $placeholders[$id] = $key;
            }
            $previous[$table] = $id;
        }

        return [$data, $placeholders];
    }

    /**
     * @param array<string, Row> $rows
     * @param array<string, int> $uids
     * @return array<string, array<int|string, array<string, int|string>>>
     */
    private function translations(array $rows, array $uids, int $folder): array
    {
        $data = [];
        $previous = [];
        foreach ($rows as $key => $row) {
            $parent = $uids[$key] ?? null;
            if ($parent === null) {
                continue;
            }
            foreach ($row['translations'] as $language => $texts) {
                $fields = $texts + $row['fields'];
                foreach ($row['relations'] as $field => $targets) {
                    $fields[$field] = implode(',', array_map(static fn(string $target): int => $uids[$target], $targets));
                }
                $current = $this->record($row['table'], ['l10n_parent' => $parent, 'sys_language_uid' => $language]);
                $after = $previous[$row['table']][$language] ?? null;
                $previous[$row['table']][$language] = $current === null ? self::placeholder($key . '.' . $language) : (int)$current['uid'];
                if ($current === null) {
                    // A translated list sorts by the translations, so they get the same order.
                    $data[$row['table']][self::placeholder($key . '.' . $language)] = ['pid' => $after === null ? $folder : '-' . $after, 'sys_language_uid' => $language, 'l10n_parent' => $parent] + $fields;
                    continue;
                }
                $changed = $this->changed($row['table'], (int)$current['uid'], $fields, array_keys($row['relations']));
                if ($changed !== []) {
                    $data[$row['table']][(int)$current['uid']] = $changed;
                }
            }
        }

        return $data;
    }

    /**
     * Records of an earlier source that the source no longer has.
     *
     * @param array<string, Row> $rows
     * @return array<string, array<int, array{delete: 1}>>
     */
    private function obsolete(array $rows, int $folder): array
    {
        $tables = [
            'category' => 'sys_category',
            'posting' => SampleJobs::POSTING,
            'contact' => SampleJobs::CONTACT,
            'location' => SampleJobs::LOCATION,
            'requirement' => SampleJobs::REQUIREMENT,
            'status' => SampleJobs::STATUS,
            'application' => SampleJobs::APPLICATION,
        ];
        $commands = [];
        foreach (array_diff_key($this->known(), $rows) as $key => $uid) {
            $table = $tables[strstr($key, '.', true)] ?? null;
            if ($table !== null && $this->record($table, ['uid' => $uid, 'pid' => $folder]) !== null) {
                $commands[$table][$uid] = ['delete' => 1];
            }
        }

        return $commands;
    }

    /**
     * @param array<string, int|string> $fields
     * @param list<string> $relations
     * @return array<string, int|string>
     */
    private function changed(string $table, int $uid, array $fields, array $relations): array
    {
        $record = $this->record($table, ['uid' => $uid]) ?? [];

        return array_filter($fields, function (int|string $value, string $field) use ($table, $uid, $record, $relations): bool {
            $current = in_array($field, $relations, true)
                ? $this->relation($table, $uid, $field, (string)($record[$field] ?? ''))
                : (string)($record[$field] ?? '');

            // The rich text transformation puts line breaks between the tags.
            return preg_replace('/>\s+</', '><', trim($current)) !== preg_replace('/>\s+</', '><', trim((string)$value));
        }, ARRAY_FILTER_USE_BOTH);
    }

    private function relation(string $table, int $uid, string $field, string $value): string
    {
        $config = $GLOBALS['TCA'][$table]['columns'][$field]['config'] ?? [];
        if (!isset($config['MM'])) {
            return $value === '0' ? '' : $value;
        }
        $relations = GeneralUtility::makeInstance(RelationHandler::class);
        $relations->start('', (string)$config['foreign_table'], (string)$config['MM'], $uid, $table, $config);

        return implode(',', $relations->getValueArray());
    }

    /**
     * @param array<string, int|string> $criteria
     * @return array<string, mixed>|null
     */
    private function record(string $table, array $criteria): ?array
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $query->select('*')->from($table)->orderBy('uid')->setMaxResults(1);
        foreach ($criteria as $field => $value) {
            $query->andWhere($query->expr()->eq($field, $query->createNamedParameter($value, is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR)));
        }

        return $query->executeQuery()->fetchAssociative() ?: null;
    }

    /**
     * @param array<string, array<int|string, array<string, int|string>>> $data
     * @param array<string, array<int, array<string, int>>> $commands
     * @return array<string, int>
     */
    private function write(array $data, array $commands = []): array
    {
        if ($data === [] && $commands === []) {
            return [];
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('DataHandler refused the sample jobs: ' . implode(' ', $handler->errorLog), 1797800102);
        }

        return array_map(intval(...), $handler->substNEWwithIDs);
    }

    /**
     * @return array<string, int>
     */
    private function known(): array
    {
        $known = $this->registry->get(self::REGISTRY_NAMESPACE, self::REGISTRY_KEY, []);

        return is_array($known) ? array_map(intval(...), $known) : [];
    }

    private static function placeholder(string $key): string
    {
        return 'NEW' . md5($key);
    }
}
