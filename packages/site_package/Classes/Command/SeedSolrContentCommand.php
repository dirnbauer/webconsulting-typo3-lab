<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Translation\TranslationMemory;

/** Reapply after the Desiderio showcase seed. Only the two marked elements and their overlays belong to this command. */
#[AsCommand(name: 'sitepackage:seed-solr-content', description: 'Add record lists, search and Open Data examples to the existing Desiderio Solr page.')]
final class SeedSolrContentCommand extends Command
{
    private const DATA = __DIR__ . '/../../Resources/Private/Data/';
    private const LIVE = ['deleted' => 0, 't3ver_wsid' => 0];
    private const OPEN_DATA = '/desiderio/extensions/open-data/catalogue';

    public function __construct(private readonly ConnectionPool $pool, private readonly SiteFinder $sites)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report changes without writing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Publish in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production execution requires --allow-production.');
            return Command::FAILURE;
        }

        $page = $this->page('/desiderio/extensions/solr');
        $anchor = $this->element($page, ['sys_language_uid' => 0, 'colPos' => 0, 'CType' => 'desiderio_gallery']);
        if ($anchor === null) {
            throw new \RuntimeException('The existing Solr showcase gallery is missing.');
        }
        $after = (int)$anchor['uid'];
        $blocks = $this->blocks($page);
        if (!$dryRun) {
            Bootstrap::initializeBackendAuthentication();
            $user = $GLOBALS['BE_USER'] ?? null;
            if (!$user instanceof CommandLineUserAuthentication) {
                throw new \RuntimeException('CLI backend authentication failed.');
            }
            $user->setTemporaryWorkspace(0);
            $user->uc['neverHideAtCopy'] = true;
        }

        $changes = 0;
        foreach ($blocks as $key => $translations) {
            $source = 0;
            foreach ($translations as $language => $fields) {
                $match = $language === 0
                    ? ['sys_language_uid' => 0, 'rowDescription' => 'sitepackage:seed-solr-content (' . $key . ')']
                    : ['sys_language_uid' => $language, 'l18n_parent' => $source];
                // In a dry run a new source has no uid. Never match an unconnected translation.
                $row = $language > 0 && $source === 0 ? null : $this->element($page, $match);
                $uid = (int)($row['uid'] ?? 0);
                if ($language === 0) {
                    $source = $uid;
                }
                $diff = array_diff_assoc($fields, $row ?? []);
                if ($diff === []) {
                    continue;
                }
                ++$changes;
                $io->writeln(sprintf('%s %s on page %d, language %d', $uid ? 'Update' : 'Create', $key, $page, $language));
                if ($dryRun) {
                    continue;
                }
                if ($uid === 0 && $language === 0) {
                    $handler = $this->write(['NEW' . $key => $fields + $match + ['pid' => -$after, 'colPos' => 0, 'hidden' => 0]]);
                    $source = (int)($handler->substNEWwithIDs['NEW' . $key] ?? throw new \RuntimeException('Failed to create ' . $key));
                    continue;
                }
                if ($uid === 0) {
                    $this->write([], [$source => ['localize' => $language]]);
                    $uid = (int)($this->element($page, $match)['uid'] ?? throw new \RuntimeException('Failed to localize ' . $key));
                }
                $this->write([$uid => $diff]);
            }
            $after = $source;
        }
        $io->success(sprintf('%s%d change(s) on the Solr page (%d).', $dryRun ? 'Dry run, ' : '', $changes, $page));
        return Command::SUCCESS;
    }

    /** @return array<string, array<int, array<string, string>>> Fields per block, source language first. */
    private function blocks(int $page): array
    {
        /** @var array<string, array<string, string>> $copy */
        $copy = json_decode((string)file_get_contents(self::DATA . 'Content/desiderio/solr-records.json'), true, 512, JSON_THROW_ON_ERROR);
        $settings = [
            'examples' => [
                'CType' => 'desiderio_ctasplit',
                'left_button_link' => 't3://page?uid=' . $this->page('/desiderio/extensions/addresses/search'),
                'right_button_link' => 't3://page?uid=' . $this->page('/desiderio/extensions/jobs/search') . '&tx_solr%5Bq%5D=PHP',
            ],
            'delivery' => ['CType' => 'desiderio_contenthighlight', 'variant' => 'muted', 'alignment' => 'center'],
        ];
        // The Open Data page has its own seeder. Use its localised path until its TYPO3 uid exists.
        $openData = $this->page(self::OPEN_DATA, false);
        if ($openData) {
            $settings['delivery']['link'] = 't3://page?uid=' . $openData;
        } else {
            $copy['delivery']['link'] = self::OPEN_DATA . '/';
        }

        $overlays = $this->pool->getConnectionForTable('pages')->select(
            ['sys_language_uid'], 'pages', self::LIVE + ['l10n_parent' => $page],
        )->fetchFirstColumn();
        $languageIds = array_map(intval(...), $overlays);
        $languages = [0 => null];
        foreach ($this->sites->getSiteByIdentifier('desiderio')->getLanguages() as $language) {
            $id = $language->getLanguageId();
            $code = $language->getLocale()->getLanguageCode();
            if ($id > 0 && in_array($id, $languageIds, true)) {
                $languages[$id] = TranslationMemory::fromFile(self::DATA . 'Translations/desiderio/' . $code . '.d/solr-records.json', $code);
            }
        }
        $blocks = [];
        foreach ($languages as $id => $memory) {
            foreach ($settings as $key => $fields) {
                $blocks[$key][$id] = $fields;
                foreach ($copy[$key] as $field => $text) {
                    $blocks[$key][$id][$field] = $memory === null ? $text : ($memory->entry($text)
                        ?? throw new \RuntimeException('Missing ' . $memory->language . ' translation for ' . $field));
                }
            }
        }
        return $blocks;
    }

    private function page(string $slug, bool $required = true): int
    {
        $uids = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', self::LIVE + [
            'sys_language_uid' => 0, 'slug' => $slug, 'hidden' => 0,
        ])->fetchFirstColumn();
        $matches = array_filter(array_map(intval(...), $uids), fn(int $uid): bool => $this->sites->getSiteByPageId($uid)->getIdentifier() === 'desiderio');
        if ($matches === [] && !$required) {
            return 0;
        }
        if (count($matches) !== 1) {
            throw new \RuntimeException('Expected one Desiderio page at ' . $slug);
        }
        return reset($matches);
    }

    /**
     * @param array<string, string|int> $match
     * @return array<string, mixed>|null
     */
    private function element(int $page, array $match): ?array
    {
        $rows = $this->pool->getConnectionForTable('tt_content')->select(['*'], 'tt_content', ['pid' => $page] + self::LIVE + $match)->fetchAllAssociative();
        if (count($rows) > 1) {
            throw new \RuntimeException('Ambiguous content on Solr page ' . $page);
        }
        return $rows[0] ?? null;
    }

    /**
     * @param array<int|string, array<string, string|int>> $data
     * @param array<int, array{localize:int}> $commands
     */
    private function write(array $data, array $commands = []): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->dontProcessTransformations = true;
        $handler->start(['tt_content' => $data], ['tt_content' => $commands]);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode(' | ', $handler->errorLog));
        }
        return $handler;
    }
}
