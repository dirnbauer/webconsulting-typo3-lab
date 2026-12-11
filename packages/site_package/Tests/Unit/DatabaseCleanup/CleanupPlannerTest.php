<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DatabaseCleanup;

use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\SitePackage\Command\DatabaseCleanupCommand;
use Webconsulting\SitePackage\DatabaseCleanup\CleanupPlanner;

/**
 * Which rows each step selects, against an SQLite database shaped like the
 * lab's: pages with a protected TypoScript record on a deleted page, Powermail
 * forms and mails, inline children, file references, MM rows, workspaces.
 */
final class CleanupPlannerTest extends TestCase
{
    private const NOW = 1_800_000_000;

    private ?Connection $connection = null;

    /** @var array<string, mixed> */
    private const TCA = [
        'pages' => ['ctrl' => ['delete' => 'deleted', 'versioningWS' => true, 'transOrigPointerField' => 'l10n_parent'], 'columns' => [
            'media' => ['config' => ['type' => 'file']],
        ]],
        'tt_content' => ['ctrl' => ['delete' => 'deleted', 'versioningWS' => true], 'columns' => [
            'image' => ['config' => ['type' => 'file']],
            'accordion' => ['config' => ['type' => 'inline', 'foreign_table' => 'accordion_items', 'foreign_field' => 'foreign_table_parent_uid']],
            'categories' => ['config' => ['type' => 'category', 'foreign_table' => 'sys_category', 'MM' => 'sys_category_record_mm', 'MM_opposite_field' => 'items']],
        ]],
        'accordion_items' => ['ctrl' => ['delete' => 'deleted'], 'columns' => []],
        'sys_category' => ['ctrl' => ['delete' => 'deleted'], 'columns' => [
            'items' => ['config' => ['type' => 'group', 'allowed' => '*', 'MM' => 'sys_category_record_mm']],
        ]],
        'sys_file_reference' => ['ctrl' => ['delete' => 'deleted'], 'columns' => []],
        'sys_template' => ['ctrl' => ['delete' => 'deleted'], 'columns' => []],
        'sys_workspace' => ['ctrl' => ['delete' => 'deleted'], 'columns' => []],
        'tx_powermail_domain_model_mail' => ['ctrl' => ['delete' => 'deleted'], 'columns' => [
            'answers' => ['config' => ['type' => 'inline', 'foreign_table' => 'tx_powermail_domain_model_answer', 'foreign_field' => 'mail']],
        ]],
        'tx_powermail_domain_model_answer' => ['ctrl' => ['delete' => 'deleted'], 'columns' => []],
        'tx_nrvault_audit_log' => ['ctrl' => ['delete' => 'deleted'], 'columns' => []],
    ];

    protected function setUp(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true, 'wrapperClass' => Connection::class]);
        $schema = [
            'pages' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0, t3ver_wsid INTEGER DEFAULT 0, l10n_parent INTEGER DEFAULT 0',
            'tt_content' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0, t3ver_wsid INTEGER DEFAULT 0',
            'accordion_items' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0, foreign_table_parent_uid INTEGER DEFAULT 0, t3ver_wsid INTEGER DEFAULT 0',
            'sys_category' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0',
            'sys_category_record_mm' => "uid_local INTEGER, uid_foreign INTEGER, tablenames TEXT DEFAULT '', fieldname TEXT DEFAULT ''",
            'sys_file' => 'uid INTEGER PRIMARY KEY, pid INTEGER',
            'sys_file_reference' => "uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0, uid_local INTEGER, uid_foreign INTEGER, tablenames TEXT DEFAULT ''",
            'sys_file_processedfile' => 'uid INTEGER PRIMARY KEY, original INTEGER',
            'sys_template' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0',
            'sys_workspace' => "uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0, title TEXT DEFAULT ''",
            'tx_powermail_domain_model_mail' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0',
            'tx_powermail_domain_model_answer' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0, mail INTEGER',
            'tx_nrvault_audit_log' => 'uid INTEGER PRIMARY KEY, pid INTEGER, deleted INTEGER DEFAULT 0',
            'tx_abilities_trace' => 'uid INTEGER PRIMARY KEY, crdate INTEGER',
            'sys_lockedrecords' => 'uid INTEGER PRIMARY KEY, tstamp INTEGER, userid INTEGER DEFAULT 0',
            'be_sessions' => "ses_id TEXT PRIMARY KEY, ses_userid INTEGER, ses_tstamp INTEGER",
            'sys_redirect' => 'uid INTEGER PRIMARY KEY, deleted INTEGER DEFAULT 0',
            'sys_preview' => 'uid INTEGER PRIMARY KEY, endtime INTEGER',
        ];
        foreach ($schema as $table => $columns) {
            $connection->executeStatement(sprintf('CREATE TABLE %s (%s)', $table, $columns));
        }
        $rows = [
            // 1 root; 2 deleted; 3 deleted and holds a sys_template; 4 below the missing page 99
            // 6 translates 1; 7 translates the missing page 98; 8 does the same in a workspace
            'pages' => [[1, 0, 0], [2, 1, 1], [3, 1, 1], [4, 99, 0], [5, 2, 1], [6, 0, 0, 0, 1], [7, 0, 0, 0, 98], [8, 0, 0, 1, 98]],
            'tt_content' => [[10, 1, 0], [11, 1, 1], [12, 99, 0], [13, 2, 0]],
            // 24 is a workspace version whose parent is not live: it stays
            'accordion_items' => [[20, 1, 0, 10], [21, 1, 0, 11], [22, 1, 0, 777], [23, 1, 1, 10], [24, 1, 0, 778, 1]],
            'sys_category' => [[30, 1, 0]],
            'sys_file' => [[40, 0]],
            'sys_file_reference' => [[50, 1, 0, 40, 10, 'tt_content'], [51, 1, 0, 40, 888, 'tt_content'], [52, 1, 0, 999, 10, 'tt_content'], [53, 1, 0, 40, 5, 'gone_table'], [54, 1, 1, 40, 10, 'tt_content']],
            'sys_template' => [[60, 3, 1]],
            'sys_workspace' => [[1, 0, 0, 'Staging'], [5, 0, 1, 'VEE']],
            'tx_powermail_domain_model_mail' => [[70, 1, 1], [71, 1, 1]],
            'tx_powermail_domain_model_answer' => [[80, 1, 1, 70], [81, 1, 0, 71], [82, 1, 0, 555]],
            'tx_nrvault_audit_log' => [[90, 0, 1]],
            'tx_abilities_trace' => [[1, self::NOW - 40 * 86400], [2, self::NOW - 86400]],
            // 1 is older than two hours; 2 belongs to a live session; 3 to a user without a
            // session; 4 to a user whose session expired; 5 is a frontend lock (userid 0)
            'sys_lockedrecords' => [[1, self::NOW - 8000, 5], [2, self::NOW - 60, 5], [3, self::NOW - 60, 6], [4, self::NOW - 60, 7], [5, self::NOW - 60, 0]],
            'be_sessions' => [['live', 5, self::NOW - 600], ['expired', 7, self::NOW - 30000]],
            'sys_redirect' => [[1, 1], [2, 0]],
            'sys_preview' => [[1, self::NOW - 1], [2, self::NOW + 3600]],
            'sys_file_processedfile' => [[1, 40], [2, 41], [3, 40]],
        ];
        foreach ($rows as $table => $tableRows) {
            foreach ($tableRows as $row) {
                // The values fill the first columns of the table; the rest keep their default.
                $columns = array_slice(array_map(static fn(string $definition): string => strtok(trim($definition), ' ') ?: '', explode(',', $schema[$table])), 0, count($row));
                $connection->executeStatement(
                    sprintf('INSERT INTO %s (%s) VALUES (%s)', $table, implode(', ', $columns), implode(', ', array_fill(0, count($row), '?'))),
                    $row
                );
            }
        }
        $connection->executeStatement("INSERT INTO sys_category_record_mm VALUES (30, 10, 'tt_content', 'categories'), (30, 404, 'tt_content', 'categories'), (31, 10, 'tt_content', 'categories'), (30, 1, 'gone_table', 'x')");
        $connection->executeStatement('UPDATE tt_content SET t3ver_wsid = 5 WHERE uid = 13');
        $connection->executeStatement('UPDATE pages SET t3ver_wsid = 1 WHERE uid = 4');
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

    public function testDeletedRecordsLeaveProtectedRowsAndTheirPagesAlone(): void
    {
        $plan = $this->planner()->deletedRecords();

        self::assertSame([
            'accordion_items' => [23],
            'sys_file_reference' => [54],
            'tt_content' => [11],
            // mail 71 has a live answer, so it stays; mail 70's answer is deleted too
            'tx_powermail_domain_model_answer' => [80],
            'tx_powermail_domain_model_mail' => [70],
        ], $plan['records']);
        // 3 holds a sys_template; 5 is below 2, removed first
        self::assertSame([5, 2], $plan['pages']);
        self::assertSame([3 => '1 row(s) of sys_template (TypoScript of the sites)'], $plan['keptPages']);
        self::assertArrayHasKey('tx_powermail_domain_model_mail:71', $plan['keptRecords']);
        self::assertSame(['sys_template', 'tx_nrvault_audit_log'], array_keys($plan['keptTables']));
        self::assertArrayNotHasKey('sys_workspace', $plan['records'], 'step c handles workspaces');
    }

    public function testOrphanChildrenAreFoundPerParentTable(): void
    {
        $plan = $this->planner()->orphanChildren();

        self::assertSame([
            // parent tt_content 777 does not exist
            'accordion_items' => [22],
            // tt_content 888 does not exist; gone_table is no TCA table
            'sys_file_reference' => [51, 53],
        ], $plan['records']);
        // answer 82 points at a missing mail, but answers are protected
        self::assertSame(1, $plan['reported']['tx_powermail_domain_model_answer']['rows']);
        self::assertSame(1, $plan['reported']['accordion_items (workspace versions)']['rows']);
    }

    public function testRecordsOnMissingPagesFileReferencesAndMmRows(): void
    {
        $planner = $this->planner();
        self::assertSame(['records' => ['pages' => [7]], 'reported' => []], $planner->translationsWithoutOriginal());

        $missing = $planner->recordsOnMissingPages();
        // Page 4 exists but its parent 99 does not: it stays and is listed for a person
        // to decide (review finding 10). Before 2026-12-05 the cleanup removed it.
        self::assertSame([], $missing['pages']);
        self::assertSame([4], $missing['disconnected']['pages'] ?? null);
        self::assertSame(['tt_content' => [12]], $missing['records']);

        self::assertSame([52], $planner->fileReferencesWithoutFile());

        $mm = array_map(static fn(array $plan): string => $plan['side'] . ':' . $plan['target'] . '=' . $plan['rows'], $planner->mmOrphans());
        // local 31 is no category; foreign tt_content 404 is gone; gone_table is no table
        self::assertSame(['uid_local:sys_category=1', 'uid_foreign:gone_table=1', 'uid_foreign:tt_content=1'], $mm);
    }

    public function testWorkspacesAndTransientRows(): void
    {
        $planner = $this->planner();
        $workspaces = $planner->workspaces();
        self::assertSame([5 => 'VEE'], $workspaces['deleted']);
        self::assertSame(['tt_content' => [13]], $workspaces['versions']);
        self::assertSame(['pages' => 2], $workspaces['kept'][1]['versions']);

        $transient = array_map(
            static fn(array $plan): string => $plan['table'] . '=' . $plan['rows'],
            $planner->transient(self::NOW, [3])
        );
        self::assertSame([
            'tx_abilities_trace=1',
            'sys_lockedrecords=1',
            'be_sessions=1',
            'sys_preview=1',
            'sys_lockedrecords=2',
            'sys_redirect=1',
            'sys_file_processedfile=1',
            'sys_file_processedfile=1',
        ], $transient);
    }

    public function testStepSelection(): void
    {
        // Every step except schema, which runs only when named (review finding 3); reclaim (h) last.
        self::assertSame(['deleted', 'orphans', 'workspaces', 'transient', 'diffsource', 'rebuild', 'reclaim'], DatabaseCleanupCommand::selectSteps([]));
        self::assertSame(['rebuild', 'reclaim'], DatabaseCleanupCommand::selectSteps(['h', 'f']));
        self::assertSame(['schema'], DatabaseCleanupCommand::selectSteps(['schema']));
        self::assertSame(['schema'], DatabaseCleanupCommand::selectSteps(['d']));
        self::assertSame(['deleted', 'orphans', 'rebuild'], DatabaseCleanupCommand::selectSteps(['f', 'deleted', 'b']));
        self::assertSame(['deleted', 'orphans', 'rebuild'], DatabaseCleanupCommand::selectSteps(['a,b,f']));
        self::assertNull(DatabaseCleanupCommand::selectSteps(['everything']));
    }
}
