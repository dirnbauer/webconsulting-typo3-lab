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
     * With no limit, walk the index once in bounded batches. For the paginated
     * API, return the total even when the requested page is empty.
     * @param Dataset $dataset
     * @return \Generator<int, array<string, mixed>, mixed, int>
     */
    public function records(Site $site, SiteLanguage $language, array $dataset, int $offset = 0, ?int $limit = null): \Generator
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
                    foreach (self::eligibleElements($dataset, $hash, $document->getFields(), $now) as $row) {
                        if ($total >= $offset && ($limit === null || $total < $offset + $limit)) {
                            yield self::columns($dataset, $row);
                        }
                        ++$total;
                    }
                }
                $start += 100;
            } while ($start < $result->getNumFound());
            return $total;
        }
        $rows = $limit ?? ExportEndpoint::PAGE_SIZE;
        $count = 0;
        do {
            $result = $client->select($query->setStart($offset)->setRows($rows));
            foreach ($result->getDocuments() as $document) {
                $record = self::project($dataset, $hash, $document->getFields());
                if ($record !== null) {
                    ++$count;
                    yield $record;
                }
            }
            $offset += $rows;
        } while ($limit === null && $offset < $result->getNumFound());
        return $limit === null ? $count : (int)$result->getNumFound();
    }

    /**
     * @param Dataset $dataset
     * @param array<string, mixed> $document
     * @return list<array<string, mixed>>
     */
    public static function elements(array $dataset, string $hash, array $document, int $now): array
    {
        $records = [];
        foreach (self::eligibleElements($dataset, $hash, $document, $now) as $row) {
            $records[] = self::columns($dataset, $row);
        }
        return $records;
    }

    /**
     * @param Dataset $dataset
     * @param array<string, mixed> $document
     * @return \Generator<int, array<string, mixed>>
     */
    private static function eligibleElements(array $dataset, string $hash, array $document, int $now): \Generator
    {
        if ($dataset['type'] !== 'pages' || !isset($dataset['items']) || !self::publicPage($document, $hash)
            || (isset($dataset['pageType']) && $dataset['pageType'] !== (int)$document['openDataPageType_intS'])) {
            return;
        }
        foreach ($document[$dataset['items']] ?? [] as $json) {
            $row = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
            if (!empty($row['endtime']) && (int)$row['endtime'] <= $now) {
                continue;
            }
            yield $row;
        }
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
