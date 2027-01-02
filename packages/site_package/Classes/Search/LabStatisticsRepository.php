<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Search;

use ApacheSolrForTypo3\Solr\Domain\Search\Statistics\StatisticsRepository;
use TYPO3\CMS\Core\Database\Connection;

/** Stores a search only when its address range has not counted the same term lately. */
final class LabStatisticsRepository extends StatisticsRepository
{
    /** @param array<string, mixed> $statisticsRecord */
    public function saveStatisticsRecord(array $statisticsRecord): void
    {
        $query = $this->getQueryBuilder();
        $since = (int)$statisticsRecord['tstamp'] - SearchStatisticsPolicy::REPEAT_SECONDS;
        // root_pid and keywords lead the index rootpid_keywords.
        $seen = $query->select('uid')->from($this->table)->where(
            $query->expr()->eq('root_pid', $query->createNamedParameter((int)$statisticsRecord['root_pid'], Connection::PARAM_INT)),
            $query->expr()->eq('keywords', $query->createNamedParameter((string)$statisticsRecord['keywords'])),
            $query->expr()->eq('language', $query->createNamedParameter((int)$statisticsRecord['language'], Connection::PARAM_INT)),
            $query->expr()->eq('ip', $query->createNamedParameter((string)$statisticsRecord['ip'])),
            $query->expr()->gt('tstamp', $query->createNamedParameter($since, Connection::PARAM_INT)),
        )->setMaxResults(1)->executeQuery()->fetchOne();
        if ($seen === false) {
            parent::saveStatisticsRecord($statisticsRecord);
        }
    }
}
