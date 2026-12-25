<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Yaml;
use ThieleUndKlose\Autotranslate\Hooks\DataHandler as AutotranslateHook;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\Desiderio\Command\ProductionContextGuard;
use Webconsulting\Desiderio\Seeding\DataHandlerRecordWriter;

/** Create the editorial example once, preserving subsequent changes by editors. */
#[AsCommand(name: 'sitepackage:seed-kuma-health', description: 'Add a fictional Kuma Health timeline to Styled Extensions in English and German.')]
final class SeedKumaHealthCommand extends Command
{
    private const int PAGE = 12340;
    private const string PARENT = '/desiderio/extensions/kuma-health';
    private const string SLUG = self::PARENT . '/incident';
    private const string MARKER = 'sitepackage:kuma-health';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly DataHandlerRecordWriter $records,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        ProductionContextGuard::addOption($this);
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Check the destination without writing.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && !ProductionContextGuard::allows($input, $io)) {
            return Command::FAILURE;
        }

        $site = $this->sites->getSiteByIdentifier('desiderio');
        $parent = $site->getRootPageId();
        foreach (['/desiderio', '/desiderio/extensions', self::PARENT] as $slug) {
            $parent = $this->records->find('pages', ['pid' => $parent, 'slug' => $slug, 'sys_language_uid' => 0, 'hidden' => 0])
                ?? throw new \RuntimeException('Missing Desiderio parent at ' . $slug);
        }
        $copy = Yaml::parseFile(__DIR__ . '/../../Resources/Private/Data/Content/kuma-health.yaml');
        foreach ([0 => 'en', 1 => 'de'] as $id => $code) {
            if ($site->getLanguageById($id)->getLocale()->getLanguageCode() !== $code || !isset($copy[$code])) {
                throw new \RuntimeException('Expected English (0) and German (1) on Desiderio.');
            }
        }
        if ($this->exists($parent)) {
            $io->success('Kuma Health already exists. Nothing written.');
            return Command::SUCCESS;
        }
        if ($dryRun) {
            $io->success('Would create ' . self::SLUG . '/ in English and German.');
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        if (!$GLOBALS['BE_USER']->setTemporaryWorkspace(0)) {
            throw new \RuntimeException('Could not enter the live workspace.');
        }
        $this->pool->getConnectionForTable('pages')->transactional(function () use ($parent, $copy): void {
            AutotranslateHook::runWithSuspendedHook(function () use ($parent, $copy): void {
                $sources = $this->create($parent, 0, $copy['en']);
                $this->create($parent, 1, $copy['de'], $sources);
            });
            if (!$this->exists($parent)) {
                throw new \RuntimeException('Could not verify the Kuma Health pages.');
            }
        });
        $io->success('Created ' . self::SLUG . '/ in English and German.');
        return Command::SUCCESS;
    }

    private function exists(int $parent): bool
    {
        $identity = ['pid' => $parent, 'slug' => self::SLUG, 'rowDescription' => self::MARKER];
        if ($this->records->find('pages', $identity + ['uid' => self::PAGE, 'sys_language_uid' => 0])
            && $this->records->find('pages', $identity + ['l10n_parent' => self::PAGE, 'sys_language_uid' => 1])) {
            return true;
        }

        // A reserved UID must also be free of drafts, deleted records and orphaned content.
        foreach (['pages', 'tt_content', 'timeline_items'] as $table) {
            $query = $this->pool->getQueryBuilderForTable($table);
            $query->getRestrictions()->removeAll();
            $query->select('uid')->from($table)->where($query->expr()->eq('pid', self::PAGE));
            if ($table === 'pages') {
                $query->orWhere(
                    $query->expr()->eq('uid', self::PAGE),
                    $query->expr()->eq('l10n_parent', self::PAGE),
                    $query->expr()->eq('slug', $query->createNamedParameter(self::SLUG)),
                );
            }
            if ($query->setMaxResults(1)->executeQuery()->fetchOne() !== false) {
                throw new \RuntimeException('The Kuma Health path or page UID 12340 is already in use.');
            }
        }
        return false;
    }

    /**
     * The same placeholder keys link each German record to its English original.
     * @param array<string, mixed> $copy
     * @param array<string, int> $sources
     * @return array<string, int>
     */
    private function create(int $parent, int $language, array $copy, array $sources = []): array
    {
        $page = [
            'pid' => $parent, 'slug' => self::SLUG, 'rowDescription' => self::MARKER,
            'doktype' => 1, 'nav_hide' => 0, 'tx_desiderio_h1_sronly' => 1,
            'title' => $copy['intro']['header'], 'nav_title' => $copy['incident'],
            'description' => $copy['description'], 'abstract' => $copy['intro']['subheadline'],
        ];
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        if ($language === 0) {
            $page['uid'] = self::PAGE;
            $handler->suggestedInsertUids['pages:' . self::PAGE] = true;
        }
        $items = [];
        foreach ($copy['items'] as $key => $item) {
            $items['NEWitem_' . $key] = $item;
        }
        // A positive PID inserts at the start of the column, so create the hero last.
        $elements = [
            'NEWnote' => ['CType' => 'desiderio_callout', 'variant' => 'note'] + $copy['note'],
            'NEWtimeline' => ['CType' => 'desiderio_timeline'] + $copy['timeline'],
            'NEWintro' => ['CType' => 'desiderio_headerpage'] + $copy['intro'],
        ];
        $map = ['pages' => ['NEWpage' => $page], 'tt_content' => $elements, 'timeline_items' => $items];
        foreach ($map as $table => $records) {
            foreach ($records as $key => $fields) {
                $fields += ['pid' => self::PAGE, 'sys_language_uid' => $language, 'hidden' => 0];
                if ($table === 'tt_content') {
                    $fields += ['colPos' => 0, 'rowDescription' => self::MARKER . ':' . substr($key, 3)];
                }
                if ($language > 0) {
                    $source = $sources[$key] ?? throw new \RuntimeException('Missing English source for ' . $key);
                    $fields += [$table === 'tt_content' ? 'l18n_parent' : 'l10n_parent' => $source, 'l10n_source' => $source];
                }
                $map[$table][$key] = $fields;
            }
        }
        $handler->start($map, []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog));
        }
        $ids = $handler->substNEWwithIDs;
        if (array_diff_key($map['pages'] + $elements + $items, $ids)) {
            throw new \RuntimeException('TYPO3 did not save every Kuma Health record.');
        }
        // Content Blocks needs real child UIDs to attach the steps in editorial order.
        $timeline = ['uid' => $ids['NEWtimeline'], 'pid' => self::PAGE];
        $this->records->upsert('tt_content', $timeline, [
            'desiderio_timeline_items' => implode(',', array_intersect_key($ids, $items)),
        ]);
        if (!$this->records->find('tt_content', $timeline + ['desiderio_timeline_items' => count($items)])) {
            throw new \RuntimeException('TYPO3 did not save the complete Kuma Health timeline.');
        }
        return $ids;
    }
}
