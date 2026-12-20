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
use Webconsulting\SitePackage\Features\Newsletter\SampleIssue;
use Webconsulting\WebconNewsletter\Transport\TransportFactory;

/**
 * Removes the sign-ups visitors made in the public newsletter demo, for good.
 * newsletter:signup:expire empties only requests nobody confirmed; a confirmed
 * one is the proof of a consent and stays. In the demo it proves nothing, and
 * an address somebody typed has no reason to stay.
 *
 * Works only while the dry run is locked: with a live transport the records
 * are real and must not go.
 *
 * Meant for the scheduler ("Execute console commands"), once an hour.
 */
#[AsCommand(name: 'sitepackage:purge-demo-signups', description: 'Delete the newsletter sign-ups visitors made in the demo, after a number of hours.')]
final class PurgeDemoSignupsCommand extends Command
{
    private const string TABLE = 'tx_webconnewsletter_consent';

    public function __construct(private readonly ConnectionPool $pool)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('hours', null, InputOption::VALUE_REQUIRED, 'Keep sign-ups that are younger than this; 0 deletes all.', '24')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count the sign-ups; delete nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Delete in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (!TransportFactory::isLocked()) {
            $io->error(sprintf('%s=1 is not set. Without the lock these records may be real consents; nothing was deleted.', TransportFactory::LOCK));
            return Command::FAILURE;
        }
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Deleting in production requires --allow-production.');
            return Command::FAILURE;
        }
        $hours = $input->getOption('hours');
        if (!is_string($hours) || !ctype_digit($hours)) {
            $io->error('--hours must be a whole number.');
            return Command::INVALID;
        }
        $query = $this->pool->getQueryBuilderForTable(self::TABLE);
        $query->getRestrictions()->removeAll();
        $query->from(self::TABLE)->where(
            $query->expr()->eq('site_identifier', $query->createNamedParameter(SampleIssue::SITE)),
            $query->expr()->lte('crdate', $query->createNamedParameter(time() - (int)$hours * 3600, Connection::PARAM_INT)),
        );
        if ($input->getOption('dry-run') === true) {
            $count = $query->count('uid')->executeQuery()->fetchOne();
            $io->success(sprintf('%d demo sign-ups would be deleted.', is_numeric($count) ? (int)$count : 0));
            return Command::SUCCESS;
        }
        $deleted = $query->delete(self::TABLE)->executeStatement();
        $io->success(sprintf('%d demo sign-ups deleted.', $deleted));

        return Command::SUCCESS;
    }
}
