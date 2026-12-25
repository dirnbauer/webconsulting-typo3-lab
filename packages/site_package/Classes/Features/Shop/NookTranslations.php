<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

/**
 * @phpstan-import-type Product from NookCatalogue
 * @phpstan-import-type Review from ShopReviews
 * @phpstan-type Copy array{name: string, description: string, problem: string, dimensions: string, material: string, color: string, imageAlt: list<string>, reviews: list<array{title: string, body: string, answer?: string}>}
 */
final class NookTranslations
{
    public const array LANGUAGES = ['de', 'hu', 'zh'];

    /** @return array<string, Copy> */
    public static function read(string $language): array
    {
        if (!in_array($language, self::LANGUAGES, true)) {
            return [];
        }

        $path = __DIR__ . '/../../../Resources/Private/Data/Shop/' . $language . '.json';
        return json_decode((string)file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Validate the whole locale before the first DataHandler write. The English
     * source owns SKU, slug, price, media order and review identities.
     *
     * @param array<string, Product> $products
     * @param array<string, list<Review>> $reviews
     * @return array<string, Copy>
     */
    public static function catalogue(string $language, array $products, array $reviews): array
    {
        $copies = self::read($language);
        if (count($copies) !== count($products)) {
            throw new \UnexpectedValueException('Incomplete Nook catalogue for ' . $language);
        }
        foreach ($products as $sku => $product) {
            $context = $language . ' ' . $sku;
            $copy = $copies[$sku] ?? throw new \UnexpectedValueException('Missing translation for ' . $context);
            foreach (['name', 'description', 'problem', 'dimensions', 'material', 'color'] as $field) {
                self::checkText($copy[$field] ?? null, $context . ' ' . $field);
            }
            if (Nook::widthInCentimetres($copy['dimensions']) !== Nook::widthInCentimetres($product['dimensions'])) {
                throw new \UnexpectedValueException('Width changed for ' . $context);
            }
            foreach (['imageAlt' => $product['imageAlt'], 'reviews' => $reviews[$sku]] as $field => $originals) {
                if (!is_array($copy[$field] ?? null) || array_keys($copy[$field]) !== array_keys($originals)) {
                    throw new \UnexpectedValueException('Check ' . $field . ' for ' . $context);
                }
            }
            foreach ($copy['imageAlt'] as $index => $alt) {
                self::checkText($alt, $context . ' image ' . $index);
            }
            foreach ($reviews[$sku] as $index => $review) {
                $item = $copy['reviews'][$index];
                if (isset($item['answer']) !== isset($review['answer'])) {
                    throw new \UnexpectedValueException('Check reply for ' . $context . ' review ' . $index);
                }
                foreach (isset($review['answer']) ? ['title', 'body', 'answer'] : ['title', 'body'] as $field) {
                    self::checkText($item[$field] ?? null, $context . ' review ' . $index . ' ' . $field);
                }
            }
        }

        return $copies;
    }

    private static function checkText(mixed $value, string $context): void
    {
        if (!is_string($value) || trim($value) === '' || strip_tags($value) !== $value) {
            throw new \UnexpectedValueException('Missing or invalid translation for ' . $context);
        }
    }
}
