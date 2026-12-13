<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Walkthrough;

use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use TYPO3\CMS\Frontend\Page\PageInformation;

final class WalkthroughProcessor implements DataProcessorInterface
{
    /**
     * @param array<string, mixed> $contentObjectConfiguration
     * @param array<string, mixed> $processorConfiguration
     * @param array<string, mixed> $processedData
     * @return array<string, mixed>
     */
    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData,
    ): array {
        $page = $cObj->getRequest()->getAttribute('frontend.page.information');
        if (!$page instanceof PageInformation) {
            return $processedData;
        }
        // A translation may keep an older URL or use a localised path.
        // Match the source page without changing any public URLs.
        $record = $page->getPageRecord();
        $slug = rtrim((string)($record['_TRANSLATION_SOURCE']['slug'] ?? $record['slug'] ?? ''), '/');
        $pages = json_decode((string)file_get_contents(__DIR__ . '/../../Resources/Private/Data/Walkthroughs.json'), true, flags: JSON_THROW_ON_ERROR);
        if (is_array($pages) && isset($pages[$slug]) && is_array($pages[$slug])) {
            $processedData['tour'] = $pages[$slug];
        }
        return $processedData;
    }
}
