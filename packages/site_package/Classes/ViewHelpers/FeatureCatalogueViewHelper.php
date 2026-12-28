<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Navigation\FeatureCatalogue;

/** Every feature in the main menu that has a screenshot, in the page's language. */
final class FeatureCatalogueViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly FeatureCatalogue $catalogue) {}

    /**
     * @return array{count: int, sections: list<array{title: string, features: list<array{uid: int, title: string, hint: string, image: string, creator: string, creatorLabel: string, contribution: string, contributionLabel: string}>}>}
     */
    public function render(): array
    {
        $request = $this->request();
        $site = $request?->getAttribute('site');
        $language = $request?->getAttribute('language');

        return $site instanceof Site
            ? $this->catalogue->forSite($site, $language instanceof SiteLanguage ? $language : null)
            : ['count' => 0, 'sections' => []];
    }
}
