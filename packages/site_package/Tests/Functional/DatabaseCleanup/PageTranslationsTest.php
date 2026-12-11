<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

/**
 * Page translations in step a (rehearsal on production's data, finding 2:
 * "DataHandler left 30 of 130 pages row(s) in place", exit 1, though nothing
 * was wrong). The 30 were flagged-deleted translations whose original page no
 * longer existed; DataHandler does not delete those and says nothing. Step a
 * now leaves them to step b, which removes translations without original.
 *
 *   1  root (live)
 *   2  folder (live)
 *   30 deleted page, 31 its deleted translation (higher uid)
 *   40 deleted page, 39 its deleted translation (lower uid)
 *   50 deleted page, 51 its live translation (goes along with its original)
 *   60 deleted page with a deleted subpage 61 and that one's deleted translation 62
 *   71, 72 deleted translations of page 79, which does not exist (the production case)
 *   73 live translation of 79 (step b's case already before)
 */
final class PageTranslationsTest extends CleanupTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $page = static fn(int $uid, int $pid, int $deleted, array $more = []): array => ['uid' => $uid, 'pid' => $pid, 'title' => 'Page ' . $uid, 'doktype' => 1, 'deleted' => $deleted] + $more;
        $translation = static fn(int $uid, int $pid, int $deleted, int $original): array => $page($uid, $pid, $deleted, ['sys_language_uid' => 1, 'l10n_parent' => $original]);
        foreach ([
            $page(1, 0, 0, ['is_siteroot' => 1]), $page(2, 1, 0),
            $page(30, 2, 1), $translation(31, 2, 1, 30),
            $page(40, 2, 1), $translation(39, 2, 1, 40),
            $page(50, 2, 1), $translation(51, 2, 0, 50),
            $page(60, 2, 1), $page(61, 60, 1), $translation(62, 60, 1, 61),
            $translation(71, 2, 1, 79), $translation(72, 2, 1, 79), $translation(73, 2, 0, 79),
        ] as $row) {
            $this->insert('pages', $row);
        }
    }

    public function testStepAEndsWithExitZeroAndTakesTheTranslationsAlong(): void
    {
        $result = $this->cleanup(['--execute' => true, '--step' => ['deleted'], '--backup-confirmed' => true], 'Production');

        self::assertSame(0, $result['status'], $result['output']);
        self::assertStringNotContainsString('DataHandler left', $result['output']);
        self::assertSame([1, 2, 71, 72, 73], $this->uids('pages'), 'every deleted page and every translation of one goes in step a; translations without original wait for step b');
        self::assertStringContainsString('Left to step b', $result['output']);
        self::assertStringContainsString('pages 2', $result['output']);

        $orphans = $this->cleanup(['--execute' => true, '--step' => ['orphans'], '--backup-confirmed' => true], 'Production');
        self::assertSame(0, $orphans['status'], $orphans['output']);
        self::assertSame([1, 2], $this->uids('pages'));
    }

    public function testTheDryRunTotalsEqualWhatExecuteRemoves(): void
    {
        $this->assertDryRunTotalsMatchExecute();
    }
}
