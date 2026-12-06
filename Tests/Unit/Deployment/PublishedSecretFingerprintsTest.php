<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;

/**
 * Build/Scripts/check-published-secrets.sh compares what the lab uses with the
 * fingerprints in Build/Scripts/lib/published-secret-fingerprints.tsv
 * (NAME, LENGTH, SHA256: three columns, nothing about where a value was seen).
 * The values fed to the script below are made up; the matching rows reuse a
 * fingerprint from the file, never a value.
 */
final class PublishedSecretFingerprintsTest extends TestCase
{
    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }

    /**
     * @return array<string, array{length: string, sha: string}>
     */
    private static function rows(): array
    {
        $rows = [];
        $lines = file(self::root() . '/Build/Scripts/lib/published-secret-fingerprints.tsv', FILE_IGNORE_NEW_LINES);
        self::assertIsArray($lines);
        foreach ($lines as $line) {
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $columns = explode("\t", $line);
            self::assertCount(3, $columns, 'NAME, LENGTH, SHA256 and nothing else: ' . $columns[0]);
            $rows[$columns[0]] = ['length' => $columns[1], 'sha' => $columns[2]];
        }

        return $rows;
    }

    public function testEveryRowIsANameALengthAndAFingerprint(): void
    {
        $rows = self::rows();
        self::assertNotEmpty($rows);
        foreach ($rows as $name => $row) {
            self::assertMatchesRegularExpression('/^[A-Z][A-Z0-9_]+$/', $name);
            self::assertMatchesRegularExpression('/^[1-9][0-9]*$/', $row['length']);
            self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $row['sha']);
        }
    }

    public function testTheFileNamesNoSource(): void
    {
        $text = (string)file_get_contents(self::root() . '/Build/Scripts/lib/published-secret-fingerprints.tsv');
        self::assertDoesNotMatchRegularExpression('/\bcommit\b|\bLFS\b|PUBLISHED IN|github\.com|\b[0-9a-f]{8}\b(?![0-9a-f])/i', $text);
    }

    public function testEveryNameIsOneTheFingerprintScriptReports(): void
    {
        $script = (string)file_get_contents(self::root() . '/Build/Scripts/lib/secret-fingerprints.php');
        foreach (array_keys(self::rows()) as $name) {
            self::assertStringContainsString("'" . $name . "'", $script);
        }
    }

    /**
     * @return array{0: int, 1: string}
     */
    private static function check(string $input): array
    {
        $process = proc_open(
            ['bash', self::root() . '/Build/Scripts/check-published-secrets.sh', '--stdin'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        self::assertIsResource($process);
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $out = (string)stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $out];
    }

    public function testAPublishedSecretFailsTheCheck(): void
    {
        $row = self::rows()['TYPO3_ENCRYPTION_KEY'];
        [$exit, $out] = self::check("TYPO3_ENCRYPTION_KEY\tenv\t{$row['length']}\t{$row['sha']}\n");
        self::assertSame(1, $exit);
        self::assertStringContainsString('PUBLISHED - replace it', $out);
        self::assertStringNotContainsString($row['sha'], $out);
    }

    public function testAnIdentifierIsReportedButDoesNotFail(): void
    {
        $row = self::rows()['TYPO3_WORKOS_CLIENT_ID'];
        [$exit, $out] = self::check("TYPO3_WORKOS_CLIENT_ID\tenv\t{$row['length']}\t{$row['sha']}\n");
        self::assertSame(0, $exit);
        self::assertStringContainsString('an identifier, not a secret', $out);
    }

    public function testAFreshValueAndAnUnsetNamePass(): void
    {
        $fresh = hash('sha256', 'made-up-value-for-the-test');
        [$exit, $out] = self::check("TYPO3_WORKOS_API_KEY\tenv\t26\t{$fresh}\nTYPO3_WORKOS_COOKIE_PASSWORD\tunset\t0\t\n");
        self::assertSame(0, $exit);
        self::assertStringContainsString('not published', $out);
        self::assertStringContainsString('not set', $out);
    }
}
