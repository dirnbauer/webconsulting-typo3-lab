<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Walkthrough;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Domain\Page;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Page\PageInformation;
use Webconsulting\SitePackage\Walkthrough\WalkthroughProcessor;

final class WalkthroughProcessorTest extends TestCase
{
    public function testTranslatedPageWithAnOlderSlugUsesTheSourceGallery(): void
    {
        $result = $this->render('desiderio_gallery', '/features/docx-editor/');
        self::assertSame('word-round-trip', $result['tour']['film']);
        self::assertSame([], $this->render('sitepackage_transcript', '/features/docx-editor/'));
    }

    public function testHeroReusesTheMatchingFrontendStillFromTheOverview(): void
    {
        $slug = '/desiderio/extensions/addresses';
        $overview = $this->render('menu_subpages', '/desiderio/extensions');
        $shots = array_column($overview['tour']['images'], null, 'page');
        $hero = $this->render('desiderio_headerpage', $slug);
        self::assertSame([$shots[$slug]], $hero['tour']['images']);
        self::assertSame([], $this->render('desiderio_headerpage', $slug . '/search'));
    }

    public function testScreenshotGalleryAppearsOnlyAfterItsConfiguredElement(): void
    {
        $slug = '/desiderio/extensions/events';
        $result = $this->render('sitepackage_transcript', $slug);
        self::assertTrue($result['tour']['screenshotsOnly']);
        self::assertCount(3, $result['tour']['images']);
        self::assertArrayNotHasKey('film', $result['tour']);
        self::assertSame([], $this->render('desiderio_gallery', $slug));
        self::assertSame([], $this->render('menu_subpages', $slug));
    }

    /** @return array<string, mixed> */
    private function render(string $type, string $sourceSlug): array
    {
        $page = new PageInformation();
        $page->setPageRecord([
            'slug' => '/older-translated-slug',
            '_TRANSLATION_SOURCE' => new Page(['uid' => 42, 'pid' => 1, 'slug' => $sourceSlug]),
        ]);
        $renderer = $this->createStub(ContentObjectRenderer::class);
        $renderer->data['CType'] = $type;
        $renderer->method('getRequest')->willReturn(
            (new ServerRequest())->withAttribute('frontend.page.information', $page),
        );
        return (new WalkthroughProcessor())->process($renderer, [], [], []);
    }
}
