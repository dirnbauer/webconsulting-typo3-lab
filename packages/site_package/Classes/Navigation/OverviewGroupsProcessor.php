<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Navigation;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;
use TYPO3\CMS\Frontend\DataProcessing\MenuProcessor;
use Webconsulting\Desiderio\DataProcessing\MenuGroupsProcessor;

/**
 * Include the groups below one overview in its parent's panel. Load only
 * that branch through TYPO3 so visibility, language and active links match
 * the main menu. Keep the overview and its categories together, separate
 * from the other groups in the panel.
 */
#[Autoconfigure(public: true, shared: false)]
final readonly class OverviewGroupsProcessor implements DataProcessorInterface
{
    public function __construct(private MenuProcessor $menu) {}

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
        $overview = $processorConfiguration['overview'] ?? '';
        foreach ($processedData['mainMenu'] ?? [] as $index => $section) {
            foreach ($section['children'] ?? [] as $key => $item) {
                $page = $item['data'];
                if (($page['_TRANSLATION_SOURCE']['slug'] ?? $page['slug'] ?? null) !== $overview) {
                    continue;
                }
                $result = $this->menu->process($cObj, $contentObjectConfiguration, [
                    'special' => 'directory',
                    'special.' => ['value' => (string)$page['uid']],
                    'includeSpacer' => '1',
                    'titleField' => 'nav_title // title',
                    'as' => 'categories',
                ], []);
                $item['children'] = $result['categories'] ?? [];
                $branch = MenuGroupsProcessor::group([$item])[0] ?? [];
                if (empty($branch['groups'])) {
                    return $processedData;
                }

                // This link now shares a panel with its children. Only the
                // current page should be highlighted within that panel.
                $branch['active'] = $item['current'] ?? false;
                $processedData['mainMenu'][$index]['groupOverview'] = $branch;
                unset($processedData['mainMenu'][$index]['children'][$key]);

                return $processedData;
            }
        }

        return $processedData;
    }
}
