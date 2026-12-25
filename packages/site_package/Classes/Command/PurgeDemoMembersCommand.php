<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\SitePackage\Features\Members\DemoAddress;

/**
 * Removes the accounts visitors created in the public demo, for good: rows a
 * member deleted are still in fe_users with deleted = 1, and a name a visitor
 * typed has no reason to stay. DataHandler would only mark the rows again, so
 * this command deletes them in the database, with their sessions and
 * femanager's log.
 *
 * An account belongs to the demo when it sits in the folder "Website users",
 * came through the registration form (femanager then stores which confirmation
 * it needs) and has an address of the demo. Accounts an administrator created
 * have no such value and stay.
 *
 * Meant for the scheduler ("Execute console commands"), once an hour.
 */
#[AsCommand(name: 'sitepackage:purge-demo-members', description: 'Delete the accounts visitors registered in the demo, after a number of hours.')]
final class PurgeDemoMembersCommand extends Command
{
    private const string USER_FOLDER_SLUG = '/website-users';

    public function __construct(private readonly ConnectionPool $pool)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('hours', null, InputOption::VALUE_REQUIRED, 'Keep accounts that are younger than this. Accounts the member deleted go at once.', '24')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count the accounts; delete nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Delete in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Deleting in production requires --allow-production.');
            return Command::FAILURE;
        }
        $hours = $input->getOption('hours');
        if (!is_numeric($hours) || (int)$hours < 1) {
            $io->error('--hours must be 1 or more.');
            return Command::INVALID;
        }
        $accounts = $this->accounts(time() - (int)$hours * 3600);
        if ($input->getOption('dry-run') === true) {
            $io->success(sprintf('%d demo accounts would be deleted.', count($accounts)));
            return Command::SUCCESS;
        }
        foreach (array_chunk($accounts, 200) as $uids) {
            $this->delete('fe_sessions', 'ses_userid', $uids);
            $this->delete('tx_webconopendata_token', 'owner', $uids);
            $this->delete('tx_femanager_domain_model_log', 'user', $uids);
            $this->delete('tx_lms3scormplayer_domain_model_userscormpackage', 'user', $uids);
            $this->delete('fe_users', 'uid', $uids);
        }
        $io->success(sprintf('%d demo accounts deleted.', count($accounts)));

        return Command::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function accounts(int $olderThan): array
    {
        $folder = $this->pool->getConnectionForTable('pages')
            ->select(['uid'], 'pages', ['slug' => self::USER_FOLDER_SLUG, 'sys_language_uid' => 0, 'deleted' => 0])->fetchOne();
        if (!is_numeric($folder)) {
            return [];
        }
        $query = $this->pool->getQueryBuilderForTable('fe_users');
        $query->getRestrictions()->removeAll();
        $rows = $query->select('uid', 'email')->from('fe_users')->where(
            $query->expr()->eq('pid', (int)$folder),
            $query->expr()->gt('tx_femanager_confirmation_required', 0),
            $query->expr()->or(
                $query->expr()->eq('deleted', 1),
                $query->expr()->lt('crdate', $olderThan),
            ),
        )->executeQuery()->fetchAllAssociative();

        return array_values(array_map(
            static fn(array $row): int => (int)$row['uid'],
            array_filter($rows, static fn(array $row): bool => DemoAddress::isReserved((string)$row['email'])),
        ));
    }

    /**
     * @param list<int> $uids
     */
    private function delete(string $table, string $column, array $uids): void
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->delete($table)
            ->where($query->expr()->in($column, $query->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
            ->executeStatement();
    }
}
