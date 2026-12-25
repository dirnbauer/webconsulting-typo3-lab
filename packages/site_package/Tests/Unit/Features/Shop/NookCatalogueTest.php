<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Shop;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Shop\Nook;
use Webconsulting\SitePackage\Features\Shop\NookCatalogue;
use Webconsulting\SitePackage\Features\Shop\ShopReviews;

final class NookCatalogueTest extends TestCase
{
    #[Test]
    public function everyPieceHasItsOwnFictionalReviews(): void
    {
        $catalogue = NookCatalogue::read();
        $reviews = ShopReviews::read(array_keys($catalogue));
        $seen = [];
        $scores = [];
        $answers = [];
        foreach ($catalogue as $sku => $_product) {
            self::assertGreaterThanOrEqual(2, count($reviews[$sku]), $sku);
            foreach ($reviews[$sku] as $entry) {
                self::assertSame(strip_tags($entry['body']), $entry['body']);
                self::assertArrayNotHasKey($entry['body'], $seen, $sku);
                $seen[$entry['body']] = true;
                $scores[$entry['rating']] = true;
                if (isset($entry['answer'])) {
                    self::assertSame(strip_tags($entry['answer']), $entry['answer']);
                    self::assertArrayNotHasKey($entry['answer'], $answers);
                    $answers[$entry['answer']] = true;
                }
            }
        }
        self::assertCount(5, $scores);
        self::assertCount(604, $seen);
        self::assertCount(35, $answers);
    }

    #[Test]
    public function allTwoHundredProductsHaveDistinctNamesAndThreeImageDescriptions(): void
    {
        $products = NookCatalogue::read();
        $skus = array_keys($products);
        sort($skus);
        self::assertSame(array_map(static fn(int $i): string => sprintf('NK-%03d', $i), range(1, 200)), $skus);
        self::assertCount(200, array_unique(array_column($products, 'name')));
        self::assertCount(200, array_unique(array_column($products, 'slug')));
        foreach ($products as $sku => $product) {
            self::assertCount(3, array_unique($product['imageAlt']), $sku);
            self::assertStringContainsString('cm', $product['dimensions'], $sku);
        }
    }

    #[Test]
    public function theFinderUsesTheNarrowestListedWidthOfOnePiece(): void
    {
        $widths = [];
        foreach (NookCatalogue::read() as $sku => $product) {
            $widths[$sku] = Nook::widthInCentimetres($product['dimensions']);
            self::assertNotNull($widths[$sku], $sku);
        }
        self::assertSame(84.0, $widths['NK-008']);
        self::assertSame(68.0, $widths['NK-017']);
        self::assertSame(112.0, $widths['NK-041']);
        self::assertSame(62.0, $widths['NK-046']);
        self::assertSame(10.0, $widths['NK-195']);
        self::assertSame(35.5, Nook::widthInCentimetres('Ø 35,5 × 25 cm'));
        foreach (['', 'unknown', '0 × 20 × 32 cm', '20 × 30 in', '42 mm × 42 cm'] as $unknown) {
            self::assertNull(Nook::widthInCentimetres($unknown));
        }
    }

    #[Test]
    public function everyViewHasADistinctWebpPhotographAndAlternativeText(): void
    {
        $directory = dirname(__DIR__, 4) . '/Resources/Private/ContentImages/nook';
        $files = [];
        $descriptions = [];
        foreach (NookCatalogue::read() as $sku => $product) {
            foreach ($product['imageAlt'] as $index => $description) {
                $path = sprintf('%s/%s/%d.webp', $directory, $sku, $index + 1);
                self::assertFileIsReadable($path);
                $image = getimagesize($path);
                self::assertNotFalse($image, $path);
                self::assertSame(IMAGETYPE_WEBP, $image[2], $path);
                self::assertSame($image[0], $image[1], $path);
                self::assertGreaterThanOrEqual(1000, $image[0], $path);
                $digest = hash_file('sha256', $path);
                self::assertNotFalse($digest);
                self::assertArrayNotHasKey($digest, $files, $path);
                self::assertArrayNotHasKey($description, $descriptions, $path);
                $files[$digest] = $descriptions[$description] = true;
            }
        }
        self::assertCount(600, $files);
    }

    #[Test]
    public function eachPageFeaturesTwoPiecesFromEveryCategory(): void
    {
        $expected = array_fill_keys(Nook::CATEGORIES, 2);
        foreach (array_chunk(NookCatalogue::read(), 20) as $page) {
            self::assertSame($expected, array_count_values(array_column($page, 'category')));
        }
    }

    #[Test]
    public function everyProductLinksToTwoAlternativesAndTwoComplementaryPieces(): void
    {
        $products = NookCatalogue::read();
        $related = NookCatalogue::related($products);
        foreach ($products as $sku => $product) {
            $targets = $related[$sku];
            self::assertCount(4, array_unique($targets), $sku);
            self::assertNotContains($sku, $targets);
            $categories = array_map(static fn(string $target): string => $products[$target]['category'], $targets);
            self::assertSame(2, array_count_values($categories)[$product['category']], $sku);
            self::assertCount(3, array_unique($categories), $sku);
        }
    }
}
