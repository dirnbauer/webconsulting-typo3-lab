<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit;

use Composer\Semver\VersionParser;
use PHPUnit\Framework\TestCase;

/**
 * Every root requirement has an upper bound, except netresearch/nr-llm,
 * which the owner opened on purpose (concept section 14, point 7). Composer
 * validation runs with --no-check-all since then, which hides the "unbound
 * version constraint" warning for every package; this test keeps that
 * warning for all the others (review finding 6 of 2026-12-05).
 */
final class ComposerUpperBoundsTest extends TestCase
{
    /** Requirements allowed without an upper bound, with the reason. */
    private const OPEN_ON_PURPOSE = [
        'netresearch/nr-llm' => 'owner decision of 2026-12-05 (concept section 14, point 7)',
    ];

    public function testEveryRootRequirementButTheExemptedOnesHasAnUpperBound(): void
    {
        $composer = json_decode((string)file_get_contents(__DIR__ . '/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        $parser = new VersionParser();
        $unbounded = [];
        foreach (['require', 'require-dev'] as $section) {
            foreach (is_array($composer[$section] ?? null) ? $composer[$section] : [] as $package => $constraint) {
                if (isset(self::OPEN_ON_PURPOSE[$package]) || !is_string($constraint)) {
                    continue;
                }
                if ($parser->parseConstraints($constraint)->getUpperBound()->isPositiveInfinity()) {
                    $unbounded[] = $section . ': ' . $package . ' ' . $constraint;
                }
            }
        }

        self::assertSame([], $unbounded, 'add an upper bound (e.g. ^x.y), or record the decision in OPEN_ON_PURPOSE');
    }

    public function testTheExemptionIsStillNeeded(): void
    {
        $composer = json_decode((string)file_get_contents(__DIR__ . '/../../composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($composer);
        foreach (array_keys(self::OPEN_ON_PURPOSE) as $package) {
            $constraint = $composer['require'][$package] ?? null;
            self::assertIsString($constraint, $package . ' is still required');
            self::assertTrue(
                (new VersionParser())->parseConstraints($constraint)->getUpperBound()->isPositiveInfinity(),
                $package . ' has an upper bound again: remove it from OPEN_ON_PURPOSE',
            );
        }
    }
}
