<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

/**
 * Step c "workspaces" (and the version path of step a) against a real database.
 *
 * Workspace 1 "Staging" is live, workspace 2 "Old" is deleted, workspace 3 does not exist.
 * Live elements 50–57 on page 2.
 *
 *   ws 1:  51 changed version of 50       (stays)
 *          60 new element (state 1)       (stays)
 *          61 delete placeholder of 56    (stays)
 *          62 moved version of 57 (state 4, to page 3) (stays)
 *          54 version of 55, flagged deleted: step a discards it in workspace 1, 55 stays live
 *   ws 2:  52 changed version of 50, 63 new element, 64 delete placeholder of 56,
 *          65 moved version of 57: all discarded, the live elements stay where they are
 *   ws 3:  53 changed version of 50: discarded (its workspace does not exist)
 */
final class WorkspacesTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Page 2']);
        $this->insert('pages', ['uid' => 3, 'pid' => 1, 'title' => 'Page 3']);
        $this->insert('sys_workspace', ['uid' => 1, 'pid' => 0, 'title' => 'Staging']);
        $this->insert('sys_workspace', ['uid' => 2, 'pid' => 0, 'title' => 'Old', 'deleted' => 1]);
        $content = static fn(int $uid, int $pid, array $more = []): array => ['uid' => $uid, 'pid' => $pid, 'CType' => 'text', 'header' => 'Element ' . $uid] + $more;
        foreach ([50, 55, 56, 57] as $uid) {
            $this->insert('tt_content', $content($uid, 2));
        }
        foreach ([
            $content(51, 2, ['t3ver_wsid' => 1, 't3ver_oid' => 50, 'header' => 'Changed in 1']),
            $content(60, 2, ['t3ver_wsid' => 1, 't3ver_state' => 1]),
            $content(61, 2, ['t3ver_wsid' => 1, 't3ver_oid' => 56, 't3ver_state' => 2]),
            $content(62, 3, ['t3ver_wsid' => 1, 't3ver_oid' => 57, 't3ver_state' => 4]),
            $content(54, 2, ['t3ver_wsid' => 1, 't3ver_oid' => 55, 'deleted' => 1]),
            $content(52, 2, ['t3ver_wsid' => 2, 't3ver_oid' => 50, 'header' => 'Changed in 2']),
            $content(63, 2, ['t3ver_wsid' => 2, 't3ver_state' => 1]),
            $content(64, 2, ['t3ver_wsid' => 2, 't3ver_oid' => 56, 't3ver_state' => 2]),
            $content(65, 3, ['t3ver_wsid' => 2, 't3ver_oid' => 57, 't3ver_state' => 4]),
            $content(53, 2, ['t3ver_wsid' => 3, 't3ver_oid' => 50, 'header' => 'Changed in 3']),
        ] as $row) {
            $this->insert('tt_content', $row);
        }
    }

    public function testThePlanSeparatesLiveFromDeadWorkspaces(): void
    {
        $plan = $this->planner()->workspaces();
        self::assertSame([2 => 'Old'], $plan['deleted']);
        self::assertSame(['tt_content' => [52, 53, 63, 64, 65]], $plan['versions']);
        self::assertSame(['tt_content' => 5], $plan['kept'][1]['versions'], 'the five rows of the live workspace are listed as kept');
    }

    public function testADeletedVersionIsDiscardedInItsOwnWorkspace(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertNotContains(54, $this->uids('tt_content'), 'version 54 is discarded');
        self::assertSame(1, $this->countRows('tt_content', 'uid = 55 AND deleted = 0'), 'its live element 55 stays live');
        self::assertSame([51, 60, 61, 62], $this->uids('tt_content', 't3ver_wsid = 1'), 'the other versions of workspace 1 stay');
        self::assertSame(0, $this->countRows('sys_history') + $this->countRows('sys_log'));
    }

    public function testExecuteDiscardsTheVersionsOfDeletedAndMissingWorkspacesOnly(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['workspaces']]);

        self::assertSame([51, 54, 60, 61, 62], $this->uids('tt_content', 't3ver_wsid = 1'), 'versions of the live workspace stay (54, flagged deleted, is step a\'s)');
        self::assertSame([50, 55, 56, 57], $this->uids('tt_content', 't3ver_wsid = 0'), 'live elements stay');
        self::assertSame([2, 2, 2, 2], array_map('intval', $this->connection()->executeQuery('SELECT pid FROM tt_content WHERE uid IN (50, 55, 56, 57) ORDER BY uid')->fetchFirstColumn()), 'the moved element 57 stays on its live page');
        self::assertSame(1, $this->countRows('tt_content', 'uid = 50 AND header = \'Element 50\''), 'the live element keeps its own content');
        self::assertSame(0, $this->countRows('sys_history') + $this->countRows('sys_log'));
        self::assertSame([], $this->uids('tt_content', 't3ver_wsid IN (2, 3)'), 'versions of the deleted workspace 2 and of the missing workspace 3 are discarded');
        self::assertSame([1], $this->uids('sys_workspace'), 'the deleted workspace goes');
        self::assertSame(0, $result['status'], $result['output']);
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
    }
}
