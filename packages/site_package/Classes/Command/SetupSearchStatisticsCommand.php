<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Attribute\AsNonSchedulableCommand;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DatabaseCleanup\TableMetrics;
use Webconsulting\SitePackage\Search\SampleSearches;
use Webconsulting\SitePackage\Search\SearchStatisticsMaintenance;
use Webconsulting\SitePackage\Search\SearchStatisticsPolicy;

/**
 * Sets up the upkeep of the search statistics once per installation:
 *
 *     vendor/bin/typo3 sitepackage:search-statistics:setup [--execute] [--allow-production]
 *
 * Creates the daily Scheduler task for sitepackage:search-statistics:prune,
 * runs the same cleanup now and gives the space back. An existing task stays
 * as it is. Without --execute nothing changes.
 */
#[AsCommand(name: 'sitepackage:search-statistics:setup', description: 'Schedule the daily cleanup of the search statistics and clean up now.')]
#[AsNonSchedulableCommand]
final class SetupSearchStatisticsCommand extends Command
{
    private const string GROUP = 'Privacy & retention';
    private const string CRON = '20 3 * * *';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly TableMetrics $metrics,
        private readonly LanguageServiceFactory $languages,
        private readonly SearchStatisticsMaintenance $maintenance,
        private readonly SampleSearches $samples,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('execute', null, InputOption::VALUE_NONE, 'Create the task and clean up. Without it nothing changes.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow --execute in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $execute = $input->getOption('execute') === true;
        if ($execute && Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('--execute in production requires --allow-production.');
            return Command::FAILURE;
        }
        if (!ExtensionManagementUtility::isLoaded('scheduler')) {
            $io->error('EXT:scheduler is not installed.');
            return Command::FAILURE;
        }
        $user = $GLOBALS['BE_USER'] ?? null;
        if (!$user instanceof BackendUserAuthentication || !$user->isAdmin()) {
            Bootstrap::initializeBackendAuthentication();
        }
        $user = $GLOBALS['BE_USER'] ?? null;
        if (!$user instanceof BackendUserAuthentication || !$user->isAdmin() || !$user->setTemporaryWorkspace(0)) {
            $io->error('Could not enter the live workspace as an administrator.');
            return Command::FAILURE;
        }
        // The Scheduler's DataHandler hook translates its messages.
        $GLOBALS['LANG'] ??= $this->languages->createFromUserPreferences($user);

        $table = SearchStatisticsPolicy::TABLE;
        $records = SearchStatisticsPolicy::records();
        $now = time();
        $before = $this->metrics->measure([$table])[$table] ?? ['rows' => 0, 'bytes' => 0];
        $surplus = $this->maintenance->surplus($records, $now);
        $io->writeln($records
            ? sprintf('Searches are recorded and kept for %d days.', SearchStatisticsPolicy::RETENTION_DAYS)
            : sprintf('Searches are not recorded. %d sample entries fill the list of frequent searches.', count($this->samples->rows())));
        $io->writeln(sprintf('%d entries in %s (%.1f MB), %d recorded searches to delete.', $before['rows'], $table, $before['bytes'] / 1048576, count($surplus)));

        $task = $this->existingTask();
        if ($task !== null) {
            $io->writeln(sprintf('Scheduler task %d exists already%s and stays unchanged.', $task['uid'], $task['disabled'] ? ' (disabled)' : ''));
        }
        if (!$execute) {
            if ($task === null) {
                $io->writeln(sprintf('Would create the daily Scheduler task (%s).', self::CRON));
            }
            $io->note('Nothing changed. Run again with --execute.');
            return Command::SUCCESS;
        }

        if ($task === null) {
            $io->writeln(sprintf('Created Scheduler task %d.', $this->createTask()));
        }
        $this->maintenance->apply($surplus, $records, $now);
        if ($surplus !== []) {
            $db = $this->pool->getConnectionForTable($table);
            $db->executeStatement('ALTER TABLE ' . $db->quoteIdentifier($table) . ' FORCE, ALGORITHM=INPLACE, LOCK=NONE');
        }
        $after = $this->metrics->measure([$table])[$table] ?? ['rows' => 0, 'bytes' => 0];
        $io->success(sprintf('%d entries deleted, %d remain (%.1f MB).', count($surplus), $after['rows'], $after['bytes'] / 1048576));
        return Command::SUCCESS;
    }

    /** @return array{uid: int, disabled: bool}|null */
    private function existingTask(): ?array
    {
        $row = $this->pool->getConnectionForTable('tx_scheduler_task')
            ->select(['uid', 'disable'], 'tx_scheduler_task', ['tasktype' => PruneSearchStatisticsCommand::NAME, 'deleted' => 0])
            ->fetchAssociative();
        return $row === false ? null : ['uid' => (int)$row['uid'], 'disabled' => (bool)$row['disable']];
    }

    private function createTask(): int
    {
        $group = $this->pool->getConnectionForTable('tx_scheduler_task_group')
            ->select(['uid'], 'tx_scheduler_task_group', ['groupName' => self::GROUP, 'deleted' => 0])->fetchOne();
        // Its own pass: the Scheduler's hook casts task_group to int.
        $group = is_numeric($group) ? (int)$group : $this->create('tx_scheduler_task_group', [
            'groupName' => self::GROUP,
            'description' => 'Deletion and anonymisation jobs with a documented retention period.',
        ]);
        return $this->create('tx_scheduler_task', [
            'tasktype' => PruneSearchStatisticsCommand::NAME,
            'task_group' => $group,
            'description' => sprintf('Search statistics (tx_solr_statistics): recorded searches are deleted after %d days. While recording is off, only the sample entries stay. Created by %s.', SearchStatisticsPolicy::RETENTION_DAYS, (string)$this->getName()),
            'disable' => 0,
            'parameters' => ['commandIdentifier' => PruneSearchStatisticsCommand::NAME, 'arguments' => [], 'options' => [], 'optionValues' => []],
            'execution_details' => ['start' => time(), 'end' => 0, 'frequency' => self::CRON, 'runningType' => 2, 'multiple' => false],
        ]);
    }

    /** @param array<string, mixed> $fields */
    private function create(string $table, array $fields): int
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([$table => ['NEWstatistics' => ['pid' => 0] + $fields]], []);
        $handler->process_datamap();
        $uid = $handler->substNEWwithIDs['NEWstatistics'] ?? null;
        if (!is_numeric($uid) || $handler->errorLog !== []) {
            throw new \RuntimeException(sprintf('%s was not created: %s', $table, implode(' ', $handler->errorLog)), 1798900000);
        }
        return (int)$uid;
    }
}
