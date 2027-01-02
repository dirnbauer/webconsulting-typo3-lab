<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Search;

use ApacheSolrForTypo3\Solr\Domain\Search\ResultSet\SearchResultSet;
use ApacheSolrForTypo3\Solr\Domain\Search\Statistics\StatisticsWriterProcessor;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Replaces EXT:solr's statistics writer (Configuration/Services.yaml).
 *
 * The skill and address searches come from other packages and switch off
 * only the list of frequent searches. No page without that list is recorded.
 */
final class LabStatisticsWriter extends StatisticsWriterProcessor
{
    public function __construct()
    {
        parent::__construct(new LabStatisticsRepository());
    }

    public function process(SearchResultSet $resultSet): SearchResultSet
    {
        if (!SearchStatisticsPolicy::records()) {
            return $resultSet;
        }
        $configuration = $resultSet->getUsedSearchRequest()?->getContextTypoScriptConfiguration();
        $request = $this->getServerRequest();
        if ($configuration?->getSearchFrequentSearches() !== true
            || !$request instanceof ServerRequestInterface
            || SearchStatisticsPolicy::isUntracked($request, $this->getUserIp())) {
            return $resultSet;
        }
        return parent::process($resultSet);
    }
}
