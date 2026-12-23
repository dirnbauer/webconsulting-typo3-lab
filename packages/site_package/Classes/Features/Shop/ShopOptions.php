<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Database\ConnectionPool;
use WapplerSystems\Commerce\Attribute\AttributeDefinitionRepository;
use WapplerSystems\Commerce\Cart\BundleResolver;
use WapplerSystems\Commerce\Pricing\PriceIndex\PriceIndexer;
use WapplerSystems\Commerce\Product\CustomOptionRepository;
use WapplerSystems\Commerce\Product\DownloadableLinkRepository;
use WapplerSystems\Commerce\Product\ProductRowRepository;

/**
 * Seed native Commerce inline records. Each translated child belongs to
 * the translated parent but references its English sibling via l10n_parent.
 */
final readonly class ShopOptions
{
    private const string BUNDLE = 'tx_wscommerce_domain_model_bundleoption';
    private const string SELECTION = 'tx_wscommerce_domain_model_bundleselection';

    private const array CUSTOM = [
        'NK-119' => [
            'Felt lining' => ['type' => 'dropdown', 'required' => true, 'values' => ['Chalk' => [], 'Ultramarine' => ['price' => 5]]],
            'Engraving' => ['type' => 'field', 'max' => 24, 'price' => 12],
            'Gift message' => ['type' => 'area', 'max' => 160],
            'Wrapping' => ['type' => 'radio', 'values' => ['Kraft paper' => [], 'Linen wrap' => ['price' => 4]]],
            'Extras' => ['type' => 'checkbox', 'values' => ['Ring roll' => ['price' => 5], 'Travel pouch' => ['price' => 10, 'percent' => true]]],
        ],
        'NK-093' => [
            'Preferred date' => ['type' => 'date', 'required' => true],
            'Topics' => ['type' => 'multiple', 'values' => ['Sight lines' => [], 'Daylight' => [], 'Coat storage' => []]],
        ],
    ];

    private const array BUNDLES = [
        'NK-187' => [
            'First cushion' => ['type' => 'select', 'required' => true, 'parts' => [
                'NK-207' => ['default' => true], 'NK-208' => ['price' => 6],
            ]],
            'Second cushion' => ['type' => 'radio', 'required' => true, 'parts' => [
                'NK-207' => ['default' => true], 'NK-208' => ['price' => 5, 'percent' => true],
            ]],
        ],
        'NK-140' => [
            'Coffee station' => ['type' => 'checkbox', 'required' => true, 'parts' => [
                'NK-209' => ['default' => true],
            ]],
            'Countertop accessories' => ['type' => 'multi', 'required' => false, 'parts' => [
                'NK-129' => ['quantity' => true], 'NK-195' => ['quantity' => true], 'NK-134' => ['quantity' => true],
            ]],
        ],
    ];

    public function __construct(
        private ShopRecords $records,
        private ConnectionPool $pool,
        private ShopDownloadFile $download,
        private BundleResolver $bundles,
        private PriceIndexer $prices,
    ) {}

    /**
     * @param array<int, string> $locales
     * @return array{list<int>, array<string, array<int, int>>} attribute IDs and option IDs by measurement
     */
    public function axes(array $locales): array
    {
        $attributes = $values = [];
        foreach (['width' => ['Panel width', [130, 160]], 'drop' => ['Panel drop', [240, 260]]] as $key => [$name, $sizes]) {
            $code = 'nook_panel_' . $key;
            $existing = $this->records->find(AttributeDefinitionRepository::TABLE, ['code' => $code, 'deleted' => 0, 'sys_language_uid' => 0]);
            if ($existing !== null && (int)$existing['pid'] !== Nook::RECORDS) {
                throw new \RuntimeException('This variant axis belongs to a different catalogue. ' . $code);
            }
            $fields = ['label' => $name, 'frontend_input' => 'select', 'is_variant_axis' => 1];
            $id = $this->records->ensure(AttributeDefinitionRepository::TABLE, Nook::RECORDS, ['code' => $code], $fields);
            $attributes[] = $id;
            $parents = [0 => $id];
            foreach ($locales as $language => $locale) {
                $parents[$language] = $this->records->ensure(AttributeDefinitionRepository::TABLE, Nook::RECORDS, [
                    'sys_language_uid' => $language, 'l10n_parent' => $id,
                ], ['code' => $code, 'label' => NookParts::translate($name, $locale)] + $fields);
            }
            $options = [];
            foreach ($sizes as $cm) {
                $ids = $this->child(AttributeDefinitionRepository::OPTION_TABLE, 'attribute', $parents, $locales, $cm . ' cm', [], 'label');
                $options[] = $ids;
                $values[$code][$cm] = $ids[0];
            }
            $this->connect(AttributeDefinitionRepository::TABLE, 'options', $parents, $options);
        }

        return [$attributes, $values];
    }

    /**
     * @param array<string, array<int, int>> $products product by SKU and language ID
     * @param array<int, string> $locales
     */
    public function seed(array $products, array $locales): void
    {
        foreach (self::CUSTOM as $sku => $definitions) {
            $options = [];
            foreach ($definitions as $name => $definition) {
                $parents = $this->child(CustomOptionRepository::OPTION_TABLE, 'product', $products[$sku], $locales, $name, [
                    'input_type' => $definition['type'],
                    'is_required' => (int)($definition['required'] ?? false),
                    'max_characters' => $definition['max'] ?? 0,
                    'price' => self::price($definition['price'] ?? 0),
                ]);
                $options[] = $parents;
                $values = [];
                foreach ($definition['values'] ?? [] as $title => $value) {
                    $values[] = $this->child(CustomOptionRepository::VALUE_TABLE, 'custom_option', $parents, $locales, $title, [
                        'price' => self::price($value['price'] ?? 0),
                        'price_type' => ($value['percent'] ?? false) ? 'percent' : 'fixed',
                    ]);
                }
                if ($values !== []) {
                    $this->connect(CustomOptionRepository::OPTION_TABLE, 'option_values', $parents, $values);
                }
            }
            $this->connect(ProductRowRepository::TABLE, 'custom_options', $products[$sku], $options);
        }

        foreach (self::BUNDLES as $sku => $definitions) {
            $options = [];
            foreach ($definitions as $name => $definition) {
                $parents = $this->child(self::BUNDLE, 'product', $products[$sku], $locales, $name, [
                    'input_type' => $definition['type'], 'is_required' => (int)$definition['required'],
                ]);
                $options[] = $parents;
                // Selections have no language fields. Commerce overlays the selected product.
                $selections = [];
                foreach ($definition['parts'] as $part => $settings) {
                    $selections[] = [$this->records->ensure(self::SELECTION, Nook::RECORDS, [
                        'bundle_option' => $parents[0], 'selection_product' => $products[$part][0],
                    ], [
                        'default_qty' => '1.0000',
                        'is_default' => (int)($settings['default'] ?? false),
                        'can_change_qty' => (int)($settings['quantity'] ?? false),
                        'price' => self::price($settings['price'] ?? 0),
                        'price_type' => ($settings['percent'] ?? false) ? 'percent' : 'fixed',
                    ])];
                }
                $this->connect(self::BUNDLE, 'selections', [$parents[0]], $selections);
            }
            $this->connect(ProductRowRepository::TABLE, 'bundle_options', $products[$sku], $options);
        }

        $links = $this->child(DownloadableLinkRepository::TABLE, 'product', $products['NK-176'], $locales, NookParts::DOWNLOAD, [
            'max_downloads' => 5, 'expiry_days' => 7, 'price' => '0.0000',
        ]);
        $this->download->attach($links[0]);
        $this->connect(ProductRowRepository::TABLE, 'downloadable_links', $products['NK-176'], [$links]);

        // The parent save can index a bundle before its required choices exist.
        // Refresh the starting prices after the final inline selection is linked.
        if ($this->records->writes > 0) {
            $this->bundles->reset();
            $this->prices->reindex(array_map(static fn(string $sku): int => $products[$sku][0], array_keys(self::BUNDLES)));
        }
    }

    private static function price(int $value): string
    {
        return number_format($value, 4, '.', '');
    }

    /**
     * @param array<int, int> $parents
     * @param array<int, string> $locales
     * @param array<string, int|string> $fields
     * @return array<int, int>
     */
    private function child(string $table, string $owner, array $parents, array $locales, string $name, array $fields, string $label = 'title'): array
    {
        $ids = [$this->records->ensure($table, Nook::RECORDS, [$owner => $parents[0], $label => $name], $fields)];
        foreach ($locales as $language => $locale) {
            $ids[$language] = $this->records->ensure($table, Nook::RECORDS, [
                'sys_language_uid' => $language, 'l10n_parent' => $ids[0],
            ], [$owner => $parents[$language], $label => NookParts::translate($name, $locale)] + $fields);
        }

        return $ids;
    }

    /**
     * Let DataHandler assign IRRE sorting and counts without losing any
     * extra children an editor has added in the same language.
     *
     * @param array<int, int> $parents
     * @param list<array<int, int>> $children
     */
    private function connect(string $table, string $field, array $parents, array $children): void
    {
        $config = $GLOBALS['TCA'][$table]['columns'][$field]['config'];
        $childTable = $config['foreign_table'];
        $map = [];
        foreach ($parents as $language => $uid) {
            $match = [$config['foreign_field'] => $uid, 'deleted' => 0];
            if (isset($GLOBALS['TCA'][$childTable]['ctrl']['languageField'])) {
                $match['sys_language_uid'] = $language;
            }
            $current = $this->pool->getConnectionForTable($childTable)->select(
                ['uid'], $childTable, $match, [], ['sorting' => 'asc', 'uid' => 'asc'],
            )->fetchFirstColumn();
            $ids = array_values(array_unique([...array_column($children, $language), ...$current]));
            $row = $this->records->find($table, ['uid' => $uid]);
            if ((int)($row[$field] ?? 0) !== count($ids) || $ids !== $current) {
                $map[$table][$uid] = [$field => implode(',', $ids)];
            }
        }
        $this->records->write($map);
    }
}
