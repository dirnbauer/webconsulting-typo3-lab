<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Site\SiteFinder;
use WapplerSystems\Commerce\Download\DownloadService;
use WapplerSystems\Commerce\Product\DownloadableLinkRepository;

/**
 * Commerce's release() always dispatches fulfilment events and sends real mail.
 * For demo payments write only its native purchase rows in the order transaction.
 * Commerce still checks the token, counts each GET atomically and streams the FAL file.
 */
final readonly class DemoDownloads
{
    public function __construct(
        private DownloadableLinkRepository $links,
        private DownloadService $downloads,
        private SiteFinder $sites,
        private HashService $hash,
        private Context $context,
    ) {}

    /**
     * Validate the real file both when ordering and when paying. A missing file,
     * public copy or unbounded right must never generate a successful demo sale.
     *
     * @param list<array<string, mixed>> $items
     * @return list<array<string, int|string>>|null
     */
    public function prepare(array $items): ?array
    {
        $purchases = [];
        foreach ($items as $item) {
            if ($item['product_type'] !== 'downloadable') {
                continue;
            }
            if ($item['sku'] !== 'NK-176' || !preg_match('/^[1-9][0-9]*$/D', (string)$item['downloadable_links'])) {
                return null;
            }
            // Only the one included plan belongs to this demo. Language overlays
            // supply labels, never an additional entitlement.
            $id = (int)$item['downloadable_links'];
            $link = $this->links->findByUid($id);
            if ($link === null || (int)$link['product'] !== (int)$item['product'] || (int)$link['pid'] !== Nook::RECORDS
                || (int)$link['deleted'] !== 0 || (int)$link['sys_language_uid'] !== 0
                || (int)$link['max_downloads'] < 1 || (int)$link['expiry_days'] < 1 || !$this->available($id)) {
                return null;
            }
            $purchases[] = [
                'order_item' => (int)($item['uid'] ?? 0),
                'link' => $id,
                'product' => (int)$item['product'],
                'title' => mb_substr($item['title'] . ' – ' . $item['details'], 0, 255),
                'max_downloads' => (int)$link['max_downloads'],
                'expiry_days' => (int)$link['expiry_days'],
            ];
        }
        return $purchases;
    }

    private function available(int $link): bool
    {
        try {
            $file = $this->links->file($link)?->getOriginalFile();
            if ($file === null || $file->isMissing() || $file->getIdentifier() !== ShopDownloadFile::IDENTIFIER) {
                return false;
            }
            $storage = $file->getStorage();
            return $storage->isOnline() && !$storage->isPublic() && $storage->hasFile($file->getIdentifier());
        } catch (ResourceException) {
            return false;
        }
    }

    /**
     * The browser has an opaque, random owner cookie. A distinct HMAC per paid
     * item and file lets only that order history reconstruct the bearer URL.
     * As in Commerce, the purchase table holds only its SHA-256 digest.
     *
     * @param array<string, mixed> $purchase
     */
    private function token(string $owner, array $purchase): string
    {
        $identity = [$owner, (int)$purchase['order_uid'], (int)$purchase['order_item'], (int)$purchase['link'], (int)$purchase['crdate']];
        return $this->hash->hmac(json_encode($identity, JSON_THROW_ON_ERROR), self::class, HashAlgo::SHA256);
    }

    /** @param list<array<string, int|string>> $purchases */
    public function grant(Connection $db, string $owner, int $order, int $paidAt, array $purchases): void
    {
        foreach ($purchases as $purchase) {
            $purchase += [
                'order_uid' => $order,
                'crdate' => $paidAt,
                'tstamp' => $paidAt,
                'status' => 'active',
                'expires_at' => $paidAt + (int)$purchase['expiry_days'] * 86400,
            ];
            unset($purchase['expiry_days']);
            $purchase['token'] = hash('sha256', $this->token($owner, $purchase));
            $db->insert(DownloadService::TABLE, $purchase);
        }
    }

    /** @param array<string, mixed> $order */
    public function revoke(array $order): void
    {
        $this->downloads->revoke($order);
    }

    /**
     * @param array<string, mixed> $order
     * @return list<array{uid: int, title: string, filename: string, url: string, expires_at: int, max_downloads: int, downloads_used: int, remaining: int, state: string}>
     */
    public function history(string $owner, array $order): array
    {
        if (!(int)$order['paid_at']) {
            return [];
        }
        $rows = [];
        $items = array_column($order['lines'], null, 'uid');
        $now = (int)$this->context->getPropertyFromAspect('date', 'timestamp');
        foreach ($this->downloads->findForOrder((int)$order['uid']) as $purchase) {
            $item = $items[(int)$purchase['order_item']] ?? null;
            if ($item === null || $item['product_type'] !== 'downloadable') {
                continue;
            }
            $token = $this->token($owner, $purchase);
            $remaining = max(0, (int)$purchase['max_downloads'] - (int)$purchase['downloads_used']);
            $state = match (true) {
                $order['payment_status'] !== 'paid', $order['status'] !== 'completed', $purchase['status'] !== 'active',
                !hash_equals((string)$purchase['token'], hash('sha256', $token)) => 'revoked',
                (int)$purchase['expires_at'] < $now => 'expired',
                !$remaining => 'exhausted',
                default => 'active',
            };
            $rows[] = [
                'uid' => (int)$purchase['uid'],
                'title' => $item['details'] ?: (string)$purchase['title'],
                'filename' => basename(ShopDownloadFile::IDENTIFIER),
                'url' => $state === 'active' ? DownloadService::url($this->sites->getSiteByIdentifier($order['site']), $token) : '',
                'expires_at' => (int)$purchase['expires_at'],
                'max_downloads' => (int)$purchase['max_downloads'],
                'downloads_used' => (int)$purchase['downloads_used'],
                'remaining' => $remaining,
                'state' => $state,
            ];
        }
        return $rows;
    }
}
