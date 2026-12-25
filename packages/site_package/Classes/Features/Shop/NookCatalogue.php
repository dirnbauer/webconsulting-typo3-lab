<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

/**
 * @phpstan-type Product array{sku: string, slug: string, name: string, category: string, price: int|float, weightKg: int|float, description: string, problem: string, dimensions: string, material: string, color: string, imageAlt: list<string>}
 */
final class NookCatalogue
{
    /** Two alternatives from the same shelf, plus pieces often used alongside it. */
    private const array PAIRS = [
        'Shelving' => ['Workspace', 'Accessories'],
        'Seating' => ['Tables', 'Lighting'],
        'Tables' => ['Seating', 'Kitchen'],
        'Lighting' => ['Bedroom', 'Seating'],
        'Entryway' => ['Shelving', 'Accessories'],
        'Bedroom' => ['Lighting', 'Shelving'],
        'Kitchen' => ['Tables', 'Accessories'],
        'Bath' => ['Accessories', 'Shelving'],
        'Workspace' => ['Seating', 'Lighting'],
        'Accessories' => ['Entryway', 'Workspace'],
    ];

    public static function type(string $sku): string
    {
        return match ($sku) {
            'NK-046' => 'grouped',
            'NK-093' => 'virtual',
            'NK-117' => 'configurable',
            'NK-140', 'NK-187' => 'bundle',
            'NK-176' => 'downloadable',
            default => 'simple',
        };
    }

    /** @return array<string, Product> keyed by SKU, alternating categories on the shop page */
    public static function read(): array
    {
        $path = __DIR__ . '/../../../Resources/Private/Data/Shop/products.json';
        $products = json_decode((string)file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($products) || !array_is_list($products) || $products === []) {
            throw new \UnexpectedValueException('The Nook catalogue must contain a list of products.');
        }
        $bySku = [];
        $slugs = [];
        foreach ($products as $index => $product) {
            foreach (['sku', 'slug', 'name', 'category', 'problem', 'description', 'dimensions', 'material', 'color'] as $field) {
                if (!is_string($product[$field] ?? null) || trim($product[$field]) === '') {
                    throw new \UnexpectedValueException(sprintf('Missing %s at product index %d.', $field, $index));
                }
            }
            $sku = $product['sku'];
            $slug = $product['slug'];
            if (!preg_match('/^NK-[0-9]{3}$/D', $sku) || isset($bySku[$sku])
                || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || isset($slugs[$slug])
                || !in_array($product['category'], Nook::CATEGORIES, true)
                || !(is_int($product['price'] ?? null) || is_float($product['price'] ?? null)) || $product['price'] <= 0) {
                throw new \UnexpectedValueException(sprintf('Check SKU, slug, category and price for %s.', $sku));
            }
            // Only simple items ship. A group, variant family or bundle is
            // weighed through its selected pieces, never a second time here.
            $weight = $product['weightKg'] ?? null;
            if ((!is_int($weight) && !is_float($weight)) || !is_finite($weight)
                || (self::type($sku) === 'simple' ? $weight <= 0 : $weight != 0)) {
                throw new \UnexpectedValueException('Check shipping weight in kg for ' . $sku);
            }
            foreach ([0, 1, 2] as $i) {
                if (!is_string($product['imageAlt'][$i] ?? null) || trim($product['imageAlt'][$i]) === '') {
                    throw new \UnexpectedValueException(sprintf('Missing image description %d for %s.', $i + 1, $sku));
                }
            }
            $bySku[$sku] = $product;
            $slugs[$slug] = true;
        }

        // NK-001..020 are shelving, NK-021..040 seating, etc. Interleave
        // them so each row of the overview offers different kinds of pieces.
        $position = static fn(string $sku): int => ((int)substr($sku, 3) - 1) % 20;
        uksort($bySku, static fn(string $a, string $b): int => ($position($a) <=> $position($b)) ?: strcmp($a, $b));

        return $bySku;
    }

    /**
     * @param array<string, Product> $products
     * @return array<string, list<string>> product SKU to related SKUs
     */
    public static function related(array $products): array
    {
        $groups = [];
        foreach ($products as $sku => $product) {
            $groups[$product['category']][] = $sku;
        }
        $related = [];
        foreach ($groups as $category => $skus) {
            foreach ($skus as $i => $sku) {
                $related[$sku] = [];
                if (count($skus) >= 3) {
                    $related[$sku][] = $skus[($i + 1) % count($skus)];
                    $related[$sku][] = $skus[($i + 2) % count($skus)];
                }
                foreach (self::PAIRS[$category] as $other) {
                    if (isset($groups[$other])) {
                        $related[$sku][] = $groups[$other][$i % count($groups[$other])];
                    }
                }
            }
        }

        return $related;
    }
}
