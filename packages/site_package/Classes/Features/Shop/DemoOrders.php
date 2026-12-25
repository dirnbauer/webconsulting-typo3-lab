<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspectFactory;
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
use WapplerSystems\Commerce\Product\ProductRowRepository;

/**
 * Persist native order records without invoking the commercial finisher, stock booking,
 * payment initiation, fulfilment events or mail. Only the server builds the order.
 */
final readonly class DemoOrders
{
    public const COOKIE = '__Host-nook-demo';
    private const TABLE = OrderRepository::TABLE;
    public const MARK = 'DEMO · No payment, delivery or fiscal value';

    public function __construct(
        private ConnectionPool $pool,
        private CartSession $session,
        private CartRepository $carts,
        private CheckoutCalculator $calculator,
        private Context $context,
        private NumberRangeService $numbers,
        private OrderRepository $orders,
        private HashService $hash,
        private DemoDownloads $downloads,
        private DemoTerms $terms,
    ) {}

    private function connection(): Connection
    {
        return $this->pool->getConnectionForTable(self::TABLE);
    }

    public function reviewToken(string $owner, CheckoutSummary $summary, SiteLanguage $language): string
    {
        $parts = [$owner, 'place', $language->getLanguageId(), $this->terms->text($language), [
            $summary->cart->version, $summary->currency, $summary->grandTotal, $summary->taxTotal,
            $summary->needsShipping, $summary->shippingMethod['uid'] ?? 0, $summary->paymentMethod['uid'] ?? 0,
        ]];
        foreach ($summary->cart->lines as $line) {
            $parts[] = DemoOrderLine::reviewed($line);
        }
        return $this->sign($parts);
    }

    public function token(string $owner, string $action, int $uid): string
    {
        return $this->sign([$owner, $action, $uid]);
    }

    /** @param list<mixed> $parts */
    private function sign(array $parts): string
    {
        return $this->hash->hmac(json_encode($parts, JSON_THROW_ON_ERROR), self::class, HashAlgo::SHA256);
    }

    private function number(Connection $db, string $type, string $prefix, int $time): string
    {
        return $this->numbers->next($db, new NumberRange('nook_' . $type, 'desiderio', 'DEMO-' . $prefix . '-'), $time);
    }

    /**
     * The catalogue also contains child records sold only through a parent.
     * Check their actual IDs and the parent against this demo's product folder.
     *
     * @return array<int, array<string, mixed>>
     */
    private function products(CheckoutSummary $summary): array
    {
        $ids = [];
        foreach ($summary->cart->lines as $line) {
            $ids[] = $line->productUid;
            $ids[] = $line->parentUid;
            $ids[] = $line->bundleProduct;
        }
        $qb = $this->pool->getQueryBuilderForTable(ProductRowRepository::TABLE);
        $rows = $qb->select('uid', 'sku', 'product_type', 'parent', 'price_type')
            ->from(ProductRowRepository::TABLE)
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter(Nook::RECORDS, Connection::PARAM_INT)),
                $qb->expr()->in('sys_language_uid', [0, -1]),
                $qb->expr()->in('uid', $qb->createNamedParameter(array_values(array_unique(array_filter($ids))), Connection::PARAM_INT_ARRAY)),
            )
            ->executeQuery()->fetchAllAssociative();
        return array_column($rows, null, 'uid');
    }

    /** @param array<string,string> $billing */
    public function place(Site $site, SiteLanguage $language, string $owner, string $token, array $billing = []): int
    {
        $cart = $this->session->getCart();
        if (!$cart || $site->getIdentifier() !== 'desiderio') {
            return 0;
        }
        $id = (int)$cart['uid'];
        $uid = $this->connection()->transactional(function (Connection $db) use ($id, $cart, $site, $language, $owner, $token, $billing): int {
            // Serialize repeat submits before recalculating prices and checking the reviewed snapshot.
            $revision = $db->fetchOne('SELECT revision FROM ' . CartRepository::CART_TABLE . ' WHERE uid = ? FOR UPDATE', [$id]);
            if ($revision === false || (int)$revision !== (int)$cart['revision']) {
                return 0;
            }
            // The POST middleware runs before TYPO3 prepares the page language.
            // Commerce resolves option labels and child titles through the Context.
            $previousLanguage = $this->context->getAspect('language');
            $this->context->setAspect('language', LanguageAspectFactory::createFromSiteLanguage($language));
            try {
                $summary = $this->calculator->calculate(
                    new CheckoutData(billing: ['country' => 'AT']),
                    CheckoutSettings::fromSite($site),
                    PriceContext::fromContext($this->context),
                    $language, false, (int)$cart['fe_user'],
                );
            } finally {
                $this->context->setAspect('language', $previousLanguage);
            }
            if (!hash_equals($this->reviewToken($owner, $summary, $language), $token)
                || $summary->cart->isEmpty() || $summary->cart->hasLinesOnRequest() || $summary->belowMinimum
                || $summary->currency !== 'EUR' || !$summary->pricesIncludeTax || $summary->taxCountry !== 'AT'
                || ($summary->paymentMethod['provider'] ?? '') !== 'cash'
                || ($summary->needsShipping && !($summary->shippingMethod['pickup'] ?? false))
                || (!$summary->needsShipping && ($summary->shippingMethod !== null || (float)$summary->weight !== 0.0))
                || $summary->needsShippingAddress || (float)$summary->shippingCost !== 0.0
                || (float)$summary->paymentFee !== 0.0 || (float)$summary->discountTotal() !== 0.0) {
                return 0;
            }
            $products = $this->products($summary);
            $items = [];
            foreach ($summary->cart->lines as $line) {
                if (!DemoOrderLine::accepts($line, $products)
                    || (float)($summary->lineTaxes[$line->uid]['rate'] ?? 0) !== 20.0) {
                    return 0;
                }
                $items[] = DemoOrderLine::snapshot(
                    $line,
                    $language->getLocale()->getLanguageCode(),
                    $products[$line->bundleProduct]['sku'] ?? '',
                ) + ['tax_rate' => 20, 'tax_amount' => $summary->lineTaxes[$line->uid]['tax']];
            }
            if ($this->downloads->prepare($items) === null) {
                return 0;
            }
            $now = time();
            $base = ['pid' => Nook::RECORDS, 'crdate' => $now, 'tstamp' => $now];
            // The order desk can switch languages after checkout. Preserve every offered translation.
            $fields = [];
            foreach ($site->getLanguages() as $translation) {
                $fields[] = [
                    'identifier' => 'terms_' . $translation->getLocale()->getLanguageCode(),
                    'label' => 'Nook demo terms',
                    'value' => $this->terms->text($translation),
                ];
            }
            if ($billing !== []) {
                $fields[] = [
                    'identifier' => 'privateBilling', 'label' => 'Private demo billing (encrypted)',
                    'value' => DemoBilling::seal($billing, $owner),
                ];
            }
            $db->insert(self::TABLE, $base + [
                'site' => 'desiderio', 'order_language' => $language->getLanguageId(),
                'order_number' => $this->number($db, 'order', 'ORD', $now),
                'invoice_number' => $this->number($db, 'invoice', 'INV', $now),
                'buyer_reference' => hash('sha256', $owner), 'comment' => self::MARK,
                'additional_fields' => json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'status' => 'on_hold', 'payment_status' => 'pending',
                'billing_first_name' => 'Alex', 'billing_last_name' => 'Muster',
                'billing_street' => 'Beispielgasse 2', 'billing_city' => 'Wien',
                'billing_zip' => '1010', 'billing_country' => 'AT', 'email' => 'alex@example.invalid',
                'shipping_method' => (int)($summary->shippingMethod['uid'] ?? 0),
                'shipping_title' => $summary->needsShipping ? 'DEMO · Vienna' : '',
                'payment_method' => $summary->paymentMethod['uid'], 'payment_title' => 'DEMO · Cash',
                'payment_provider' => 'cash', 'currency' => 'EUR', 'prices_include_tax' => 1,
                'subtotal' => $summary->goodsTotal, 'tax_total' => $summary->taxTotal,
                'grand_total' => $summary->grandTotal, 'tax_breakdown' => json_encode($summary->taxLines, JSON_THROW_ON_ERROR),
                'items' => count($items),
            ]);
            $uid = (int)$db->lastInsertId();
            foreach ($items as $index => $item) {
                $db->insert(OrderRepository::ITEM_TABLE, $base + ['order_uid' => $uid, 'sorting' => ($index + 1) * 256] + $item);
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
    public function history(string $owner, int $uid = 0, ?string $locale = null): array
    {
        $where = $this->scope($owner) + ($uid > 0 ? ['uid' => $uid] : []);
        $rows = $this->connection()->select(['*'], self::TABLE, $where, [], ['uid' => 'DESC'])->fetchAllAssociative();
        foreach ($rows as &$row) {
            $row['lines'] = array_map(
                static fn(array $line): array => DemoOrderLine::present($line, $locale),
                $this->orders->findItems((int)$row['uid']),
            );
            $row['digitalOnly'] = (int)$row['shipping_method'] === 0;
            $row['downloads'] = in_array('downloadable', array_column($row['lines'], 'product_type'), true)
                ? $this->downloads->history($owner, $row) : [];
            foreach (json_decode($row['additional_fields'] ?: '[]', true, flags: JSON_THROW_ON_ERROR) as $field) {
                if ($field['identifier'] === 'privateBilling') {
                    $row['billing'] = DemoBilling::open($field['value'], $owner);
                    continue;
                }
                $row['demo'][$field['identifier']] = $field['value'];
            }
        }
        return $rows;
    }

    public function markSent(string $owner, int $uid): void
    {
        $this->connection()->update(self::TABLE, ['invoice_sent_at' => time()], ['uid' => $uid] + $this->scope($owner));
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
                $items = $this->orders->findItems($uid);
                if ($items === [] || count($items) !== (int)$order['items']) {
                    return false;
                }
                $purchases = $this->downloads->prepare($items);
                if ($purchases === null) {
                    return false;
                }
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
            $db->update(self::TABLE, $changes + ['tstamp' => $now, 'additional_fields' => json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)], $where);
            if (isset($purchases)) {
                $this->downloads->grant($db, $owner, $uid, $now, $purchases);
            } else {
                $this->downloads->revoke($order);
            }
            return true;
        });
    }
}
