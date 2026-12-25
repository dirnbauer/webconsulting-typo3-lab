<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\DeveloperTools\ModelBenchmarks;

final class ModelBenchmarksViewHelper extends AbstractRequestAwareViewHelper
{
    /** @return array<string, mixed> */
    public function render(): array
    {
        $request = $this->request();
        $page = $request?->getAttribute('frontend.page.information')?->getPageRecord();
        $slug = $page['_TRANSLATION_SOURCE']['slug'] ?? $page['slug'] ?? '';
        $language = $request?->getAttribute('language');
        $code = $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en';
        $labels = Yaml::parseFile(dirname(__DIR__, 2) . '/ContentBlocks/ContentElements/model-benchmarks/labels.yaml');

        return ModelBenchmarks::charts(ModelBenchmarks::snapshot(), basename($slug), $code)
            + ['labels' => $labels[$code] ?? $labels['en']];
    }
}
