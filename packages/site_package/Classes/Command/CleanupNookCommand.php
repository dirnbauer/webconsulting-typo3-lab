<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use WapplerSystems\Commerce\Cart\CartRepository;
use WapplerSystems\Commerce\Download\DownloadService;
use WapplerSystems\Commerce\Order\OrderRepository;
use Webconsulting\SitePackage\Features\Shop\DemoOrders;
use Webconsulting\SitePackage\Features\Shop\Nook;

#[AsCommand('sitepackage:nook:cleanup', 'Remove inactive Nook guest carts and simulated orders after 30 days')]
final class CleanupNookCommand extends Command
{
    public function __construct(private readonly ConnectionPool $pool)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count without deleting');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $cutoff = time() - 30 * 86400;
        $preview = $input->getOption('dry-run');
        foreach ([CartRepository::CART_TABLE, OrderRepository::TABLE] as $table) {
            $db = $this->pool->getConnectionForTable($table);
            $cart = $table === CartRepository::CART_TABLE;
            $scope = $cart ? 'fe_user = 0' : 'pid = ? AND comment = ?';
            $params = $cart ? [] : [Nook::RECORDS, DemoOrders::MARK];
            $where = "site = ? AND tstamp > 0 AND tstamp < ? AND " . $scope;
            $values = ['desiderio', $cutoff, ...$params];
            if ($preview) {
                $output->writeln($table . ' eligible: ' . $db->fetchOne("SELECT COUNT(*) FROM $table WHERE $where", $values));
                continue;
            }
            $total = 0;
            do {
                $count = $db->transactional(static function (Connection $db) use ($table, $where, $values, $cart): int {
                    // Recheck age under the same row locks used for payment and withdrawal.
                    $ids = $db->fetchFirstColumn("SELECT uid FROM $table WHERE $where ORDER BY uid LIMIT 100 FOR UPDATE", $values);
                    if (!$ids) {
                        return 0;
                    }
                    $children = $cart ? [CartRepository::ITEM_TABLE] : [DownloadService::TABLE, 'tx_wscommerce_order_history', OrderRepository::ITEM_TABLE];
                    $foreignKey = $cart ? 'cart' : 'order_uid';
                    foreach ($children as $child) {
                        $db->executeStatement("DELETE FROM $child WHERE $foreignKey IN (?)", [$ids], [Connection::PARAM_INT_ARRAY]);
                    }
                    return (int)$db->executeStatement("DELETE FROM $table WHERE uid IN (?)", [$ids], [Connection::PARAM_INT_ARRAY]);
                });
                $total += $count;
            } while ($count === 100);
            $output->writeln($table . ' removed: ' . $total);
        }
        return Command::SUCCESS;
    }
}
