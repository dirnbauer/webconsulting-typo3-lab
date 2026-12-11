<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Core\Environment;

/**
 * The dry run's numbers are what --execute then removes, also for workspace
 * versions and for what goes along with orphaned children (rehearsal on
 * production's data, finding 6: 7 versions counted as "going along" were
 * kept, and an "at least" figure was above what went).
 *
 *   page 2 live, workspace 1 live
 *   element 10 (deleted) with inline items 100 (live) and 101 (new in workspace 1, not yet
 *     published): DataHandler deletes 100 with 10; 101 stays with its workspace (a version of 100
 *     would go with 100, and is counted)
 *   item 102 whose parent element 999 does not exist, with a file reference 202 and a
 *     translation 103: 102 is an orphaned child, 202 and 103 go along with it
 */
final class ExactCountsTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Page 2']);
        $this->insert('sys_workspace', ['uid' => 1, 'pid' => 0, 'title' => 'Staging']);
        $this->insert('tt_content', ['uid' => 10, 'pid' => 2, 'CType' => 'text', 'deleted' => 1, 'tx_cleanupfixture_items' => 1]);
        $item = fn(int $uid, int $parent, array $more = []) => $this->insert('tx_cleanupfixture_item', ['uid' => $uid, 'pid' => 2, 'title' => 'Item ' . $uid, 'foreign_table_parent_uid' => $parent] + $more);
        $item(100, 10);
        $item(101, 10, ['t3ver_wsid' => 1, 't3ver_state' => 1]);
        $item(102, 999, ['image' => 1]);
        $item(103, 0, ['sys_language_uid' => 1, 'l10n_parent' => 102]);
        $this->insert('sys_file_storage', ['uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 1]);
        $this->insert('sys_file', ['uid' => 1, 'pid' => 0, 'storage' => 1, 'identifier' => '/a.jpg', 'name' => 'a.jpg']);
        $this->insert('sys_file_reference', ['uid' => 202, 'pid' => 2, 'uid_local' => 1, 'uid_foreign' => 102, 'tablenames' => 'tx_cleanupfixture_item', 'fieldname' => 'image']);
    }

    public function testTheDryRunCountsNoLowerBoundAndNoKeptVersion(): void
    {
        $report = Environment::getVarPath() . '/db-cleanup/exact-' . $this->name() . '.md';
        @unlink($report);
        $dry = $this->cleanup(['--report' => $report]);
        self::assertSame(0, $dry['status'], $dry['output']);
        $markdown = (string)file_get_contents($report);

        self::assertMatchesRegularExpression('/^\| tx_cleanupfixture_item \| 4 \| 3 \|/m', $markdown, '100 with its parent, 102 orphaned, 103 its translation; not the version 101');
        self::assertMatchesRegularExpression('/^\| sys_file_reference \| 1 \| 1 \|/m', $markdown, 'the file reference of the orphaned child, counted exactly');
        self::assertStringNotContainsString('children of orphaned children are not counted', $markdown);
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
        self::assertSame([101], $this->uids('tx_cleanupfixture_item'), 'the version stays with its workspace');
    }
}
