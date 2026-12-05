<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ReferenceIndex;
use Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup\Support\InterruptingHook;

/**
 * The whole command on one database with something for every step:
 *
 *   page 2 live: element 10 (deleted) with inline items 100/101, file reference 200, category MM,
 *                a live translation 11 and a deleted translation 12 of the live element 13
 *   page 3 deleted: elements 14 (live) and 15 (deleted), subpage 4 (deleted) with element 16 (live)
 *                and its file reference 201, a page translation 5 of page 3
 *   page 6 deleted with live subpage 7 (element 17): both stay
 *   element 18 on page 888 (does not exist); inline item 102 of element 999; MM row to element 999
 *   workspace 1 live (version 20 of element 13), workspace 2 deleted (versions 21 of 13, 22 new),
 *   version 23 of 13 in workspace 3 (missing); version 24 of 13 flagged deleted in workspace 1
 *   a deleted redirect, an expired lock, a translation 30 of element 13 with a diff source
 */
final class WholeRunTest extends CleanupTestCase
{
    private string $reportFile = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->reportFile = Environment::getVarPath() . '/db-cleanup/' . $this->name() . '.md';
        @unlink($this->reportFile);
        $page = fn(int $uid, int $pid, int $deleted = 0, array $more = []) => $this->insert('pages', ['uid' => $uid, 'pid' => $pid, 'title' => 'Page ' . $uid, 'deleted' => $deleted] + $more);
        $page(1, 0, 0, ['is_siteroot' => 1]);
        $page(2, 1);
        $page(3, 1, 1);
        $page(4, 3, 1);
        $page(5, 1, 0, ['sys_language_uid' => 1, 'l10n_parent' => 3]);
        $page(6, 1, 1);
        $page(7, 6);
        $content = fn(int $uid, int $pid, int $deleted = 0, array $more = []) => $this->insert('tt_content', ['uid' => $uid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid, 'deleted' => $deleted] + $more);
        $content(10, 2, 1, ['tx_cleanupfixture_items' => 2, 'image' => 1, 'categories' => 1]);
        $content(11, 2, 0, ['sys_language_uid' => 1, 'l18n_parent' => 10]);
        $content(13, 2);
        $content(12, 2, 1, ['sys_language_uid' => 1, 'l18n_parent' => 13]);
        $content(30, 2, 0, ['sys_language_uid' => 2, 'l18n_parent' => 13, 'l18n_diffsource' => '{"header":"x"}']);
        $content(14, 3);
        $content(15, 3, 1);
        $content(16, 4, 0, ['image' => 1]);
        $content(17, 7);
        $content(18, 888);
        $content(20, 2, 0, ['t3ver_wsid' => 1, 't3ver_oid' => 13]);
        $content(24, 2, 1, ['t3ver_wsid' => 1, 't3ver_oid' => 13]);
        $content(21, 2, 0, ['t3ver_wsid' => 2, 't3ver_oid' => 13]);
        $content(22, 2, 0, ['t3ver_wsid' => 2, 't3ver_state' => 1]);
        $content(23, 2, 0, ['t3ver_wsid' => 3, 't3ver_oid' => 13]);
        $this->insert('tx_cleanupfixture_item', ['uid' => 100, 'pid' => 2, 'title' => 'Item', 'foreign_table_parent_uid' => 10]);
        $this->insert('tx_cleanupfixture_item', ['uid' => 101, 'pid' => 2, 'title' => 'Item', 'foreign_table_parent_uid' => 10]);
        $this->insert('tx_cleanupfixture_item', ['uid' => 102, 'pid' => 2, 'title' => 'Orphan', 'foreign_table_parent_uid' => 999]);
        $this->insert('sys_file_storage', [
            'uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 1,
            'configuration' => '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
                . '<field index="basePath"><value index="vDEF">fileadmin/</value></field><field index="pathType"><value index="vDEF">relative</value></field>'
                . '<field index="caseSensitive"><value index="vDEF">1</value></field></language></sheet></data></T3FlexForms>',
        ]);
        $this->insert('sys_file', ['uid' => 1, 'pid' => 0, 'storage' => 1, 'identifier' => '/a.jpg', 'name' => 'a.jpg']);
        $this->insert('sys_file_reference', ['uid' => 200, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 10, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
        $this->insert('sys_file_reference', ['uid' => 201, 'pid' => 4, 'uid_local' => 1, 'uid_foreign' => 16, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
        $this->insert('sys_category', ['uid' => 300, 'pid' => 0, 'title' => 'Category', 'items' => 2]);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 10, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 13, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 999, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_workspace', ['uid' => 1, 'pid' => 0, 'title' => 'Staging']);
        $this->insert('sys_workspace', ['uid' => 2, 'pid' => 0, 'title' => 'Old', 'deleted' => 1]);
        $this->insert('sys_redirect', ['uid' => 1, 'pid' => 0, 'source_host' => '*', 'source_path' => '/gone', 'target' => '/', 'deleted' => 1]);
        $this->insert('sys_lockedrecords', ['uid' => 1, 'userid' => 1, 'tstamp' => time() - 86400, 'record_table' => 'tt_content', 'record_uid' => 13]);
        $this->insert('sys_history', ['uid' => 1, 'tstamp' => 1_500_000_000, 'usertype' => 'BE', 'userid' => 1, 'tablename' => 'tt_content', 'recuid' => 13, 'history_data' => '{}']);
        $this->get(ReferenceIndex::class)->updateIndex(false);
    }

    protected function tearDown(): void
    {
        InterruptingHook::disarm();
        unset($GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['cleanupInterruption']);
        parent::tearDown();
    }

    /**
     * The state every complete run must leave.
     */
    private function assertCleanedUp(): void
    {
        self::assertSame([1, 2, 6, 7], $this->uids('pages'), 'deleted pages 3 and 4 go with their content and translation 5; 6 stays for its live subpage 7');
        self::assertSame([13, 17, 20, 30], $this->uids('tt_content'), 'versions of workspaces 2 and 3 and the deleted version 24 go; 18 (no page) goes');
        self::assertSame([], $this->uids('tx_cleanupfixture_item'));
        self::assertSame([], $this->uids('sys_file_reference'));
        self::assertSame(['300>13'], array_map(static fn(array $row): string => $row['uid_local'] . '>' . $row['uid_foreign'], $this->connection()->executeQuery('SELECT uid_local, uid_foreign FROM sys_category_record_mm')->fetchAllAssociative()));
        self::assertSame([1], $this->uids('sys_workspace'));
        self::assertSame([], $this->uids('sys_redirect'));
        self::assertSame(0, $this->countRows('sys_lockedrecords'));
        self::assertNull($this->connection()->executeQuery('SELECT l18n_diffsource FROM tt_content WHERE uid = 30')->fetchOne());
        self::assertSame(1, $this->countRows('sys_history'));
        self::assertSame(0, $this->countRows('sys_log'));
        self::assertSame([], $this->get(ReferenceIndex::class)->updateIndex(true)['errors'], 'the reference index is consistent');
    }

    public function testTheDryRunChangesNothingAtAll(): void
    {
        $before = $this->databaseFingerprint();
        $result = $this->cleanup(['--step' => array_keys(\Webconsulting\SitePackage\Command\DatabaseCleanupCommand::STEPS), '--report' => $this->reportFile]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame($before, $this->databaseFingerprint(), 'every table: structure, row count and CHECKSUM TABLE');
        self::assertFileExists($this->reportFile);
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
        $this->assertCleanedUp();
    }

    public function testASecondExecuteFindsNothingAndChangesNothing(): void
    {
        $this->cleanup(['--execute' => true]);
        $this->assertCleanedUp();
        $first = $this->databaseFingerprint();

        $dry = $this->cleanup();
        self::assertStringContainsString('Nothing left to do.', $dry['output']);
        $second = $this->cleanup(['--execute' => true]);
        self::assertSame(0, $second['status'], $second['output']);
        self::assertSame($first, $this->databaseFingerprint());
    }

    public function testStepAndSkipSelectTheSteps(): void
    {
        $result = $this->cleanup(['--step' => ['a,f']]);
        self::assertStringContainsString('a) Records marked deleted', $result['output']);
        self::assertStringContainsString('f) Reference index', $result['output']);
        self::assertStringNotContainsString('b) Orphans', $result['output']);
        self::assertStringNotContainsString('g) Translation diff sources', $result['output']);

        $result = $this->cleanup(['--execute' => true, '--skip' => ['diffsource', 'e']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertStringNotContainsString('g) Translation diff sources', $result['output']);
        self::assertSame('{"header":"x"}', $this->connection()->executeQuery('SELECT l18n_diffsource FROM tt_content WHERE uid = 30')->fetchOne(), '--skip=diffsource keeps the diff source');
        self::assertSame(1, $this->countRows('sys_lockedrecords'), '--skip=e keeps the stale lock');
    }

    public function testExitCodesAndTheGateOutsideDevelopment(): void
    {
        $before = $this->databaseFingerprint();
        self::assertSame(2, $this->cleanup(['--step' => ['everything']])['status'], 'unknown step');
        self::assertSame(2, $this->cleanup(['--execute' => true], 'Production')['status'], 'production: no steps named, no backup confirmed');
        self::assertSame(2, $this->cleanup(['--execute' => true, '--step' => ['deleted']], 'Production')['status'], 'production: backup not confirmed');
        $refused = $this->cleanup(['--execute' => true, '--backup-confirmed' => true], 'Production');
        self::assertSame(2, $refused['status'], 'production: steps not named');
        self::assertStringContainsString('--backup-confirmed', $refused['output']);
        self::assertSame(0, $this->cleanup([], 'Production')['status'], 'a dry run works everywhere');
        self::assertSame($before, $this->databaseFingerprint(), 'nothing changed by the refused runs');

        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted', 'orphans', 'workspaces', 'transient', 'rebuild'], '--backup-confirmed' => true], 'Production');
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame([1, 2, 6, 7], $this->uids('pages'));
    }

    public function testAnInterruptedRunIsCompletedByTheNextOne(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['cleanupInterruption'] = InterruptingHook::class;
        InterruptingHook::arm(2);
        try {
            $this->cleanup(['--execute' => true, '--report' => $this->reportFile]);
            self::fail('the hook interrupts step a');
        } catch (\RuntimeException $exception) {
            self::assertSame(1764950001, $exception->getCode());
        }
        self::assertStringContainsString('Step deleted stopped with an exception', (string)file_get_contents($this->reportFile), 'the report is written for an aborted run');
        InterruptingHook::disarm();

        $result = $this->cleanup(['--execute' => true]);
        self::assertSame(0, $result['status'], $result['output']);
        $this->assertCleanedUp();
    }

    public function testARunStoppedBetweenStepsIsCompletedByTheNextOne(): void
    {
        $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        $result = $this->cleanup(['--execute' => true]);
        self::assertSame(0, $result['status'], $result['output']);
        $this->assertCleanedUp();
    }
}
