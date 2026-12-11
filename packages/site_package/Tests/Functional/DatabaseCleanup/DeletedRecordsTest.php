<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Database\ReferenceIndex;

/**
 * Step a "deleted" against a real database, through the real command.
 *
 * Site A (root 1):
 *   2  live page       10 deleted element with two inline items (100, 101), a file reference (200),
 *                         a category (MM to 300) and a link (MM to page 2)
 *                      11 live element with a deleted translation 12
 *                      13 deleted element with a live translation 14
 *                      400 deleted TypoScript record (protected: never)
 *                      500 deleted Powermail mail with a deleted (510) and a live answer (511): stays
 *                      502 deleted Powermail mail with deleted answer 512 only: goes
 *   3  deleted page    15 live element, 16 deleted element
 *   7  deleted page    its former subpage 8 (live, element 17) was moved below 2
 *   5  deleted page    with a live subpage 6 (element 18) still below it
 *   9  deleted page    with a deleted TypoScript record 401 on it (protected: the page stays)
 *   19 deleted page    with a live Powermail mail 501 on it (protected: the page stays)
 * Site B (root 20):
 *   21 deleted page    22 live element on it; 23 live and 24 deleted element on 20
 * Backend users: 2 deleted, 3 live.
 * sys_history and sys_log carry an editor's rows from years ago.
 */
final class DeletedRecordsTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $page = static fn(int $uid, int $pid, int $deleted = 0, array $more = []): array => ['uid' => $uid, 'pid' => $pid, 'title' => 'Page ' . $uid, 'doktype' => 1, 'deleted' => $deleted] + $more;
        foreach ([
            $page(1, 0, 0, ['is_siteroot' => 1]), $page(2, 1), $page(3, 1, 1), $page(7, 1, 1), $page(8, 2),
            $page(5, 1, 1), $page(6, 5), $page(9, 1, 1), $page(19, 1, 1),
            $page(20, 0, 0, ['is_siteroot' => 1]), $page(21, 20, 1),
        ] as $row) {
            $this->insert('pages', $row);
        }
        $content = static fn(int $uid, int $pid, int $deleted = 0, array $more = []): array => ['uid' => $uid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid, 'deleted' => $deleted] + $more;
        foreach ([
            $content(10, 2, 1, ['tx_cleanupfixture_items' => 2, 'image' => 1, 'categories' => 1, 'tx_cleanupfixture_links' => 1]),
            $content(11, 2), $content(12, 2, 1, ['sys_language_uid' => 1, 'l18n_parent' => 11]),
            $content(13, 2, 1), $content(14, 2, 0, ['sys_language_uid' => 1, 'l18n_parent' => 13]),
            $content(15, 3), $content(16, 3, 1), $content(17, 8), $content(18, 6),
            $content(22, 21), $content(23, 20), $content(24, 20, 1),
        ] as $row) {
            $this->insert('tt_content', $row);
        }
        $this->insert('tx_cleanupfixture_item', ['uid' => 100, 'pid' => 2, 'title' => 'Item 100', 'foreign_table_parent_uid' => 10]);
        $this->insert('tx_cleanupfixture_item', ['uid' => 101, 'pid' => 2, 'title' => 'Item 101', 'foreign_table_parent_uid' => 10]);
        $this->insert('sys_file_storage', ['uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 1]);
        $this->insert('sys_file', ['uid' => 1, 'pid' => 0, 'storage' => 1, 'identifier' => '/a.jpg', 'name' => 'a.jpg']);
        $this->insert('sys_file_reference', ['uid' => 200, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 10, 'tablenames' => 'tt_content', 'fieldname' => 'image']);
        $this->insert('sys_category', ['uid' => 300, 'pid' => 0, 'title' => 'Category', 'items' => 1]);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 10, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('sys_category_record_mm', ['uid_local' => 300, 'uid_foreign' => 11, 'tablenames' => 'tt_content', 'fieldname' => 'categories']);
        $this->insert('tx_cleanupfixture_links_mm', ['uid_local' => 10, 'uid_foreign' => 2]);
        $this->insert('sys_template', ['uid' => 400, 'pid' => 2, 'title' => 'Deleted TypoScript', 'deleted' => 1]);
        $this->insert('sys_template', ['uid' => 401, 'pid' => 9, 'title' => 'Deleted TypoScript on deleted page', 'deleted' => 1]);
        $this->insert('tx_powermail_domain_model_mail', ['uid' => 500, 'pid' => 2, 'deleted' => 1, 'answers' => 2]);
        $this->insert('tx_powermail_domain_model_answer', ['uid' => 510, 'pid' => 2, 'mail' => 500, 'deleted' => 1, 'value' => 'a']);
        $this->insert('tx_powermail_domain_model_answer', ['uid' => 511, 'pid' => 2, 'mail' => 500, 'deleted' => 0, 'value' => 'b']);
        $this->insert('tx_powermail_domain_model_mail', ['uid' => 502, 'pid' => 2, 'deleted' => 1, 'answers' => 1]);
        $this->insert('tx_powermail_domain_model_answer', ['uid' => 512, 'pid' => 2, 'mail' => 502, 'deleted' => 1, 'value' => 'c']);
        $this->insert('tx_powermail_domain_model_mail', ['uid' => 501, 'pid' => 19, 'deleted' => 0]);
        $this->insert('be_users', ['uid' => 2, 'pid' => 0, 'username' => 'gone', 'password' => 'x', 'deleted' => 1]);
        $this->insert('be_users', ['uid' => 3, 'pid' => 0, 'username' => 'editor', 'password' => 'x']);
        $this->insert('sys_history', ['uid' => 1, 'tstamp' => 1_500_000_000, 'actiontype' => 2, 'usertype' => 'BE', 'userid' => 3, 'tablename' => 'tt_content', 'recuid' => 10, 'history_data' => '{}']);
        $this->insert('sys_log', ['uid' => 1, 'tstamp' => 1_500_000_000, 'userid' => 3, 'action' => 3, 'type' => 1, 'tablename' => 'tt_content', 'recuid' => 10, 'details' => 'Record deleted']);
        $this->get(ReferenceIndex::class)->updateIndex(false);
    }

    public function testTheDryRunPlansTheDeletedRecordsAndChangesNothing(): void
    {
        $before = $this->databaseFingerprint();
        $plan = $this->planner()->deletedRecords();

        self::assertSame([
            'be_users' => [2],
            'sys_template' => null,
            'tt_content' => [10, 12, 13, 16, 24],
            'tx_powermail_domain_model_answer' => [510, 512],
            'tx_powermail_domain_model_mail' => [502],
        ], [
            'be_users' => $plan['records']['be_users'] ?? null,
            'sys_template' => $plan['records']['sys_template'] ?? null,
            'tt_content' => $plan['records']['tt_content'] ?? null,
            'tx_powermail_domain_model_answer' => $plan['records']['tx_powermail_domain_model_answer'] ?? null,
            'tx_powermail_domain_model_mail' => $plan['records']['tx_powermail_domain_model_mail'] ?? null,
        ]);
        self::assertSame(['tx_powermail_domain_model_mail:500'], array_keys($plan['keptRecords']), 'the deleted mail with a live answer stays');
        self::assertSame(2, $plan['keptTables']['sys_template']['rows'] ?? null, 'deleted TypoScript records are never removed');
        self::assertSame([5, 9, 19], array_keys($plan['keptPages']), 'deleted pages with a protected row or a live page below them stay');
        self::assertStringContainsString('live page', $plan['keptPages'][5]);
        sort($plan['pages']);
        self::assertSame([3, 7, 21], $plan['pages']);

        $result = $this->cleanup(['--step' => ['deleted']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame($before, $this->databaseFingerprint(), 'a dry run of step a changes no table');
    }

    public function testExecuteRemovesDeletedRecordsWithTheirChildrenAndKeepsEverythingLive(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertSame([1, 2, 5, 6, 8, 9, 19, 20], $this->uids('pages'), 'deleted pages 3, 7, 21 go; 9 and 19 stay (protected rows), 5 (live page 6 below it); live 8 (moved away) stays');
        // Elements: 11 live, 17 on the moved page, 23 live on site B. 15 (live, on deleted page 3) and 22 (live, on
        // deleted page 21) go with their pages. 14, the live translation of the deleted 13, is not taken along by
        // DataHandler: step b removes translations whose original is gone (next test).
        self::assertSame([11, 17, 18, 23], $this->uids('tt_content', 'deleted = 0'), 'deleted elements, their translations and everything on deleted pages go');
        self::assertSame([], $this->uids('tx_cleanupfixture_item'), 'inline children of a removed element go');
        self::assertSame([], $this->uids('sys_file_reference'), 'file references of a removed element go');
        self::assertSame([1], $this->uids('sys_file'), 'the file itself stays');
        self::assertSame([300], $this->uids('sys_category'), 'the category stays');
        self::assertSame(
            [[300, 11]],
            array_map(static fn(array $row): array => [(int)$row['uid_local'], (int)$row['uid_foreign']], $this->connection()->executeQuery('SELECT uid_local, uid_foreign FROM sys_category_record_mm ORDER BY uid_foreign')->fetchAllAssociative()),
            'the MM row of the removed element goes, the live element keeps its category'
        );
        self::assertSame(0, $this->countRows('tx_cleanupfixture_links_mm'), 'the group MM row of the removed element goes');
        self::assertSame([400, 401], $this->uids('sys_template'), 'TypoScript records are never removed');
        self::assertSame([500, 501], $this->uids('tx_powermail_domain_model_mail'), 'deleted mail 502 goes; 500 (live answer) and 501 (live) stay');
        self::assertSame([511], $this->uids('tx_powermail_domain_model_answer'), 'deleted answers go (deleted-only), the live answer 511 and its mail stay');
        self::assertSame([1, 3], array_values(array_intersect($this->uids('be_users'), [1, 2, 3])), 'deleted backend user 2 goes');

        self::assertSame(1, $this->countRows('sys_history'), 'no history row is written');
        self::assertSame(1, $this->countRows('sys_log'), 'no log row is written');
        self::assertSame([['uid' => 14, 'deleted' => 1]], $this->connection()->executeQuery('SELECT uid, deleted FROM tt_content WHERE uid = 14')->fetchAllAssociative(), 'DataHandler soft-deletes the translation of the removed original; steps a (next run) or b remove it');

        // The cleanup applies DataHandler's collected index changes itself (it calls deleteAction() outside
        // process_cmdmap(), which would apply them): step a alone leaves a consistent index.
        self::assertSame([], $this->get(ReferenceIndex::class)->updateIndex(true)['errors'], 'the reference index is consistent after step a alone');
        self::assertSame([], $this->staleIndexRows());
        $result = $this->cleanup(['--execute' => true, '--step' => ['rebuild'], '--quick-refindex' => true]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame([], $this->get(ReferenceIndex::class)->updateIndex(true)['errors'], 'the reference index is consistent after steps a and f (--quick-refindex)');
        self::assertSame([], $this->staleIndexRows());
        self::assertSame(1, $this->countRows('sys_history'));
        self::assertSame(1, $this->countRows('sys_log'));
    }

    public function testTheLiveTranslationOfADeletedOriginalGoesInStepB(): void
    {
        $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        self::assertContains(14, $this->uids('tt_content'));

        $result = $this->cleanup(['--execute' => true, '--step' => ['orphans']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertNotContains(14, $this->uids('tt_content'), 'translation 14 of the removed original 13 goes');
        self::assertContains(11, $this->uids('tt_content'));
        self::assertSame(1, $this->countRows('sys_history'));
        self::assertSame(1, $this->countRows('sys_log'));
    }

    /**
     * A deleted page can have a live subpage below it (an editor restored the
     * subpage from the recycler, or a script wrote it). The rule: nothing live
     * is removed.
     */
    public function testALiveSubpageBelowADeletedPageIsNotRemoved(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertContains(6, $this->uids('pages'), 'live page 6 below deleted page 5 stays');
        self::assertContains(18, $this->uids('tt_content'), 'live element 18 on live page 6 stays');
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
    }
}
