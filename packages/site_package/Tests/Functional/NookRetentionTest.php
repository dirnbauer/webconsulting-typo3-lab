<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional;

use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use WapplerSystems\Commerce\Cart\CartRepository;
use WapplerSystems\Commerce\Download\DownloadService;
use WapplerSystems\Commerce\Order\OrderRepository;
use Webconsulting\SitePackage\Command\CleanupNookCommand;
use Webconsulting\SitePackage\Features\Shop\DemoOrders;
use Webconsulting\SitePackage\Features\Shop\Nook;

final class NookRetentionTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['backend', 'frontend', 'filelist', 'extbase', 'fluid', 'scheduler'];
    protected array $testExtensionsToLoad = ['wapplersystems/form', 'wapplersystems/commerce'];

    public function testOnlyOldGuestCartsAndMarkedDemoOrdersExpireWithTheirChildren(): void
    {
        $pool = $this->getConnectionPool();
        $db = $pool->getConnectionForTable(OrderRepository::TABLE);
        $old = ['site' => 'desiderio', 'tstamp' => time() - 31 * 86400];
        $order = ['pid' => Nook::RECORDS, 'comment' => DemoOrders::MARK] + $old;
        foreach ([1 => [], 2 => ['site' => 'other'], 3 => ['tstamp' => time()], 4 => ['comment' => ''], 5 => ['pid' => 999]] as $id => $overrides) {
            $db->insert(OrderRepository::TABLE, ['uid' => $id, 'order_number' => 'test-' . $id] + $overrides + $order);
            $db->insert(OrderRepository::ITEM_TABLE, ['order_uid' => $id]);
            $db->insert(DownloadService::TABLE, ['order_uid' => $id, 'token' => hash('sha256', (string)$id)]);
        }
        foreach ([1 => [], 2 => ['site' => 'other'], 3 => ['tstamp' => time()], 4 => ['fe_user' => 1]] as $id => $overrides) {
            $db->insert(CartRepository::CART_TABLE, ['uid' => $id] + $overrides + $old);
            $db->insert(CartRepository::ITEM_TABLE, ['cart' => $id]);
        }
        $command = new CommandTester(new CleanupNookCommand($pool));
        self::assertSame(0, $command->execute(['--dry-run' => true]));
        self::assertSame(5, (int)$db->count('*', OrderRepository::TABLE, []));
        self::assertSame(4, (int)$db->count('*', CartRepository::CART_TABLE, []));
        self::assertSame(0, $command->execute([]));
        foreach ([OrderRepository::TABLE => 'uid', OrderRepository::ITEM_TABLE => 'order_uid', DownloadService::TABLE => 'order_uid',
            CartRepository::CART_TABLE => 'uid', CartRepository::ITEM_TABLE => 'cart'] as $table => $column) {
            $remaining = $db->select([$column], $table, [], [], [$column => 'ASC'])->fetchFirstColumn();
            self::assertSame(str_contains($table, '_cart') ? [2, 3, 4] : [2, 3, 4, 5], array_map('intval', $remaining));
        }
    }
}
