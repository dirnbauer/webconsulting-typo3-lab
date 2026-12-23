<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use WapplerSystems\Commerce\Cart\View\CartLineView;

/**
 * Commerce resolves configurable products to the selected variant, groups to independent
 * items and bundles to a priced head plus free parts, or just the separately priced parts.
 * Preserve those native lines, including each part's choice and quantity, for the order.
 */
final class DemoOrderLine
{
    /** @return array<string, mixed> The actual choices are signed, even when two options cost exactly the same. */
    public static function reviewed(CartLineView $line): array
    {
        return [
            'item' => [$line->uid, $line->productUid, $line->parentUid, $line->productType, $line->sku, $line->title],
            'price' => [$line->quantity, $line->unitPrice, $line->rowTotal, $line->taxClass, $line->shippable],
            'variant' => array_map(static fn($axis): array => [$axis->uid, $axis->label, $axis->text], $line->variant),
            'options' => $line->options,
            'downloads' => [$line->linkUids, $line->linkTitles],
            'bundle' => [
                $line->bundleItem, $line->bundleProduct, $line->bundleRole, $line->bundleFixed, $line->bundleTitle,
                $line->bundleOption, $line->bundleQty, $line->bundleChoice,
            ],
        ];
    }

    /**
     * The cart has already been resolved by Commerce. Enforce the Nook boundary as
     * well, including on hidden-in-catalogue children and the unpriced parent.
     *
     * @param array<int, array<string, mixed>> $products enabled default-language rows in the Nook folder
     */
    public static function accepts(CartLineView $line, array $products): bool
    {
        $product = $products[$line->productUid] ?? null;
        if ($product === null || $product['sku'] !== $line->sku || $product['product_type'] !== $line->productType
            || (int)$product['parent'] !== $line->parentUid || NookParts::title($line->sku, 'en') === ''
            || $line->quantity < 1 || $line->gift || $line->onRequest
            || ($line->productType === 'downloadable') !== ($line->linkUids !== [])
            || ($line->shippable !== ($line->productType === 'simple'))) {
            return false;
        }
        foreach ($line->options as $option) {
            $limit = match (NookParts::translate($option['title'], 'en')) {
                'Engraving' => 24,
                'Gift message' => 160,
                default => 255,
            };
            if (mb_strlen($option['value']) > $limit) {
                return false;
            }
        }

        $catalogueSku = NookParts::parentSku($line->sku);
        if ($line->bundleRole !== '') {
            $bundle = $products[$line->bundleProduct] ?? null;
            if (($bundle['product_type'] ?? '') !== 'bundle' || $line->bundleItem < 1 || $line->bundleQty < 1
                || $line->bundleChoice === [] || $line->parentUid !== 0
                || $line->bundleFixed !== ($bundle['price_type'] === 'fixed')) {
                return false;
            }
            if ($line->bundleRole === 'head') {
                return $line->bundleFixed && $line->productType === 'bundle' && $line->productUid === $line->bundleProduct;
            }
            return $line->bundleRole === 'part' && $line->productType === 'simple'
                && NookParts::title((string)$bundle['sku'], 'en') !== ''
                && ($catalogueSku === $line->sku || $catalogueSku === $bundle['sku']);
        }
        if ($line->parentUid > 0) {
            $parent = $products[$line->parentUid] ?? null;
            return ($parent['product_type'] ?? '') === 'configurable' && $parent['sku'] === $catalogueSku
                && $line->productType === 'simple' && $line->variant !== [];
        }
        // Grouped children are independent purchasable rows. The other hidden
        // children must be reached through their configurable or bundle parent.
        return ($catalogueSku === $line->sku || $catalogueSku === 'NK-046')
            && in_array($line->productType, ['simple', 'virtual', 'downloadable'], true);
    }

    /** Only predefined choices may be translated or appear in Commerce's ERP and CSV output. */
    private static function catalogueChoice(string $title): bool
    {
        return in_array(NookParts::translate($title, 'en'), ['Felt lining', 'Wrapping', 'Extras', 'Topics'], true);
    }

    /** @param list<array{title: string, value: string}> $options */
    private static function details(CartLineView $line, array $options, string $bundleSku, string $language): string
    {
        $details = [];
        foreach ($line->variant as $axis) {
            $details[] = NookParts::translate($axis->label, $language) . ': ' . NookParts::translate($axis->text, $language);
        }
        foreach ($options as $option) {
            // Keep a customer's words literal, even if they happen to match a translated label.
            $value = $option['value'];
            if (self::catalogueChoice($option['title'])) {
                $value = implode(', ', array_map(
                    static fn(string $part): string => NookParts::translate($part, $language),
                    explode(', ', $value),
                ));
            }
            $details[] = NookParts::translate($option['title'], $language) . ': ' . $value;
        }
        foreach ($line->linkTitles as $title) {
            $details[] = NookParts::translate($title, $language);
        }
        if ($line->bundleRole === 'part') {
            $details[] = $line->bundleQty . ' × ' . NookParts::title($bundleSku, $language)
                . ' · ' . NookParts::translate($line->bundleOption, $language);
        }
        return implode("\n", $details);
    }

    /**
     * @return array{
     *   product: int, parent_product: int, product_type: string, sku: string, title: string,
     *   details: string, options: string, downloadable_links: string, quantity: int,
     *   unit_price: string, row_total: string, tax_class: string, bundle: string,
     *   tx_sitepackage_nook_copy: string
     * }
     */
    public static function snapshot(CartLineView $line, string $locale, string $bundleSku): array
    {
        $catalogueSku = NookParts::parentSku($line->sku);
        $titleSku = $line->parentUid > 0 ? $catalogueSku : $line->sku;
        $copy = [];
        foreach (['en', ...NookTranslations::LANGUAGES] as $language) {
            $copy[$language] = [
                'title' => NookParts::title($titleSku, $language),
                'details' => self::details($line, $line->options, $bundleSku, $language),
            ] + NookParts::specs($line->sku, $language);
        }
        // Keep messages and appointment dates in the private Nook history snapshot.
        $options = $line->options;
        foreach ($options as $index => $option) {
            if (!self::catalogueChoice($option['title'])) {
                $options[$index]['value'] = '…';
            }
        }

        // Match Commerce OrderService's columns exactly. The additional copy is an
        // immutable translation of this purchase, not a lookup at document time.
        return [
            'product' => $line->productUid,
            'parent_product' => $line->parentUid,
            'product_type' => $line->productType,
            'sku' => $line->sku,
            'title' => $copy[$locale]['title'] ?? $copy['en']['title'],
            'details' => self::details($line, $options, $bundleSku, $locale),
            'options' => json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'downloadable_links' => implode(',', $line->linkUids),
            'quantity' => $line->quantity,
            'unit_price' => $line->unitPrice,
            'row_total' => $line->rowTotal,
            'tax_class' => $line->taxClass,
            'bundle' => $line->bundleRole === '' ? '' : json_encode([
                'product' => $line->bundleProduct, 'qty' => $line->bundleQty, 'key' => $line->bundleItem,
                'role' => $line->bundleRole, 'choice' => $line->bundleChoice,
            ], JSON_THROW_ON_ERROR),
            'tx_sitepackage_nook_copy' => json_encode(compact('catalogueSku', 'locale', 'copy'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
    }

    /**
     * @param array<string, mixed> $line
     * @return array<string, mixed>
     */
    public static function present(array $line, ?string $locale): array
    {
        $snapshot = json_decode($line['tx_sitepackage_nook_copy'] ?? '', true);
        unset($line['tx_sitepackage_nook_copy']);
        $sku = (string)$line['sku'];
        $line['catalogueSku'] = $snapshot['catalogueSku'] ?? $sku;
        if (isset($snapshot['copy'])) {
            $translation = $locale ?? $snapshot['locale'];
            return ($snapshot['copy'][$translation] ?? $snapshot['copy']['en']) + $line;
        }

        // Orders placed before snapshots were introduced had only simple items.
        $language = $locale ?? 'en';
        if ($locale !== null && NookParts::title($sku, $language) !== '') {
            $line['title'] = NookParts::title($sku, $language);
        }
        return $line + NookParts::specs($sku, $language);
    }
}
