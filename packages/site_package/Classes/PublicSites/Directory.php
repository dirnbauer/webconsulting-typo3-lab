<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\PublicSites;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class Directory
{
    public const SLUG = '/resources/public-websites-austria';
    public const TABLE = 'tx_sitepackage_publicsite';
    public const PER_PAGE = 10;
    public const REGIONS = ['Burgenland', 'Kärnten', 'Niederösterreich', 'Oberösterreich', 'Salzburg', 'Steiermark', 'Tirol', 'Vorarlberg', 'Wien'];
    public const LANGUAGES = ['en' => 0, 'de' => 1, 'zh' => 2, 'hu' => 3];

    public function __construct(private ConnectionPool $pool, private SiteFinder $sites) {}

    public static function base(string $language): string
    {
        return ($language === 'en' ? '' : '/' . $language) . self::SLUG . '/';
    }

    /** @return array<string, mixed> */
    public static function copy(string $language): array
    {
        static $texts;
        $texts ??= Yaml::parseFile(dirname(__DIR__, 2) . '/Resources/Private/Data/public-sites.yaml');
        return $texts[$language];
    }

    /** @return list<string> */
    public static function terms(string $text): array
    {
        $text = strtr(mb_strtolower($text), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        return array_values(array_unique(preg_split('/[^\pL\pN]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }

    /** @return array<string, mixed> */
    public function stats(): array
    {
        $db = $this->pool->getConnectionForTable(self::TABLE);
        $stats = $db->executeQuery('SELECT COUNT(*) AS websites, COUNT(DISTINCT domain) AS domains, SUM(associations) AS relationships, SUM(verified) AS verified FROM ' . self::TABLE)->fetchAssociative();
        return array_map('intval', $stats ?: []) + ['missing' => Snapshot::totals()['coverage']['withoutAcceptedSite']];
    }

    /** @return array<string, mixed> */
    public function profile(int $uid, string $language): array
    {
        $row = $this->pool->getConnectionForTable(self::TABLE)->select(['profile'], self::TABLE, ['uid' => $uid])->fetchOne();
        return $row ? Snapshot::localize(json_decode($row, true, 32, JSON_THROW_ON_ERROR), $language) : [];
    }

    /** @return array{items:list<array<string,string>>,total:int,page:int,pages:int} */
    public function search(string $language, string $query = '', string $region = '', string $category = '', int $page = 1): array
    {
        $core = $this->sites->getSiteByIdentifier('desiderio');
        $site = GeneralUtility::makeInstance(SiteRepository::class)->getSiteByRootPageId($core->getRootPageId());
        if ($site === null) {
            throw new \RuntimeException('No Solr site for Desiderio.');
        }
        $connection = GeneralUtility::makeInstance(ConnectionManager::class)->getConnectionByTypo3Site($core, self::LANGUAGES[$language]);
        $client = $connection->getReadService()->getClient();
        $select = $client->createSelect();
        $select->setFields(['title', 'url', 'description', 'domain_stringS', 'category_stringS', 'region_stringS']);
        $select->createFilterQuery('site')->setQuery('siteHash:' . $site->getSiteHash());
        $select->createFilterQuery('type')->setQuery('type:' . self::TABLE);
        if (in_array($region, self::REGIONS, true)) {
            $select->createFilterQuery('region')->setQuery('regions_stringM:"' . $region . '"');
        }
        if (isset(self::copy($language)['categories'][$category])) {
            $select->createFilterQuery('category')->setQuery('categories_stringM:"' . $category . '"');
        }
        // Only alphanumeric prefix tokens reach the query parser, never raw Solr syntax.
        $tokens = array_slice(self::terms(mb_substr($query, 0, 120)), 0, 12);
        $select->setQuery($tokens === [] ? '*:*' : implode(' AND ', array_map(
            static fn(string $word): string => '(heading_stringM:' . $word . '*^5 OR lookup_stringM:' . $word . '*)',
            $tokens,
        )));
        $select->addSort('score', 'desc')->addSort('alphabet_stringS', 'asc')->addSort('id', 'asc');
        $page = min(1000, max(1, $page));
        $select->setStart(($page - 1) * self::PER_PAGE)->setRows(self::PER_PAGE);
        $found = $client->select($select);
        $total = (int)$found->getNumFound();
        $pages = (int)ceil($total / self::PER_PAGE);
        if ($page > max(1, $pages)) {
            return $this->search($language, $query, $region, $category, 1);
        }
        $items = [];
        foreach ($found as $document) {
            $items[] = [
                'title' => (string)$document['title'],
                'domain' => (string)$document['domain_stringS'],
                'summary' => (string)$document['description'],
                'category' => (string)$document['category_stringS'],
                'region' => (string)($document['region_stringS'] ?? ''),
                'detailUrl' => (string)$document['url'],
            ];
        }
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
