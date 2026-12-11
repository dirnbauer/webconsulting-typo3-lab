<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DatabaseCleanup;

use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\SitePackage\Command\DatabaseCleanupCommand;
use Webconsulting\SitePackage\DatabaseCleanup\CleanupPlanner;
use Webconsulting\SitePackage\DatabaseCleanup\DiffSourceEraser;

/**
 * Step g "diffsource" (decision 2b of 2026-12-05): what it selects, what it
 * writes, what it leaves, and where it may change the database at all.
 */
final class DiffSourceStepTest extends TestCase
{
    private ?Connection $connection = null;

    /** @var array<string, mixed> */
    private const TCA = [
        'tt_content' => ['ctrl' => ['transOrigDiffSourceField' => 'l18n_diffsource', 'versioningWS' => true], 'columns' => []],
        'tx_news_domain_model_news' => ['ctrl' => ['transOrigDiffSourceField' => 'l10n_diffsource'], 'columns' => []],
        // protected: mails received by Powermail
        'tx_powermail_domain_model_mail' => ['ctrl' => ['transOrigDiffSourceField' => 'l10n_diffsource'], 'columns' => []],
        // TCA names a field the table does not have
        'tx_without_column' => ['ctrl' => ['transOrigDiffSourceField' => 'l10n_diffsource'], 'columns' => []],
        // not translatable with a diff source
        'sys_note' => ['ctrl' => [], 'columns' => []],
    ];

    protected function setUp(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true, 'wrapperClass' => Connection::class]);
        $connection->executeStatement('CREATE TABLE tt_content (uid INTEGER PRIMARY KEY, sys_language_uid INTEGER, tstamp INTEGER, header TEXT, t3ver_wsid INTEGER DEFAULT 0, l18n_diffsource BLOB DEFAULT NULL)');
        $connection->executeStatement("CREATE TABLE tx_news_domain_model_news (uid INTEGER PRIMARY KEY, tstamp INTEGER, l10n_diffsource TEXT NOT NULL DEFAULT '')");
        $connection->executeStatement("CREATE TABLE tx_powermail_domain_model_mail (uid INTEGER PRIMARY KEY, l10n_diffsource TEXT DEFAULT NULL)");
        $connection->executeStatement('CREATE TABLE tx_without_column (uid INTEGER PRIMARY KEY)');
        $connection->executeStatement("CREATE TABLE sys_note (uid INTEGER PRIMARY KEY, l10n_diffsource TEXT DEFAULT NULL)");

        $copy = json_encode(['CType' => 'text', 'header' => 'Original header', 'bodytext' => str_repeat('x', 100)], JSON_THROW_ON_ERROR);
        $content = [
            // uid, language, tstamp, header, workspace, diff source
            [1, 0, 100, 'Original header', 0, null],
            [2, 1, 200, 'Übersetzter Titel', 0, $copy],
            [3, 2, 300, '翻译', 0, $copy],
            [4, 1, 400, 'Version im Workspace', 1, $copy],
            [5, 1, 500, 'Already empty', 0, ''],
            [6, 0, 600, 'Default language, small diff', 0, '{"header":""}'],
        ];
        foreach ($content as $row) {
            $connection->executeStatement('INSERT INTO tt_content (uid, sys_language_uid, tstamp, header, t3ver_wsid, l18n_diffsource) VALUES (?, ?, ?, ?, ?, ?)', $row);
        }
        $connection->executeStatement("INSERT INTO tx_news_domain_model_news VALUES (10, 1000, '{\"title\":\"A\"}'), (11, 1100, '')");
        $connection->executeStatement("INSERT INTO tx_powermail_domain_model_mail VALUES (20, '{\"x\":1}')");
        $connection->executeStatement("INSERT INTO sys_note VALUES (30, '{\"x\":1}')");
        $this->connection = $connection;
    }

    private function planner(): CleanupPlanner
    {
        $connection = $this->connection;
        self::assertNotNull($connection);
        $pool = $this->createStub(ConnectionPool::class);
        $pool->method('getConnectionForTable')->willReturn($connection);

        return new CleanupPlanner($pool, self::TCA);
    }

    public function testThePlanCoversEveryTableWithADiffSourceExceptProtectedOnes(): void
    {
        $plan = $this->planner()->diffSources();

        self::assertSame(['tt_content', 'tx_news_domain_model_news'], array_keys($plan['tables']));
        $content = $plan['tables']['tt_content'];
        self::assertSame('l18n_diffsource', $content['field']);
        // 2, 3 and 6; 4 is a workspace version, 5 is empty already
        self::assertSame(3, $content['rows']);
        self::assertSame(1, $content['versions']);
        self::assertNull($content['empty'], 'a column that may be NULL gets NULL, as TYPO3 leaves it');
        self::assertSame('', $plan['tables']['tx_news_domain_model_news']['empty'], "a NOT NULL column gets ''");
        self::assertSame(1, $plan['tables']['tx_news_domain_model_news']['rows']);
        self::assertSame(['tx_powermail_domain_model_mail' => ['rows' => 1, 'reason' => 'mails received by Powermail']], $plan['kept']);
        self::assertGreaterThan(200, $content['bytes']);
    }

    public function testEmptyingChangesTheFieldAndNothingElse(): void
    {
        $connection = $this->connection;
        self::assertNotNull($connection);
        $planner = $this->planner();
        $before = $connection->executeQuery('SELECT uid, sys_language_uid, tstamp, header, t3ver_wsid FROM tt_content ORDER BY uid')->fetchAllAssociative();

        // chunks of two rows: three UPDATEs for tt_content
        $emptied = (new DiffSourceEraser($planner, 2))->erase($planner->diffSources()['tables']);

        self::assertSame(['tt_content' => 3, 'tx_news_domain_model_news' => 1], $emptied);
        self::assertSame($before, $connection->executeQuery('SELECT uid, sys_language_uid, tstamp, header, t3ver_wsid FROM tt_content ORDER BY uid')->fetchAllAssociative());
        $diffSources = $connection->executeQuery('SELECT uid, l18n_diffsource FROM tt_content ORDER BY uid')->fetchAllKeyValue();
        self::assertNull($diffSources[1]);
        self::assertNull($diffSources[2]);
        self::assertNull($diffSources[3]);
        self::assertNotEmpty($diffSources[4], 'the workspace version keeps its diff source');
        self::assertSame('', $diffSources[5], 'an empty value is not rewritten');
        self::assertNull($diffSources[6]);
        self::assertSame(
            [10 => '', 11 => ''],
            $connection->executeQuery('SELECT uid, l10n_diffsource FROM tx_news_domain_model_news ORDER BY uid')->fetchAllKeyValue(),
        );
        self::assertSame('{"x":1}', $connection->executeQuery('SELECT l10n_diffsource FROM tx_powermail_domain_model_mail')->fetchOne());
        self::assertSame('{"x":1}', $connection->executeQuery('SELECT l10n_diffsource FROM sys_note')->fetchOne(), 'no TCA diff source field: untouched');

        // A second run finds nothing left.
        self::assertSame([], array_filter(array_column($planner->diffSources()['tables'], 'rows')));
    }

    public function testOnlyADevelopmentContextMayChangeTheDatabase(): void
    {
        self::assertTrue(DatabaseCleanupCommand::diffSourceMayChange(new ApplicationContext('Development')));
        self::assertTrue(DatabaseCleanupCommand::diffSourceMayChange(new ApplicationContext('Development/DDEV')));
        self::assertFalse(DatabaseCleanupCommand::diffSourceMayChange(new ApplicationContext('Production')));
        self::assertFalse(DatabaseCleanupCommand::diffSourceMayChange(new ApplicationContext('Production/Staging')));
        self::assertFalse(DatabaseCleanupCommand::diffSourceMayChange(new ApplicationContext('Testing')));
    }

    public function testTheStepIsInTheDefaultSetRunsBeforeTheRebuildAndCanBeLeftOut(): void
    {
        $all = DatabaseCleanupCommand::selectSteps([]);
        self::assertNotNull($all);
        self::assertContains('diffsource', $all);
        self::assertSame(['diffsource', 'rebuild', 'reclaim'], array_slice($all, -3), 'g before f; h (reclaim) rebuilds the tables g rewrote');
        self::assertSame(['diffsource', 'rebuild'], DatabaseCleanupCommand::selectSteps(['f,g']));
        self::assertSame(['deleted', 'orphans', 'workspaces', 'transient', 'rebuild', 'reclaim'], DatabaseCleanupCommand::selectSteps([], ['diffsource']));
        self::assertSame(['deleted', 'rebuild'], DatabaseCleanupCommand::selectSteps(['a', 'g', 'f'], ['g']));
        self::assertNull(DatabaseCleanupCommand::selectSteps([], ['nothing']));
    }
}
