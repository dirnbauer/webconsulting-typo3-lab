<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Index\Indexer;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WapplerSystems\Commerce\Attribute\AttributeDefinitionRepository;
use WapplerSystems\Commerce\Attribute\AttributeSetRepository;
use WapplerSystems\Commerce\Product\ProductRowRepository;
use WapplerSystems\Commerce\Product\ProductValueService;
use WapplerSystems\Commerce\Product\Visibility;

/**
 * @phpstan-import-type Product from NookCatalogue
 * @phpstan-import-type Copy from NookTranslations
 * @phpstan-import-type Review from ShopReviews
 */
final readonly class ShopProducts
{
    private const array ATTRIBUTES = ['dimensions' => 'Dimensions', 'material' => 'Material', 'color' => 'Colour'];

    public function __construct(
        private ConnectionPool $pool,
        private ResourceFactory $files,
        private ProductValueService $values,
        private ShopRecords $records,
        private ShopReviews $reviews,
        private ShopOptions $options,
        private AttributeDefinitionRepository $definitions,
        private AttributeSetRepository $sets,
    ) {}

    /**
     * @param array<string, Product> $products
     * @return array<string, array<int, string>> image position to FAL identifier, per SKU
     */
    public function images(array $products): array
    {
        $files = [];
        foreach (array_keys($products) as $sku) {
            $files[$sku] = [];
            foreach ([1, 2, 3] as $position) {
                $path = sprintf('/nook/%s/%d.webp', $sku, $position);
                $source = self::source($path);
                // Generation may still be running. Do not index an empty or
                // incomplete file as a product photograph.
                $image = is_file($source) ? @getimagesize($source) : false;
                if ($image !== false && $image[2] === IMAGETYPE_WEBP) {
                    $files[$sku][$position - 1] = $path;
                }
            }
        }

        return $files;
    }

    private static function source(string $identifier): string
    {
        return __DIR__ . '/../../../Resources/Private/ContentImages' . $identifier;
    }

    /** Publish only Nook seed files. Keep images already supplied by an editor. */
    private static function publish(string $identifier): void
    {
        $target = Environment::getPublicPath() . '/fileadmin' . $identifier;
        if (is_file($target)) {
            return;
        }
        GeneralUtility::mkdir_deep(dirname($target));
        if (!copy(self::source($identifier), $target)) {
            throw new \RuntimeException('Cannot publish shop image ' . $identifier);
        }
    }

    /**
     * @param array<string, Product> $products
     * @param array<string, int> $categories
     * @param array<string, array<int, string>> $images
     * @param array<string, list<Review>> $reviews
     * @param array<int, array<string, Copy>> $translations
     * @param array<int, string> $locales
     * @return int number of products with changed values or reindexed files
     */
    public function seed(array $products, array $categories, array $images, array $reviews, array $translations, array $locales): int
    {
        [$axes, $sizes] = $this->options->axes($locales);
        $set = $this->attributeSet('Nook furniture');
        $panels = $this->attributeSet('Nook curtains', $axes);
        $this->definitions->reset();
        $this->sets->reset();
        $previous = 0;
        $uids = $localized = [];
        $changed = 0;
        foreach ($products as $sku => $product) {
            $fields = [
                'product_type' => NookCatalogue::type($sku),
                'sites' => 'desiderio',
                'slug' => $product['slug'],
                'attribute_set' => $sku === 'NK-117' ? $panels : $set,
                'categories' => (string)$categories[$product['category']],
                'price' => number_format($product['price'], 4, '.', ''),
                'weight' => number_format($product['weightKg'], 4, '.', ''),
                'stock' => 100,
                'hidden' => 0,
            ];
            if ($fields['product_type'] === 'bundle') {
                $fields['price_type'] = $sku === 'NK-187' ? 'fixed' : 'dynamic';
            }
            $uid = $this->records->ensure(ProductRowRepository::TABLE, Nook::RECORDS, ['sku' => $sku], $fields + self::text($product), $previous);
            $previous = $uids[$sku] = $localized[$sku][0] = $uid;
            [$files, $reindexed] = $this->indexImages($images[$sku]);
            $originals = $this->attachImages($uid, $files, $product['imageAlt']);
            $updates = $this->values->save($uid, self::attributes($product));

            foreach ($translations as $language => $copies) {
                $copy = $copies[$sku];
                $overlay = $this->records->ensure(ProductRowRepository::TABLE, Nook::RECORDS, [
                    'sys_language_uid' => $language, 'l10n_parent' => $uid,
                ], ['l10n_source' => $uid, 'sku' => $sku] + $fields + self::text($copy));
                $localized[$sku][$language] = $overlay;
                $this->attachImages($overlay, $files, $copy['imageAlt'], $language, $originals);
                // WS Commerce stores localised values against the original product.
                $updates += $this->values->save($uid, self::attributes($copy), $language);
            }
            $changed += (int)($updates !== [] || $reindexed);
        }

        // The extra SKUs are purchasable through a parent only. They are
        // outside the catalogue, review and related-product rotations.
        foreach (NookParts::PARTS as $sku => $part) {
            $parent = $part['parent'];
            $fields = [
                'product_type' => 'simple', 'visibility' => Visibility::NOT_INDIVIDUALLY,
                'sites' => 'desiderio', 'slug' => 'nook-part-' . substr($sku, 3),
                'attribute_set' => $set, 'price' => number_format($part['price'], 4, '.', ''),
                'weight' => number_format($part['weightKg'], 4, '.', ''),
                'stock' => 100, 'hidden' => 0,
            ];
            $options = [];
            if (isset($part['width'])) {
                $fields['parent'] = $uids[$parent];
                $fields['attribute_set'] = $panels;
                $options = [
                    'nook_panel_width' => $sizes['nook_panel_width'][$part['width']],
                    'nook_panel_drop' => $sizes['nook_panel_drop'][$part['drop']],
                ];
            }
            $uid = $this->records->ensure(ProductRowRepository::TABLE, Nook::RECORDS, ['sku' => $sku], [
                'title' => NookParts::title($sku, 'en'),
            ] + $fields, $previous);
            $previous = $localized[$sku][0] = $uid;
            [$files, $reindexed] = $this->indexImages(array_intersect_key($images[$parent], [0 => true]));
            $originals = $this->attachImages($uid, $files, $products[$parent]['imageAlt']);
            $updates = $this->values->save($uid, self::attributes(NookParts::specs($sku, 'en')) + $options);
            foreach ($locales as $language => $locale) {
                $overlay = $this->records->ensure(ProductRowRepository::TABLE, Nook::RECORDS, [
                    'sys_language_uid' => $language, 'l10n_parent' => $uid,
                ], ['l10n_source' => $uid, 'sku' => $sku, 'title' => NookParts::title($sku, $locale)] + $fields);
                $localized[$sku][$language] = $overlay;
                $this->attachImages($overlay, $files, $translations[$language][$parent]['imageAlt'], $language, $originals);
                $updates += $this->values->save($uid, self::attributes(NookParts::specs($sku, $locale)), $language);
            }
            $changed += (int)($updates !== [] || $reindexed);
        }

        foreach (NookCatalogue::related($products) as $sku => $others) {
            $this->links($uids[$sku], array_map(static fn(string $target): int => $uids[$target], $others));
        }
        $this->links($uids['NK-046'], [$localized['NK-205'][0], $localized['NK-206'][0]], 'grouped');
        $this->options->seed($localized, $locales);

        $added = $this->reviews->seed($uids, $reviews);
        $this->records->writes += $added;

        return $changed;
    }

    /**
     * @param Product|Copy $product
     * @return array<string, string>
     */
    private static function text(array $product): array
    {
        return [
            'title' => $product['name'],
            'short_description' => $product['problem'],
            'description' => $product['description'],
        ];
    }

    /**
     * @param array{dimensions: string, material: string, color: string} $product
     * @return array<string, string>
     */
    private static function attributes(array $product): array
    {
        $values = [];
        foreach (array_keys(self::ATTRIBUTES) as $key) {
            $values['nook_' . $key] = $product[$key];
        }

        return $values;
    }

    /** @param list<int> $axes */
    private function attributeSet(string $name, array $axes = []): int
    {
        $attributes = [];
        foreach (self::ATTRIBUTES as $field => $label) {
            $code = 'nook_' . $field;
            $existing = $this->records->find(AttributeDefinitionRepository::TABLE, ['code' => $code, 'deleted' => 0, 'sys_language_uid' => 0]);
            if ($existing !== null && (int)$existing['pid'] !== Nook::RECORDS) {
                throw new \RuntimeException('This attribute code belongs to a different catalogue. ' . $code);
            }
            $attributes[] = $this->records->ensure(AttributeDefinitionRepository::TABLE, Nook::RECORDS, ['code' => $code], [
                'label' => $label, 'frontend_input' => 'text', 'is_comparable' => 1, 'is_translatable' => 1,
            ]);
        }

        $set = $this->records->ensure(AttributeSetRepository::SET_TABLE, Nook::RECORDS, ['title' => $name]);
        $group = $this->records->ensure(AttributeSetRepository::GROUP_TABLE, Nook::RECORDS, ['title' => 'Product details', 'attribute_set' => $set], [
            'attributes' => implode(',', [...$attributes, ...$axes]),
        ]);
        $setRecord = $this->records->find(AttributeSetRepository::SET_TABLE, ['uid' => $set]);
        if ((int)($setRecord['groups'] ?? 0) === 0) {
            $this->records->write([AttributeSetRepository::SET_TABLE => [$set => ['groups' => (string)$group]]]);
        }

        return $set;
    }

    /** @param list<int> $targets */
    private function links(int $product, array $targets, string $kind = 'related'): void
    {
        $table = ProductRowRepository::LINK_TABLE;
        $links = $this->pool->getConnectionForTable($table)->select(
            ['uid', 'linked_product'], $table,
            ['pid' => Nook::RECORDS, 'product' => $product, 'link_type' => $kind, 'deleted' => 0], [], ['sorting' => 'asc'],
        )->fetchAllAssociative();
        $map = [];
        $ids = [];
        foreach ($targets as $position => $target) {
            $id = $links[$position]['uid'] ?? 'NEWlink' . $position;
            $ids[] = $id;
            if (!isset($links[$position])) {
                $map[$table][$id] = ['pid' => Nook::RECORDS, 'linked_product' => $target];
            } elseif ((int)$links[$position]['linked_product'] !== $target) {
                $map[$table][$id] = ['linked_product' => $target];
            }
        }
        if (count($ids) > count($links)) {
            $map[ProductRowRepository::TABLE][$product] = ['links_' . $kind => implode(',', $ids)];
        }
        $this->records->write($map);
    }

    /**
     * @param array<int, string> $images
     * @return array{array<int, int>, bool} file uid to photo position, and whether a file changed
     */
    private function indexImages(array $images): array
    {
        $files = [];
        $reindexed = false;
        foreach ($images as $position => $identifier) {
            self::publish($identifier);
            $file = $this->files->getFileObjectFromCombinedIdentifier('1:' . $identifier);
            if (!$file instanceof File) {
                throw new \RuntimeException('Cannot index shop image ' . $identifier);
            }
            if ($file->getSha1() !== sha1_file(Environment::getPublicPath() . '/fileadmin' . $identifier)) {
                (new Indexer($file->getStorage()))->updateIndexEntry($file);
                $reindexed = true;
            }
            if (str_ends_with($identifier, '/1.webp')) {
                // Finder.html lists the whole catalogue. Prepare its thumbnails
                // here so the first visitor does not have to render 200 images.
                $file->process(ProcessedFile::CONTEXT_IMAGECROPSCALEMASK, [
                    'width' => '128c', 'height' => '128c', 'minWidth' => null, 'minHeight' => null,
                    'maxWidth' => null, 'maxHeight' => null, 'crop' => null,
                ]);
            }
            $files[$file->getUid()] = $position;
        }

        return [$files, $reindexed];
    }

    /**
     * All languages share the files. Each localised reference points to its
     * original reference even if only part of the gallery is available.
     *
     * @param array<int, int> $files
     * @param list<string> $alternatives
     * @param array<int, int> $originals
     * @return array<int, int> file uid to reference uid
     */
    private function attachImages(int $product, array $files, array $alternatives, int $language = 0, array $originals = []): array
    {
        if ($files === []) {
            return [];
        }
        $match = [
            'pid' => Nook::RECORDS, 'uid_foreign' => $product, 'fieldname' => 'images',
            'tablenames' => ProductRowRepository::TABLE, 'sys_language_uid' => $language, 't3ver_wsid' => 0,
        ];
        $existing = $this->pool->getConnectionForTable('sys_file_reference')->select(
            ['uid', 'uid_local', 'alternative'], 'sys_file_reference', $match + ['deleted' => 0], [], ['sorting_foreign' => 'asc'],
        )->fetchAllAssociative();
        $refs = array_column($existing, null, 'uid_local');
        $ids = [];
        $map = [];
        foreach ($files as $file => $position) {
            $ref = $refs[$file] ?? null;
            unset($refs[$file]);
            $id = $ref['uid'] ?? 'NEWimage' . $position;
            $ids[$file] = $id;
            $alt = $alternatives[$position];
            if ($ref === null) {
                $map['sys_file_reference'][$id] = $match + [
                    'uid_local' => $file, 'alternative' => $alt, 'l10n_parent' => $originals[$file] ?? 0,
                ];
            } elseif ($ref['alternative'] !== $alt) {
                $map['sys_file_reference'][$id] = ['alternative' => $alt];
            }
        }
        $order = array_merge($ids, array_column($refs, 'uid'));
        if ($order !== array_column($existing, 'uid')) {
            $map[ProductRowRepository::TABLE][$product] = ['images' => implode(',', $order)];
        }
        $created = $this->records->write($map);

        return array_map(static fn(int|string $id): int => $created[$id] ?? (int)$id, $ids);
    }
}
