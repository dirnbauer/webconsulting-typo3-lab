<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Database\ConnectionPool;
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
