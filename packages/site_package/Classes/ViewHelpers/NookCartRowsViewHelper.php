<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use WapplerSystems\Commerce\Cart\View\CartLineView;
use WapplerSystems\Commerce\Catalog\CatalogRepository;
use WapplerSystems\Commerce\Product\ProductImages;
use WapplerSystems\Commerce\Product\ProductRowRepository;
use WapplerSystems\Commerce\Product\Visibility;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\NookParts;

/** Render one quantity control per real cart item. Leave Commerce's priced lines untouched. */
final class NookCartRowsViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly CatalogRepository $products,
        private readonly ProductImages $images,
    ) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('lines', 'array', 'Commerce cart lines', true);
        $this->registerArgument('editing', 'bool', 'Editable bag, before order review', false, false);
    }

    /** @return list<array<string, mixed>> */
    public function render(): array
    {
        /** @var list<CartLineView> $lines */
        $lines = $this->arguments['lines'];
        $grouped = $this->groupedParents($lines);
        $parents = array_values(array_unique(array_filter([...array_column($lines, 'bundleProduct'), ...array_values($grouped)])));
        $products = array_column($this->products->findByUids($parents), null, 'uid');
        $images = $this->images->first(array_values($products));
        $language = $this->request()?->getAttribute('language');
        $locale = $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en';

        $rows = [];
        foreach ($lines as $line) {
            $uid = $line->bundleItem ?: $line->uid;
            if (!isset($rows[$uid])) {
                $row = get_object_vars($line) + ['parts' => []];
                if ($line->bundleItem !== 0) {
                    // A fixed bundle has a priced head. A dynamic bundle has
                    // only child lines, each carrying the same parent totals.
                    $row = array_replace($row, [
                        'uid' => $uid,
                        'productType' => 'bundle',
                        'linkProduct' => $line->bundleProduct,
                        'title' => $line->bundleTitle,
                        'sku' => $products[$line->bundleProduct]['sku'] ?? '',
                        'image' => $images[$line->bundleProduct] ?? $line->image,
                        'quantity' => $line->bundleQty,
                        'maxQuantity' => $line->bundleMaxQuantity,
                        'unitPrice' => $line->bundleUnit,
                        'rowTotal' => $line->bundleTotal,
                    ]);
                } elseif (isset($grouped[$line->productUid])) {
                    $parent = $grouped[$line->productUid];
                    $row['productType'] = 'grouped';
                    $row['linkProduct'] = isset($products[$parent]) ? $parent : 0;
                    $row['image'] ??= $images[$parent] ?? null;
                } elseif ($line->parentUid !== 0) {
                    $row['productType'] = 'configurable';
                }
                if (!$this->arguments['editing'] && NookParts::parentSku($row['sku']) !== $row['sku']) {
                    $row['childSpecs'] = implode(' · ', NookParts::specs($row['sku'], $locale));
                }
                $rows[$uid] = $row;
            }
            if ($line->bundleRole === 'part') {
                $rows[$uid]['parts'][] = $line;
            }
        }
        return array_values($rows);
    }

    /**
     * Grouped parts are independent cart items with no stored parent.
     * Only link non-public parts back to their visible grouped product.
     *
     * @param list<CartLineView> $lines
     * @return array<int, int>
     */
    private function groupedParents(array $lines): array
    {
        $uids = [];
        foreach ($lines as $line) {
            if (!$line->bundleItem && !$line->parentUid && NookParts::parentSku($line->sku) !== $line->sku) {
                $uids[] = $line->productUid;
            }
        }
        if ($uids === []) {
            return [];
        }
        $query = $this->connections->getQueryBuilderForTable(ProductRowRepository::TABLE);
        $rows = $query->select('p.uid', 'l.product')
            ->from(ProductRowRepository::TABLE, 'p')
            ->join('p', ProductRowRepository::LINK_TABLE, 'l', $query->expr()->eq('l.linked_product', $query->quoteIdentifier('p.uid')))
            ->join('l', ProductRowRepository::TABLE, 'g', $query->expr()->eq('l.product', $query->quoteIdentifier('g.uid')))
            ->where(
                $query->expr()->in('p.uid', $query->createNamedParameter($uids, ArrayParameterType::INTEGER)),
                $query->expr()->eq('p.visibility', Visibility::NOT_INDIVIDUALLY),
                // Every translated group can have its own links. CatalogRepository overlays the original.
                $query->expr()->in('g.sys_language_uid', [0, -1]),
                $query->expr()->eq('l.link_type', $query->createNamedParameter('grouped')),
            )
            ->executeQuery()->fetchAllKeyValue();
        return array_map('intval', $rows);
    }
}
