<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Both snapshot builders (make-public-snapshot.sh, sync-coolify.sh
 * publish-snapshot) call snapshot_require_anonymised_addresses from
 * Build/Scripts/lib/public-snapshot.sh before they export anything. The
 * runner below stands in for `ddev exec` / `ssh … docker exec`: it prints what
 * `sitepackage:addresses:anonymise --dry-run` would print.
 */
final class SnapshotAddressGateTest extends TestCase
{
    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private static function gate(string $runnerOutput, int $runnerExit = 0): array
    {
        $library = dirname(__DIR__, 3) . '/Build/Scripts/lib/public-snapshot.sh';
        $script = 'set -euo pipefail; . "$1"; '
            . 'fake() { printf "%s" "$FAKE_OUTPUT"; return "$FAKE_EXIT"; }; '
            . 'snapshot_require_anonymised_addresses fake';
        $process = proc_open(
            ['bash', '-c', $script, 'gate', $library],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            ['FAKE_OUTPUT' => $runnerOutput, 'FAKE_EXIT' => (string)$runnerExit, 'PATH' => (string)getenv('PATH')]
        );
        self::assertIsResource($process);
        $out = (string)stream_get_contents($pipes[1]);
        $err = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $out, $err];
    }

    public function testAllFictionalPasses(): void
    {
        [$exit, $out] = self::gate(
            "[dry run] tt_address: 4813 records, 4813 fictional (kept), 0 selected, 0 to change\n"
            . "status: nothing real left: no selected record holds a value to search for\n"
        );
        self::assertSame(0, $exit);
        self::assertStringContainsString('all fictional', $out);
    }

    public function testRealRecordsRefuse(): void
    {
        [$exit, , $err] = self::gate(
            "[dry run] tt_address: 4813 records, 300 fictional (kept), 4513 selected, 4513 to change\n"
            . "  field email               586\nstatus: dry run: nothing changed\n"
        );
        self::assertSame(1, $exit);
        self::assertStringContainsString('Refusing to build the snapshot: 4513 address records are real', $err);
        self::assertSame(1, substr_count(trim($err), "\n") + 1, 'one sentence');
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function unusableAnswers(): array
    {
        return [
            'command missing' => ["\n  Command \"sitepackage:addresses:anonymise\" is not defined.\n", 1],
            'no TYPO3 at all' => ["sh: vendor/bin/typo3: not found\n", 127],
            'no output' => ['', 0],
            'a write run, not a dry run' => ["tt_address: 10 records, 10 fictional (kept), 0 selected, 0 changed\n", 0],
        ];
    }

    #[DataProvider('unusableAnswers')]
    public function testAMissingOrUnreadableCommandRefuses(string $output, int $exitCode): void
    {
        [$exit, , $err] = self::gate($output, $exitCode);
        self::assertSame(1, $exit);
        self::assertStringContainsString('is missing or did not report its count', $err);
    }

    public function testBothBuildersCallTheGateBeforeExporting(): void
    {
        $root = dirname(__DIR__, 3);
        $local = (string)file_get_contents($root . '/Build/Scripts/make-public-snapshot.sh');
        self::assertLessThan(
            strpos($local, 'mysqldump'),
            strpos($local, 'snapshot_require_anonymised_addresses ddev exec')
        );
        $remote = (string)file_get_contents($root . '/Build/Scripts/sync-coolify.sh');
        $function = substr($remote, (int)strpos($remote, 'publish_snapshot() {'));
        self::assertLessThan(
            strpos($function, 'remote-publish.sh'),
            strpos($function, 'snapshot_require_anonymised_addresses')
        );
    }
}
