<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\EventListener;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\EventListener\InstalledVersionTokens;

/**
 * A page names the version Composer installed, from one source.
 */
final class InstalledVersionTokensTest extends TestCase
{
    #[Test]
    public function aTokenBecomesTheInstalledVersion(): void
    {
        $versions = ['friendsoftypo3/visual-editor' => '1.12.0'];
        $lookup = static fn(string $package): ?string => $versions[$package] ?? null;

        self::assertSame(
            '<p>In this lab it runs with Visual Editor 1.12.0.</p>',
            InstalledVersionTokens::replace('<p>In this lab it runs with Visual Editor {{installed:friendsoftypo3/visual-editor}}.</p>', $lookup),
        );
        // A package that is not installed keeps its token, so the crawl finds it.
        self::assertSame('{{installed:acme/missing}}', InstalledVersionTokens::replace('{{installed:acme/missing}}', $lookup));
        // Other braces stay untouched.
        self::assertSame('{{page:pricing}} {{installed:Not A Package}}', InstalledVersionTokens::replace('{{page:pricing}} {{installed:Not A Package}}', $lookup));
    }

    #[Test]
    public function theVersionComesFromComposer(): void
    {
        $version = InstalledVersionTokens::installedVersion('phpunit/phpunit');
        self::assertNotNull($version);
        self::assertMatchesRegularExpression('/^\d+\.\d+/', $version);
        self::assertNull(InstalledVersionTokens::installedVersion('acme/not-installed'));
    }
}
