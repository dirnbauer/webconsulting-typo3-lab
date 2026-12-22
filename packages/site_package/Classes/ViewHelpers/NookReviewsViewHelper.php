<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\ShopReviews;

final class NookReviewsViewHelper extends AbstractRequestAwareViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('sku', 'string', 'Product SKU', true);
        $this->registerArgument('items', 'array', 'Reviews approved by WS Commerce', true);
    }

    /** @return list<array<string, mixed>> */
    public function render(): array
    {
        $language = $this->request()?->getAttribute('language');
        return ShopReviews::translate(
            $this->arguments['items'],
            $this->arguments['sku'],
            $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en',
        );
    }
}
