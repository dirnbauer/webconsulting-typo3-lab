<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Shop;

use Doctrine\DBAL\Result;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\NullLogger;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileReference;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use WapplerSystems\Commerce\Download\DownloadService;
use WapplerSystems\Commerce\Order\OrderMailer;
use WapplerSystems\Commerce\Order\OrderRepository;
use WapplerSystems\Commerce\Product\DownloadableLinkRepository;
use Webconsulting\SitePackage\Features\Shop\DemoDownloads;
use Webconsulting\SitePackage\Features\Shop\Nook;
use Webconsulting\SitePackage\Features\Shop\ShopDownloadFile;

#[BackupGlobals(true)]
final class DemoDownloadsTest extends TestCase
{
    private const int NOW = 1776650000;

    /** @return array{DemoDownloads, DownloadService} */
    private function services(ConnectionPool $pool, FileRepository $files): array
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'nook-demo-test';
        $context = $this->createStub(Context::class);
        $context->method('getPropertyFromAspect')->willReturn(self::NOW);
        $sites = $this->createStub(SiteFinder::class);
        $sites->method('getSiteByIdentifier')->willReturn(new Site('desiderio', 505, ['base' => 'https://example.org/']));
        $links = new DownloadableLinkRepository($pool, $context, $files);
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->expects(self::never())->method('dispatch');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');
        $commerce = new DownloadService(
            $pool, new OrderRepository($pool), $links, new OrderMailer($mailer, $events),
            $sites, $context, new NullLogger(), $events,
        );
        return [new DemoDownloads($links, $commerce, $sites, new HashService(), $context), $commerce];
    }

    private function query(Result $result): QueryBuilder
    {
        $qb = $this->createStub(QueryBuilder::class);
        foreach (['select', 'from', 'where', 'orderBy'] as $method) {
            $qb->method($method)->willReturnSelf();
        }
        $qb->method('executeQuery')->willReturn($result);
        return $qb;
    }

    /** @return array<string, array{bool, bool, string, int, int, bool}> */
    public static function downloadCases(): array
    {
        return [
            'available' => [true, false, ShopDownloadFile::IDENTIFIER, 5, 7, true],
            'file missing' => [false, false, ShopDownloadFile::IDENTIFIER, 5, 7, false],
            'public storage' => [true, true, ShopDownloadFile::IDENTIFIER, 5, 7, false],
            'unrelated asset' => [true, false, '/other.pdf', 5, 7, false],
            'unlimited downloads' => [true, false, ShopDownloadFile::IDENTIFIER, 0, 7, false],
            'permanent link' => [true, false, ShopDownloadFile::IDENTIFIER, 5, 0, false],
        ];
    }

    #[DataProvider('downloadCases')]
    public function testOnlyTheBoundedPrivateFjordPlanCanBePurchased(
        bool $exists, bool $public, string $identifier, int $max, int $days, bool $valid,
    ): void {
        $storage = $this->createStub(ResourceStorage::class);
        $storage->method('isOnline')->willReturn(true);
        $storage->method('isPublic')->willReturn($public);
        $storage->method('hasFile')->willReturn($exists);
        $file = $this->createStub(File::class);
        $file->method('getIdentifier')->willReturn($identifier);
        $file->method('getStorage')->willReturn($storage);
        $ref = $this->createStub(FileReference::class);
        $ref->method('getOriginalFile')->willReturn($file);
        $files = $this->createStub(FileRepository::class);
        $files->method('findByRelation')->willReturn([$ref]);
        $result = $this->createStub(Result::class);
        $result->method('fetchAssociative')->willReturn([
            'product' => 76, 'pid' => Nook::RECORDS, 'sys_language_uid' => 0, 'deleted' => 0,
            'max_downloads' => $max, 'expiry_days' => $days,
        ]);
        $pool = $this->createStub(ConnectionPool::class);
        $pool->method('getQueryBuilderForTable')->willReturn($this->query($result));
        [$demo] = $this->services($pool, $files);
        $purchases = $demo->prepare([[
            'uid' => 42, 'sku' => 'NK-176', 'product' => 76, 'product_type' => 'downloadable',
            'title' => 'Fjord', 'details' => 'Plan', 'downloadable_links' => '7',
        ]]);
        self::assertSame($valid ? [[
            'order_item' => 42, 'link' => 7, 'product' => 76, 'title' => 'Fjord – Plan',
            'max_downloads' => 5, 'expiry_days' => 7,
        ]] : null, $purchases);
    }

    /** No database or email transport is used. Exercise Commerce's own token lookup and revoke methods. */
    public function testThePaidOrdersOwnerCanRetrieveOnlyAUsableLink(): void
    {
        $now = self::NOW;
        $owner = bin2hex(random_bytes(32));
        $pool = $this->createStub(ConnectionPool::class);
        $db = $this->createMock(Connection::class);
        $pool->method('getConnectionForTable')->willReturn($db);
        [$demo, $commerce] = $this->services($pool, $this->createStub(FileRepository::class));
        $item = ['uid' => 42, 'sku' => 'NK-176', 'product_type' => 'downloadable', 'details' => 'Fjord · Stellplan 1:20 (PDF)'];
        $order = ['uid' => 87, 'site' => 'desiderio', 'paid_at' => $now, 'status' => 'completed', 'payment_status' => 'paid', 'lines' => [$item]];
        self::assertSame([], $demo->history($owner, ['paid_at' => 0] + $order));
        self::assertNull($demo->prepare([$item + ['downloadable_links' => '']]));
        self::assertSame([], $demo->prepare([['product_type' => 'virtual']]));

        $purchase = [];
        $db->expects(self::once())->method('insert')->willReturnCallback(
            static function (string $table, array $data) use (&$purchase): int {
                self::assertSame(DownloadService::TABLE, $table);
                $purchase = $data + ['uid' => 301, 'downloads_used' => 0];
                return 1;
            },
        );
        $demo->grant($db, $owner, 87, $now, [[
            'order_item' => 42, 'product' => 76, 'link' => 7, 'title' => 'Fjord', 'max_downloads' => 5, 'expiry_days' => 7,
        ]]);
        self::assertSame($now + 7 * 86400, $purchase['expires_at']);
        self::assertSame('active', $purchase['status']);
        $result = $this->createStub(Result::class);
        $result->method('fetchAllAssociative')->willReturnCallback(static function () use (&$purchase): array {
            return [$purchase];
        });
        $db->method('createQueryBuilder')->willReturn($this->query($result));

        $link = $demo->history($owner, $order)[0];
        self::assertSame('active', $link['state']);
        self::assertSame($item['details'], $link['title']);
        self::assertSame(5, $link['remaining']);
        self::assertStringStartsWith('https://example.org/_commerce/download/', $link['url']);
        $token = basename($link['url']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $token);
        self::assertSame(hash('sha256', $token), $purchase['token']);
        self::assertNotContains($token, $purchase);
        $result->method('fetchAssociative')->willReturn($purchase);
        $db->expects(self::once())->method('select')->with(['*'], DownloadService::TABLE, ['token' => $purchase['token']])->willReturn($result);
        self::assertSame($purchase, $commerce->findByToken($token));

        self::assertSame('', $demo->history('somebody-else', $order)[0]['url']);
        self::assertSame('', $demo->history($owner, ['payment_status' => 'refunded'] + $order)[0]['url']);
        self::assertSame('', $demo->history($owner, ['status' => 'canceled'] + $order)[0]['url']);
        $purchase['downloads_used'] = 4;
        self::assertSame(1, $demo->history($owner, $order)[0]['remaining']);
        $purchase['downloads_used'] = 5;
        self::assertSame('exhausted', $demo->history($owner, $order)[0]['state']);
        self::assertSame('', $demo->history($owner, $order)[0]['url']);
        $purchase['downloads_used'] = 1;
        $purchase['expires_at'] = $now - 1;
        self::assertSame('expired', $demo->history($owner, $order)[0]['state']);
        self::assertSame('', $demo->history($owner, $order)[0]['url']);
        self::assertSame('expired', $commerce->consume($purchase));
        $db->expects(self::once())->method('update')->with(
            DownloadService::TABLE,
            ['status' => 'revoked', 'tstamp' => $now],
            ['order_uid' => 87, 'status' => 'active'],
        )->willReturn(1);
        $demo->revoke($order);
        $purchase['status'] = 'revoked';
        self::assertSame('revoked', $demo->history($owner, $order)[0]['state']);
        self::assertSame('', $demo->history($owner, $order)[0]['url']);
        self::assertSame('revoked', $commerce->consume($purchase));
    }
}
