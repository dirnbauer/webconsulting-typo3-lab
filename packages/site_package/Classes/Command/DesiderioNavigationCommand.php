<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Doctrine\DBAL\ArrayParameterType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use Webconsulting\SitePackage\Translation\TranslationMemory;

#[AsCommand(name: 'sitepackage:desiderio-navigation', description: 'Move existing lab pages and their translations, keeping page IDs and redirecting old URLs.')]
final class DesiderioNavigationCommand extends Command
{
    private const EXTENSIONS = '/desiderio/extensions';
    private const INTRO = 'Forms, lists and search results use the colours and typography of your Desiderio theme. Choose an extension for details or open an example directly.';
    private const TOPICS = ['blog', 'news', 'powermail', 'solr', 'addresses', 'events', 'glossary', 'jobs', 'login', 'members', 'downloads', 'scorm'];
    private const MOVES = [
        '/product' => '/desiderio',
        '/developer-tools' => '/dev-tools',
        '/features/desiderio' => '/desiderio/design-system',
        '/features/innesto' => '/desiderio/innesto',
        '/resources/desiderio-styleguide' => '/desiderio/styleguide',
        '/resources/desiderio-powermail-lab' => '/desiderio/forms',
        '/resources/desiderio-powermail-labor' => '/desiderio/forms',
        '/resources/desiderio-powermail-jev' => '/desiderio/forms/jev',
        '/resources/desiderio-powermail' => '/desiderio/forms',
    ];

    // Keep the full editorial titles. Only the header and breadcrumbs need short labels.
    private const LABELS = [
        '/desiderio' => 'Desiderio',
        '/desiderio/design-system' => 'Design system',
        '/content-types' => '244 Content elements',
        '/themes' => 'Themes',
        '/desiderio/theme-editor' => 'Theme editor',
        '/templates' => 'Website templates',
        self::EXTENSIONS => 'Styled extensions',
        '/desiderio/extensions/blog' => 'Blog',
        '/desiderio/extensions/news' => 'News',
        '/desiderio/extensions/powermail' => 'Powermail',
        '/desiderio/extensions/solr' => 'Solr search',
        '/desiderio/extensions/login' => 'Login',
        '/desiderio/forms' => 'Demo forms',
        '/desiderio/styleguide' => 'Style guide',
        '/desiderio/innesto' => 'Innesto',
        '/innesto-demo' => 'Innesto demo',
        '/technical-features' => 'Technology & quality',
        '/shadcn-architecture' => 'shadcn/ui architecture',
        '/features' => 'TYPO3 tools',
        '/ai' => 'AI & agents',
        '/dev-tools' => 'Dev tools',
        '/pricing' => 'Pricing',
        '/resources' => 'Lab',
    ];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly CacheManager $cache,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Apply the previewed changes.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow writes in Production.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apply = (bool)$input->getOption('apply');
        if ($apply && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            throw new \RuntimeException('Production publishing requires --allow-production.');
        }
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $db = $this->pool->getConnectionForTable('pages');
        $languages = [0 => null];
        foreach ([1 => 'de', 2 => 'zh', 3 => 'hu'] as $id => $code) {
            $languages[$id] = TranslationMemory::fromFiles(dirname(__DIR__, 2) . '/Resources/Private/Data/Translations/desiderio/' . $code . '.json', $code);
        }
        $moves = self::MOVES;
        foreach (self::TOPICS as $topic) {
            $moves['/features/' . $topic] = self::EXTENSIONS . '/' . $topic;
        }
        $order = [
            '/' => ['/desiderio', '/features', '/ai', '/software', '/dev-tools', '/target-groups', '/pricing', '/resources'],
            '/desiderio' => [
                '/desiderio/design-system', '/content-types', '/themes', '/templates', self::EXTENSIONS,
                '/desiderio/innesto', '/desiderio/styleguide',
                '/technical-features', '/shadcn-architecture',
            ],
            self::EXTENSIONS => array_map(static fn(string $topic): string => self::EXTENSIONS . '/' . $topic, self::TOPICS),
            '/desiderio/extensions/powermail' => ['/desiderio/forms'],
            '/desiderio/innesto' => ['/innesto-demo'],
            '/features' => array_map(static fn(string $topic): string => '/features/' . $topic, [
                'visual-editor', 'easy-workspace', 'records-list', 'context-edit-records', 'docx-editor', 'image-workbench',
                'powermail-studio', 'newsletter',
                // Leave SCORM's former slot free so the other tools keep their positions.
                9 => 'forschungsdatenbank', 'astryx', 'workos', 'x402-paywall', 'sg-apicore', 'nr-vault',
            ]),
        ];
        $placements = [];
        foreach ($order as $parent => $children) {
            foreach ($children as $index => $child) {
                $placements[$child] = [$parent, ($index + 1) * 128];
            }
        }

        // Between Themes and Website templates, keeping existing page positions.
        $placements['/desiderio/theme-editor'] = ['/desiderio', 448];
        // Topics originally seeded directly under Styled extensions have no /features redirect.
        foreach (['page-password' => 16, 'autotranslate' => 32, 'kuma-health' => 64, 'open-data' => 1472, 'shop' => 1664] as $topic => $sorting) {
            $placements[self::EXTENSIONS . '/' . $topic] = [self::EXTENSIONS, $sorting];
        }

        // Resolve only the live tree of this site. Never use installation-specific page IDs.
        $parents = [$root];
        $pages = [];
        $ids = ['/' => $root];
        while ($parents !== []) {
            $rows = $db->executeQuery(
                'SELECT uid,pid,sys_language_uid,slug,title,nav_title,abstract,description,sorting,is_siteroot FROM pages
                 WHERE pid IN (?) AND deleted=0 AND t3ver_wsid=0',
                [$parents], [ArrayParameterType::INTEGER],
            )->fetchAllAssociative();
            $parents = [];
            foreach ($rows as $row) {
                if ($row['is_siteroot']) {
                    continue;
                }
                $slug = (string)$row['slug'];
                foreach ($moves as $old => $new) {
                    if ($slug === $old || str_starts_with($slug, $old . '/')) {
                        $slug = $new . substr($slug, strlen($old));
                        break;
                    }
                }
                if ($slug === '/') {
                    continue;
                }
                $pages[] = [$row, $slug];
                if ((int)$row['sys_language_uid'] === 0) {
                    $parents[] = (int)$row['uid'];
                    if (isset($ids[$slug]) && ($slug !== $row['slug'] || isset($placements[$slug]) || isset($order[$slug]))) {
                        throw new \RuntimeException('Conflicting destination ' . $slug);
                    }
                    $ids[$slug] = (int)$row['uid'];
                }
            }
        }
        if (!isset($placements[self::EXTENSIONS])) {
            throw new \LogicException('The extension index must be in the Desiderio menu.');
        }
        if (!isset($ids['/desiderio'], $ids['/features'])) {
            throw new \RuntimeException('Seed the Desiderio showcase before arranging the navigation.');
        }

        $db->transactional(function (Connection $db) use ($apply, $output, $pages, $ids, $placements, $moves, $languages): void {
            $now = time();
            if (!isset($ids[self::EXTENSIONS])) {
                $output->writeln('Create ' . self::EXTENSIONS . ' and its translated subpage menus.');
                $ids[self::EXTENSIONS] = $apply ? $this->createIndex($db, $ids['/desiderio'], $placements[self::EXTENSIONS][1], $now, $languages) : -1;
            }
            $changes = 0;
            foreach ($pages as [$row, $slug]) {
                $fields = ['slug' => $slug];
                if (isset($placements[$slug])) {
                    [$parent, $sorting] = $placements[$slug];
                    if (!isset($ids[$parent])) {
                        throw new \RuntimeException('Missing parent ' . $parent . ' for ' . $slug);
                    }
                    $fields += ['pid' => $ids[$parent], 'sorting' => $sorting];
                }
                $language = (int)$row['sys_language_uid'];
                // The subpage cards use the abstract. The login seed already supplies a localized description.
                if ($slug === self::EXTENSIONS . '/login' && trim((string)$row['abstract']) === '' && trim((string)$row['description']) !== '') {
                    $fields['abstract'] = $row['description'];
                }
                if (isset(self::LABELS[$slug]) && array_key_exists($language, $languages)) {
                    $label = self::LABELS[$slug];
                    $fields['nav_title'] = $languages[$language]?->entry($label) ?? $label;
                    if ($slug === '/desiderio') {
                        $fields['title'] = 'Desiderio';
                    }
                }
                $fields = array_diff_assoc($fields, $row);
                if ($fields === []) {
                    continue;
                }
                if ((int)$row['sys_language_uid'] === 0) {
                    $output->writeln(sprintf('%s → %s (%s)', $row['slug'], $slug, implode(', ', array_keys($fields))));
                }
                if ($apply) {
                    $db->update('pages', $fields + ['tstamp' => $now], ['uid' => (int)$row['uid']]);
                }
                ++$changes;
            }
            // Fill the original menu's empty subheading, preserving editorial changes.
            foreach ($languages as $language => $memory) {
                $menu = [
                    'pid' => $ids[self::EXTENSIONS], 'sys_language_uid' => $language, 'CType' => 'menu_subpages',
                    'header' => $memory?->entry('Explore the extensions') ?? 'Explore the extensions',
                    'subheader' => '', 'deleted' => 0, 't3ver_wsid' => 0,
                ];
                if ($db->count('*', 'tt_content', $menu)) {
                    $output->writeln('Add the Styled extensions introduction for language ' . $language);
                    if ($apply) {
                        $db->update('tt_content', ['subheader' => $memory?->entry(self::INTRO) ?? self::INTRO, 'tstamp' => $now], $menu);
                    }
                }
            }
            // Most links are t3://page references. These two demos also use literal routes.
            $links = 0;
            foreach ([
                ['/innesto-demo', 'tt_content', 'secondary_button_link', '/features/innesto/', '/desiderio/innesto/'],
                ['/desiderio/extensions/events', 'desiderio_icon_card_link', 'link', '/features/events/', '/desiderio/extensions/events/'],
            ] as [$page, $table, $column, $from, $to]) {
                if (!isset($ids[$page])) {
                    continue;
                }
                $rows = $db->select(['uid', $column], $table, ['pid' => $ids[$page], 'deleted' => 0, 't3ver_wsid' => 0]);
                foreach ($rows->iterateAssociative() as $row) {
                    $value = (string)$row[$column];
                    if (!preg_match('#^/(?:de/|zh/|hu/)?' . preg_quote(substr($from, 1), '#') . '#', $value)) {
                        continue;
                    }
                    if ($apply) {
                        $db->update($table, [$column => str_replace($from, $to, $value), 'tstamp' => $now], ['uid' => (int)$row['uid']]);
                    }
                    ++$links;
                }
            }
            $redirects = 0;
            $rules = [];
            foreach ($moves as $old => $new) {
                // Capture the language and complete route-enhancer suffix (event, calendar, job, etc.).
                $pattern = '#^/((?:de/|zh/|hu/)?)' . preg_quote(substr($old, 1), '#') . '((?:/.*)?)$#';
                $rules[] = [$pattern, '/$1' . substr($new, 1) . '$2', 1, $old];
            }
            // Only the catalogue pager moved. Product, category, bag and checkout URLs stay the same.
            $rules[] = [
                '#^/((?:de/|zh/|hu/)?)desiderio/extensions/shop/(collection-[0-9]+)/?$#',
                '/$1desiderio/extensions/shop/catalogue/$2/', 1, 'Nook catalogue pagination',
            ];
            // Exact paths take precedence over the subtree redirects. Old login links open the form.
            foreach (['', '/de', '/zh', '/hu'] as $prefix) {
                $rules[] = [$prefix . '/features/login/', $prefix . self::EXTENSIONS . '/login/form/', 0, 'Login form'];
                // Jev has no index. Cover its previous destination for cached 301s as well.
                foreach (['/resources/desiderio-powermail-jev/', '/desiderio/forms/jev/'] as $path) {
                    $rules[] = [$prefix . $path, $prefix . '/desiderio/forms/', 0, $prefix . $path];
                }
            }
            foreach ($rules as [$pattern, $target, $regexp, $old]) {
                $source = ['source_host' => '*', 'source_path' => $pattern, 'deleted' => 0];
                $previous = $db->select(['target'], 'sys_redirect', $source)->fetchOne();
                if ($previous !== false) {
                    if ($previous !== $target) {
                        throw new \RuntimeException('Redirect conflict for ' . $old);
                    }
                    continue;
                }
                if ($apply) {
                    $db->insert('sys_redirect', $source + [
                        'is_regexp' => $regexp, 'target' => $target, 'target_statuscode' => 301, 'keep_query_parameters' => 1,
                        'createdon' => $now, 'updatedon' => $now, 'description' => 'Desiderio navigation: ' . $old,
                    ]);
                }
                ++$redirects;
            }
            $output->writeln(sprintf('%s: %d page updates, %d links, %d redirects.', $apply ? 'Applied' : 'Preview', $changes, $links, $redirects));
        });
        if ($apply) {
            $this->cache->flushCachesInGroup('pages');
        }
        return Command::SUCCESS;
    }

    /** @param array<int, TranslationMemory|null> $languages */
    private function createIndex(Connection $db, int $parent, int $sorting, int $now, array $languages): int
    {
        $page = $content = 0;
        foreach ($languages as $language => $memory) {
            $translate = static fn(string $text): string => $memory?->entry($text) ?? $text;
            $shared = ['sys_language_uid' => $language, 'tstamp' => $now, 'crdate' => $now];
            $db->insert('pages', $shared + [
                'pid' => $parent, 'sorting' => $sorting, 'slug' => self::EXTENSIONS, 'title' => $translate('TYPO3 extensions styled for Desiderio'),
                'nav_title' => $translate(self::LABELS[self::EXTENSIONS]), 'l10n_parent' => $page, 'l10n_source' => $page,
                'doktype' => 1, 'hidden' => 0,
            ]);
            $page = $page ?: (int)$db->lastInsertId();
            $db->insert('tt_content', $shared + [
                'pid' => $page, 'sorting' => 128, 'CType' => 'menu_subpages', 'header' => $translate('Explore the extensions'),
                'pages' => (string)$page, 'l18n_parent' => $content, 'l10n_source' => $content, 'hidden' => 0,
            ]);
            $content = $content ?: (int)$db->lastInsertId();
        }
        return $page;
    }
}
