<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\NookCatalogue;
use Webconsulting\SitePackage\Features\Shop\NookTranslations;

/** Render the same specifications as the seeded products for the final order review. */
final class NookSpecificationsViewHelper extends AbstractRequestAwareViewHelper
{
    /** @return array<string, string> */
    public function render(): array
    {
        $language = $this->request()?->getAttribute('language');
        $locale = $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en';
        $products = NookTranslations::read($locale) ?: NookCatalogue::read();
        $result = [];
        foreach ($products as $sku => $product) {
            $result[$sku] = implode(' · ', [$product['dimensions'], $product['material'], $product['color']]);
        }
        return $result;
    }
}
