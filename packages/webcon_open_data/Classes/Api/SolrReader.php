<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Api;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteHashService;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\WebconOpenData\Catalog;

/** @phpstan-import-type Dataset from Catalog */
final readonly class SolrReader
{
    public function __construct(private ConnectionManager $connections, private SiteHashService $hashes) {}

    /**
     * @param Dataset $dataset
     * @return array{total: int, records: list<array<string, mixed>>}
     */
    public function read(Site $site, SiteLanguage $language, array $dataset, int $offset, int $limit): array
    {
        $hash = $this->hashes->getSiteHash($site);
        $client = $this->connections->getConnectionByTypo3Site($site, $language->getLanguageId())->getReadService()->getClient();
        $query = $client->createSelect();
        $query->setQuery('*:*')->setStart($offset)->setRows($limit)->addSort('id', 'asc');
        $query->setFields(array_unique(['siteHash', 'type', 'access', ...array_values($dataset['fields'])]));
        $query->createFilterQuery('site')->setQuery('siteHash:' . $query->getHelper()->escapePhrase($hash));
        $query->createFilterQuery('record')->setQuery('type:' . $query->getHelper()->escapePhrase($dataset['type']));
        // Even a member with privileged frontend groups only sees unrestricted records.
        $query->createFilterQuery('visitor')->setQuery('{!typo3access}0');
        $query->createFilterQuery('public')->setQuery('access:"r:0"');
        $query->createFilterQuery('started')->setQuery('-starttime:{NOW TO *]');
        $query->createFilterQuery('visible')->setQuery('-endtime:[* TO NOW]');
        $result = $client->select($query);
        $records = [];
        foreach ($result->getDocuments() as $document) {
            $record = self::project($dataset, $hash, $document->getFields());
            if ($record !== null) {
                $records[] = $record;
            }
        }
        return ['total' => (int)$result->getNumFound(), 'records' => $records];
    }

    /**
     * @param Dataset $dataset
     * @param array<string, mixed> $document
     * @return array<string, mixed>|null
     */
    public static function project(array $dataset, string $hash, array $document): ?array
    {
        if (($document['siteHash'] ?? null) !== $hash || ($document['type'] ?? null) !== $dataset['type']
            || ($document['access'] ?? null) !== ['r:0']) {
            return null;
        }
        $record = [];
        foreach ($dataset['fields'] as $name => $source) {
            $record[$name] = $document[$source] ?? null;
        }
        return $record;
    }
}
