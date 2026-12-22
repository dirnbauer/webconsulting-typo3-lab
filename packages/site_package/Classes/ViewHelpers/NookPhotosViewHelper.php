<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;
use WapplerSystems\Commerce\Catalog\View\ProductCard;
use WapplerSystems\Commerce\Product\ProductImages;

/** Resolve additional photographs for the current page in one batch. */
final class NookPhotosViewHelper extends AbstractViewHelper
{
    public function __construct(private readonly ProductImages $images) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('products', 'array', 'Product cards for one page', true);
    }

    /** @return array<int, list<FileReference>> */
    public function render(): array
    {
        return $this->images->all(array_map(
            // The card's first image already resolved the language fallback.
            static fn(ProductCard $card): array => [
                'uid' => $card->uid,
                '_LOCALIZED_UID' => $card->image?->getReferenceProperty('uid_foreign'),
            ],
            array_values($this->arguments['products']),
        ));
    }
}
