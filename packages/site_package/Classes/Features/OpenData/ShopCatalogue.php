<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\OpenData;

use ApacheSolrForTypo3\Solr\System\Solr\Document\Document;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use WapplerSystems\Commerce\Attribute\AttributeDefinitionRepository;
use WapplerSystems\Commerce\Catalog\CatalogQuery;
use WapplerSystems\Commerce\Catalog\CatalogRepository;
use WapplerSystems\Commerce\Product\ProductImages;
use WapplerSystems\Commerce\Review\ReviewRepository;
use WapplerSystems\Commerce\Value\ValueRepository;
use Webconsulting\SitePackage\Features\Shop\Nook;
use Webconsulting\SitePackage\Features\Shop\NookCatalogue;
use Webconsulting\SitePackage\Features\Shop\ShopReviews;

/** Index the same visible Nook cards, specifications and demo feedback as the storefront. */
final readonly class ShopCatalogue
{
    private const int JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    public function __construct(
        private CatalogRepository $catalogue,
        private ProductImages $images,
        private AttributeDefinitionRepository $attributes,
        private ValueRepository $values,
        private LanguageServiceFactory $languages,
        private ConnectionPool $pool,
    ) {}

    public function append(Document $document, SiteLanguage $language): void
    {
        $catalogue = NookCatalogue::read();
        $rows = $this->catalogue->find(new CatalogQuery([Nook::RECORDS]), count($catalogue));
        if ($rows === []) {
            return;
        }
        $labels = $this->languages->createFromSiteLanguage($language);
        $categories = [];
        foreach (Nook::CATEGORIES as $pid => $category) {
            $categories[$category] = $labels->sL('LLL:EXT:site_package/Resources/Private/Language/nook.xlf:category.' . $pid);
        }
        $images = $this->images->all($rows);
        $attributes = $this->values->findForProducts(array_column($rows, 'uid'), $language->getLanguageId());
        $reviews = $this->feedback();
        $products = [];
        $entries = [];
        foreach ($rows as $row) {
            $sku = $row['sku'];
            if (!isset($catalogue[$sku])) {
                continue;
            }
            $uid = (int)$row['uid'];
            $url = rtrim($document['url'], '/') . '/product/' . rawurlencode($row['slug']) . '/';
            $properties = ['sku' => $sku, 'endtime' => (int)$row['endtime']];
            $photos = [];
            $alternatives = [];
            foreach ($images[$uid] ?? [] as $reference) {
                if ($reference->getPublicUrl() !== null) {
                    $photos[] = $reference->getPublicUrl();
                    $alternatives[] = $reference->getProperty('alternative');
                }
            }
            $products[] = json_encode($properties + [
                'uid' => $uid, 'title' => $row['title'], 'category' => $categories[$catalogue[$sku]['category']],
                'abstract' => trim(strip_tags((string)$row['short_description'])),
                'description' => trim(strip_tags((string)$row['description'])),
                'dimensions' => $attributes[$uid][$this->attributes->get('nook_dimensions')->uid] ?? null,
                'material' => $attributes[$uid][$this->attributes->get('nook_material')->uid] ?? null,
                'colour' => $attributes[$uid][$this->attributes->get('nook_color')->uid] ?? null,
                'price' => number_format((float)$row['price'], 2, '.', ''), 'currency' => 'EUR',
                'rating' => (float)$row['rating_average'], 'reviewCount' => (int)$row['rating_count'],
                'images' => $photos, 'imageAlt' => $alternatives, 'url' => $url,
            ], self::JSON_FLAGS);
            foreach (ShopReviews::translate($reviews[$uid] ?? [], $sku, $language->getLocale()->getLanguageCode()) as $review) {
                $entries[] = json_encode($properties + [
                    'uid' => (int)$review['uid'], 'product' => $uid, 'rating' => (int)$review['rating'],
                    'title' => $review['title'], 'content' => $review['text'], 'reply' => $review['answer'],
                    'url' => $url . '#reviews',
                ], self::JSON_FLAGS);
            }
        }
        if ($products !== []) {
            $document->setField('openDataProducts_stringM', $products);
        }
        if ($entries !== []) {
            $document->setField('openDataReviews_stringM', $entries);
        }
    }

    /** @return array<int, list<array<string, mixed>>> */
    private function feedback(): array
    {
        $table = ReviewRepository::TABLE;
        $rows = $this->pool->getConnectionForTable($table)->select(
            ['uid', 'product', 'author', 'rating', 'language', 'verified', 'title', 'text', 'answer'], $table,
            ['pid' => Nook::RECORDS, 'hidden' => 0, 'deleted' => 0, 'fe_user' => 0, 'verified' => 0, 'language' => 0],
            [], ['uid' => 'asc'],
        );
        $reviews = [];
        foreach ($rows->iterateAssociative() as $row) {
            if (preg_match('/^Nook Demo [0-9]{3}$/D', $row['author'])) {
                $reviews[(int)$row['product']][] = $row;
            }
        }
        return $reviews;
    }
}
