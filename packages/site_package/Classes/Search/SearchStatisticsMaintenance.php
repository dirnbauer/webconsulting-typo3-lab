<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Search;

use ApacheSolrForTypo3\Solr\System\Configuration\ConfigurationManager;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Keeps tx_solr_statistics small: the starter entries and the recorded
 * searches of the last 30 days that SearchStatisticsPolicy would count.
 */
final readonly class SearchStatisticsMaintenance
{
    public function __construct(
        private ConnectionPool $pool,
        private SampleSearches $samples,
        private SiteFinder $sites,
        private CacheManager $caches,
    ) {}

    /**
     * @param bool $all every recorded search, for a fresh start
     * @return list<int> recorded searches that have to go
     */
    public function surplus(int $now, bool $all = false): array
    {
        $rows = $this->recorded();
        return $all ? array_column($rows, 'uid') : SearchStatisticsPolicy::surplus($rows, $this->silentPages($rows), $now);
    }

    /** @param list<int> $surplus */
    public function apply(array $surplus, int $now): void
    {
        $table = SearchStatisticsPolicy::TABLE;
        $db = $this->pool->getConnectionForTable($table);
        foreach (array_chunk($surplus, 2000) as $chunk) {
            $query = $db->createQueryBuilder();
            $query->delete($table)->where($query->expr()->in('uid', $query->createNamedParameter($chunk, Connection::PARAM_INT_ARRAY)))->executeStatement();
        }
        if ($this->samples->sync($now) || $surplus !== []) {
            $this->caches->getCache('tx_solr')->flush();
            $tags = array_map(static fn(array $row): string => 'pageId_' . $row['pid'], $this->samples->rows());
            if ($tags !== []) {
                $this->caches->flushCachesInGroupByTags('pages', array_values(array_unique($tags)));
            }
        }
    }

    /** @return list<array{uid: int, root: int, language: int, page: int, time: int, address: string, keywords: string}> */
    private function recorded(): array
    {
        $query = $this->pool->getQueryBuilderForTable(SearchStatisticsPolicy::TABLE);
        $query->getRestrictions()->removeAll();
        $result = $query->select('uid', 'root_pid', 'language', 'pid', 'tstamp', 'ip', 'keywords')
            ->from(SearchStatisticsPolicy::TABLE)
            ->where($query->expr()->or(
                $query->expr()->isNull('parameters'),
                $query->expr()->neq('parameters', $query->createNamedParameter(SearchStatisticsPolicy::SAMPLE)),
            ))
            ->orderBy('tstamp')->addOrderBy('uid')->executeQuery();
        $rows = [];
        while (($row = $result->fetchAssociative()) !== false) {
            $rows[] = [
                'uid' => (int)$row['uid'],
                'root' => (int)$row['root_pid'],
                'language' => (int)$row['language'],
                'page' => (int)$row['pid'],
                'time' => (int)$row['tstamp'],
                'address' => (string)$row['ip'],
                'keywords' => (string)$row['keywords'],
            ];
        }
        return $rows;
    }

    /**
     * @param list<array{page: int}> $rows
     * @return array<int, true>
     */
    private function silentPages(array $rows): array
    {
        $manager = GeneralUtility::makeInstance(ConfigurationManager::class);
        $pages = $this->pool->getConnectionForTable('pages');
        $silent = [];
        foreach (array_unique(array_column($rows, 'page')) as $page) {
            $exists = $pages->count('*', 'pages', ['uid' => $page, 'deleted' => 0]) > 0;
            try {
                if ($exists) {
                    $this->sites->getSiteByPageId($page);
                }
            } catch (SiteNotFoundException) {
                $exists = false;
            }
            if (!$exists) {
                $silent[$page] = true;
                continue;
            }
            $configuration = $manager->getTypoScriptConfiguration($page);
            if (!$configuration->getStatistics() || !$configuration->getSearchFrequentSearches()) {
                $silent[$page] = true;
            }
        }
        return $silent;
    }
}
