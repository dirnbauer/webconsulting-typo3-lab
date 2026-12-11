<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\SitePackage\DatabaseCleanup\TableMetrics;

/**
 * Step h "reclaim" (rehearsal on production's data, finding 3: step f optimised
 * only the tables that shrank in its own call; run one step per call, the
 * space of steps a–e stayed allocated, 2.0 GB).
 *
 *   page 2 live with elements 10, 11 (deleted) and 12 (live); a deleted redirect
 */
final class ReclaimTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Page 2']);
        foreach ([10 => 1, 11 => 1, 12 => 0] as $uid => $deleted) {
            $this->insert('tt_content', ['uid' => $uid, 'pid' => 2, 'CType' => 'text', 'deleted' => $deleted]);
        }
        $this->insert('sys_redirect', ['uid' => 1, 'pid' => 0, 'deleted' => 1, 'source_host' => '*', 'source_path' => '/old', 'target' => '/']);
    }

    /**
     * @return array<string, string> table => the row of the step's table
     */
    private function reclaimed(string $markdown): array
    {
        $section = strstr($markdown, '## h) Reclaim space');
        $tables = [];
        foreach (explode("\n", $section === false ? '' : $section) as $line) {
            if (preg_match('/^\| ([a-z0-9_]+) \| (.*)$/', $line, $match) === 1 && $match[1] !== 'Table') {
                $tables[$match[1]] = $match[2];
            }
            if (str_starts_with($line, '## ') && !str_starts_with($line, '## h)')) {
                break;
            }
        }
        ksort($tables);

        return $tables;
    }

    public function testTheDryRunListsWhatExecuteRebuildsWithLockAndTime(): void
    {
        $dryReport = Environment::getVarPath() . '/db-cleanup/reclaim-dry.md';
        $runReport = Environment::getVarPath() . '/db-cleanup/reclaim-run.md';
        @unlink($dryReport);
        @unlink($runReport);

        $dry = $this->cleanup(['--report' => $dryReport]);
        self::assertSame(0, $dry['status'], $dry['output']);
        $planned = $this->reclaimed((string)file_get_contents($dryReport));
        self::assertArrayHasKey('tt_content', $planned);
        self::assertArrayHasKey('sys_redirect', $planned);
        self::assertStringContainsString('this run removes 2 row(s)', $planned['tt_content']);
        self::assertStringContainsString('NONE (reads and writes go on)', $planned['tt_content']);

        $run = $this->cleanup(['--execute' => true, '--report' => $runReport]);
        self::assertSame(0, $run['status'], $run['output']);
        $markdown = (string)file_get_contents($runReport);
        $done = $this->reclaimed($markdown);
        self::assertSame(array_keys($planned), array_keys($done), 'the dry run named the tables the run rebuilt');
        self::assertStringContainsString('this run removed 2 row(s)', $done['tt_content']);
        self::assertMatchesRegularExpression('/\| \d+\.\d \| \d+\.\d \|$/', '| ' . $done['tt_content'], 'expected and measured seconds');
        self::assertStringContainsString('ALGORITHM=INPLACE', $markdown);
        self::assertStringContainsString('Free space in these tables', $markdown);
    }

    public function testTheStepCanBeSkippedAndRunsAlone(): void
    {
        $skipped = $this->cleanup(['--execute' => true, '--skip' => ['reclaim']]);
        self::assertSame(0, $skipped['status'], $skipped['output']);
        self::assertStringNotContainsString('h) Reclaim space', $skipped['output']);

        // Alone, in a call of its own, nothing of this run shrank and the
        // fixture tables have far less than 10 MB free: nothing to do.
        $alone = $this->cleanup(['--execute' => true, '--step' => ['reclaim'], '--backup-confirmed' => true], 'Production');
        self::assertSame(0, $alone['status'], $alone['output']);
        self::assertStringContainsString('h) Reclaim space', $alone['output']);
        self::assertStringContainsString('Nothing to do.', $alone['output']);
    }

    public function testATableWithAFulltextIndexIsRebuiltWithASharedLock(): void
    {
        $connection = $this->connection();
        $connection->executeStatement('CREATE TABLE tx_reclaim_fulltext (uid INT UNSIGNED NOT NULL PRIMARY KEY, body TEXT, FULLTEXT KEY body (body)) ENGINE=InnoDB');
        try {
            $tables = $this->get(TableMetrics::class)->tablesWithoutOnlineRebuild();
            self::assertArrayHasKey('tx_reclaim_fulltext', $tables);
            self::assertArrayNotHasKey('tt_content', $tables);
            // The statement the step runs for such a table is accepted by the server.
            $connection->executeStatement('ALTER TABLE tx_reclaim_fulltext FORCE, ALGORITHM=INPLACE, LOCK=SHARED');
        } finally {
            $connection->executeStatement('DROP TABLE tx_reclaim_fulltext');
        }
    }
}
