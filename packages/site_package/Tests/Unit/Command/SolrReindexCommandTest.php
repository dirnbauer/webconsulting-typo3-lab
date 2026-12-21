<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Command;

use ApacheSolrForTypo3\Solr\Domain\Index\IndexService;
use ApacheSolrForTypo3\Solr\Domain\Index\Queue\Statistic\QueueStatistic;
use ApacheSolrForTypo3\Solr\Domain\Site\Site;
use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Site\Entity\Site as Typo3Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Command\SolrReindexCommand;
use Webconsulting\SitePackage\PublicSites\Indexer;

final class SolrReindexCommandTest extends TestCase
{
    private function tester(): CommandTester
    {
        return new CommandTester(new SolrReindexCommand(new Indexer($this->createStub(ConnectionPool::class))));
    }

    public function testPendingCannotClearOrNarrowTheQueue(): void
    {
        foreach ([['--check' => true], ['--index' => true], ['--only' => 'pages']] as $options) {
            self::assertSame(Command::INVALID, $this->tester()->execute(['--pending' => true] + $options));
        }
    }

    public function testCliSubRequestsInheritSiteOriginOnlyWithinTheirBatch(): void
    {
        $site = $this->createStub(Site::class);
        $config = $this->createStub(Typo3Site::class);
        $config->method('getBase')->willReturn(new Uri('https://courses.example.org/'));
        $site->method('getTypo3SiteObject')->willReturn($config);
        $queue = $this->createStub(Queue::class);
        $pending = new QueueStatistic();
        $pending->setPendingCount(1);
        $queue->method('getStatisticsBySite')->willReturn($pending, new QueueStatistic(), new QueueStatistic());
        $service = $this->createMock(IndexService::class);
        $service->expects(self::once())->method('indexItems')->willReturnCallback(static function (): bool {
            self::assertSame('courses.example.org', $_SERVER['SERVER_NAME']);
            self::assertSame('on', $_SERVER['HTTPS']);
            return true;
        });
        GeneralUtility::addInstance(Queue::class, $queue);
        GeneralUtility::addInstance(IndexService::class, $service);
        $command = new SolrReindexCommand(new Indexer($this->createStub(ConnectionPool::class)));
        $server = $_SERVER;
        try {
            unset($_SERVER['SERVER_NAME'], $_SERVER['HTTPS']);
            (new \ReflectionMethod($command, 'drainQueue'))->invoke(
                $command, $site, new SymfonyStyle(new ArrayInput([]), new NullOutput())
            );
            self::assertArrayNotHasKey('SERVER_NAME', $_SERVER);
            self::assertArrayNotHasKey('HTTPS', $_SERVER);
        } finally {
            $_SERVER = $server;
        }
    }

    public function testLiveContainersRejectWritesBeforeResolvingSites(): void
    {
        $old = ['LAB_WEB_REVISION' => getenv('LAB_WEB_REVISION'), 'LAB_ROLE' => getenv('LAB_ROLE')];
        try {
            putenv('LAB_WEB_REVISION=' . str_repeat('a', 40));
            foreach (['web', 'worker'] as $role) {
                putenv('LAB_ROLE=' . $role);
                foreach ([[], ['--index' => true], ['--pending' => true]] as $options) {
                    $tester = $this->tester();
                    self::assertSame(Command::FAILURE, $tester->execute($options));
                    self::assertStringContainsString('reindex.py', $tester->getDisplay());
                }
            }
        } finally {
            foreach ($old as $key => $value) {
                putenv($value === false ? $key : $key . '=' . $value);
            }
        }
    }
}
