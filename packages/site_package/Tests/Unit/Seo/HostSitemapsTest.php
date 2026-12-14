<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Seo;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Seo\HostSitemaps;

/**
 * The root robots.txt names the sitemap of every site on its host (QA crawl
 * 2026-12-05: it named only Desiderio's, while nine sites have one).
 */
final class HostSitemapsTest extends TestCase
{
    #[Test]
    public function everyOtherSiteOfTheHostWithASitemapIsListed(): void
    {
        $lines = HostSitemaps::lines('https://lab.example/', [
            ['base' => 'https://lab.example/', 'sitemap' => true],
            ['base' => 'https://lab.example/blog/', 'sitemap' => true],
            ['base' => 'https://lab.example/mtug-camp-munich-2026', 'sitemap' => true],
            ['base' => 'https://lab.example/templates/ocra/', 'sitemap' => false],
            ['base' => 'https://other.example/', 'sitemap' => true],
            ['base' => '/relative/', 'sitemap' => true],
        ]);

        self::assertSame(
            "\nSitemap: https://lab.example/blog/sitemap.xml\nSitemap: https://lab.example/mtug-camp-munich-2026/sitemap.xml",
            $lines
        );
    }

    #[Test]
    public function listsDistinctLanguageBasesIncludingTranslationsOfTheCurrentSite(): void
    {
        $lines = HostSitemaps::lines('https://lab.example/', [
            ['base' => 'https://lab.example/', 'sitemap' => true],
            ['base' => 'https://lab.example/de/', 'sitemap' => true],
            ['base' => 'https://lab.example/de', 'sitemap' => true],
            ['base' => 'https://lab.example/blog/zh/', 'sitemap' => true],
            ['base' => 'https://other.example/hu/', 'sitemap' => true],
        ]);

        self::assertSame(
            "\nSitemap: https://lab.example/blog/zh/sitemap.xml\nSitemap: https://lab.example/de/sitemap.xml",
            $lines
        );
    }

    #[Test]
    public function aHostWithOneSiteAddsNothing(): void
    {
        self::assertSame('', HostSitemaps::lines('https://lab.example/', [['base' => 'https://lab.example/', 'sitemap' => true]]));
    }
}
