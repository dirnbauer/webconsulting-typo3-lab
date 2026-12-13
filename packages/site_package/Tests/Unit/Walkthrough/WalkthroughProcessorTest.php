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
        $page = new PageInformation();
        $page->setPageRecord([
            'slug' => '/features/docx-editor-edit-word-files-inside-typo3',
            '_TRANSLATION_SOURCE' => new Page(['uid' => 42, 'pid' => 1, 'slug' => '/features/docx-editor/']),
        ]);
        $renderer = $this->createStub(ContentObjectRenderer::class);
        $renderer->method('getRequest')->willReturn(
            (new ServerRequest())->withAttribute('frontend.page.information', $page),
        );
        $result = (new WalkthroughProcessor())->process($renderer, [], [], []);
        self::assertSame('word-round-trip', $result['tour']['film']);
    }
}
