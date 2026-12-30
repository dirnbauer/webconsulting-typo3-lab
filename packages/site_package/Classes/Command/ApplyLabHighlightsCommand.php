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

/** Lab-specific copy applied after the upstream Desiderio showcase seed. */
#[AsCommand(name: 'sitepackage:apply-lab-highlights', description: 'Refresh lab home, Easy Workspace and Lufox copy, including existing translations.')]
final class ApplyLabHighlightsCommand extends Command
{
    private const DATA = __DIR__ . '/../../Resources/Private/Data/';
    private const LIVE = ['deleted' => 0, 't3ver_wsid' => 0, 'sys_language_uid' => 0];
    private const CREDIT_FIELDS = [
        'pages' => ['title', 'nav_title', 'seo_title', 'description', 'abstract', 'og_title', 'og_description', 'twitter_title', 'twitter_description'],
        'tt_content' => ['header', 'eyebrow', 'badge_text', 'subheadline', 'content', 'bodytext', 'sidebar_content', 'role', 'secondary_button_text', 'primary_button_link', 'secondary_button_link', 'button_link', 'cta_link', 'link'],
        'sys_file_reference' => ['alternative'],
        'blog_teasers_posts' => ['title', 'meta', 'excerpt'],
        'accordion_items' => ['content'],
        'comparison_table_tier_values' => ['value'],
        'content_columns_items' => ['content'],
        'desiderio_icon_card_link' => ['title', 'description', 'link'],
        'desiderio_qa_item' => ['answer'],
        'resource_library_items' => ['description', 'link'],
    ];

    /** @var array<int, TranslationMemory> */
    private array $memories = [];
    /** @var array<string, array<int, array<string, string>>> */
    private array $changes = [];

    public function __construct(private readonly ConnectionPool $pool, private readonly SiteFinder $sites)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show changes without writing.')
            ->addOption('easy-workspace-only', null, InputOption::VALUE_NONE, 'Only update the Easy Workspace introduction and translation notice.')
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
        $this->changes = [];
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        foreach ([1 => 'de', 2 => 'zh', 3 => 'hu'] as $id => $code) {
            $this->memories[$id] = TranslationMemory::fromFiles(self::DATA . 'Translations/desiderio/' . $code . '.json', $code);
        }
        $pages = $this->sitePages($root);
        $onlyWorkspace = (bool)$input->getOption('easy-workspace-only');
        $workspace = $pages['/extensions/easy-workspace'] ?? $pages['/features/easy-workspace'] ?? null;
        if ($workspace !== null) {
            $this->easyWorkspace($workspace);
        } elseif ($onlyWorkspace) {
            throw new \RuntimeException('Missing Easy Workspace page.');
        }
        if (!$onlyWorkspace) {
            $this->home($root, $pages);
            $this->createLabels($pages);
            $this->credits($pages);
        }

        foreach ($this->changes as $table => $records) {
            $io->writeln(sprintf('%s: %d', $table, count($records)));
            foreach ($records as $uid => $fields) {
                $io->writeln(sprintf('  %s:%d %s', $table, $uid, implode(', ', array_keys($fields))), OutputInterface::VERBOSITY_VERBOSE);
            }
        }
        if (!$dryRun && $this->changes !== []) {
            Bootstrap::initializeBackendAuthentication();
            $user = $GLOBALS['BE_USER'] ?? null;
            if (!$user instanceof CommandLineUserAuthentication) {
                throw new \RuntimeException('CLI backend authentication failed.');
            }
            $user->setTemporaryWorkspace(0);
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start($this->changes, []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                $io->error($handler->errorLog);
                return Command::FAILURE;
            }
        }
        $io->success(sprintf('%s: %d records.', $dryRun ? 'Dry run' : 'Updated', array_sum(array_map('count', $this->changes))));
        return Command::SUCCESS;
    }

    /** @return array<string, int> */
    private function sitePages(int $root): array
    {
        $db = $this->pool->getConnectionForTable('pages');
        $pages = ['/' => $root];
        $parents = [$root];
        while ($parents !== []) {
            $ids = implode(',', $parents);
            $parents = [];
            $rows = $db->executeQuery("SELECT uid, slug FROM pages WHERE pid IN ($ids) AND deleted=0 AND t3ver_wsid=0 AND sys_language_uid=0 AND is_siteroot=0");
            foreach ($rows->iterateAssociative() as $row) {
                $parents[] = $pages[(string)$row['slug']] = (int)$row['uid'];
            }
        }
        return $pages;
    }

    /** @param array<string, int> $pages */
    private function home(int $root, array $pages): void
    {
        $json = (string)file_get_contents(self::DATA . 'Content/desiderio/lab-home.json');
        $json = preg_replace_callback('~@(/[a-z0-9/-]*)~', static function (array $match) use ($pages): string {
            return 't3://page?uid=' . ($pages[$match[1]] ?? throw new \RuntimeException('Missing page ' . $match[1]));
        }, $json);
        /** @var array{page:array<string,string>,hero:array<string,string>,closing:array<string,string>} $copy */
        $copy = json_decode((string)$json, true, 512, JSON_THROW_ON_ERROR);
        $this->plan('pages', $root, $copy['page']);
        $db = $this->pool->getConnectionForTable('tt_content');
        foreach ([
            'hero' => ['desiderio_hero', ['Ship TYPO3 client sites in days, not weeks', 'Your TYPO3 site starts with shadcn/ui Create', 'TYPO3 the way we always wanted it', 'TYPO3 the way we always wanted it - Desiderio']],
            'closing' => ['desiderio_ctabanner', ['Build your next TYPO3 site with Desiderio', 'How this TYPO3 lab runs']],
        ] as $key => [$type, $headers]) {
            $headers[] = $copy[$key]['header'];
            $rows = $db->select(['uid', 'header'], 'tt_content', ['pid' => $root, 'CType' => $type] + self::LIVE)->fetchAllAssociative();
            $matches = array_values(array_filter($rows, static fn (array $row): bool => in_array($row['header'], $headers, true)));
            if (count($matches) !== 1) {
                throw new \RuntimeException('Expected one lab home block: ' . $key);
            }
            $this->plan('tt_content', (int)$matches[0]['uid'], $copy[$key]);
        }
    }

    private function easyWorkspace(int $page): void
    {
        /** @var array<string, array<string, string>> $copy */
        $copy = json_decode((string)file_get_contents(self::DATA . 'Content/desiderio/easy-workspace.json'), true, 512, JSON_THROW_ON_ERROR);
        $db = $this->pool->getConnectionForTable('tt_content');
        foreach ($copy as $type => $fields) {
            $ids = $db->select(['uid'], 'tt_content', ['pid' => $page, 'colPos' => 0, 'hidden' => 0, 'CType' => $type] + self::LIVE)->fetchFirstColumn();
            if (count($ids) !== 1) {
                throw new \RuntimeException('Expected one Easy Workspace block of type ' . $type);
            }
            $this->plan('tt_content', (int)$ids[0], $fields);
        }
    }

    /** @param array<string, int> $pages */
    private function createLabels(array $pages): void
    {
        $ids = implode(',', array_values($pages));
        foreach ([
            'tt_content' => ['subheadline', 'content', 'description'],
            'feature_alternating_items' => ['description'],
            'definition_list_items' => ['definition'],
            'sys_file_reference' => ['alternative'],
        ] as $table => $fields) {
            $db = $this->pool->getConnectionForTable($table);
            foreach ($fields as $field) {
                $column = $db->quoteIdentifier($field);
                $rows = $db->executeQuery(
                    "SELECT uid,$column FROM $table WHERE pid IN ($ids) AND deleted=0 AND t3ver_wsid=0 AND sys_language_uid=0 AND $column LIKE ?",
                    ['%shadcn/ui create%'],
                );
                foreach ($rows->iterateAssociative() as $row) {
                    if ($table === 'tt_content' && $field === 'subheadline' && isset($this->changes[$table][(int)$row['uid']][$field])) {
                        continue;
                    }
                    $value = preg_replace('~(?:the )?shadcn/ui create(?: page)?~i', 'ui.shadcn.com/create', (string)$row[$field]);
                    $this->plan($table, (int)$row['uid'], [$field => (string)$value]);
                }
            }
        }
    }

    /** @param array<string, int> $pages */
    private function credits(array $pages): void
    {
        $ids = implode(',', array_values($pages));
        foreach (self::CREDIT_FIELDS as $table => $fields) {
            $db = $this->pool->getConnectionForTable($table);
            $columns = implode(',', array_map($db->quoteIdentifier(...), $fields));
            $filter = implode(' OR ', array_map(static fn (string $field): string => $db->quoteIdentifier($field) . " LIKE '%Netresearch%'", $fields));
            $scope = $table === 'pages' ? 'uid' : 'pid';
            $rows = $db->executeQuery("SELECT uid,$columns FROM $table WHERE $scope IN ($ids) AND deleted=0 AND t3ver_wsid=0 AND sys_language_uid=0 AND ($filter)");
            foreach ($rows->iterateAssociative() as $row) {
                $changed = [];
                foreach ($fields as $field) {
                    $text = (string)$row[$field];
                    $new = self::credit($text);
                    if ($new !== $text) {
                        $changed[$field] = $new;
                    }
                }
                if ($changed !== []) {
                    $this->plan($table, (int)$row['uid'], $changed);
                }
            }
        }
    }

    public static function credit(string $text): string
    {
        $text = str_replace(
            ['https://www.netresearch.de/blog/', 'pinned: 16 from <a href="https://github.com/netresearch">', 'nr-mcp-agent 0.39 on nr-llm 0.51', 'this lab runs version 0.51 on TYPO3'],
            ['https://www.lufox.de/news/', 'pinned. 16 come from <a href="https://www.lufox.de/">', 'nr-mcp-agent 0.40 on nr-llm 0.55', 'this lab runs version 0.55 on TYPO3'],
            $text
        );
        $text = str_replace(
            ['https://github.com/netresearch/', 'https://netresearch.github.io/', 'https://www.netresearch.de/'],
            ['https://github.com/lufox-digital/', 'https://lufox-digital.github.io/', 'https://www.lufox.de/'],
            $text
        );
        $text = str_replace('https://github.com/netresearch', 'https://www.lufox.de/', $text);
        if (!str_contains($text, 'Netresearch') || str_contains($text, 'formerly Netresearch DTT')) {
            return $text;
        }
        if (str_starts_with($text, '<p>Thanks to Sebastian Mendel and Netresearch')) {
            return '<p>Special thanks to <a href="https://github.com/CybotTM">Sebastian Mendel</a> at <a href="https://www.lufox.de/">Lufox</a> (formerly Netresearch DTT) for the talk and slides. We also thank everyone who built the extensions. The examples come from the talk. The screenshots show our own TYPO3 Lab.</p>';
        }
        $old = 'Netresearch DTT GmbH (now Lufox Digital GmbH)';
        if (in_array($text, ['Thank you, Netresearch DTT GmbH', 'Thank you, ' . $old, 'Thank you, Sebastian Mendel and Netresearch'], true)) {
            return 'Thank you, Sebastian Mendel';
        }
        if (str_contains($text, 'Netresearch DTT GmbH') && str_contains($text, 'github.com/lufox-digital/t3x-nr-') && str_contains($text, 'Thank you')) {
            $text = str_replace([$old, 'Netresearch DTT GmbH'], '<a href="https://www.lufox.de/">Lufox Digital GmbH</a>', $text);
            $text = preg_replace('~</p>~', ' Special thanks to <a href="https://github.com/CybotTM">Sebastian Mendel</a>.</p>', $text, 1) ?? $text;
        }
        return str_replace(
            [$old, 'Netresearch DTT GmbH', 'Netresearch', 'https://github.com/lufox-digital">Lufox Digital GmbH'],
            ['Lufox Digital GmbH', 'Lufox Digital GmbH', 'Lufox', 'https://www.lufox.de/">Lufox Digital GmbH'],
            $text
        );
    }

    /** @param array<string, string> $fields */
    private function plan(string $table, int $uid, array $fields): void
    {
        $parent = $table === 'tt_content' ? 'l18n_parent' : 'l10n_parent';
        $db = $this->pool->getConnectionForTable($table);
        $columns = implode(',', array_map($db->quoteIdentifier(...), array_keys($fields)));
        $rows = $db->executeQuery("SELECT uid,sys_language_uid,$columns FROM $table WHERE (uid=? OR $parent=?) AND deleted=0 AND t3ver_wsid=0", [$uid, $uid]);
        foreach ($rows->iterateAssociative() as $row) {
            $lang = (int)$row['sys_language_uid'];
            if ($lang !== 0 && !isset($this->memories[$lang])) {
                continue;
            }
            foreach ($fields as $field => $value) {
                if ($lang !== 0 && !str_ends_with($field, '_link') && $field !== 'link') {
                    $value = $this->memories[$lang]->translate($value) ?? throw new \RuntimeException("Missing translation for $table:$uid.$field ($lang): " . mb_substr($value, 0, 100));
                }
                if (TranslationMemory::normalise((string)$row[$field]) !== TranslationMemory::normalise($value)) {
                    $this->changes[$table][(int)$row['uid']][$field] = $value;
                }
            }
        }
    }
}
