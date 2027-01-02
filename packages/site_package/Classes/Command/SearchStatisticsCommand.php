<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use ApacheSolrForTypo3\Solr\System\Configuration\ConfigurationManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DatabaseCleanup\TableMetrics;
use Webconsulting\SitePackage\Search\SearchStatisticsPolicy;

/**
 * Sets up the retention of the search statistics once per installation:
 *
 *     vendor/bin/typo3 sitepackage:search-statistics:setup [--execute] [--allow-production]
 *
 * Creates the daily Scheduler task that deletes entries older than 30 days
 * (the Scheduler Advisor's prune-tx_solr_statistics), removes what that task
 * and LabStatisticsWriter would not have kept, and gives the space back.
 * An existing task stays as it is. Without --execute nothing changes.
 */
#[AsCommand(name: 'sitepackage:search-statistics:setup', description: 'Schedule the daily cleanup of the search statistics and remove surplus entries.')]
final class SearchStatisticsCommand extends Command
{
    private const string TASK = 'TYPO3\\CMS\\Scheduler\\Task\\TableGarbageCollectionTask';
    private const string GROUP = 'Privacy & retention';
    private const string CRON = '20 3 * * *';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly TableMetrics $metrics,
        private readonly LanguageServiceFactory $languages,
        private readonly SiteFinder $sites,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('execute', null, InputOption::VALUE_NONE, 'Create the task and delete the entries. Without it nothing changes.')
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
        $db = $this->pool->getConnectionForTable($table);
        $before = $this->metrics->measure([$table])[$table]['bytes'] ?? 0;
        $rows = $this->rows($db);
        $surplus = SearchStatisticsPolicy::surplus($rows, $this->silentPages($rows), time());
        $io->writeln(sprintf('%d entries in %s (%.1f MB), %d of them surplus.', count($rows), $table, $before / 1048576, count($surplus)));

        $task = $this->existingTask();
        if ($task !== null) {
            $io->writeln(sprintf('Scheduler task %d exists already%s and stays unchanged.', $task['uid'], $task['disabled'] ? ' (disabled)' : ''));
        }
        if (!$execute) {
            if ($task === null) {
                $io->writeln(sprintf('Would create the Scheduler task: daily (%s), delete after %d days.', self::CRON, SearchStatisticsPolicy::RETENTION_DAYS));
            }
            $io->note('Nothing changed. Run again with --execute.');
            return Command::SUCCESS;
        }

        if ($task === null) {
            $io->writeln(sprintf('Created Scheduler task %d.', $this->createTask()));
        }
        foreach (array_chunk($surplus, 2000) as $chunk) {
            $query = $db->createQueryBuilder();
            $query->delete($table)->where($query->expr()->in('uid', $query->createNamedParameter($chunk, Connection::PARAM_INT_ARRAY)))->executeStatement();
        }
        if ($surplus !== []) {
            $db->executeStatement('ALTER TABLE ' . $db->quoteIdentifier($table) . ' FORCE, ALGORITHM=INPLACE, LOCK=NONE');
        }
        $after = $this->metrics->measure([$table])[$table] ?? ['rows' => 0, 'bytes' => 0];
        $io->success(sprintf('%d entries deleted, %d remain (%.1f MB).', count($surplus), $after['rows'], $after['bytes'] / 1048576));
        return Command::SUCCESS;
    }

    /** @return list<array{uid: int, root: int, language: int, page: int, time: int, address: string, keywords: string}> */
    private function rows(Connection $db): array
    {
        $query = $db->createQueryBuilder();
        $query->getRestrictions()->removeAll();
        $result = $query->select('uid', 'root_pid', 'language', 'pid', 'tstamp', 'ip', 'keywords')
            ->from(SearchStatisticsPolicy::TABLE)->orderBy('tstamp')->addOrderBy('uid')->executeQuery();
        $rows = [];
        while (($row = $result->fetchAssociative()) !== false) {
            $rows[] = [
                'uid' => (int)$row['uid'],
                'root' => (int)$row['root_pid'],
                'language' => (int)$row['language'],
                'page' => (int)$row['pid'],
                'time' => (int)$row['tstamp'],
                'address' => (string)$row['ip'],
                'keywords' => (string)$row['keywords'],
            ];
        }
        return $rows;
    }

    /**
     * @param list<array{page: int}> $rows
     * @return array<int, true>
     */
    private function silentPages(array $rows): array
    {
        $manager = GeneralUtility::makeInstance(ConfigurationManager::class);
        $pages = $this->pool->getConnectionForTable('pages');
        $silent = [];
        foreach (array_unique(array_column($rows, 'page')) as $page) {
            try {
                $exists = $pages->count('*', 'pages', ['uid' => $page, 'deleted' => 0]) > 0;
                if ($exists) {
                    $this->sites->getSiteByPageId($page);
                }
            } catch (SiteNotFoundException) {
                $exists = false;
            }
            if (!$exists) {
                $silent[$page] = true;
                continue;
            }
            $configuration = $manager->getTypoScriptConfiguration($page);
            if (!$configuration->getStatistics() || !$configuration->getSearchFrequentSearches()) {
                $silent[$page] = true;
            }
        }
        return $silent;
    }

    /** @return array{uid: int, disabled: bool}|null */
    private function existingTask(): ?array
    {
        $query = $this->pool->getQueryBuilderForTable('tx_scheduler_task');
        $query->getRestrictions()->removeAll();
        $row = $query->select('uid', 'disable')->from('tx_scheduler_task')->where(
            $query->expr()->eq('tasktype', $query->createNamedParameter(self::TASK)),
            $query->expr()->eq('deleted', 0),
            $query->expr()->or(
                $query->expr()->eq('selected_tables', $query->createNamedParameter(SearchStatisticsPolicy::TABLE)),
                $query->expr()->eq('all_tables', 1),
            ),
        )->orderBy('uid')->setMaxResults(1)->executeQuery()->fetchAssociative();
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
            'tasktype' => self::TASK,
            'task_group' => $group,
            'description' => sprintf('Search statistics (tx_solr_statistics) are deleted after %d days, the period of EXT:solr\'s reports. Created by %s.', SearchStatisticsPolicy::RETENTION_DAYS, (string)$this->getName()),
            'disable' => 0,
            'all_tables' => 0,
            'selected_tables' => SearchStatisticsPolicy::TABLE,
            'number_of_days' => SearchStatisticsPolicy::RETENTION_DAYS,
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
