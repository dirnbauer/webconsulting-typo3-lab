<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Walkthrough;

use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use TYPO3\CMS\Frontend\Page\PageInformation;

final class WalkthroughProcessor implements DataProcessorInterface
{
    private const LANGUAGES = ['en' => 'English', 'de' => 'Deutsch', 'hu' => 'Magyar', 'zh' => '中文'];
    private const LABELS = [
        'steps' => 'Step by step',
        'demo' => 'Try the live demos',
        'viewer' => 'Screenshot viewer',
        'previous' => 'Previous screenshot',
        'next' => 'Next screenshot',
        'close' => 'Close',
        'image' => 'Screenshot',
        'zoom' => 'Zoom screenshot',
        'transcriptHeading' => 'What the film says',
        'transcript' => 'Read the transcript',
    ];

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
        $type = $cObj->data['CType'] ?? '';
        $directory = __DIR__ . '/../../Resources/Private/Data/';
        if ($type === 'desiderio_gallery') {
            $pages = json_decode((string)file_get_contents($directory . 'Walkthroughs.json'), true, flags: JSON_THROW_ON_ERROR);
            $tour = $pages[$slug] ?? null;
        } else {
            $pages = json_decode((string)file_get_contents($directory . 'FilmScreenshots.json'), true, flags: JSON_THROW_ON_ERROR);
            if ($type === 'desiderio_headerpage') {
                // Reuse the overview's frontend still, independent of menu order.
                $shots = array_column($pages['menu_subpages']['/desiderio/extensions'], null, 'page');
                $images = isset($shots[$slug]) ? [$shots[$slug]] : [];
            } else {
                $images = $pages[$type][$slug] ?? [];
            }
            if (!$images) {
                return $processedData;
            }
            $tour = [
                'screenshotsOnly' => true,
                'title' => 'Screenshots',
                'description' => 'Select a screenshot to enlarge it.',
                'images' => $images,
            ];
        }
        if (is_array($tour)) {
            $language = $cObj->getRequest()->getAttribute('language');
            $code = $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en';
            $processedData['tour'] = self::localise($tour, $code);
        }
        return $processedData;
    }

    /**
     * @param array<string, mixed> $tour
     * @return array<string, mixed>
     */
    private static function localise(array $tour, string $code): array
    {
        $code = isset(self::LANGUAGES[$code]) ? $code : 'en';
        $translations = $code === 'en' ? [] : json_decode(
            (string)file_get_contents(__DIR__ . '/../../Resources/Private/Data/Walkthroughs.' . $code . '.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $translate = static fn (string $text): string => $translations[$text] ?? $text;
        $tour['language'] = $code;
        $tour['labels'] = array_map($translate, self::LABELS);
        $tour['title'] = $translate($tour['title']);
        $tour['description'] = $translate($tour['description']);
        if (!empty($tour['steps'])) {
            $tour['labels']['screenshots'] = $translate('Screenshots');
            $tour['labels']['copy'] = $translate('Copy');
            $tour['labels']['copied'] = $translate('Copied');
            foreach ($tour['steps'] as $index => $step) {
                $tour['steps'][$index] = array_map($translate, $step);
            }
        }
        foreach ($tour['images'] as $index => $shot) {
            $tour['images'][$index]['caption'] = $translate($shot['caption']);
        }
        if (!empty($tour['film'])) {
            $tour['tracks'] = self::LANGUAGES;
            // Reuse the published cues so the transcript follows later caption edits.
            $file = __DIR__ . '/../../Resources/Public/Walkthroughs/' . $tour['film'] . '.' . $code . '.vtt';
            $blocks = explode("\n\n", trim(str_replace("\r", '', (string)file_get_contents($file))));
            $lines = [];
            foreach (array_chunk(array_slice($blocks, 1), 4) as $group) {
                $text = [];
                foreach ($group as $block) {
                    $text[] = implode(' ', array_slice(explode("\n", $block), 1));
                }
                $lines[] = ['time' => substr($group[0], 3, 5), 'content' => implode(' ', $text)];
            }
            if ($lines !== []) {
                $tour['transcript'] = ['lead' => array_shift($lines), 'rest' => $lines];
            }
        }
        return $tour;
    }
}
