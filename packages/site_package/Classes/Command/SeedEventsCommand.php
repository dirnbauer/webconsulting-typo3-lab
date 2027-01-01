<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Features\Events\EventSeeder;
use Webconsulting\SitePackage\Features\Events\SampleEvents;

/**
 * The sample conferences of the Desiderio site, after
 * `sitepackage:seed-developer-tools --feature=events` created its pages.
 *
 * Everything goes into the folder /extensions/events/records, found by its slug:
 * uids differ between installations. A second run changes nothing. Events that
 * left the sample data are deleted, but only those this command created.
 *
 * It also keeps the pages of a single event out of search engines, like
 * sitepackage:seed-jobs: an invented conference must not reach the event
 * search, and the page source has no field for that.
 */
#[AsCommand(name: 'sitepackage:seed-events', description: 'Create the sample conferences and registrations of /extensions/events in four languages.')]
final class SeedEventsCommand extends Command
{
    public const string FOLDER_SLUG = '/extensions/events/records';
    private const array EVENT_SLUGS = ['/extensions/events/event', '/extensions/events/registration'];
    private const string MEMBER = 'demo-member';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly EventSeeder $seeder,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show how much would change; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $folder = $this->pool->getConnectionForTable('pages')
            ->select(['uid'], 'pages', ['slug' => self::FOLDER_SLUG, 'sys_language_uid' => 0, 'deleted' => 0])->fetchOne();
        if (!is_numeric($folder)) {
            $io->error('Run sitepackage:seed-developer-tools --feature=events first: it creates the pages.');
            return Command::FAILURE;
        }
        $member = $this->pool->getConnectionForTable('fe_users')
            ->select(['uid'], 'fe_users', ['username' => self::MEMBER, 'deleted' => 0])->fetchOne();
        $languages = [];
        foreach ($this->sites->getSiteByPageId((int)$folder)->getAllLanguages() as $language) {
            if ($language->getLanguageId() > 0) {
                $languages[$language->getLocale()->getLanguageCode()] = $language->getLanguageId();
            }
        }
        $dryRun = $input->getOption('dry-run') === true;

        Bootstrap::initializeBackendAuthentication();
        $GLOBALS['BE_USER']->setTemporaryWorkspace(0);
        $result = $this->seeder->seed(SampleEvents::fromPackage(), (int)$folder, $languages, is_numeric($member) ? (int)$member : 0, $dryRun);
        if (!is_numeric($member)) {
            $io->note(sprintf('There is no website user "%s": the page "My registrations" stays empty.', self::MEMBER));
        }
        $pages = $this->pagesOutOfSearchEngines();
        if ($pages !== [] && !$dryRun) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start(['pages' => $pages], []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                $io->error($handler->errorLog);
                return Command::FAILURE;
            }
        }
        $io->success(sprintf($dryRun ? '%d records would be written, %d deleted.' : '%d records written, %d deleted.', $result['written'] + count($pages), $result['deleted']));

        return Command::SUCCESS;
    }

    /**
     * The pages of a single event, in every language, that search engines may
     * still list.
     *
     * @return array<int, array{no_index: 1}>
     */
    private function pagesOutOfSearchEngines(): array
    {
        $pages = [];
        foreach (self::EVENT_SLUGS as $slug) {
            $uid = $this->pool->getConnectionForTable('pages')
                ->select(['uid'], 'pages', ['slug' => $slug, 'sys_language_uid' => 0, 'deleted' => 0])->fetchOne();
            if (!is_numeric($uid)) {
                continue;
            }
            $query = $this->pool->getQueryBuilderForTable('pages');
            $rows = $query->select('uid')->from('pages')->where(
                $query->expr()->or($query->expr()->eq('uid', (int)$uid), $query->expr()->eq('l10n_parent', (int)$uid)),
                $query->expr()->eq('no_index', 0),
            )->executeQuery()->fetchFirstColumn();
            $pages += array_fill_keys(array_map(intval(...), $rows), ['no_index' => 1]);
        }

        return $pages;
    }
}
