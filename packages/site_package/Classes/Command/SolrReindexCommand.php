<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use ApacheSolrForTypo3\Solr\ConnectionManager;
use ApacheSolrForTypo3\Solr\Domain\Index\IndexService;
use ApacheSolrForTypo3\Solr\Domain\Index\Queue\QueueInitializationService;
use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use ApacheSolrForTypo3\Solr\Domain\Site\Site;
use ApacheSolrForTypo3\Solr\Domain\Site\SiteRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\PublicSites\Indexer;
use Webconsulting\SitePackage\Search\LabConnectionManager;

/**
 * Starts a full re-index of the Solr sites.
 *
 * Seeders and a database push write past the Solr record monitor, so the
 * index keeps documents of pages that no longer exist and misses new ones.
 * This does what the backend's "re-index" does, for every Solr site (or
 * the ones given): delete the site's documents from each core, then queue
 * every enabled indexing configuration again. With --index it also works
 * through each site's queue, in batches, until nothing is pending - what
 * the scheduler's IndexQueueWorkerTask does, without needing one per site:
 *
 *     vendor/bin/typo3 sitepackage:solr:reindex --index
 *
 * --verify then compares, per site, the queue (indexed, failed, pending)
 * with the documents each of the site's cores holds, and exits 1 when an
 * item failed, items are still pending, or the site's cores hold no
 * document although the queue indexed some. --check does only that, without
 * clearing or queueing anything (after a push, or to look at a live site).
 *
 * --only=addresses,events repeats single indexing configurations: their
 * documents are deleted and queued again, everything else stays indexed.
 *
 * EXT:solr ships no console command for this.
 */
#[AsCommand(
    name: 'sitepackage:solr:reindex',
    description: 'Clear the Solr documents of each Solr site and queue all its indexing configurations again.',
)]
final class SolrReindexCommand extends Command
{
    public function __construct(private readonly Indexer $directory)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('generation', null, InputOption::VALUE_REQUIRED, 'Expected inactive Solr generation for the lab controller');
        $this->addOption('site', null, InputOption::VALUE_REQUIRED, 'Only these site root page uids, comma-separated');
        $this->addOption('only', null, InputOption::VALUE_REQUIRED, 'Only these indexing configurations, comma-separated (for example addresses,events); the other documents stay');
        $this->addOption('index', null, InputOption::VALUE_NONE, 'Index the queued items right away, in batches of 50');
        $this->addOption('single-batch', null, InputOption::VALUE_NONE, 'Worker mode: process up to 50 existing items for one --site with --pending');
        $this->addOption('pending', null, InputOption::VALUE_NONE, 'Process and verify existing queues without clearing the index or queueing new items');
        $this->addOption('verify', null, InputOption::VALUE_NONE, 'Afterwards compare queue and documents per core; exit 1 on failed or pending items or an empty index');
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Only compare queue and documents per core (no clearing, no queueing)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $check = (bool)$input->getOption('check');
        $pendingOnly = (bool)$input->getOption('pending');
        if ($pendingOnly && ($check || $input->getOption('index') || $input->getOption('only') !== null)) {
            $io->error('Use --pending alone or with --site, without --only, --index or --check.');
            return Command::INVALID;
        }
        // Solr renders uncached frontend requests in this PHP process. Do not
        // compete with Apache or the chat workers for their cgroup memory.
        if (!$check && getenv('LAB_WEB_REVISION') && getenv('LAB_ROLE') !== 'indexer') {
            $io->error('Run on the host: python3 /var/lib/typo3-lab-rollout/bin/reindex.py --pending (or --index for a rebuild).');
            return Command::FAILURE;
        }
        $option = $input->getOption('site');
        $only = is_string($option) && $option !== '' ? array_map('intval', explode(',', $option)) : [];

        $singleBatch = (bool)$input->getOption('single-batch');
        if ($singleBatch && (!$pendingOnly || count($only) !== 1 || $only[0] <= 0 || $input->getOption('verify'))) {
            $io->error('A worker needs --pending and one --site. Verification belongs to the parent.');
            return Command::INVALID;
        }

        $option = $input->getOption('only');
        $onlyNames = is_string($option) && $option !== '' ? array_map('trim', explode(',', $option)) : [];

        $target = getenv('LAB_SOLR_TARGET');
        if ($input->getOption('generation') !== ($target === false ? null : $target)
            || ($target !== false && (
                getenv('LAB_ROLE') !== 'indexer'
                || !in_array($target, ['blue', 'green'], true)
                || $target === LabConnectionManager::activeSlot()
            ))
        ) {
            $io->error('Refusing to build on the serving or an unexpected Solr generation.');
            return Command::FAILURE;
        }
        if (getenv('LAB_WEB_REVISION') && !$pendingOnly && !$check && $only === [] && $onlyNames === [] && !$target) {
            $io->error('A full live rebuild requires an inactive Solr generation.');
            return Command::FAILURE;
        }
        $sites = GeneralUtility::makeInstance(SiteRepository::class)->getAvailableSites();
        $connectionManager = GeneralUtility::makeInstance(ConnectionManager::class);
        if ($target !== false) {
            if (!$connectionManager instanceof LabConnectionManager) {
                $io->error('Missing lab Solr connection manager.');
                return Command::FAILURE;
            }
            // Validate every effective endpoint before sending even the first delete.
            foreach ($sites as $candidateSite) {
                foreach ($connectionManager->getConnectionsBySite($candidateSite) as $connection) {
                    foreach (['read', 'write'] as $mode) {
                        if ($connection->getEndpoint($mode)->getHost() !== $connectionManager->labHost()) {
                            $io->error('Unexpected Solr host for site ' . $candidateSite->getRootPageId());
                            return Command::FAILURE;
                        }
                    }
                }
            }
        }
        $initialization = GeneralUtility::makeInstance(QueueInitializationService::class);
        $failed = false;

        $verify = $check || $pendingOnly || (bool)$input->getOption('verify');
        $verified = [];
        foreach ($sites as $site) {
            if ($only !== [] && !in_array($site->getRootPageId(), $only, true)) {
                continue;
            }
            if ($singleBatch) {
                $this->indexBatch($site);
                return Command::SUCCESS;
            }
            if ($check || $pendingOnly) {
                if ($site->getSolrConfiguration()->getEnabledIndexQueueConfigurationNames() !== []) {
                    if ($pendingOnly) {
                        $this->drainQueue($site, $io);
                    }
                    $verified[] = $this->verifySite($site, $connectionManager);
                }
                continue;
            }
            $configuration = $site->getSolrConfiguration();
            $names = array_values(array_filter(
                $configuration->getEnabledIndexQueueConfigurationNames(),
                static fn (mixed $name): bool => is_string($name) && ($onlyNames === [] || in_array($name, $onlyNames, true))
            ));
            if ($names === []) {
                continue;
            }

            // Every document of the site, not only the types it indexes today:
            // a type whose configuration is gone (skillflow's own skill table
            // before it indexed nr_llm's) was never deleted, and its documents
            // stayed in the results and the facets with links that no longer
            // work. Everything the site should have is queued again below.
            $deleteQuery = 'siteHash:' . $site->getSiteHash();
            if ($onlyNames !== []) {
                $types = array_map($configuration->getIndexQueueTypeOrFallbackToConfigurationName(...), $names);
                $deleteQuery .= ' AND type:(' . implode(' OR ', $types) . ')';
            }
            foreach ($connectionManager->getConnectionsBySite($site) as $connection) {
                $connection->getWriteService()->deleteByQuery($deleteQuery);
                if ($configuration->getEnableCommits()) {
                    $connection->getWriteService()->commit(false, false);
                }
            }

            // Directory profiles are bulk-indexed, outside the page queue.
            if ($onlyNames === [] && $site->getSiteIdentifier() === 'desiderio') {
                $indexed = $this->directory->refresh($site, skipMissingPage: true);
                if ($indexed !== []) {
                    $io->writeln('  Austrian website profiles: ' . json_encode($indexed, JSON_THROW_ON_ERROR));
                }
            }

            $results = $initialization->initializeBySiteAndIndexConfigurations($site, $names);
            $ok = !in_array(false, $results, true);
            $failed = $failed || !$ok;
            $io->writeln(sprintf(
                '%s site %d: cleared and queued %s',
                $ok ? '✓' : '✗',
                $site->getRootPageId(),
                implode(', ', $names)
            ));

            if ($ok && $input->getOption('index')) {
                $this->drainQueue($site, $io);
            }
            if ($ok && $verify) {
                $verified[] = $this->verifySite($site, $connectionManager);
            }
        }
        if ($singleBatch) {
            $io->error('Unknown site for Solr worker.');
            return Command::INVALID;
        }
        if ($verify) {
            $io->table(
                ['Site', 'Queue: indexed', 'failed', 'pending', 'Documents per core', 'Result'],
                array_map(static fn (array $row): array => [
                    $row['site'],
                    $row['indexed'],
                    $row['failed'],
                    $row['pending'],
                    implode(', ', array_map(static fn (string $core, int $documents): string => $core . ' ' . $documents, array_keys($row['cores']), $row['cores'])),
                    $row['problem'] === '' ? 'ok' : 'FAILED: ' . $row['problem'],
                ], $verified)
            );
            $problems = array_filter($verified, static fn (array $row): bool => $row['problem'] !== '');
            if ($problems !== []) {
                $io->error(sprintf('%d site(s) are not completely indexed (see the table): the live search is incomplete.', count($problems)));
                return Command::FAILURE;
            }
            if ($check || $pendingOnly) {
                $io->success('Every Solr site is indexed: nothing failed, nothing pending, documents in its cores.');
                return Command::SUCCESS;
            }
        }

        if ($failed) {
            $io->error('At least one indexing configuration could not be queued.');
            return Command::FAILURE;
        }
        $io->success($input->getOption('index') ? 'Re-indexed.' : 'Queued. Run each site\'s IndexQueueWorkerTask, or this command with --index.');

        return Command::SUCCESS;
    }

    private function indexBatch(Site $site): void
    {
        // The SCORM player builds iframe URLs from server variables even for
        // CLI sub-requests. Scope defaults to this site, preserving overrides.
        $base = $site->getTypo3SiteObject()->getBase();
        $defaults = ['SERVER_NAME' => $base->getHost(), 'HTTPS' => $base->getScheme() === 'https' ? 'on' : 'off'];
        $missing = array_diff_key($defaults, $_SERVER);
        $_SERVER += $missing;
        try {
            GeneralUtility::makeInstance(IndexService::class, $site)->indexItems(50);
        } finally {
            foreach ($missing as $key => $_) {
                unset($_SERVER[$key]);
            }
        }
    }

    private function drainQueue(Site $site, SymfonyStyle $io): void
    {
        $queue = GeneralUtility::makeInstance(Queue::class);
        // A batch that makes no progress (every item failing) ends the loop.
        $pending = $queue->getStatisticsBySite($site)->getPendingCount();
        while ($pending > 0) {
            // Each uncached page renders once per language and access group.
            // A fresh CLI frees all request state, including third-party static
            // caches. Only this parent ever clears documents or initialises queues.
            $target = getenv('LAB_SOLR_TARGET');
            $process = new Process([
                PHP_BINARY, '-d', 'memory_limit=' . ini_get('memory_limit'),
                Environment::getProjectPath() . '/vendor/bin/typo3', 'sitepackage:solr:reindex',
                ...($target === false ? [] : ['--generation=' . $target]),
                '--pending', '--single-batch', '--site=' . $site->getRootPageId(), '--no-interaction',
            ]);
            $process->setTimeout(1800); // Per batch, independent of total site size.
            $process->mustRun();
            $left = $queue->getStatisticsBySite($site)->getPendingCount();
            if ($left >= $pending) {
                throw new \RuntimeException('Solr queue made no progress for site ' . $site->getRootPageId());
            }
            $io->writeln(sprintf('  site %d: %d remaining', $site->getRootPageId(), $left));
            $pending = $left;
        }
        $statistic = $queue->getStatisticsBySite($site);
        $io->writeln(sprintf(
            '  indexed %d, failed %d, pending %d',
            $statistic->getSuccessCount(),
            $statistic->getFailedCount(),
            $statistic->getPendingCount()
        ));
    }

    /**
     * Queue numbers of one site and the documents of that site in each of its
     * cores (one per language), with what is wrong, if anything.
     *
     * @return array{site: string, indexed: int, failed: int, pending: int, cores: array<string, int>, problem: string}
     */
    private function verifySite(Site $site, ConnectionManager $connectionManager): array
    {
        $statistic = GeneralUtility::makeInstance(Queue::class)->getStatisticsBySite($site);
        $cores = [];
        $problem = [];
        foreach ($connectionManager->getConnectionsBySite($site) as $connection) {
            $core = $connection->getEndpoint('read')->getCore() ?? '?';
            try {
                $client = $connection->getReadService()->getClient();
                $select = $client->createSelect();
                $select->setQuery('*:*');
                $select->setRows(0);
                $select->createFilterQuery('site')->setQuery('siteHash:' . $site->getSiteHash());
                $cores[(string)$core] = (int)$client->select($select)->getNumFound();
            } catch (\Throwable $exception) {
                $cores[(string)$core] = -1;
                $problem[] = 'core ' . $core . ' not readable (' . $exception->getMessage() . ')';
            }
        }
        if ($statistic->getFailedCount() > 0) {
            $problem[] = $statistic->getFailedCount() . ' item(s) failed';
        }
        if ($statistic->getPendingCount() > 0) {
            $problem[] = $statistic->getPendingCount() . ' item(s) pending';
        }
        if ($statistic->getSuccessCount() > 0 && array_sum(array_filter($cores, static fn (int $documents): bool => $documents > 0)) === 0) {
            $problem[] = 'no document in any core';
        }

        return [
            'site' => (string)$site->getRootPageId(),
            'indexed' => $statistic->getSuccessCount(),
            'failed' => $statistic->getFailedCount(),
            'pending' => $statistic->getPendingCount(),
            'cores' => $cores,
            'problem' => implode('; ', $problem),
        ];
    }
}
