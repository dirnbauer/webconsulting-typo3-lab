<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use ApacheSolrForTypo3\Solr\System\Solr\Document\Document;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\PublicSites\Directory;

final readonly class Search
{
    private const SIZE = 10;

    public function __construct(private Catalog $catalog, private SiteFinder $sites) {}

    /**
     * @return array{\ApacheSolrForTypo3\Solr\System\Solr\SolrConnection, string}
     */
    private function connection(): array
    {
        $core = $this->sites->getSiteByIdentifier('desiderio');
        $site = GeneralUtility::makeInstance(SiteRepository::class)->getSiteByRootPageId($core->getRootPageId());
        if (!$site) {
            throw new \RuntimeException('Missing Desiderio Solr configuration.');
        }
        $connection = GeneralUtility::makeInstance(ConnectionManager::class)->getConnectionByTypo3Site($core, 1);
        // Keep externally sourced research out of the general website search.
        return [$connection, $site->getSiteHash() . '-research'];
    }

    /** @param array<string, mixed> $row */
    private static function complete(array $row): bool
    {
        return isset(Catalog::TYPES[$row['kind']]) && $row['publication_date']
            && trim((string)$row['title']) !== '' && trim((string)$row['summary']) !== '';
    }

    public function index(): int
    {
        if (!$this->catalog->pid()) {
            return 0;
        }
        [$connection, $hash] = $this->connection();
        $write = $connection->getWriteService();
        $topics = $this->catalog->records(Catalog::TOPIC);
        $institutions = $this->catalog->records(Catalog::INSTITUTION);
        $version = bin2hex(random_bytes(12));
        $docs = [];
        foreach ($this->catalog->records(Catalog::ENTRY) as $uid => $row) {
            $topic = $topics[$row['topic']] ?? null;
            if (!$topic || !self::complete($row)) {
                continue;
            }
            $row['organization'] = $institutions[$row['institution']]['title'] ?? '';
            if (!self::domain($row['origin'])) {
                $row['origin'] = '';
            }
            $id = $hash . '/' . $uid;
            $docs[] = new Document([
                'id' => $id, 'variantId' => $id, 'appKey' => 'EXT:solr', 'uid' => $uid, 'pid' => $row['pid'], 'type' => Catalog::ENTRY,
                'siteHash' => $hash, 'site' => 'desiderio', 'access' => ['r:0'], 'title' => $row['title'],
                'heading_stringM' => Directory::terms($row['title']),
                'lookup_stringM' => Directory::terms(implode(' ', [$row['summary'], $row['details'], $topic['title'], $topic['keywords'], $row['organization'], $row['origin']])),
                'kind_stringS' => $row['kind'], 'topic_stringS' => (string)$row['topic'],
                'published_stringS' => $row['publication_date'], 'pick_stringS' => $row['priority'] ? sprintf('%03d', $row['priority']) : 'zzz',
                'revision_stringS' => $version,
            ]);
        }
        foreach (array_chunk($docs, 100) as $batch) {
            $write->addDocuments($batch);
        }
        $write->commit();
        $scope = 'type:' . Catalog::ENTRY . ' AND siteHash:"' . $hash . '"';
        $client = $connection->getReadService()->getClient();
        $check = $client->createSelect();
        $check->setRows(0)->setQuery($scope . ' AND revision_stringS:' . $version);
        if ((int)$client->select($check)->getNumFound() !== count($docs)) {
            throw new \RuntimeException('Solr hat nicht alle Forschungsdaten übernommen.');
        }
        $write->deleteByQuery($scope . ' AND -revision_stringS:' . $version);
        $write->commit();
        return count($docs);
    }

    private static function domain(string $url): string
    {
        if (!str_starts_with($url, 'https://') || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_USER) !== null) {
            return '';
        }
        return (string)parse_url($url, PHP_URL_HOST);
    }

    /** @return array<string, mixed> */
    public function detail(int $uid): array
    {
        $entry = $this->catalog->entries([$uid])[$uid] ?? null;
        if (!$entry || self::domain($entry['origin']) || !self::complete($entry)) {
            return [];
        }
        $topic = $this->catalog->records(Catalog::TOPIC)[$entry['topic']] ?? null;
        if (!$topic) {
            return [];
        }
        $entry['subject'] = $topic['title'];
        $entry['organization'] = $this->catalog->records(Catalog::INSTITUTION)[$entry['institution']]['title'] ?? '';
        $entry['date'] = implode('.', array_reverse(explode('-', $entry['publication_date'])));
        return $entry;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function find(array $input): array
    {
        $topics = $this->catalog->records(Catalog::TOPIC);
        $get = static fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
        $q = mb_substr($get('q'), 0, 120);
        $from = $get('from');
        $to = $get('to');
        foreach ([$from, $to] as $date) {
            if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
                || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8), (int)substr($date, 0, 4)))) {
                throw new \InvalidArgumentException('Bitte ein gültiges Datum angeben.');
            }
        }
        if ($from && $to && $from > $to) {
            throw new \InvalidArgumentException('Das Startdatum muss vor oder am Enddatum liegen.');
        }
        $selection = static fn(string $key, array $choices): array => array_values(array_intersect(
            array_keys($choices), array_filter((array)($input[$key] ?? []), 'is_scalar'),
        ));
        $kind = $selection('kind', Catalog::TYPES);
        $topic = $selection('topic', $topics);
        $picks = !$kind && !$topic && $q === '' && !$from && !$to && $get('view') !== 'all';
        $page = max(1, min(1000, (int)$get('p')));
        [$connection, $hash] = $this->connection();
        $client = $connection->getReadService()->getClient();
        $select = $client->createSelect();
        $select->setFields(['uid'])->setStart(($page - 1) * self::SIZE)->setRows(self::SIZE);
        $select->createFilterQuery('scope')->setQuery('type:' . Catalog::ENTRY . ' AND siteHash:"' . $hash . '"');
        $terms = array_slice(Directory::terms($q), 0, 12);
        $select->addParam('defType', 'lucene');
        $select->setQuery($terms ? implode(' AND ', array_map(
            static function (string $term): string {
                $pattern = (mb_strlen($term) >= 4 ? '*' : '') . $term . '*';
                return "(heading_stringM:$pattern^4 OR lookup_stringM:$pattern)";
            }, $terms,
        )) : '*:*');
        if ($from || $to) {
            $select->createFilterQuery('range')->setQuery('published_stringS:[' . ($from ?: '*') . ' TO ' . ($to ?: '*') . ']');
        }
        if ($picks) {
            $select->addSort('pick_stringS', 'asc');
        }
        $selected = compact('kind', 'topic');
        foreach ($selected as $field => $values) {
            if ($values) {
                $select->createFilterQuery($field)->setQuery($field . '_stringS:(' . implode(' OR ', $values) . ')')->addTag($field);
            }
            $select->getFacetSet()->createFacetField($field)->setField($field . '_stringS')
                ->setExcludes([$field])->setSort('count')->setLimit(-1);
        }
        $select->addSort('score', 'desc')->addSort('published_stringS', 'desc')->addSort('id', 'asc');
        $result = $client->select($select);
        $total = (int)$result->getNumFound();
        $pages = (int)ceil($total / self::SIZE);
        if ($page > max(1, $pages)) {
            return $this->find(['p' => '1'] + $input);
        }
        $facets = [];
        foreach (['kind' => Catalog::TYPES, 'topic' => array_column($topics, 'title', 'uid')] as $field => $labels) {
            $facet = $result->getFacetSet()?->getFacet($field);
            $counts = $facet instanceof \Solarium\Component\Result\Facet\Field ? $facet->getValues() : [];
            foreach ($labels as $key => $label) {
                $facets[$field][] = [
                    'value' => $key, 'label' => $label, 'count' => (int)($counts[$key] ?? 0),
                    'icon' => $topics[$key]['icon'] ?? '', 'checked' => in_array($key, $selected[$field], true),
                ];
            }
            if (isset($facets[$field])) {
                usort($facets[$field], static fn($a, $b) => $b['count'] <=> $a['count'] ?: strcasecmp($a['label'], $b['label']));
            }
        }
        $items = $links = [];
        $institutions = $this->catalog->records(Catalog::INSTITUTION);
        $ids = array_map(static fn($doc) => (int)$doc->getFields()['uid'], $result->getDocuments());
        $entries = $this->catalog->entries($ids);
        foreach ($ids as $uid) {
            $item = $entries[$uid] ?? null;
            if (!$item || !self::complete($item) || !isset($topics[$item['topic']])) {
                continue;
            }
            $item['organization'] = $institutions[$item['institution']]['title'] ?? '';
            $item['domain'] = self::domain($item['origin']);
            $item['subject'] = $topics[$item['topic']]['title'];
            $item['date'] = implode('.', array_reverse(explode('-', $item['publication_date'])));
            if (!$item['domain']) {
                $item['origin'] = '';
            }
            $items[] = $item;
        }
        $params = compact('q', 'from', 'to', 'kind', 'topic') + ['view' => $picks ? 'picks' : 'all'];
        for ($i = max(1, min($page - 1, $pages - 2)); $i <= min($pages, max(3, $page + 1)); $i++) {
            $links[$i] = '?' . http_build_query(['r' => ['p' => $i] + $params]) . '#treffer';
        }
        $related = $items[0]['topic'] ?? ($topic[0] ?? 0);
        return compact('q', 'from', 'to', 'page', 'pages', 'total', 'links', 'items', 'picks', 'facets', 'related');
    }
}
