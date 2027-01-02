<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional;

use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Webconsulting\SitePackage\Command\SearchStatisticsCommand;
use Webconsulting\SitePackage\DatabaseCleanup\TableMetrics;
use Webconsulting\SitePackage\Search\LabStatisticsRepository;
use Webconsulting\SitePackage\Search\SearchStatisticsPolicy;

final class SearchStatisticsTest extends FunctionalTestCase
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

    public function testSetupCreatesOneTaskAndRemovesSurplusOnlyWhenExecuted(): void
    {
        $pool = $this->getConnectionPool();
        $db = $pool->getConnectionForTable('tx_scheduler_task');
        $db->insert('be_users', ['uid' => 1, 'username' => 'admin', 'admin' => 1]);
        $this->setUpBackendUser(1);
        $db->insert(SearchStatisticsPolicy::TABLE, ['root_pid' => 1, 'pid' => 2, 'keywords' => 'gone', 'tstamp' => time()]);
        $command = new CommandTester(new SearchStatisticsCommand(
            $pool,
            new TableMetrics($pool),
            $this->get(LanguageServiceFactory::class),
            $this->get(SiteFinder::class),
        ));

        self::assertSame(0, $command->execute([]));
        self::assertSame(1, $this->entries());
        self::assertSame(0, (int)$db->count('*', 'tx_scheduler_task', []));

        self::assertSame(0, $command->execute(['--execute' => true]));
        self::assertSame(0, $command->execute(['--execute' => true]));
        self::assertSame(0, $this->entries());
        $tasks = $db->select(['selected_tables', 'number_of_days', 'disable', 'task_group', 'nextexecution'], 'tx_scheduler_task')->fetchAllAssociative();
        self::assertCount(1, $tasks);
        self::assertSame(SearchStatisticsPolicy::TABLE, $tasks[0]['selected_tables']);
        self::assertSame(30, (int)$tasks[0]['number_of_days']);
        self::assertSame(0, (int)$tasks[0]['disable']);
        self::assertGreaterThan(0, (int)$tasks[0]['task_group']);
        self::assertGreaterThan(0, (int)$tasks[0]['nextexecution']);
    }

    private function entries(): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable(SearchStatisticsPolicy::TABLE)->count('*', SearchStatisticsPolicy::TABLE, []);
    }
}
