<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use ThieleUndKlose\Autotranslate\Hooks\DataHandler as AutoTranslate;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\RelationHandler;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** Writes differences only. Commerce uses DataHandler hooks for its index and caches. */
final class ShopRecords
{
    public int $writes = 0;

    public function __construct(private readonly ConnectionPool $pool) {}

    /**
     * @param array<string, int|string> $criteria
     * @return array<string, mixed>|null
     */
    public function find(string $table, array $criteria): ?array
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll();
        if (!isset($criteria['uid']) && !empty($GLOBALS['TCA'][$table]['ctrl']['versioningWS'])) {
            $query->andWhere($query->expr()->eq('t3ver_wsid', 0));
        }
        foreach ($criteria as $field => $value) {
            $query->andWhere($query->expr()->eq($field, $query->createNamedParameter($value)));
        }

        return $query->select('*')->from($table)->setMaxResults(1)->executeQuery()->fetchAssociative() ?: null;
    }

    /**
     * @param array<string, string|int> $identity
     * @param array<string, mixed> $fields
     */
    public function ensure(string $table, int $pid, array $identity, array $fields = [], int $after = 0): int
    {
        if (isset($GLOBALS['TCA'][$table]['ctrl']['languageField'])) {
            $identity['sys_language_uid'] ??= 0;
        }
        $row = $this->find($table, ['pid' => $pid, 'deleted' => 0] + $identity);
        if ($row === null) {
            return $this->write([$table => ['NEWnook' => ['pid' => $after > 0 ? -$after : $pid] + $identity + $fields]])['NEWnook'];
        }

        $uid = (int)$row['uid'];
        $changed = [];
        foreach ($fields as $field => $value) {
            $current = $row[$field] ?? '';
            $config = $GLOBALS['TCA'][$table]['columns'][$field]['config'] ?? [];
            if (isset($config['MM'])) {
                // Both the product categories and the attribute group store just a count.
                $relations = GeneralUtility::makeInstance(RelationHandler::class);
                $relations->start('', $config['foreign_table'], $config['MM'], $uid, $table, $config);
                $current = implode(',', $relations->getValueArray());
            }
            if ($field === 'pi_flexform') {
                $xml = GeneralUtility::xml2array((string)$current);
                $settings = $xml['data']['sDEF']['lDEF'] ?? [];
                $expected = $value['data']['sDEF']['lDEF'];
                if (array_intersect_key($settings, $expected) == $expected) {
                    continue;
                }
            } elseif ((string)$current === (string)$value) {
                continue;
            }
            $changed[$field] = $value;
        }
        if ($changed !== []) {
            $this->write([$table => [$uid => $changed]]);
        }

        return $uid;
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $map
     * @return array<string, int>
     */
    public function write(array $map): array
    {
        if ($map === []) {
            return [];
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        foreach ($map['pages'] ?? [] as $page) {
            if (isset($page['uid'])) {
                $handler->suggestedInsertUids['pages:' . $page['uid']] = true;
            }
        }
        $handler->start($map, []);
        // Keep this catalogue and its file references out of the translation queue.
        AutoTranslate::runWithSuspendedHook($handler->process_datamap(...));
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('DataHandler refused Nook records. ' . implode(' ', $handler->errorLog));
        }
        $this->writes += array_sum(array_map(count(...), $map));

        return array_map(intval(...), $handler->substNEWwithIDs);
    }
}
