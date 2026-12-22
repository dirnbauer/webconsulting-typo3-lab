<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use WapplerSystems\Commerce\Cart\CartRepository;
use WapplerSystems\Commerce\Cart\CartSession;
use WapplerSystems\Commerce\Checkout\CheckoutCalculator;
use WapplerSystems\Commerce\Checkout\CheckoutData;
use WapplerSystems\Commerce\Checkout\CheckoutSettings;
use WapplerSystems\Commerce\Checkout\CheckoutSummary;
use WapplerSystems\Commerce\Numbering\NumberRange;
use WapplerSystems\Commerce\Numbering\NumberRangeService;
use WapplerSystems\Commerce\Order\OrderRepository;
use WapplerSystems\Commerce\Pricing\PriceContext;

/**
 * Persist native order records without invoking the commercial finisher, stock booking,
 * payment initiation, fulfilment events or mail. Only the server builds the order.
 */
final readonly class DemoOrders
{
    public const COOKIE = '__Host-nook-demo';
    private const TABLE = OrderRepository::TABLE;
    private const MARK = 'DEMO · No payment, delivery or fiscal value';

    public function __construct(
        private ConnectionPool $pool,
        private CartSession $session,
        private CartRepository $carts,
        private CheckoutCalculator $calculator,
        private Context $context,
        private NumberRangeService $numbers,
        private OrderRepository $orders,
        private HashService $hash,
    ) {}

    private function connection(): Connection
    {
        return $this->pool->getConnectionForTable(self::TABLE);
    }

    public function token(string $owner, string $action, int $uid = 0, ?CheckoutSummary $summary = null): string
    {
        $parts = [$owner, $action, $uid];
        if ($summary !== null) {
            $parts[] = [$summary->cart->version, $summary->grandTotal, $summary->taxTotal, $summary->shippingMethod['uid'] ?? 0, $summary->paymentMethod['uid'] ?? 0];
            foreach ($summary->cart->lines as $line) {
                $parts[] = [$line->sku, $line->quantity, $line->unitPrice, $line->rowTotal];
            }
        }
        return $this->hash->hmac(json_encode($parts, JSON_THROW_ON_ERROR), self::class, HashAlgo::SHA256);
    }

    private function number(Connection $db, string $type, string $prefix, int $time): string
    {
        return $this->numbers->next($db, new NumberRange('nook_' . $type, 'desiderio', 'DEMO-' . $prefix . '-'), $time);
    }

    public function place(Site $site, SiteLanguage $language, string $owner, string $token): int
    {
        $cart = $this->session->getCart();
        if (!$cart || $site->getIdentifier() !== 'desiderio') {
            return 0;
        }
        $id = (int)$cart['uid'];
        $uid = $this->connection()->transactional(function (Connection $db) use ($id, $cart, $site, $language, $owner, $token): int {
            // Serialize repeat submits before recalculating prices and checking the reviewed snapshot.
            $revision = $db->fetchOne('SELECT revision FROM ' . CartRepository::CART_TABLE . ' WHERE uid = ? FOR UPDATE', [$id]);
            if ($revision === false || (int)$revision !== (int)$cart['revision']) {
                return 0;
            }
            $summary = $this->calculator->calculate(
                new CheckoutData(billing: ['country' => 'AT']),
                CheckoutSettings::fromSite($site),
                PriceContext::fromContext($this->context),
                $language, false, (int)$cart['fe_user'],
            );
            if (!hash_equals($this->token($owner, 'place', 0, $summary), $token)
                || $summary->cart->isEmpty() || $summary->cart->hasLinesOnRequest() || $summary->belowMinimum
                || $summary->currency !== 'EUR' || !$summary->pricesIncludeTax || $summary->taxCountry !== 'AT'
                || ($summary->paymentMethod['provider'] ?? '') !== 'cash' || !$summary->shippingMethod
                || $summary->needsShippingAddress || (float)$summary->shippingCost !== 0.0
                || (float)$summary->paymentFee !== 0.0 || (float)$summary->discountTotal() !== 0.0) {
                return 0;
            }
            $catalogue = NookCatalogue::read();
            foreach ($summary->cart->lines as $line) {
                if (!isset($catalogue[$line->sku]) || $line->productType !== 'simple'
                    || (float)($summary->lineTaxes[$line->uid]['rate'] ?? 0) !== 20.0) {
                    return 0;
                }
            }
            $now = time();
            $base = ['pid' => Nook::RECORDS, 'crdate' => $now, 'tstamp' => $now];
            $db->insert(self::TABLE, $base + [
                'site' => 'desiderio', 'order_language' => $language->getLanguageId(),
                'order_number' => $this->number($db, 'order', 'ORD', $now),
                'invoice_number' => $this->number($db, 'invoice', 'INV', $now),
                'buyer_reference' => hash('sha256', $owner), 'comment' => self::MARK,
                'status' => 'on_hold', 'payment_status' => 'pending',
                'billing_first_name' => 'Alex', 'billing_last_name' => 'Muster',
                'billing_street' => 'Beispielgasse 2', 'billing_city' => 'Wien',
                'billing_zip' => '1010', 'billing_country' => 'AT', 'email' => 'alex@example.invalid',
                'shipping_method' => $summary->shippingMethod['uid'], 'shipping_title' => 'DEMO · Vienna',
                'payment_method' => $summary->paymentMethod['uid'], 'payment_title' => 'DEMO · Cash',
                'payment_provider' => 'cash', 'currency' => 'EUR', 'prices_include_tax' => 1,
                'subtotal' => $summary->goodsTotal, 'tax_total' => $summary->taxTotal,
                'grand_total' => $summary->grandTotal, 'tax_breakdown' => json_encode($summary->taxLines, JSON_THROW_ON_ERROR),
                'items' => count($summary->cart->lines),
            ]);
            $uid = (int)$db->lastInsertId();
            foreach ($summary->cart->lines as $index => $line) {
                $db->insert(OrderRepository::ITEM_TABLE, $base + [
                    'order_uid' => $uid, 'sorting' => ($index + 1) * 256, 'product' => $line->productUid,
                    'product_type' => $line->productType, 'sku' => $line->sku, 'title' => $line->title,
                    'quantity' => $line->quantity, 'unit_price' => $line->unitPrice, 'row_total' => $line->rowTotal,
                    'tax_class' => $line->taxClass, 'tax_rate' => 20, 'tax_amount' => $summary->lineTaxes[$line->uid]['tax'],
                ]);
            }
            $this->carts->delete($id);
            return $uid;
        });
        if ($uid > 0) {
            $this->session->forget();
        }
        return $uid;
    }

    /** @return array<string, int|string> */
    private function scope(string $owner): array
    {
        return ['site' => 'desiderio', 'pid' => Nook::RECORDS, 'deleted' => 0, 'comment' => self::MARK, 'buyer_reference' => hash('sha256', $owner)];
    }

    /** @return list<array<string, mixed>> */
    public function history(string $owner, int $uid = 0): array
    {
        $where = $this->scope($owner) + ($uid > 0 ? ['uid' => $uid] : []);
        $rows = $this->connection()->select(['*'], self::TABLE, $where, [], ['uid' => 'DESC'])->fetchAllAssociative();
        foreach ($rows as &$row) {
            $row['lines'] = $this->orders->findItems((int)$row['uid']);
            foreach (json_decode($row['additional_fields'] ?: '[]', true, flags: JSON_THROW_ON_ERROR) as $field) {
                $row['demo'][$field['identifier']] = $field['value'];
            }
        }
        return $rows;
    }

    public function change(string $owner, int $uid, string $action): bool
    {
        return $this->connection()->transactional(function (Connection $db) use ($owner, $uid, $action): bool {
            $where = ['uid' => $uid] + $this->scope($owner);
            $order = $db->fetchAssociative('SELECT * FROM ' . self::TABLE . ' WHERE uid = ? AND buyer_reference = ? FOR UPDATE', [$uid, $where['buyer_reference']]);
            if (!$order || array_diff_assoc($where, $order)) {
                return false;
            }
            $now = time();
            $fields = json_decode($order['additional_fields'] ?: '[]', true, flags: JSON_THROW_ON_ERROR);
            $paid = $order['payment_status'] === 'paid';
            if ($action === 'cash' && $order['status'] === 'on_hold' && $order['payment_status'] === 'pending') {
                $changes = ['payment_status' => 'paid', 'paid_at' => $now, 'completed_at' => $now, 'status' => 'completed'];
                $fields[] = ['identifier' => 'receipt', 'label' => 'Demo cash receipt', 'value' => $this->number($db, 'receipt', 'CASH', $now)];
            } elseif ($action === 'withdraw' && in_array($order['status'], ['on_hold', 'completed'], true)) {
                $changes = ['status' => 'canceled', 'canceled_at' => $now];
            } elseif ($action === 'refund' && $paid && $order['status'] === 'canceled') {
                $changes = ['payment_status' => 'refunded', 'refunded_total' => $order['grand_total']];
                $fields[] = ['identifier' => 'credit', 'label' => 'Demo refund', 'value' => $this->number($db, 'credit', 'CR', $now)];
                $fields[] = ['identifier' => 'refunded', 'label' => 'Demo refund time', 'value' => (string)$now];
            } else {
                return false;
            }
            $db->update(self::TABLE, $changes + ['tstamp' => $now, 'additional_fields' => json_encode($fields, JSON_THROW_ON_ERROR)], $where);
            return true;
        });
    }
}
