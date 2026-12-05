<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

/**
 * Step b "orphans" against a real database, through the real command.
 *
 * Orphans (must go):
 *   tx_cleanupfixture_item 600   inline child of element 999, which does not exist
 *   sys_file_reference 610       file reference of element 999
 *   sys_file_reference 611       file reference of live element 30 to sys_file 77, which does not exist
 *   sys_category_record_mm       category 300 -> element 999; category 999 -> element 30
 *   tx_cleanupfixture_links_mm   element 999 -> page 2 (the local side is always tt_content)
 *   tt_content 31                on page 888, which does not exist
 *   pages 40                     translation of page 999, which does not exist
 *
 * Look-alikes (must stay):
 *   pid 0 records: sys_category 300, sys_file 1, storage 1, be_users, a redirect
 *   pages 45 (+ element 34)      live, below page 888 which does not exist: the page exists, so it and its
 *                                element stay and are listed for a person (review finding 10)
 *   page 41 deleted (in the recycler), element 32 live on it: step a's business, not b's
 *   page 42 and element 33, new in workspace 1; element 35 deleted in workspace 1 (delete placeholder of 30)
 *   element 36: version in workspace 1 of an element that is gone (versions stay with their workspace)
 *   tx_cleanupfixture_links_mm   element 30 -> 999: the foreign side may be pages or tt_content, never judged
 *   tx_cleanupfixture_own_mm     rows to nowhere: no TCA column owns this MM table
 */
final class OrphansTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $page = static fn(int $uid, int $pid, array $more = []): array => ['uid' => $uid, 'pid' => $pid, 'title' => 'Page ' . $uid, 'doktype' => 1] + $more;
        foreach ([
            $page(1, 0, ['is_siteroot' => 1]), $page(2, 1), $page(40, 1, ['sys_language_uid' => 1, 'l10n_parent' => 999]),
            $page(41, 1, ['deleted' => 1]), $page(42, 1, ['t3ver_wsid' => 1, 't3ver_state' => 1]), $page(45, 888),
        ] as $row) {
            $this->insert('pages', $row);
        }
        $content = static fn(int $uid, int $pid, array $more = []): array => ['uid' => $uid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid] + $more;
        foreach ([
            $content(30, 2), $content(31, 888), $content(32, 41), $content(33, 42, ['t3ver_wsid' => 1, 't3ver_state' => 1]),
            $content(34, 45), $content(35, 2, ['t3ver_wsid' => 1, 't3ver_state' => 2, 't3ver_oid' => 30]),
            $content(36, 2, ['t3ver_wsid' => 1, 't3ver_oid' => 998]),
        ] as $row) {
            $this->insert('tt_content', $row);
        }
        $this->insert('sys_workspace', ['uid' => 1, 'pid' => 0, 'title' => 'Staging']);
        $this->insert('tx_cleanupfixture_item', ['uid' => 600, 'pid' => 2, 'title' => 'Orphan', 'foreign_table_parent_uid' => 999]);
        $this->insert('sys_file_storage', ['uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 1]);
        $this->insert('sys_file', ['uid' => 1, 'pid' => 0, 'storage' => 1, 'identifier' => '/a.jpg', 'name' => 'a.jpg']);
        $this->insert('sys_file_reference', ['uid' => 610, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 999, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
        $this->insert('sys_file_reference', ['uid' => 611, 'pid' => 2, 'uid_local' => 77, 'uid_foreign' => 30, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
        $this->insert('sys_file_reference', ['uid' => 612, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 30, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
        $this->insert('sys_category', ['uid' => 300, 'pid' => 0, 'title' => 'Category']);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 999, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_category_record_mm', ['uid_local' => 999, 'uid_foreign' => 30, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 30, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('tx_cleanupfixture_links_mm', ['uid_local' => 999, 'uid_foreign' => 2]);
        $this->insert('tx_cleanupfixture_links_mm', ['uid_local' => 30, 'uid_foreign' => 999]);
        $this->insert('tx_cleanupfixture_links_mm', ['uid_local' => 30, 'uid_foreign' => 2]);
        $this->insert('tx_cleanupfixture_own_mm', ['uid_local' => 999, 'uid_foreign' => 998, 'note' => 'own semantics']);
        $this->insert('sys_redirect', ['uid' => 1, 'pid' => 0, 'source_host' => '*', 'source_path' => '/old', 'target' => 't3://page?uid=2']);
        $this->insert('sys_history', ['uid' => 1, 'tstamp' => 1_500_000_000, 'actiontype' => 1, 'usertype' => 'BE', 'userid' => 1, 'tablename' => 'tt_content', 'recuid' => 999, 'history_data' => '{}']);
    }

    public function testExecuteRemovesOrphansAndKeepsTheLookAlikes(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['orphans']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertSame([1, 2, 41, 42, 45], $this->uids('pages'), 'page 40 (translation of nothing) goes; 45 (exists, not connected) stays');
        self::assertSame([30, 32, 33, 34, 35, 36], $this->uids('tt_content'), '31 (page 888 does not exist) goes; 34 on the existing page 45, 32 on a page in the recycler and the workspace rows stay');
        self::assertStringContainsString('on a page that does not reach a root', $result['output']);
        self::assertSame([], $this->uids('tx_cleanupfixture_item'), 'the inline child of a missing element goes');
        self::assertSame([612], $this->uids('sys_file_reference'), 'references of a missing element or to a missing file go');
        self::assertSame(
            ['300>30'],
            array_map(static fn(array $row): string => $row['uid_local'] . '>' . $row['uid_foreign'], $this->connection()->executeQuery('SELECT uid_local, uid_foreign FROM sys_category_record_mm')->fetchAllAssociative()),
        );
        self::assertSame(
            ['30>2', '30>999'],
            array_map(static fn(array $row): string => $row['uid_local'] . '>' . $row['uid_foreign'], $this->connection()->executeQuery('SELECT uid_local, uid_foreign FROM tx_cleanupfixture_links_mm ORDER BY uid_foreign')->fetchAllAssociative()),
            'the missing local side goes; a foreign side that may be one of two tables is never judged'
        );
        self::assertSame(1, $this->countRows('tx_cleanupfixture_own_mm'), 'an MM table no TCA column owns is never touched');
        self::assertSame([300], $this->uids('sys_category'));
        self::assertSame([1], $this->uids('sys_file'));
        self::assertSame([1], $this->uids('sys_redirect'), 'pid 0 records are not orphans');
        self::assertSame([1], $this->uids('sys_workspace'));
        self::assertSame(1, $this->countRows('sys_history'), 'no history row is written');
        self::assertSame(0, $this->countRows('sys_log'), 'no log row is written');
    }

    public function testTheDryRunListsTheSameRowsAndChangesNothing(): void
    {
        $before = $this->databaseFingerprint();
        $result = $this->cleanup(['--step' => ['orphans']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame($before, $this->databaseFingerprint());

        $planner = $this->planner();
        self::assertSame(['pages' => [40]], $planner->translationsWithoutOriginal()['records']);
        $missing = $planner->recordsOnMissingPages();
        self::assertSame([], $missing['pages']);
        self::assertSame(['tt_content' => [31]], $missing['records']);
        self::assertSame(['pages' => [45], 'tt_content' => [34]], $missing['disconnected']);
        self::assertSame([611], $planner->fileReferencesWithoutFile());
        self::assertSame(['sys_file_reference' => [610], 'tx_cleanupfixture_item' => [600]], $planner->orphanChildren()['records']);
        self::assertSame(
            ['sys_category_record_mm uid_local' => 1, 'sys_category_record_mm uid_foreign' => 1, 'tx_cleanupfixture_links_mm uid_local' => 1],
            array_column(array_map(static fn(array $plan): array => ['k' => $plan['table'] . ' ' . $plan['side'], 'rows' => $plan['rows']], $planner->mmOrphans()), 'rows', 'k'),
        );
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
    }
}
