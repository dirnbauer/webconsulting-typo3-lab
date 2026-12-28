<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Context\Context;
use WapplerSystems\Commerce\Attribute\AttributeDefinitionRepository;
use WapplerSystems\Commerce\Catalog\CatalogQuery;
use WapplerSystems\Commerce\Catalog\CatalogRepository;
use WapplerSystems\Commerce\Catalog\ProductViewFactory;
use WapplerSystems\Commerce\Catalog\View\ProductCard;
use WapplerSystems\Commerce\Pricing\PriceContext;
use WapplerSystems\Commerce\Product\ProductRowRepository;
use WapplerSystems\Commerce\Promotion\PriceRuleRepository;
use WapplerSystems\Commerce\Value\ValueRepository;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\Nook;

/**
 * Compact finder for the 200-piece demo. Read the visible catalogue through
 * Commerce so a hidden product or a draft cannot leak via the seed data.
 */
final class NookIndexViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(
        private readonly CatalogRepository $products,
        private readonly ProductViewFactory $views,
        private readonly Context $context,
        private readonly ValueRepository $values,
        private readonly AttributeDefinitionRepository $definitions,
    ) {}

    /** @return list<array{card: ProductCard, problem: string, terms: string, dimensions: string, width: ?float}> */
    public function render(): array
    {
        $collector = $this->request()?->getAttribute('frontend.cache.collector');
        $collector?->addCacheTags(
            new CacheTag('pageId_' . Nook::RECORDS),
            new CacheTag(ProductRowRepository::TABLE),
            new CacheTag(PriceRuleRepository::TABLE),
            new CacheTag(AttributeDefinitionRepository::TABLE),
        );
        $query = new CatalogQuery([Nook::RECORDS], orderBy: CatalogQuery::ORDER_TITLE);
        $rows = $this->products->find($query, 200);
        $cards = $this->views->cards($rows, PriceContext::fromContext($this->context));
        $values = $this->values->findForProducts(
            array_column($cards, 'uid'),
            (int)$this->context->getPropertyFromAspect('language', 'contentId', 0),
        );
        $public = [];
        foreach ($this->definitions->findAll() as $attribute) {
            if (in_array($attribute->code, ['nook_dimensions', 'nook_material', 'nook_color'], true)) {
                $public[$attribute->uid] = $attribute->code;
            }
        }

        $index = [];
        foreach ($cards as $card) {
            // Commerce refreshes ratings by flushing just the individual product.
            $collector?->addCacheTags(new CacheTag(ProductRowRepository::TABLE . '_' . $card->uid));
            $specs = [];
            foreach ($public as $uid => $code) {
                $value = $values[$card->uid][$uid] ?? null;
                if (is_string($value)) {
                    $specs[$code] = $value;
                }
            }
            $dimensions = $specs['nook_dimensions'] ?? '';
            $index[] = [
                'card' => $card,
                'problem' => trim(strip_tags($card->shortDescription)),
                'terms' => $card->sku . ' ' . trim(strip_tags($card->description)) . ' ' . implode(' ', $specs),
                'dimensions' => $dimensions,
                'width' => Nook::widthInCentimetres($dimensions),
            ];
        }
        return $index;
    }
}
