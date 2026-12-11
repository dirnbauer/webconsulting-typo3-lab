<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Build/Scripts/check-publishable.sh, run in a throw-away Git repository that
 * holds the script, an allow list and the files of each case. Every sample is
 * made up; the addresses are from the documentation ranges unless a public one
 * is the point of the case.
 */
final class CheckPublishableTest extends TestCase
{
    private string $repository = '';

    protected function setUp(): void
    {
        $this->repository = sys_get_temp_dir() . '/check-publishable-' . bin2hex(random_bytes(4));
        mkdir($this->repository . '/Build/Scripts', 0777, true);
        copy(dirname(__DIR__, 3) . '/Build/Scripts/check-publishable.sh', $this->repository . '/Build/Scripts/check-publishable.sh');
        $this->exec(['git', 'init', '-q']);
        $this->write('README.md', "A clean file.\n");
        $this->allow('');
    }

    /**
     * The script names its own patterns; the shipped list exempts it the same way.
     */
    private function allow(string $entries): void
    {
        $this->write('Build/publishable-allowlist.tsv', "*\tBuild/Scripts/check-publishable\\.sh\t*\tthe guard's own patterns\n" . $entries);
    }

    protected function tearDown(): void
    {
        $this->exec(['rm', '-rf', $this->repository]);
    }

    /**
     * @param list<string> $command
     * @return array{0: int, 1: string, 2: string}
     */
    private function exec(array $command): array
    {
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->repository);
        self::assertIsResource($process);
        $out = (string)stream_get_contents($pipes[1]);
        $err = (string)stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $out, $err];
    }

    private function write(string $path, string $content): void
    {
        $file = $this->repository . '/' . $path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }
        file_put_contents($file, $content);
    }

    /**
     * @return array{0: int, 1: string, 2: string}
     */
    private function check(): array
    {
        return $this->exec(['bash', 'Build/Scripts/check-publishable.sh']);
    }

    public function testACleanTreePasses(): void
    {
        $this->write('docs/notes.md', "See ~/projects/example, 192.0.2.10, 10.0.0.1 and version ~2.3.0.4 or /14.2.0.0/.\n");
        [$exit, $out] = $this->check();
        self::assertSame(0, $exit, $out);
        self::assertStringContainsString('no findings', $out);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function findings(): array
    {
        return [
            'Playwright trace' => ['report/data/trace.zip', 'x', 'playwright-trace'],
            'trace viewer' => ['report/trace/sw.bundle.js', 'x', 'playwright-trace'],
            'HAR' => ['capture.har', '{}', 'har'],
            'database dump' => ['backup/site.sql.gz', 'x', 'database-dump'],
            'plain SQL dump' => ['dump.sql', 'INSERT', 'database-dump'],
            'bytecode' => ['tool/__pycache__/x.cpython-312.pyc', 'x', 'python-bytecode'],
            'Finder file' => ['docs/.DS_Store', 'x', 'ds-store'],
            'archive' => ['files/fileadmin.tar.gz', 'x', 'archive'],
            'home folder' => ['docs/a.md', "open /Users/someone/projects/x\n", 'home-path'],
            'backup folder' => ['docs/b.md', "copied to ~/lab-backups/2026-01-01/\n", 'backup-folder'],
            'purge folder' => ['docs/c.md', "see ~/projects/history-purge/list\n", 'backup-folder'],
            'public IPv4' => ['docs/d.md', "ssh to 8.8.4.4 first\n", 'ipv4'],
            'root at a host' => ['docs/e.md', "ssh root@server.example\n", 'root-at'],
            'backend token' => ['docs/f.md', "/typo3/module/web/layout?token=0123456789abcdef0123&id=1\n", 'backend-token'],
            'internal report path' => ['docs/g.md', "details in docs/reports/x.md\n", 'reports-path'],
        ];
    }

    #[DataProvider('findings')]
    public function testEachKindIsFound(string $path, string $content, string $rule): void
    {
        $this->write($path, $content);
        [$exit, $out, $err] = $this->check();
        self::assertSame(1, $exit, $out . $err);
        self::assertStringContainsString($rule . "\t" . $path, $out);
        self::assertStringContainsString('1 finding(s)', $err);
    }

    public function testTheMatchedTextIsNeverPrinted(): void
    {
        $this->write('docs/d.md', "ssh to 8.8.4.4 first\n");
        [, $out, $err] = $this->check();
        self::assertStringNotContainsString('8.8.4.4', $out . $err);
        self::assertStringContainsString("ipv4\tdocs/d.md:1", $out);
    }

    public function testTrackedAndUntrackedFilesCountButIgnoredOnesDoNot(): void
    {
        $this->write('.gitignore', "private/\n");
        $this->write('private/dump.sql', 'INSERT');
        $this->write('tracked.har', '{}');
        $this->exec(['git', 'add', 'tracked.har']);
        $this->write('untracked.har', '{}');
        [$exit, $out] = $this->check();
        self::assertSame(1, $exit);
        self::assertStringContainsString("har\ttracked.har", $out);
        self::assertStringContainsString("har\tuntracked.har", $out);
        self::assertStringNotContainsString('private/dump.sql', $out);
    }

    public function testTheAllowListExemptsByRulePathAndMatch(): void
    {
        $this->allow("# comment\n"
            . "archive\tfixtures/sample\\.zip\t*\ta fixture the tests unpack\n"
            . "ipv4\tdocs/d\\.md\t8\\.8\\.4\\.4\ta public resolver named on purpose\n");
        $this->write('fixtures/sample.zip', 'x');
        $this->write('fixtures/other.zip', 'x');
        $this->write('docs/d.md', "8.8.4.4 and 1.1.1.1\n");
        [$exit, $out] = $this->check();
        self::assertSame(1, $exit);
        self::assertStringNotContainsString('fixtures/sample.zip', $out);
        self::assertStringContainsString("archive\tfixtures/other.zip", $out);
        self::assertSame(1, substr_count($out, "ipv4\tdocs/d.md:1"), 'only the address that is not allowed');
    }

    public function testAnEntryWithoutAReasonIsRejected(): void
    {
        $this->write('Build/publishable-allowlist.tsv', "archive\tx\\.zip\t*\t\n");
        [$exit, , $err] = $this->check();
        self::assertSame(2, $exit);
        self::assertStringContainsString('needs four tab-separated fields', $err);
    }

    public function testTheLabItselfHasNoFindingOutsideItsAllowList(): void
    {
        // The real check over the real repository is the `publishable` suite of
        // Build/Scripts/runTests.sh; here only the shipped allow list is parsed.
        $list = (string)file_get_contents(dirname(__DIR__, 3) . '/Build/publishable-allowlist.tsv');
        foreach (explode("\n", $list) as $number => $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                continue;
            }
            $fields = explode("\t", $line);
            self::assertCount(4, $fields, 'line ' . ($number + 1));
            self::assertNotSame('', trim($fields[3]), 'reason on line ' . ($number + 1));
        }
    }
}
