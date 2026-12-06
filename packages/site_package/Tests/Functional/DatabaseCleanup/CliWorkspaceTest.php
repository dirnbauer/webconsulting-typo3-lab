<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup\Support\StoredWorkspaceProbe;

/**
 * The cleanup's choice of workspace lives in its own process (lab, 2026-12-06:
 * _cli_ was stored in workspace 4 from 05:41 to 06:00; a film seeder started
 * meanwhile wrote 64 drafts there, and the cleanup that logged in at 05:41
 * removed nothing: DataHandler, sitting in workspace 4, left all 12,517 rows).
 *
 *   live workspace 1; live elements 50, 55 on page 2; 51 a version of 50 in workspace 1 (stays);
 *   54 a version of 55 in workspace 1, flagged deleted: step a discards it inside workspace 1;
 *   60 a live element flagged deleted: step a removes it in live
 */
final class CliWorkspaceTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Page 2']);
        $this->insert('sys_workspace', ['uid' => 1, 'pid' => 0, 'title' => 'Staging']);
        $content = static fn(int $uid, array $more = []): array => ['uid' => $uid, 'pid' => 2, 'CType' => 'text', 'header' => 'Element ' . $uid] + $more;
        $this->insert('tt_content', $content(50));
        $this->insert('tt_content', $content(55));
        $this->insert('tt_content', $content(60, ['deleted' => 1]));
        $this->insert('tt_content', $content(51, ['t3ver_wsid' => 1, 't3ver_oid' => 50]));
        $this->insert('tt_content', $content(54, ['t3ver_wsid' => 1, 't3ver_oid' => 55, 'deleted' => 1]));
        StoredWorkspaceProbe::$seen = [];
        StoredWorkspaceProbe::$kill = false;
        $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['storedWorkspaceProbe'] = StoredWorkspaceProbe::class;
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['storedWorkspaceProbe']);
        StoredWorkspaceProbe::$kill = false;
        parent::tearDown();
    }

    private function storedWorkspace(): int
    {
        return (int)$this->connection('be_users')->select(['workspace_id'], 'be_users', ['username' => '_cli_'])->fetchOne();
    }

    private function secondBootstrapWorkspace(): int
    {
        $previous = $GLOBALS['BE_USER'] ?? null;
        try {
            $user = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(CommandLineUserAuthentication::class);
            $GLOBALS['BE_USER'] = $user;
            $user->authenticate();
            return (int)$user->workspace;
        } finally {
            $GLOBALS['BE_USER'] = $previous;
        }
    }

    public function testWhileTheCleanupDiscardsInAWorkspaceASecondProcessStartsInLive(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame([50, 51, 55], $this->uids('tt_content'), 'version 54 discarded in workspace 1, element 60 removed in live');

        self::assertCount(1, StoredWorkspaceProbe::$seen, 'the probe ran during the discard');
        self::assertSame(['own' => 1, 'stored' => 0, 'second' => 0], StoredWorkspaceProbe::$seen[0], 'the cleanup sits in workspace 1, the stored user and a second process stay in live');
        self::assertSame(0, $this->storedWorkspace());
        self::assertSame(0, $this->secondBootstrapWorkspace());
    }

    public function testAKillInTheMiddleOfTheDiscardLeavesTheUserInLive(): void
    {
        StoredWorkspaceProbe::$kill = true;
        try {
            $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
            self::fail('the probe stops the run');
        } catch (\RuntimeException $exception) {
            self::assertSame(1765000002, $exception->getCode());
        }

        self::assertSame(1, StoredWorkspaceProbe::$seen[0]['own'] ?? null, 'stopped inside workspace 1');
        self::assertSame(0, $this->storedWorkspace(), 'nothing about the user was written');
        self::assertSame(0, $this->secondBootstrapWorkspace(), 'a process starting after the kill works in live');
    }

    public function testAUserLeftInAWorkspaceByAnotherProcessDoesNotStopTheCleanup(): void
    {
        $this->connection('be_users')->update('be_users', ['workspace_id' => 1], ['username' => '_cli_']);
        $report = Environment::getVarPath() . '/db-cleanup/cli-workspace.md';
        @unlink($report);

        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted'], '--report' => $report]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame([50, 51, 55], $this->uids('tt_content'), 'element 60 removed in live, not turned into a draft in workspace 1');
        self::assertSame(0, $this->countRows('tt_content', 't3ver_wsid = 1 AND t3ver_state = 2'), 'no delete placeholder');
        self::assertStringContainsString('stored in workspace 1', (string)file_get_contents($report));
        self::assertSame(1, $this->storedWorkspace(), 'the cleanup does not write the shared user, not even to repair it');
    }
}
