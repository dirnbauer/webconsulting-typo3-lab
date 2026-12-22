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

/**
 * @phpstan-import-type Product from NookCatalogue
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
    ) {}

    /**
     * @param array<string, Product> $products
     * @return array<string, array<string, string>> FAL identifiers to alternative texts, per SKU
     */
    public function images(array $products): array
    {
        $files = [];
        foreach ($products as $sku => $product) {
            $files[$sku] = [];
            foreach ([1, 2, 3] as $position) {
                $path = sprintf('/nook/%s/%d.webp', $sku, $position);
                $source = self::source($path);
                // Generation may still be running. Do not index an empty or
                // incomplete file as a product photograph.
                $image = is_file($source) ? @getimagesize($source) : false;
                if ($image !== false && $image[2] === IMAGETYPE_WEBP) {
                    $files[$sku][$path] = $product['imageAlt'][$position - 1];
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
     * @param array<string, array<string, string>> $images
     * @param array<string, list<Review>> $reviews
     * @return int number of products with changed values or reindexed files
     */
    public function seed(array $products, array $categories, array $images, array $reviews): int
    {
        $set = $this->attributeSet();
        $previous = 0;
        $uids = [];
        $changed = 0;
        foreach ($products as $sku => $product) {
            $uid = $this->records->ensure(ProductRowRepository::TABLE, Nook::RECORDS, ['sku' => $sku], [
                'product_type' => 'simple',
                'sites' => 'desiderio',
                'title' => $product['name'],
                'slug' => $product['slug'],
                'attribute_set' => $set,
                'categories' => (string)$categories[$product['category']],
                'price' => number_format($product['price'], 4, '.', ''),
                'short_description' => $product['problem'],
                'description' => $product['description'],
                'stock' => 100,
                'hidden' => 0,
            ], $previous);
            $previous = $uids[$sku] = $uid;
            $values = [];
            foreach (array_keys(self::ATTRIBUTES) as $key) {
                $values['nook_' . $key] = $product[$key];
            }
            $attributes = $this->values->save($uid, $values);
            $reindexed = $this->attachImages($uid, $images[$sku]);
            $changed += (int)($attributes !== [] || $reindexed);
        }

        foreach (NookCatalogue::related($products) as $sku => $others) {
            $this->related($uids[$sku], array_map(static fn(string $target): int => $uids[$target], $others));
        }

        $added = $this->reviews->seed($uids, $reviews);
        $this->records->writes += $added;

        return $changed;
    }

    private function attributeSet(): int
    {
        $attributes = [];
        foreach (self::ATTRIBUTES as $field => $label) {
            $code = 'nook_' . $field;
            $existing = $this->records->find(AttributeDefinitionRepository::TABLE, ['code' => $code, 'deleted' => 0, 'sys_language_uid' => 0]);
            if ($existing !== null && (int)$existing['pid'] !== Nook::RECORDS) {
                throw new \RuntimeException('This attribute code belongs to a different catalogue. ' . $code);
            }
            $attributes[] = $this->records->ensure(AttributeDefinitionRepository::TABLE, Nook::RECORDS, ['code' => $code], [
                'label' => $label, 'frontend_input' => 'text', 'is_comparable' => 1,
            ]);
        }

        $set = $this->records->ensure(AttributeSetRepository::SET_TABLE, Nook::RECORDS, ['title' => 'Nook furniture']);
        $group = $this->records->ensure(AttributeSetRepository::GROUP_TABLE, Nook::RECORDS, ['title' => 'Product details', 'attribute_set' => $set], [
            'attributes' => implode(',', $attributes),
        ]);
        $setRecord = $this->records->find(AttributeSetRepository::SET_TABLE, ['uid' => $set]);
        if ((int)($setRecord['groups'] ?? 0) === 0) {
            $this->records->write([AttributeSetRepository::SET_TABLE => [$set => ['groups' => (string)$group]]]);
        }

        return $set;
    }

    /** @param list<int> $targets */
    private function related(int $product, array $targets): void
    {
        $table = ProductRowRepository::LINK_TABLE;
        $links = $this->pool->getConnectionForTable($table)->select(
            ['uid', 'linked_product'], $table,
            ['pid' => Nook::RECORDS, 'product' => $product, 'link_type' => 'related', 'deleted' => 0], [], ['sorting' => 'asc'],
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
            $map[ProductRowRepository::TABLE][$product] = ['links_related' => implode(',', $ids)];
        }
        $this->records->write($map);
    }

    /**
     * Reuse FAL records and update alternative texts in place. Keep existing
     * references when only some of the image files have been produced.
     *
     * @param array<string, string> $images
     */
    private function attachImages(int $product, array $images): bool
    {
        if ($images === []) {
            return false;
        }
        $match = [
            'pid' => Nook::RECORDS, 'uid_foreign' => $product, 'fieldname' => 'images',
            'tablenames' => ProductRowRepository::TABLE, 'sys_language_uid' => 0, 't3ver_wsid' => 0,
        ];
        $existing = $this->pool->getConnectionForTable('sys_file_reference')->select(
            ['uid', 'uid_local', 'alternative'], 'sys_file_reference', $match + ['deleted' => 0], [], ['sorting_foreign' => 'asc'],
        )->fetchAllAssociative();
        $refs = array_column($existing, null, 'uid_local');
        $ids = [];
        $map = [];
        $reindexed = false;
        foreach ($images as $identifier => $alt) {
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
            $ref = $refs[$file->getUid()] ?? null;
            unset($refs[$file->getUid()]);
            $id = $ref['uid'] ?? 'NEWimage' . count($ids);
            $ids[] = $id;
            if ($ref === null) {
                $map['sys_file_reference'][$id] = $match + ['uid_local' => $file->getUid(), 'alternative' => $alt];
            } elseif ($ref['alternative'] !== $alt) {
                $map['sys_file_reference'][$id] = ['alternative' => $alt];
            }
        }
        $ids = array_merge($ids, array_column($refs, 'uid'));
        if ($ids !== array_column($existing, 'uid')) {
            $map[ProductRowRepository::TABLE][$product] = ['images' => implode(',', $ids)];
        }
        $this->records->write($map);

        return $reindexed;
    }
}
