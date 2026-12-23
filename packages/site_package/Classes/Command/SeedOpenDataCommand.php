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
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** Seed missing records and upgrade the original four-dataset introduction. Preserve editorial changes. */
#[AsCommand(name: 'sitepackage:seed-open-data', description: 'Add the Open Data catalogue and member profile token controls to Desiderio.')]
final class SeedOpenDataCommand extends Command
{
    private const int PAGE = 12280;
    private const int SORTING = 1472;
    private const int PROFILE = 10917;
    private const string PARENT = '/desiderio/extensions';
    private const string OVERVIEW = self::PARENT . '/open-data';
    private const string SLUG = self::OVERVIEW . '/catalogue';
    private const string MARKER = 'sitepackage:open-data';
    private const array TYPES = [
        'intro' => 'desiderio_headerpage',
        'catalog' => 'webconopendata_catalog',
        'tokens' => 'webconopendata_tokens',
    ];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Check identities and count missing records without writing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow publishing in Production.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }

        $site = $this->sites->getSiteByIdentifier('desiderio');
        $settings = $site->getSettings();
        if (!$settings->get('openData.enabled') || (int)$settings->get('openData.profilePid') !== self::PROFILE) {
            throw new \RuntimeException('Enable Open Data on Desiderio and configure its member profile first.');
        }
        $types = array_column($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'], 'value');
        foreach (array_diff(self::TYPES, $types) as $type) {
            throw new \RuntimeException('Missing content type ' . $type);
        }

        $count = $this->seed($site, true);
        if ($dryRun || $count === 0) {
            $io->success(sprintf('%d records need an update. Nothing written.', $count));
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        if (!$GLOBALS['BE_USER']->setTemporaryWorkspace(0)) {
            throw new \RuntimeException('Could not enter the live workspace.');
        }
        $count = $this->pool->getConnectionForTable('pages')->transactional(
            fn(): int => AutotranslateHook::runWithSuspendedHook(fn(): int => $this->seed($site, false))
        );
        $io->success(sprintf('Created or updated %d records for %s/ and the member profile.', $count, self::SLUG));
        return Command::SUCCESS;
    }

    private function child(int $parent, string $slug): int
    {
        $row = $this->one('pages', ['pid' => $parent, 'slug' => $slug, 'sys_language_uid' => 0]);
        if (!$row) {
            throw new \RuntimeException('Missing Desiderio page at ' . $slug);
        }
        return (int)$row['uid'];
    }

    private function seed(Site $site, bool $dryRun): int
    {
        $section = $this->child($site->getRootPageId(), '/desiderio');
        $extensions = $this->child($section, self::PARENT);
        $overview = $this->child($extensions, self::OVERVIEW);
        $members = $this->child($extensions, self::PARENT . '/members');
        $copy = Yaml::parseFile(__DIR__ . '/../../Resources/Private/Data/Content/open-data.yaml');
        $languages = [];
        foreach ($site->getLanguages() as $language) {
            $languages[$language->getLocale()->getLanguageCode()] = $language->getLanguageId();
        }
        if (($languages['en'] ?? null) !== 0 || !isset($languages['de'])) {
            throw new \RuntimeException('Expected English as the source language and German on Desiderio.');
        }

        // Create the source elements before their translations, regardless of YAML order.
        asort($languages);
        $count = 0;
        $sources = [];
        foreach (array_intersect_key($languages, $copy) as $code => $id) {
            $text = $copy[$code];
            $language = ['sys_language_uid' => $id];
            $profile = $this->one('pages', $language + [
                'pid' => $members, 'slug' => self::PARENT . '/members/profile',
                $id === 0 ? 'uid' : 'l10n_parent' => self::PROFILE,
            ]);
            $form = $this->one('tt_content', $language + ['pid' => self::PROFILE, 'CType' => 'femanager_edit', 'colPos' => 0]);
            if (!$profile || !$form) {
                throw new \RuntimeException('Missing member profile or edit form for ' . $code);
            }

            $count += $this->landing($overview, $id, $text, $dryRun);
            $intro = 0;
            foreach (self::TYPES as $key => $type) {
                $pid = $key === 'tokens' ? self::PROFILE : self::PAGE;
                $access = $key === 'tokens' ? -2 : 0;
                $marker = self::MARKER . ':' . $key;
                $source = $id === 0 ? 0 : ($sources[$key] ?? throw new \RuntimeException('Seed the English ' . $key . ' first.'));
                $location = ['pid' => $pid, 'CType' => $type];
                $match = [
                    $language + $location,
                    ['sys_language_uid' => -1] + $location,
                    $language + ['rowDescription' => $marker],
                ];
                if ($source) {
                    $match[] = $language + ['l18n_parent' => $source];
                }
                $element = $this->one('tt_content', ...$match);
                $identity = $language + $location + ['rowDescription' => $marker, 'l18n_parent' => $source, 'colPos' => 0];
                $uid = 0;
                if ($element) {
                    $this->check($element, $identity, $access);
                    $uid = (int)$element['uid'];
                    if ($key === 'intro') {
                        $count += $this->refreshIntro('tt_content', $element, ['subheadline'], $text, $dryRun);
                    }
                } elseif ($dryRun) {
                    ++$count;
                } else {
                    $after = match ($key) {
                        'tokens' => (int)$form['uid'],
                        'catalog' => $intro,
                        default => 0,
                    };
                    $fields = $key === 'intro' ? [
                        'variant' => 'left', 'eyebrow' => $text['eyebrow'],
                        'header' => $text['title'], 'subheadline' => $text['intro'],
                    ] : [];
                    $uid = $this->insert('tt_content', $identity + $fields + ['l10n_source' => $source], $access, $after);
                    ++$count;
                }
                if ($id === 0) {
                    $sources[$key] = $uid;
                }
                if ($key === 'intro') {
                    $intro = $uid;
                }
            }
        }
        return $count;
    }

    /**
     * @param array<string, mixed> $record
     * @param list<string> $fields
     * @param array{intro: string, previousIntro: string} $text
     */
    private function refreshIntro(string $table, array $record, array $fields, array $text, bool $dryRun): int
    {
        $updates = [];
        foreach ($fields as $field) {
            if ($record[$field] === $text['previousIntro']) {
                $updates[$field] = $text['intro'];
            }
        }
        if ($updates === []) {
            return 0;
        }
        if (!$dryRun) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start([$table => [$record['uid'] => $updates]], []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                throw new \RuntimeException(implode("\n", $handler->errorLog));
            }
        }
        return 1;
    }

    /** @param array{title: string, catalogue: string, intro: string, previousIntro: string} $text */
    private function landing(int $parent, int $language, array $text, bool $dryRun): int
    {
        $source = $language === 0 ? 0 : self::PAGE;
        $identity = [
            'pid' => $parent, 'slug' => self::SLUG, 'rowDescription' => self::MARKER,
            'sys_language_uid' => $language, 'l10n_parent' => $source, 'doktype' => 1, 'nav_hide' => 0,
        ];
        if (!$source) {
            $identity['uid'] = self::PAGE;
        }
        $page = $this->one(
            'pages',
            $source ? ['sys_language_uid' => $language, 'l10n_parent' => $source] : ['uid' => self::PAGE],
            ['sys_language_uid' => $language, 'slug' => self::SLUG],
        );
        if ($page) {
            $this->check($page, $identity, 0);
            return $this->refreshIntro('pages', $page, ['abstract', 'description'], $text, $dryRun);
        }
        if (!$source && ($this->one('tt_content', ['pid' => self::PAGE]) || $this->one('pages', ['pid' => self::PAGE]))) {
            throw new \RuntimeException('The reserved Open Data page ID already has content or subpages.');
        }
        if (!$dryRun) {
            $this->insert('pages', $identity + [
                'l10n_source' => $source, 'tx_desiderio_h1_sronly' => 1,
                'title' => $text['title'], 'nav_title' => $text['catalogue'],
                'description' => $text['intro'], 'abstract' => $text['intro'],
            ]);
        }
        return 1;
    }

    /**
     * Include hidden records, deleted records and drafts in collision checks.
     * @param array<string, int|string> ...$alternatives
     * @return array<string, mixed>|null
     */
    private function one(string $table, array ...$alternatives): ?array
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll();
        $query->select('*')->from($table);
        foreach ($alternatives as $where) {
            $conditions = [];
            foreach ($where as $field => $value) {
                $conditions[] = $query->expr()->eq($field, $query->createNamedParameter($value));
            }
            $query->orWhere($query->expr()->and(...$conditions));
        }
        $rows = $query->setMaxResults(2)->executeQuery()->fetchAllAssociative();
        $row = $rows[0] ?? null;
        if ($row && (count($rows) > 1 || $row['hidden'] || $row['deleted'] || $row['t3ver_wsid']
            || $row['starttime'] > time() || ($row['endtime'] && $row['endtime'] <= time()))) {
            throw new \RuntimeException(sprintf('Ambiguous or unavailable %s record %d.', $table, $row['uid']));
        }
        return $row;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, int|string> $identity
     */
    private function check(array $row, array $identity, int $access): void
    {
        if (array_diff_assoc($identity, $row) || ($row['fe_group'] ?: '0') !== (string)$access) {
            throw new \RuntimeException(sprintf('Conflicting record %d for %s.', $row['uid'], $identity['rowDescription']));
        }
    }

    /** @param array<string, int|string> $fields */
    private function insert(string $table, array $fields, int $access = 0, int $after = 0): int
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        if (isset($fields['uid'])) {
            $handler->suggestedInsertUids['pages:' . self::PAGE] = true;
        }
        if ($after) {
            $fields['pid'] = -$after;
        }
        $handler->start([$table => ['NEWopenData' => $fields + ['hidden' => 0, 'fe_group' => (string)$access]]], []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog));
        }
        $uid = (int)($handler->substNEWwithIDs['NEWopenData'] ?? 0);
        if (!$uid || (isset($fields['uid']) && $uid !== $fields['uid'])) {
            throw new \RuntimeException('Unexpected UID for ' . $fields['rowDescription']);
        }
        // DataHandler computes its own sorting. Pin just the newly inserted page before creating its overlays.
        if (isset($fields['uid'])) {
            $this->pool->getConnectionForTable('pages')->update('pages', ['sorting' => self::SORTING], ['uid' => $uid, 'rowDescription' => self::MARKER]);
        }
        return $uid;
    }
}
