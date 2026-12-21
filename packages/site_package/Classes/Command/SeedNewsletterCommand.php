<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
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
use Webconsulting\SitePackage\Features\Newsletter\PageIntroductions;
use Webconsulting\SitePackage\Features\Newsletter\PinnedPageUids;
use Webconsulting\SitePackage\Features\Newsletter\SampleIssue;
use Webconsulting\WebconNewsletter\Contract\CollectorInterface;
use Webconsulting\WebconNewsletter\Domain\Enum\IssueState;
use Webconsulting\WebconNewsletter\Domain\Model\Issue;
use Webconsulting\WebconNewsletter\Domain\Repository\IssueRepository;
use Webconsulting\WebconNewsletter\Transport\TransportFactory;

/**
 * The data of the newsletter demo on /features/newsletter: the pages a sign-up
 * ends on, the Powermail sample form and the issue "Lab letter, January 2027"
 * with eight items from pages and news of the lab.
 *
 * Pages and form come from the seed commands of webcon_newsletter, with the
 * uids the site settings name (PinnedPageUids). The folder for the records is
 * made by sitepackage:seed-developer-tools --feature=newsletter first.
 *
 *     ddev exec vendor/bin/typo3 sitepackage:seed-newsletter --dry-run
 *     ddev exec vendor/bin/typo3 sitepackage:seed-newsletter
 *
 * The introduction at the top of each page belongs to the lab (PageIntroductions);
 * sitepackage:content:translate translates it afterwards.
 *
 * What exists is left as it is: a second run writes nothing. --reset deletes
 * the sample issue and writes it again, for example after a demonstration.
 */
#[AsCommand(name: 'sitepackage:seed-newsletter', description: 'Write the pages, the Powermail form and the sample issue of the newsletter demo.')]
final class SeedNewsletterCommand extends Command
{
    private const string FOLDER_SLUG = '/features/newsletter/records';
    private const string HOOKS = 't3lib/class.t3lib_tcemain.php';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly PinnedPageUids $pinnedPages,
        private readonly PageIntroductions $introductions,
        private readonly IssueRepository $issues,
        private readonly CollectorInterface $collector,
        private readonly CacheManager $caches,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change; write nothing.')
            ->addOption('reset', null, InputOption::VALUE_NONE, 'Delete the sample issue and write it again.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $production = Environment::getContext()->isProduction();
        if ($production && $input->getOption('allow-production') !== true) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        if (!TransportFactory::isLocked()) {
            $io->error(sprintf('The demo must not be able to send. Set %s=1 in the environment (ddev restart reads it from .ddev/config.yaml).', TransportFactory::LOCK));
            return Command::FAILURE;
        }
        $folder = $this->uid('pages', 'slug', self::FOLDER_SLUG);
        if ($folder === null) {
            $io->error('Run sitepackage:seed-developer-tools --feature=newsletter first: it creates the pages.');
            return Command::FAILURE;
        }
        $conflicts = $this->pinnedPages->conflicts();
        if ($conflicts !== []) {
            $io->error([...$conflicts, 'The settings of the site name these pages by uid. Nothing was written.']);
            return Command::FAILURE;
        }
        $sample = $this->sample();
        $reset = $input->getOption('reset') === true;
        if ($input->getOption('dry-run') === true) {
            $missing = array_filter(array_keys(PinnedPageUids::PAGES), fn(string $slug): bool => $this->uid('pages', 'slug', $slug) === null);
            $io->success(sprintf(
                '%d pages would be created. The sample issue %s.',
                count($missing),
                $sample === null ? 'would be created' : ($reset ? 'would be deleted and written again' : 'exists and would stay as it is'),
            ));
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        if (!$this->seedPages($output, $production)) {
            return Command::FAILURE;
        }
        // A page the extension makes in another way than expected would get any free uid.
        $conflicts = $this->pinnedPages->conflicts();
        if ($conflicts !== []) {
            $io->error($conflicts);
            return Command::FAILURE;
        }
        $introduced = $this->introductions->write();
        $io->writeln(sprintf('%d introductions written.', $introduced));
        if ($introduced > 0) {
            $this->caches->flushCachesInGroup('pages');
        }
        if ($sample !== null && $reset) {
            $this->delete($sample);
            $sample = null;
        }
        if ($sample !== null) {
            $io->success(sprintf('The sample issue %d exists and stays as it is.', $sample->uid));
            return Command::SUCCESS;
        }
        $issue = $this->create($folder);
        $this->caches->flushCachesInGroup('pages');
        $io->success(sprintf('Sample issue %d created with %d items.', $issue, count(SampleIssue::PAGES) + count(SampleIssue::NEWS)));

        return Command::SUCCESS;
    }

    /** Runs the seed commands of the extension. New pages get the uids the settings name. */
    private function seedPages(OutputInterface $output, bool $production): bool
    {
        $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS'][self::HOOKS]['processDatamapClass'][PinnedPageUids::class] = PinnedPageUids::class;
        $allow = $production ? ['--allow-production' => true] : [];
        try {
            foreach ([
                'newsletter:pages:seed' => ['--articles-page' => '992', '--contact-page' => '734', '--profile-page' => (string)($this->uid('pages', 'slug', '/desiderio/extensions/members/profile') ?? 0), '--print-settings' => true],
                'newsletter:powermail:seed' => [],
            ] as $name => $options) {
                $command = $this->getApplication()?->find($name);
                if ($command === null || $command->run(new ArrayInput(['--site' => SampleIssue::SITE, ...$options, ...$allow]), $output) !== Command::SUCCESS) {
                    return false;
                }
            }
        } finally {
            unset($GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS'][self::HOOKS]['processDatamapClass'][PinnedPageUids::class]);
        }

        return true;
    }

    private function sample(): ?Issue
    {
        foreach ($this->issues->findBySite(SampleIssue::SITE) as $issue) {
            if ($issue->title === SampleIssue::TITLE) {
                return $issue;
            }
        }

        return null;
    }

    private function create(int $folder): int
    {
        $sources = SampleIssue::sources(
            array_map(fn(string $slug): int => $this->require('pages', 'slug', $slug), SampleIssue::PAGES),
            array_map(fn(string $segment): int => $this->require('tx_news_domain_model_news', 'path_segment', $segment), SampleIssue::NEWS),
        );
        $user = $this->backendUser();
        $uid = (int)($this->write(['tx_webconnewsletter_issue' => ['NEWissue' => SampleIssue::issue($folder, $sources, $user)]])['NEWissue'] ?? 0);
        $issue = $this->issues->find($uid) ?? throw new \RuntimeException('The sample issue was not created.', 1797750001);
        $candidates = $this->collector->collect($issue, $sources);
        if ($candidates->leftOut !== []) {
            $this->delete($issue);
            throw new \RuntimeException(sprintf('%d of the sample items cannot be collected: %s', count($candidates->leftOut), implode(', ', array_map(static fn($candidate): string => $candidate->key(), $candidates->leftOut))), 1797750002);
        }
        $items = [];
        foreach ($candidates->included as $index => $candidate) {
            $items['NEWitem' . $index] = SampleIssue::item($folder, $uid, $index + 1, $candidate);
        }
        $this->write(['tx_webconnewsletter_item' => $items]);

        return $uid;
    }

    private function delete(Issue $issue): void
    {
        $query = $this->pool->getQueryBuilderForTable('tx_webconnewsletter_item');
        $items = $query->select('uid')->from('tx_webconnewsletter_item')->where($query->expr()->eq('issue', $issue->uid))->executeQuery()->fetchFirstColumn();
        if ($issue->state !== IssueState::Draft) {
            // The wizard deletes drafts only. The sample may have been approved or handed to the dry run.
            $this->write(['tx_webconnewsletter_issue' => [$issue->uid => ['state' => IssueState::Draft->value]]]);
        }
        $this->write([], [
            'tx_webconnewsletter_item' => array_fill_keys(array_map(intval(...), $items), ['delete' => 1]),
            'tx_webconnewsletter_issue' => [$issue->uid => ['delete' => 1]],
        ]);
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @param array<string, array<int, array<string, int>>> $commands
     * @return array<string, int|string> NEW id => uid
     */
    private function write(array $data, array $commands = []): array
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog), 1797750003);
        }

        return $handler->substNEWwithIDs;
    }

    private function require(string $table, string $column, string $value): int
    {
        return $this->uid($table, $column, $value) ?? throw new \RuntimeException(sprintf('The sample issue needs the record %s.', $value), 1797750004);
    }

    private function uid(string $table, string $column, string $value): ?int
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $uid = $query->select('uid')->from($table)->where(
            $query->expr()->eq($column, $query->createNamedParameter($value)),
            $query->expr()->eq('sys_language_uid', 0),
        )->orderBy('uid')->setMaxResults(1)->executeQuery()->fetchOne();

        return is_numeric($uid) ? (int)$uid : null;
    }

    private function backendUser(): int
    {
        $user = $GLOBALS['BE_USER']->user['uid'] ?? 0;

        return is_numeric($user) ? (int)$user : 0;
    }
}
