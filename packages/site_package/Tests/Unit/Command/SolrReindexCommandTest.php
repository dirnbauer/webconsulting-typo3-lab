<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Command;

use ApacheSolrForTypo3\Solr\Domain\Index\IndexService;
use ApacheSolrForTypo3\Solr\Domain\Site\Site;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Cache\CacheManager;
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
        return new CommandTester(new SolrReindexCommand(new Indexer($this->createStub(ConnectionPool::class), $this->createStub(CacheManager::class))));
    }

    public function testPendingCannotClearOrNarrowTheQueue(): void
    {
        foreach ([['--check' => true], ['--index' => true], ['--only' => 'pages']] as $options) {
            self::assertSame(Command::INVALID, $this->tester()->execute(['--pending' => true] + $options));
        }
    }

    public function testSingleBatchCannotRebuildOrRunWithoutOneSite(): void
    {
        foreach ([['--site' => '505'], ['--pending' => true], ['--pending' => true, '--site' => '505,69']] as $options) {
            self::assertSame(Command::INVALID, $this->tester()->execute(['--single-batch' => true] + $options));
        }
    }

    public function testCliSubRequestsInheritSiteOriginOnlyWithinTheirBatch(): void
    {
        $site = $this->createStub(Site::class);
        $config = $this->createStub(Typo3Site::class);
        $config->method('getBase')->willReturn(new Uri('https://courses.example.org/'));
        $site->method('getTypo3SiteObject')->willReturn($config);
        $service = $this->createMock(IndexService::class);
        $service->expects(self::once())->method('indexItems')->willReturnCallback(static function (): bool {
            self::assertSame('courses.example.org', $_SERVER['SERVER_NAME']);
            self::assertSame('on', $_SERVER['HTTPS']);
            return true;
        });
        GeneralUtility::addInstance(IndexService::class, $service);
        $command = new SolrReindexCommand(new Indexer($this->createStub(ConnectionPool::class), $this->createStub(CacheManager::class)));
        $server = $_SERVER;
        try {
            unset($_SERVER['SERVER_NAME'], $_SERVER['HTTPS']);
            (new \ReflectionMethod($command, 'indexBatch'))->invoke($command, $site);
            self::assertArrayNotHasKey('SERVER_NAME', $_SERVER);
            self::assertArrayNotHasKey('HTTPS', $_SERVER);
        } finally {
            $_SERVER = $server;
        }
    }

    public function testFullRebuildAndBatchFailClosedIfTargetIsMissingOrInvalid(): void
    {
        $old = [];
        foreach (['LAB_WEB_REVISION', 'LAB_ROLE', 'LAB_SOLR_TARGET'] as $name) {
            $old[$name] = getenv($name);
        }
        try {
            putenv('LAB_WEB_REVISION=' . str_repeat('a', 40));
            putenv('LAB_ROLE=indexer');
            putenv('LAB_SOLR_TARGET');
            self::assertSame(Command::FAILURE, $this->tester()->execute(['--index' => true]));
            $batch = ['--pending' => true, '--single-batch' => true, '--site' => '69', '--generation' => 'green'];
            self::assertSame(Command::FAILURE, $this->tester()->execute($batch));
            putenv('LAB_SOLR_TARGET=blue');
            self::assertSame(Command::FAILURE, $this->tester()->execute($batch));
            putenv('LAB_SOLR_TARGET=invalid');
            self::assertSame(Command::FAILURE, $this->tester()->execute(['--index' => true, '--generation' => 'invalid']));
        } finally {
            foreach ($old as $key => $value) {
                putenv($value === false ? $key : $key . '=' . $value);
            }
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
