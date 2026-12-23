<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Shop;

use PHPUnit\Framework\TestCase;
use WapplerSystems\Commerce\Cart\View\CartLineView;
use WapplerSystems\Commerce\Catalog\View\AttributeView;
use Webconsulting\SitePackage\Features\Shop\DemoOrderLine;
use Webconsulting\SitePackage\Features\Shop\NookParts;

final class DemoOrderLineTest extends TestCase
{
    /** @param array<string, mixed> $overrides */
    private static function line(string $sku, array $overrides = []): CartLineView
    {
        return new CartLineView(...($overrides + [
            'uid' => 12, 'linkProduct' => 10, 'title' => 'Product', 'sku' => $sku, 'image' => null,
            'variant' => [], 'options' => [], 'quantity' => 1, 'maxQuantity' => 3,
            'unitPrice' => '20.00', 'regularUnitPrice' => '20.00', 'isReduced' => false, 'rowTotal' => '20.00',
            'productUid' => 10, 'productType' => 'simple',
        ]));
    }

    public function testTheSnapshotPreservesOnlyTheBuyersOwnInputLiterallyInAllLocales(): void
    {
        $product = [10 => ['sku' => 'NK-119', 'parent' => 0, 'product_type' => 'simple']];
        $options = [
            ['title' => 'Gravur', 'value' => 'Chalk'],
            ['title' => 'Geschenktext', 'value' => "Sample 1\nSample 2"],
            ['title' => 'Zubehör', 'value' => 'Ringrolle, Reisebeutel'],
        ];
        $line = self::line('NK-119', ['options' => $options]);
        self::assertTrue(DemoOrderLine::accepts($line, $product));
        $item = DemoOrderLine::snapshot($line, 'de', '');
        self::assertStringNotContainsString('Sample', $item['options'] . $item['details']);
        self::assertStringNotContainsString('Chalk', $item['options'] . $item['details']);
        self::assertStringContainsString('Zubehör: Ringrolle, Reisebeutel', $item['details']);
        $display = DemoOrderLine::present($item, 'zh');
        self::assertSame("刻字: Chalk\n赠言: Sample 1\nSample 2\n附加配件: 戒指枕, 旅行收纳袋", $display['details']);
        self::assertArrayNotHasKey('tx_sitepackage_nook_copy', $display);
        self::assertStringContainsString('Gravur: Chalk', DemoOrderLine::present($item, null)['details']);
        $options[1]['value'] = str_repeat('花', 161);
        $changed = self::line('NK-119', ['options' => $options]);
        self::assertFalse(DemoOrderLine::accepts($changed, $product));
        self::assertNotSame(DemoOrderLine::reviewed($line), DemoOrderLine::reviewed($changed));
        $options[1]['value'] = str_repeat('花', 160);
        $options[0]['value'] = str_repeat('A', 25);
        self::assertFalse(DemoOrderLine::accepts(self::line('NK-119', ['options' => $options]), $product));
    }

    public function testConfigurableLineKeepsTheParentAndThePurchasedDimensions(): void
    {
        $rows = [
            10 => ['sku' => 'NK-202', 'product_type' => 'simple', 'parent' => 22],
            22 => ['sku' => 'NK-117', 'product_type' => 'configurable', 'parent' => 0],
        ];
        $line = self::line('NK-202', [
            'parentUid' => 22,
            'variant' => [new AttributeView(1, 'width', 'Panel width', 'cm', 'select', '130 cm'),
                new AttributeView(2, 'drop', 'Panel drop', 'cm', 'select', '260 cm')],
        ]);
        self::assertTrue(DemoOrderLine::accepts($line, $rows));
        $item = DemoOrderLine::snapshot($line, 'en', '');
        self::assertSame(22, $item['parent_product']);
        $display = DemoOrderLine::present($item, 'de');
        self::assertSame('NK-117', $display['catalogueSku']);
        self::assertSame('NK-202', $display['sku']);
        self::assertSame(NookParts::title('NK-117', 'de'), $display['title']);
        self::assertSame("Breite je Vorhang: 130 cm\nVorhanglänge: 260 cm", $display['details']);
        self::assertSame('2 × 130 × 260 cm', $display['dimensions']);
        unset($rows[22]);
        self::assertFalse(DemoOrderLine::accepts($line, $rows));
    }

    public function testGroupedProductsStayIndependentAndKeepTheirOwnSpecifications(): void
    {
        foreach (['NK-205' => 'Ø 44 × 36 cm', 'NK-206' => 'Ø 62 × 42 cm'] as $sku => $dimensions) {
            $line = self::line($sku);
            self::assertTrue(DemoOrderLine::accepts($line, [10 => ['sku' => $sku, 'product_type' => 'simple', 'parent' => 0]]));
            $item = DemoOrderLine::present(DemoOrderLine::snapshot($line, 'en', ''), 'hu');
            self::assertSame('NK-046', $item['catalogueSku']);
            self::assertSame($dimensions, $item['dimensions']);
            self::assertSame(NookParts::title($sku, 'hu'), $item['title']);
            self::assertSame(0, $item['parent_product']);
        }
    }

    public function testFixedHeadAndBothPriceModesKeepTheNativeBundleChoice(): void
    {
        foreach ([['NK-187', 'NK-207', true], ['NK-140', 'NK-209', false], ['NK-140', 'NK-129', false]] as [$sku, $part, $fixed]) {
            $rows = [
                10 => ['sku' => $part, 'product_type' => 'simple', 'parent' => 0],
                12 => ['sku' => $sku, 'product_type' => 'bundle', 'parent' => 0, 'price_type' => $fixed ? 'fixed' : 'dynamic'],
            ];
            $choice = [32 => [['s' => 7, 'q' => 1]]];
            $common = ['bundleItem' => 4, 'bundleProduct' => 12, 'bundleQty' => 2, 'bundleChoice' => $choice, 'bundleFixed' => $fixed];
            $head = self::line($sku, $common + ['productUid' => 12, 'productType' => 'bundle', 'bundleRole' => 'head', 'shippable' => false]);
            self::assertSame($fixed, DemoOrderLine::accepts($head, $rows));
            $child = self::line($part, $common + ['bundleRole' => 'part', 'bundleOption' => $fixed ? 'First cushion' : 'Coffee station']);
            self::assertTrue(DemoOrderLine::accepts($child, $rows));
            $item = DemoOrderLine::snapshot($child, 'en', $sku);
            self::assertSame(['product' => 12, 'qty' => 2, 'key' => 4, 'role' => 'part', 'choice' => $choice],
                json_decode($item['bundle'], true, flags: JSON_THROW_ON_ERROR));
            self::assertSame('2 × ' . NookParts::title($sku, 'de') . ' · ' . ($fixed ? 'Erster Polster' : 'Kaffeestation'),
                DemoOrderLine::present($item, 'de')['details']);
        }
    }

    public function testOnlyKnownProductsAndActualDownloadChoicesCanReachAnOrder(): void
    {
        foreach (['NK-209', 'NK-201', 'NK-999', 'OTHER'] as $sku) {
            self::assertFalse(DemoOrderLine::accepts(self::line($sku), [10 => ['sku' => $sku, 'product_type' => 'simple', 'parent' => 0]]));
        }
        $digital = ['productType' => 'downloadable', 'shippable' => false];
        $rows = [10 => ['sku' => 'NK-176', 'product_type' => 'downloadable', 'parent' => 0]];
        self::assertFalse(DemoOrderLine::accepts(self::line('NK-176', $digital), $rows));
        $line = self::line('NK-176', $digital + ['linkUids' => [45], 'linkTitles' => [NookParts::DOWNLOAD]]);
        self::assertTrue(DemoOrderLine::accepts($line, $rows));
        $item = DemoOrderLine::snapshot($line, 'de', '');
        self::assertSame('45', $item['downloadable_links']);
        self::assertSame(NookParts::translate(NookParts::DOWNLOAD, 'zh'), DemoOrderLine::present($item, 'zh')['details']);
        $appointment = self::line('NK-093', ['productType' => 'virtual', 'shippable' => false,
            'options' => [['title' => 'Preferred date', 'value' => '2027-01-03']]]);
        self::assertTrue(DemoOrderLine::accepts($appointment, [10 => ['sku' => 'NK-093', 'product_type' => 'virtual', 'parent' => 0]]));
        $booking = DemoOrderLine::snapshot($appointment, 'de', '');
        self::assertStringNotContainsString('2027-01-03', $booking['options'] . $booking['details']);
        self::assertSame('Wunschtermin: 2027-01-03', DemoOrderLine::present($booking, 'de')['details']);
    }
}
