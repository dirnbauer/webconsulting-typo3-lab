<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use Webconsulting\SitePackage\Command\DatabaseCleanupCommand;
use Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup\Support\InterruptingHook;

/**
 * A killed step a leaves at most one batch of reference-index rows stale
 * (rehearsal on production's data, finding 5: the index changes were applied
 * once at the end of the step, so the killed first run left the index rows
 * of all 65,031 rows it had removed).
 *
 *   520 deleted elements on page 2, each with an index row (as production's
 *   stale index had them); the run is stopped after 510 deletes.
 */
final class InterruptedIndexTest extends CleanupTestCase
{
    private const ELEMENTS = 520;

    private const STOP_AFTER = 510;

    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Root', 'is_siteroot' => 1]);
        $this->insert('pages', ['uid' => 2, 'pid' => 1, 'title' => 'Page 2']);
        $this->insert('tt_content', ['uid' => 1, 'pid' => 2, 'CType' => 'text']);
        for ($uid = 1001; $uid < 1001 + self::ELEMENTS; $uid++) {
            $this->insert('tt_content', ['uid' => $uid, 'pid' => 2, 'CType' => 'text', 'deleted' => 1, 'tx_cleanupfixture_related' => '1']);
            $this->insert('sys_refindex', [
                'hash' => md5('stale' . $uid), 'tablename' => 'tt_content', 'recuid' => $uid, 'field' => 'tx_cleanupfixture_related',
                'workspace' => 0, 'ref_table' => 'tt_content', 'ref_uid' => 1,
            ]);
        }
    }

    protected function tearDown(): void
    {
        InterruptingHook::disarm();
        unset($GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['cleanupInterruption']);
        parent::tearDown();
    }

    public function testAKilledStepLeavesAtMostOneBatchOfIndexRows(): void
    {
        self::assertSame(500, DatabaseCleanupCommand::REFERENCE_INDEX_BATCH);
        $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['cleanupInterruption'] = InterruptingHook::class;
        InterruptingHook::arm(self::STOP_AFTER);
        try {
            $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
            self::fail('the hook stops the run');
        } catch (\RuntimeException $exception) {
            self::assertSame(1764950001, $exception->getCode());
        }
        InterruptingHook::disarm();

        self::assertSame(1 + self::ELEMENTS - self::STOP_AFTER, $this->countRows('tt_content'), '510 elements went before the stop');
        self::assertSame(
            self::ELEMENTS - 500,
            $this->countRows('sys_refindex'),
            'the index rows of the first batch of 500 are gone; the 10 removed after it and the 10 not reached keep theirs until the next run'
        );

        $again = $this->cleanup(['--execute' => true, '--step' => ['deleted']]);
        self::assertSame(0, $again['status'], $again['output']);
        self::assertSame(10, $this->countRows('sys_refindex', 'recuid > 1000'), 'the next run removes the rest with their index rows; the 10 removed after the last batch of the stopped run are gone, so only step f sees their rows');

        $rebuild = $this->cleanup(['--execute' => true, '--step' => ['rebuild'], '--quick-refindex' => true]);
        self::assertSame(0, $rebuild['status'], $rebuild['output']);
        self::assertSame(0, $this->countRows('sys_refindex', 'recuid > 1000'));
    }
}
