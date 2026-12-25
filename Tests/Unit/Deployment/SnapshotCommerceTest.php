<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;

final class SnapshotCommerceTest extends TestCase
{
    public function testThePublicShopContainsProductsButNoPrivatePurchases(): void
    {
        $script = file_get_contents(dirname(__DIR__, 3) . '/Build/Scripts/lib/public-snapshot.sh');
        self::assertIsString($script);
        self::assertSame(1, preg_match("/^SNAPSHOT_SENSITIVE_PATTERN='([^']+)'$/m", $script, $matches));
        $pattern = '/' . $matches[1] . '/i';
        foreach (['address', 'apikey', 'cart', 'cart_item', 'order', 'order_item', 'order_history', 'payment_event',
            'payment_transaction', 'withdrawal', 'creditmemo_item', 'downloadable_purchase', 'wishlist_item'] as $private) {
            self::assertMatchesRegularExpression($pattern, 'tx_wscommerce_' . $private);
        }
        foreach (['product', 'review', 'orderstatus', 'paymentmethod', 'downloadablelink', 'bundleselection'] as $catalogue) {
            self::assertDoesNotMatchRegularExpression($pattern, 'tx_wscommerce_domain_model_' . $catalogue);
        }
    }
}
