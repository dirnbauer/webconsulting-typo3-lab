<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\ContentAudit;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\ContentAudit\Canon;
use Webconsulting\SitePackage\ContentAudit\CanonChecker;
use Webconsulting\SitePackage\ContentAudit\FieldRole;
use Webconsulting\SitePackage\ContentAudit\Finding;

/**
 * canon.local.yaml (git-ignored, beside canon.yaml) holds patterns that must
 * not be published themselves; Canon::fromFile() merges it when it exists.
 * Every street and number below is made up.
 */
final class CanonLocalTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/canon-local-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
        file_put_contents($this->directory . '/canon.yaml', <<<'YAML'
            version: 1
            limits:
              hard: { headline: { chars: 60 } }
            forbidden:
              - { pattern: '\bshared\s+rule\b', message: 'from the shared canon' }
            banned:
              hard: ['world-class']
              soft: ['seamless']
            spelling_uk: { color: colour }
            sites:
              camp: { root: 5, language: de, address: ihr }
            YAML);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->directory);
    }

    private function writeLocal(string $yaml): void
    {
        file_put_contents($this->directory . '/canon.local.yaml', $yaml);
    }

    /**
     * @return list<string>
     */
    private static function factErrors(Canon $canon, string $text): array
    {
        return array_values(array_map(
            static fn (Finding $finding): string => $finding->message,
            array_filter(
                (new CanonChecker($canon))->check($text, FieldRole::Card, 'en', '', false),
                static fn (Finding $finding): bool => $finding->isError() && $finding->rule === 'fact'
            )
        ));
    }

    public function testTheLocalFileIsFoundBesideTheCanon(): void
    {
        self::assertSame('/x/canon.local.yaml', Canon::localPathFor('/x/canon.yaml'));
        self::assertSame(
            dirname(Canon::DEFAULT_PATH) . '/canon.local.yaml',
            Canon::localPathFor(Canon::DEFAULT_PATH)
        );
    }

    public function testWithoutALocalFileOnlyTheSharedRulesApply(): void
    {
        $canon = Canon::fromFile($this->directory . '/canon.yaml');

        self::assertCount(1, $canon->forbidden);
        self::assertSame([], self::factErrors($canon, 'Visit us at Examplegasse 99.'));
    }

    public function testLocalForbiddenPatternsAreAppendedAndApplied(): void
    {
        $this->writeLocal(<<<'YAML'
            forbidden:
              - { pattern: '\bExamplegasse\s+99\b', message: 'a street kept out of the repository' }
              - { pattern: '\+99\s?1\s?000\s?0000', message: 'a number kept out of the repository' }
            YAML);
        $canon = Canon::fromFile($this->directory . '/canon.yaml');

        self::assertSame(
            ['from the shared canon', 'a street kept out of the repository', 'a number kept out of the repository'],
            array_column($canon->forbidden, 'message')
        );
        self::assertSame(['a street kept out of the repository'], self::factErrors($canon, 'Visit us at Examplegasse 99.'));
        self::assertSame(['a number kept out of the repository'], self::factErrors($canon, 'Call +99 1 000 0000.'));
        self::assertSame(['from the shared canon'], self::factErrors($canon, 'A shared rule.'));
    }

    public function testMapsAreMergedAndLocalScalarsWin(): void
    {
        $this->writeLocal(<<<'YAML'
            limits:
              hard: { headline: { words: 9 } }
            banned:
              hard: ['next-level']
            spelling_uk: { center: centre }
            sites:
              camp: { address: sie }
            YAML);
        $canon = Canon::fromFile($this->directory . '/canon.yaml');

        self::assertSame(['chars' => 60, 'words' => 9], $canon->hardLimits['headline']);
        self::assertSame(['world-class', 'next-level'], $canon->bannedHard);
        self::assertSame(['seamless'], $canon->bannedSoft);
        self::assertSame(['color' => 'colour', 'center' => 'centre'], $canon->spellingUk);
        self::assertSame(['root' => 5, 'language' => 'de', 'address' => 'sie'], $canon->site('camp'));
    }

    public function testAnEmptyLocalFileChangesNothing(): void
    {
        $this->writeLocal("# nothing yet\nforbidden: []\n");
        $canon = Canon::fromFile($this->directory . '/canon.yaml');

        self::assertCount(1, $canon->forbidden);
        self::assertSame(['seamless'], $canon->bannedSoft);
    }

    public function testAnEmptyLocalPathSkipsTheLocalFile(): void
    {
        $this->writeLocal("forbidden:\n  - { pattern: 'x', message: 'local' }\n");

        self::assertCount(1, Canon::fromFile($this->directory . '/canon.yaml', '')->forbidden);
        self::assertCount(2, Canon::fromFile($this->directory . '/canon.yaml')->forbidden);
    }

    public function testALocalFileThatIsNoMapIsRejected(): void
    {
        $this->writeLocal("just a string\n");

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1790000004);
        Canon::fromFile($this->directory . '/canon.yaml');
    }
}
