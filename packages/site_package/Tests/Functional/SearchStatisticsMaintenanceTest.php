<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional;

use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Configuration\SiteWriter;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Webconsulting\SitePackage\Search\LabStatisticsRepository;
use Webconsulting\SitePackage\Search\SampleSearches;
use Webconsulting\SitePackage\Search\SearchStatisticsMaintenance;
use Webconsulting\SitePackage\Search\SearchStatisticsPolicy;

final class SearchStatisticsMaintenanceTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['scheduler', 'reports', 'tstemplate'];
    protected array $testExtensionsToLoad = ['apache-solr-for-typo3/solr'];

    public function testTheSameTermCountsOncePerDayAndRange(): void
    {
        $repository = new LabStatisticsRepository();
        $now = time();
        $record = ['root_pid' => 1, 'pid' => 2, 'language' => 0, 'ip' => '203.0.113.0', 'keywords' => 'typo3', 'tstamp' => $now];
        $repository->saveStatisticsRecord($record);
        $repository->saveStatisticsRecord(['tstamp' => $now + 60, 'keywords' => 'TYPO3'] + $record);
        self::assertSame(1, $this->entries());
        $repository->saveStatisticsRecord(['ip' => '198.51.100.0'] + $record);
        $repository->saveStatisticsRecord(['language' => 1] + $record);
        $repository->saveStatisticsRecord(['tstamp' => $now + SearchStatisticsPolicy::REPEAT_SECONDS] + $record);
        self::assertSame(4, $this->entries());
    }

    public function testSampleEntriesReplaceRecordedSearchesAndLeaveWhenRecordingStarts(): void
    {
        $pool = $this->getConnectionPool();
        $db = $pool->getConnectionForTable(SearchStatisticsPolicy::TABLE);
        $db->insert('pages', ['uid' => 1, 'pid' => 0, 'is_siteroot' => 1, 'doktype' => 1, 'slug' => '/']);
        $language = ['enabled' => true, 'flag' => 'us', 'navigationTitle' => 'x'];
        $this->get(SiteWriter::class)->write('desiderio', ['rootPageId' => 1, 'base' => 'https://example.test/', 'languages' => [
            ['title' => 'English', 'languageId' => 0, 'base' => '/', 'locale' => 'en_US.UTF-8'] + $language,
            ['title' => 'German', 'languageId' => 1, 'base' => '/de/', 'locale' => 'de_AT.UTF-8'] + $language,
        ]]);
        $sites = $this->get(SiteFinder::class);
        $samples = new SampleSearches($pool, $sites);
        $maintenance = new SearchStatisticsMaintenance($pool, $samples, $sites, $this->get(CacheManager::class));
        $expected = count($samples->rows());
        self::assertSame(26, $expected);

        $now = time();
        $db->insert(SearchStatisticsPolicy::TABLE, ['root_pid' => 1, 'pid' => 1, 'keywords' => 'crawler', 'tstamp' => $now]);
        $maintenance->apply($maintenance->surplus(false, $now), false, $now);
        self::assertSame($expected, $this->entries());
        self::assertSame(0, (int)$db->count('*', SearchStatisticsPolicy::TABLE, ['keywords' => 'crawler']));

        $later = $now + 60 * 86400;
        self::assertSame([], $maintenance->surplus(false, $later));
        self::assertFalse($samples->sync(true, $later));
        $oldest = (int)$db->executeQuery('SELECT MIN(tstamp) FROM ' . SearchStatisticsPolicy::TABLE)->fetchOne();
        self::assertGreaterThan($later - 30 * 86400, $oldest);

        $db->insert(SearchStatisticsPolicy::TABLE, ['root_pid' => 1, 'pid' => 99, 'keywords' => 'gone', 'tstamp' => $later]);
        $maintenance->apply($maintenance->surplus(true, $later), true, $later);
        self::assertSame(0, $this->entries());
    }

    private function entries(): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable(SearchStatisticsPolicy::TABLE)->count('*', SearchStatisticsPolicy::TABLE, []);
    }
}
