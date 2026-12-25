<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\OpenData;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\OpenData\PublishedPage;

final class PublishedPageTest extends TestCase
{
    #[Test]
    public function thePageAndItsParentsMustAllowAnonymousPublication(): void
    {
        self::assertTrue(PublishedPage::publicPage(['fe_group' => '0'], []));
        foreach (['no_search', 'hidden', 'fe_group', 'tx_pagepassword_enable', 't3ver_wsid'] as $flag) {
            self::assertFalse(PublishedPage::publicPage([$flag => 1], []), $flag);
        }
        self::assertFalse(PublishedPage::publicPage([], [['tx_pagepassword_enable' => 1, 'tx_pagepassword_extend_to_subpages' => 1]]));
    }

    #[Test]
    public function textIsPlainAndMustOccurInTheRenderedPage(): void
    {
        $page = 'Meet us in Graz & Vienna. More information';
        self::assertSame('Graz & Vienna.', PublishedPage::visibleText('<p>Graz &amp; <strong>Vienna</strong>.</p>', $page));
        self::assertSame('', PublishedPage::visibleText('Graz & Vienna. Draft', $page));
        self::assertSame('', PublishedPage::visibleText('<script>alert(1)</script>', $page));
        self::assertSame('', PublishedPage::visibleText(null, $page));
    }
}
