<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Features\Jobs\JobRecordSeeder;
use Webconsulting\SitePackage\Features\Jobs\SampleJobs;

/**
 * The sample data of /desiderio/extensions/jobs: 40 jobs of invented employers with their
 * contacts, locations and industries in four languages, and 15 applications
 * for the backend module. The records live in the folder /desiderio/extensions/jobs/records,
 * which sitepackage:seed-developer-tools --feature=jobs creates first.
 *
 * It also keeps the page of a single job out of search engines: an invented job
 * must not reach a job search, and the page source has no field for that.
 *
 *     ddev exec vendor/bin/typo3 sitepackage:seed-jobs --dry-run
 *     ddev exec env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-jobs
 *
 * A run without differences writes nothing.
 */
#[AsCommand(name: 'sitepackage:seed-jobs', description: 'Write the sample jobs and sample applications of /desiderio/extensions/jobs.')]
final class SeedJobsCommand extends Command
{
    private const string FOLDER_SLUG = '/desiderio/extensions/jobs/records';
    private const string DETAIL_SLUG = '/desiderio/extensions/jobs/detail';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly JobRecordSeeder $seeder,
        private readonly CacheManager $caches,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $folder = $this->page(self::FOLDER_SLUG);
        $detail = $this->page(self::DETAIL_SLUG);
        if ($folder === null || $detail === null) {
            $io->error('Run sitepackage:seed-developer-tools --feature=jobs first: it creates the pages.');
            return Command::FAILURE;
        }

        $dryRun = $input->getOption('dry-run') === true;
        if (!$dryRun) {
            Bootstrap::initializeBackendAuthentication();
        }
        $result = $this->seeder->seed((new SampleJobs())->rows(), $folder, $dryRun);
        $pages = $this->pagesOutOfSearchEngines($detail);
        $updated = $result['updated'] + count($pages);
        if ($dryRun) {
            $io->success(sprintf('%d records would be created, %d updated, %d deleted.', $result['created'], $updated, $result['deleted']));
            return Command::SUCCESS;
        }
        if ($pages !== []) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start(['pages' => $pages], []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                $io->error($handler->errorLog);
                return Command::FAILURE;
            }
        }
        if ($result['created'] + $updated + $result['deleted'] > 0) {
            // The extension keeps the choices of its filters without an end.
            if ($this->caches->hasCache('jobapplications_cache')) {
                $this->caches->getCache('jobapplications_cache')->flush();
            }
            $this->caches->flushCachesInGroup('pages');
        }
        $io->success(sprintf('%d records created, %d updated, %d deleted.', $result['created'], $updated, $result['deleted']));

        return Command::SUCCESS;
    }

    /**
     * @return array<int, array{no_index: 1}>
     */
    private function pagesOutOfSearchEngines(int $detail): array
    {
        $query = $this->pool->getQueryBuilderForTable('pages');
        $rows = $query->select('uid')->from('pages')->where(
            $query->expr()->or($query->expr()->eq('uid', $detail), $query->expr()->eq('l10n_parent', $detail)),
            $query->expr()->eq('no_index', 0),
        )->executeQuery()->fetchFirstColumn();

        return array_fill_keys(array_map(intval(...), $rows), ['no_index' => 1]);
    }

    private function page(string $slug): ?int
    {
        $query = $this->pool->getQueryBuilderForTable('pages');
        $uid = $query->select('uid')->from('pages')->where(
            $query->expr()->eq('slug', $query->createNamedParameter($slug)),
            $query->expr()->eq('sys_language_uid', 0),
        )->orderBy('uid')->setMaxResults(1)->executeQuery()->fetchOne();

        return is_numeric($uid) ? (int)$uid : null;
    }
}
