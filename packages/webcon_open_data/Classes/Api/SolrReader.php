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
        $type = $dataset['type'];
        $pages = $type === 'pages';
        $fields = isset($dataset['items']) ? [$dataset['items']] : array_values($dataset['fields']);
        $query = $client->createSelect();
        $query->setQuery('*:*')->addSort('id', 'asc');
        $query->createFilterQuery('site')->setQuery('siteHash:' . $query->getHelper()->escapePhrase($hash));
        $query->createFilterQuery('record')->setQuery('type:' . $query->getHelper()->escapePhrase($type));
        // Even a member with privileged frontend groups only sees unrestricted records.
        $query->createFilterQuery('visitor')->setQuery('{!typo3access}0');
        $query->createFilterQuery('public')->setQuery($pages ? 'access:"c:0"' : 'access:"r:0"');
        $query->createFilterQuery('started')->setQuery('-starttime:{NOW TO *]');
        $query->createFilterQuery('visible')->setQuery('-endtime:[* TO NOW]');
        if ($pages) {
            // An ordinary page in the search index does not opt in to publication.
            $fields[] = 'openDataPageType_intS';
            $query->createFilterQuery('published')->setQuery('openDataPageType_intS:' . ($dataset['pageType'] ?? '[1 TO *]'));
        }
        $query->setFields(array_values(array_unique(['siteHash', 'type', 'access', ...$fields])));
        $records = [];
        if (isset($dataset['items'])) {
            $query->createFilterQuery('collection')->setQuery($dataset['items'] . ':[* TO *]');
            // Element order is page id then editorial order. Scan bounded batches
            // of parent documents to count and paginate elements across pages.
            $total = 0;
            $start = 0;
            $now = time();
            do {
                $result = $client->select($query->setStart($start)->setRows(100));
                foreach ($result->getDocuments() as $document) {
                    foreach (self::elements($dataset, $hash, $document->getFields(), $now) as $record) {
                        if ($total >= $offset && count($records) < $limit) {
                            $records[] = $record;
                        }
                        ++$total;
                    }
                }
                $start += 100;
            } while ($start < $result->getNumFound());
            return compact('total', 'records');
        }
        $result = $client->select($query->setStart($offset)->setRows($limit));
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
     * @return list<array<string, mixed>>
     */
    public static function elements(array $dataset, string $hash, array $document, int $now): array
    {
        if ($dataset['type'] !== 'pages' || !isset($dataset['items']) || !self::publicPage($document, $hash)
            || (isset($dataset['pageType']) && $dataset['pageType'] !== (int)$document['openDataPageType_intS'])) {
            return [];
        }
        $records = [];
        foreach ($document[$dataset['items']] ?? [] as $json) {
            $row = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
            if (!empty($row['endtime']) && (int)$row['endtime'] <= $now) {
                continue;
            }
            $records[] = self::columns($dataset, $row);
        }
        return $records;
    }

    /** @param array<string, mixed> $document */
    private static function publicPage(array $document, string $hash): bool
    {
        return ($document['siteHash'] ?? null) === $hash && ($document['type'] ?? null) === 'pages'
            && ($document['access'] ?? null) === ['c:0'] && (int)($document['openDataPageType_intS'] ?? 0) > 0;
    }

    /**
     * @param Dataset $dataset
     * @param array<string, mixed> $document
     * @return array<string, mixed>|null
     */
    public static function project(array $dataset, string $hash, array $document): ?array
    {
        if ($dataset['type'] === 'pages') {
            if (isset($dataset['items']) || !self::publicPage($document, $hash)
                || (isset($dataset['pageType']) && $dataset['pageType'] !== (int)$document['openDataPageType_intS'])) {
                return null;
            }
        } elseif (($document['siteHash'] ?? null) !== $hash
            || ($document['type'] ?? null) !== $dataset['type'] || ($document['access'] ?? null) !== ['r:0']) {
            return null;
        }
        return self::columns($dataset, $document);
    }

    /**
     * @param Dataset $dataset
     * @param array<string, mixed> $document
     * @return array<string, mixed>
     */
    private static function columns(array $dataset, array $document): array
    {
        $record = [];
        foreach ($dataset['fields'] as $name => $source) {
            $record[$name] = $document[$source] ?? null;
        }
        return $record;
    }
}
