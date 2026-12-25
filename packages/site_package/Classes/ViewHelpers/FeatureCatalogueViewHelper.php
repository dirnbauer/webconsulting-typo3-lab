<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Site\Entity\Site;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Navigation\FeatureCatalogue;

/** Every feature in the main menu that has a screenshot, in the page's language. */
final class FeatureCatalogueViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly FeatureCatalogue $catalogue) {}

    /**
     * @return array{count: int, sections: list<array{title: string, features: list<array{uid: int, title: string, hint: string, image: string}>}>}
     */
    public function render(): array
    {
        $site = $this->request()?->getAttribute('site');

        return $site instanceof Site ? $this->catalogue->forSite($site) : ['count' => 0, 'sections' => []];
    }
}
