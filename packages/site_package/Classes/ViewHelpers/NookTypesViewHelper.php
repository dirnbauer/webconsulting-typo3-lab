<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Database\ConnectionPool;
use WapplerSystems\Commerce\Catalog\View\ProductCard;
use WapplerSystems\Commerce\Product\CustomOptionRepository;
use WapplerSystems\Commerce\Product\ProductRowRepository;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;

/**
 * Enrich only visible Commerce cards. ProductCard omits custom options,
 * quantity restrictions and bundle pricing mode. Look them up in one batch
 * so quick add never skips an editor's choices or posts an invalid quantity.
 */
final class NookTypesViewHelper extends AbstractRequestAwareViewHelper
{
    private const array EXAMPLES = ['personalised', 'configurable', 'grouped', 'fixed', 'dynamic', 'virtual', 'downloadable'];

    public function __construct(private readonly ConnectionPool $connections) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('products', 'array', 'Product cards or Nook finder entries', true);
    }

    /** @return array{kind: array<int, string>, quick: array<int, bool>, examples: array<string, ProductCard>} */
    public function render(): array
    {
        $cards = array_map(
            static fn(array|ProductCard $entry): ProductCard => $entry instanceof ProductCard ? $entry : $entry['card'],
            $this->arguments['products'],
        );
        $kind = $quick = $examples = [];
        if ($cards === []) {
            return compact('kind', 'quick', 'examples');
        }
        // The first option disables quick add even if the product row is unchanged.
        $this->request()?->getAttribute('frontend.cache.collector')?->addCacheTags(new CacheTag(CustomOptionRepository::OPTION_TABLE));
        $query = $this->connections->getQueryBuilderForTable(ProductRowRepository::TABLE);
        // A restriction on the optional side in WHERE would drop plain products.
        $query->limitRestrictionsToTables(['p']);
        $rows = $query->select('p.uid', 'p.price_type', 'p.min_sale_qty', 'p.qty_increments', 'o.product')
            ->distinct()
            ->from(ProductRowRepository::TABLE, 'p')
            ->leftJoin('p', CustomOptionRepository::OPTION_TABLE, 'o', $query->expr()->and(
                $query->expr()->eq('o.product', $query->quoteIdentifier('p.uid')),
                $query->expr()->eq('o.deleted', 0),
                $query->expr()->in('o.sys_language_uid', [0, -1]),
            ))
            ->where($query->expr()->in('p.uid', $query->createNamedParameter(array_column($cards, 'uid'), ArrayParameterType::INTEGER)))
            ->executeQuery()->fetchAllAssociativeIndexed();

        $ordered = array_fill_keys(self::EXAMPLES, null);
        foreach ($cards as $card) {
            $row = $rows[$card->uid] ?? null;
            $type = match ($card->type) {
                'simple' => !empty($row['product']) ? 'personalised' : 'simple',
                'bundle' => ($row['price_type'] ?? '') === 'fixed' ? 'fixed' : 'dynamic',
                default => $card->type,
            };
            $kind[$card->uid] = $type;
            $quick[$card->uid] = $row !== null && $type === 'simple'
                && (int)$row['min_sale_qty'] <= 1 && (int)$row['qty_increments'] <= 1
                && $card->price !== null && $card->inStock && !$card->onRequest;
            if (array_key_exists($type, $ordered)) {
                $ordered[$type] ??= $card;
            }
        }
        $examples = array_filter($ordered);
        return compact('kind', 'quick', 'examples');
    }
}
