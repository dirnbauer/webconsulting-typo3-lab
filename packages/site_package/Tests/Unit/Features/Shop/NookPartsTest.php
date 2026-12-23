<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Shop;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Shop\NookCatalogue;
use Webconsulting\SitePackage\Features\Shop\NookParts;
use Webconsulting\SitePackage\Features\Shop\NookTranslations;
use Webconsulting\SitePackage\Features\Shop\ShopDownloadFile;

final class NookPartsTest extends TestCase
{
    #[Test]
    public function shippingWeightsBelongToEachPhysicalPieceOnly(): void
    {
        $catalogue = NookCatalogue::read();
        $items = $catalogue + NookParts::PARTS;
        $unweighted = [];
        foreach ($items as $sku => $item) {
            if (NookCatalogue::type($sku) === 'simple') {
                self::assertGreaterThan(0, $item['weightKg'], $sku);
            } else {
                self::assertSame(0.0, (float)$item['weightKg'], $sku);
                $unweighted[] = $sku;
            }
        }
        sort($unweighted);
        self::assertSame(['NK-046', 'NK-093', 'NK-117', 'NK-140', 'NK-176', 'NK-187'], $unweighted);
        self::assertGreaterThan($items['NK-195']['weightKg'], $items['NK-105']['weightKg']);
        self::assertGreaterThan($items['NK-201']['weightKg'], $items['NK-204']['weightKg']);
        self::assertGreaterThan($items['NK-205']['weightKg'], $items['NK-206']['weightKg']);
    }

    #[Test]
    public function hiddenPartsHaveTheirOwnCopyAndAnExistingPublicParent(): void
    {
        $catalogue = NookCatalogue::read();
        self::assertCount(9, NookParts::PARTS);
        self::assertSame([], array_intersect_key($catalogue, NookParts::PARTS));
        foreach (NookParts::PARTS as $sku => $part) {
            $parent = NookParts::parentSku($sku);
            self::assertArrayHasKey($parent, $catalogue);
            self::assertSame($parent, NookParts::parentSku($parent));
            self::assertGreaterThan(0, $part['price']);
            $titles = [];
            foreach (['en', ...NookTranslations::LANGUAGES] as $locale) {
                $titles[] = NookParts::title($sku, $locale);
                $specs = NookParts::specs($sku, $locale);
                self::assertNotContains('', $specs);
                self::assertSame(NookParts::specs($parent, $locale)['material'], $specs['material']);
            }
            self::assertNotContains('', $titles);
            self::assertCount(4, array_unique($titles));
        }
        self::assertSame('', NookParts::title('NK-999', 'en'));
        self::assertSame('Ø 44 × 36 cm', NookParts::specs('NK-205', 'hu')['dimensions']);
        self::assertSame('Tomatenrot', NookParts::specs('NK-206', 'de')['color']);
    }

    #[Test]
    public function panelPricesCoverEachWidthAndDropOnce(): void
    {
        $prices = [];
        foreach (NookParts::PARTS as $sku => $part) {
            if ($part['parent'] === 'NK-117') {
                $prices[NookParts::specs($sku, 'zh')['dimensions']] = $part['price'];
            }
        }
        self::assertSame([
            '2 × 130 × 240 cm' => 198, '2 × 130 × 260 cm' => 218,
            '2 × 160 × 240 cm' => 238, '2 × 160 × 260 cm' => 258,
        ], $prices);
        self::assertSame(NookCatalogue::read()['NK-117']['price'], min($prices));
    }

    #[Test]
    public function ordersCanChangeLanguageAfterTheOptionsWereSelected(): void
    {
        $locales = ['en', ...NookTranslations::LANGUAGES];
        foreach ([
            'Panel width', 'Panel drop', 'Engraving', 'Gift message', 'Felt lining', 'Chalk', 'Ultramarine',
            'Wrapping', 'Kraft paper', 'Linen wrap', 'Extras', 'Ring roll', 'Travel pouch', 'Preferred date',
            'Topics', 'Sight lines', 'Daylight', 'Coat storage', 'First cushion', 'Second cushion',
            'Coffee station', 'Countertop accessories', NookParts::DOWNLOAD,
        ] as $label) {
            $translations = [];
            foreach ($locales as $locale) {
                $translations[$locale] = NookParts::translate($label, $locale);
            }
            self::assertCount(4, array_unique($translations));
            foreach ($translations as $source) {
                foreach ($translations as $locale => $target) {
                    self::assertSame($target, NookParts::translate($source, $locale));
                }
            }
        }
        self::assertSame('130 cm', NookParts::translate('130 cm', 'de'));
    }

    #[Test]
    public function thePrivateDownloadFixtureIsARealPlan(): void
    {
        ShopDownloadFile::check();
        self::assertFileIsReadable(dirname(__DIR__, 4) . '/Resources/Private/Data/Shop' . ShopDownloadFile::IDENTIFIER);
        foreach (['en', ...NookTranslations::LANGUAGES] as $locale) {
            self::assertStringContainsString('PDF', NookParts::title('NK-176', $locale));
            self::assertStringContainsString('1:20', NookParts::specs('NK-176', $locale)['material']);
        }
    }
}
