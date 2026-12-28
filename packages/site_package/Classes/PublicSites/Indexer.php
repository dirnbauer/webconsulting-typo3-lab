<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\PublicSites;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Site\Site;
use ApacheSolrForTypo3\Solr\System\Solr\Document\Document;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** Bulk indexing the catalogue avoids 32,000 requests through the page crawler. */
final readonly class Indexer
{
    public function __construct(private ConnectionPool $pool, private CacheManager $caches) {}

    /** @return array<string,int> */
    public function refresh(Site $site, bool $skipMissingPage = false): array
    {
        $page = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'slug' => Directory::SLUG, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
        ])->fetchOne();
        if (!$page && $skipMissingPage) {
            return [];
        }
        if (!$page || $site->getSiteIdentifier() !== 'desiderio') {
            throw new \RuntimeException('Seed the Desiderio practice pages first.');
        }

        $db = $this->pool->getConnectionForTable(Directory::TABLE);
        $db->transactional(static function (Connection $connection) use ($page): void {
            $connection->executeStatement('DELETE FROM ' . Directory::TABLE);
            $rows = [];
            $columns = ['uid', 'pid', 'slug', 'title', 'domain', 'site_url', 'associations', 'verified', 'profile'];
            foreach (Snapshot::profiles() as $uid => $item) {
                $rows[] = [$uid, $page, $item['slug'], $item['title'], $item['domain'], $item['url'],
                    count($item['evidence']), (int)($item['operator'] !== ''),
                    json_encode($item, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
                if (count($rows) === 200) {
                    $connection->bulkInsert(Directory::TABLE, $rows, $columns);
                    $rows = [];
                }
            }
            if ($rows !== []) {
                $connection->bulkInsert(Directory::TABLE, $rows, $columns);
            }
        });

        try {
            return $this->publish($site, $db, (int)$page);
        } finally {
            // The profile rows have committed even if a later Solr batch fails.
            // Every language and routed profile shares the directory page tag.
            $this->caches->flushCachesInGroupByTags('pages', ['pageId_' . (int)$page]);
        }
    }

    /** @return array<string,int> */
    private function publish(Site $site, Connection $db, int $page): array
    {
        $connections = GeneralUtility::makeInstance(ConnectionManager::class)->getConnectionsBySite($site);
        $filter = 'siteHash:' . $site->getSiteHash() . ' AND type:' . Directory::TABLE;
        $version = bin2hex(random_bytes(8));
        $count = (int)$db->count('*', Directory::TABLE, []);
        $indexed = [];
        foreach (Directory::LANGUAGES as $language => $id) {
            $connection = $connections[$id];
            $write = $connection->getWriteService();
            $docs = [];
            foreach ($db->select(['uid', 'profile'], Directory::TABLE, [])->iterateAssociative() as $row) {
                $profile = Snapshot::localize(json_decode($row['profile'], true, 32, JSON_THROW_ON_ERROR), $language);
                $docs[] = self::document($site, $profile, (int)$row['uid'], $page, $version);
                if (count($docs) === 200) {
                    $write->addDocuments($docs);
                    $docs = [];
                }
            }
            if ($docs !== []) {
                $write->addDocuments($docs);
            }
            // Stable Solr ids overwrite old versions. Remove retired URLs only
            // after every batch of this site, type and language was accepted.
            $write->commit();
            $client = $connection->getReadService()->getClient();
            $check = $client->createSelect();
            $check->setRows(0)->setQuery($filter . ' AND directoryVersion_stringS:' . $version);
            $indexed[$language] = (int)$client->select($check)->getNumFound();
            if ($indexed[$language] !== $count) {
                throw new \RuntimeException(sprintf('%s has %d of %d profiles.', $language, $indexed[$language], $count));
            }
            $write->deleteByQuery($filter . ' AND -directoryVersion_stringS:' . $version);
            $write->commit();
        }
        return $indexed;
    }

    /** @param array<string, mixed> $item */
    private static function document(Site $site, array $item, int $uid, int $page, string $version): Document
    {
        $id = $site->getSiteHash() . '/' . Directory::TABLE . '/' . $uid;
        $summary = $item['summary'] . ' ' . $item['purpose'] . ' ' . $item['feature'];
        $snippet = $item['topics'] !== [] || count($item['evidence']) > 1 ? $item['feature'] : $item['purpose'];
        $content = $summary . ' ' . $item['operator'] . ' ' . implode(' · ', array_unique(array_column($item['evidence'], 'name')));
        return new Document([
            'id' => $id, 'variantId' => $id, 'type' => Directory::TABLE, 'uid' => $uid, 'pid' => $page,
            'appKey' => 'EXT:solr', 'site' => $site->getSiteIdentifier(), 'domain' => $site->getDomain(),
            'siteHash' => $site->getSiteHash(), 'typo3Context' => (string)Environment::getContext(),
            'access' => ['r:0'], 'url' => $item['detailUrl'], 'title' => $item['title'],
            'description' => $snippet, 'content' => $content,
            'domain_stringS' => $item['domain'], 'category_stringS' => $item['category'],
            'categories_stringM' => $item['categories'], 'region_stringS' => $item['region'], 'regions_stringM' => $item['regions'],
            'heading_stringM' => Directory::terms($item['title'] . ' ' . $item['domain']),
            'lookup_stringM' => Directory::terms($content . ' ' . $item['url']),
            'alphabet_stringS' => mb_strtolower($item['title']), 'directoryVersion_stringS' => $version,
        ]);
    }
}
