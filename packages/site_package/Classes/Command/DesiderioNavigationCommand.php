<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Doctrine\DBAL\ArrayParameterType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Navigation\NavigationPlan;
use Webconsulting\SitePackage\Translation\TranslationMemory;

/**
 * Brings the Desiderio site into the structure of
 * Resources/Private/Data/Navigation/desiderio.yaml: page order, group
 * headings, labels and paths, in every language.
 *
 * Every write goes through the DataHandler. A changed path therefore reaches
 * EXT:redirects, which updates the subpages and records one 301 redirect per
 * page and language. Only addresses that belong to no page (an event, a job,
 * a list's second page) need the extra rules in DETAIL_ADDRESSES.
 *
 * Without --apply it prints what it would do. A second run changes nothing.
 */
#[AsCommand(name: 'sitepackage:desiderio-navigation', description: 'Order the Desiderio menu, label it, move the pages and redirect their old URLs.')]
final class DesiderioNavigationCommand extends Command
{
    private const array LIVE = ['deleted' => 0, 't3ver_wsid' => 0];
    private const array LANGUAGES = [1 => 'de', 2 => 'zh', 3 => 'hu'];

    /**
     * Old section => what may follow it when it is no page: records,
     * calendars and page numbers. That part of the address stays the same.
     */
    private const array DETAIL_ADDRESSES = [
        '/desiderio/extensions' => '(?!shop/collection-).+',
        '/desiderio/forms' => '.+',
        '/features' => '(?:visual-editor|easy-workspace|records-list|context-edit-records|docx-editor|image-workbench|powermail-studio|newsletter|forschungsdatenbank|workos|x402-paywall|sg-apicore|nr-vault|autotranslate|kuma-health)(?:/.*)?',
        '/content-types' => '.+',
        '/target-groups/success-stories' => '.+',
        '/dev-tools' => '.+',
    ];

    /** Texts of the site that contain addresses typed in by hand. */
    private const array LINK_FIELDS = [
        'tt_content' => ['bodytext', 'primary_button_link', 'secondary_button_link', 'button_link', 'cta_link'],
        'desiderio_icon_card_link' => ['link'],
    ];

    private OutputInterface $output;
    private bool $apply = false;
    /** @var array<int, TranslationMemory> */
    private array $memories = [];

    public function __construct(private readonly ConnectionPool $pool, private readonly SiteFinder $sites)
    {
        $this->output = new NullOutput();
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Apply the previewed changes.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow writes in Production.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->output = $output;
        $this->apply = (bool)$input->getOption('apply');
        if ($this->apply && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            throw new \RuntimeException('Production publishing requires --allow-production.');
        }
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $plan = NavigationPlan::fromFile();
        foreach (self::LANGUAGES as $id => $code) {
            $this->memories[$id] = TranslationMemory::fromFiles(dirname(__DIR__, 2) . '/Resources/Private/Data/Translations/desiderio/' . $code . '.json', $code);
        }
        if ($this->apply) {
            Bootstrap::initializeBackendAuthentication();
            $user = $GLOBALS['BE_USER'] ?? null;
            if (!$user instanceof CommandLineUserAuthentication) {
                throw new \RuntimeException('No CLI backend user available.');
            }
            // Live, in this process only, and without Solr's record monitor, which builds TypoScript for every write.
            $user->setTemporaryWorkspace(0);
            $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['solr']['monitoringType'] = 2;
        }

        $counts = [
            'headings' => $this->createSeparators($plan, $root),
            'moves' => $this->arrange($plan, $root),
            'paths' => $this->renamePaths($plan, $root),
            'labels' => $this->label($plan, $root),
            'overviews' => $this->replaceOverviews($plan, $root),
            'links' => $this->rewriteLinks($plan, $root),
            'redirects' => $this->redirects($plan, $root),
        ];
        if ($this->apply && array_sum($counts) > 0) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start([], []);
            $handler->clear_cacheCmd('pages');
        }
        $output->writeln(sprintf('%s: %s.', $this->apply ? 'Applied' : 'Preview', implode(', ', array_map(
            static fn (string $name, int $count): string => $count . ' ' . $name,
            array_keys($counts),
            $counts,
        ))));

        return Command::SUCCESS;
    }

    /** One menu separator page per group: it is a heading, never a link. */
    private function createSeparators(NavigationPlan $plan, int $root): int
    {
        $pages = $this->pages($plan, $root);
        $created = 0;
        foreach ($plan->order() as $parent => $children) {
            foreach ($children as $child) {
                if (!$child['separator'] || isset($pages[$child['path']])) {
                    continue;
                }
                $pid = $pages[$parent]['uid'] ?? null;
                if ($pid === null) {
                    $this->output->writeln('<comment>No page ' . $parent . ', heading left out: ' . $child['path'] . '</comment>');
                    continue;
                }
                $label = $child['label'] ?? '';
                $this->output->writeln('Heading ' . $label . ' (' . $child['path'] . ')');
                ++$created;
                if (!$this->apply) {
                    continue;
                }
                $new = 'NEWnavigation';
                $uid = (int)$this->data(['pages' => [$new => [
                    'pid' => $pid, 'doktype' => PageRepository::DOKTYPE_SPACER, 'title' => $label, 'nav_title' => '',
                    'slug' => $child['path'], 'hidden' => 0, 'no_index' => 1,
                ]]])->substNEWwithIDs[$new];
                foreach ($this->memories as $language => $memory) {
                    $handler = $this->process([], ['pages' => [$uid => ['localize' => $language]]]);
                    $this->data(['pages' => [(int)$handler->copyMappingArray_merged['pages'][$uid] => [
                        'title' => $memory->entry($label) ?? throw new \RuntimeException('Missing translation: ' . $label),
                        'slug' => $child['path'], 'hidden' => 0,
                    ]]]);
                }
            }
        }

        return $created;
    }

    /** Parents and order. Pages the plan does not name keep their order behind the named ones. */
    private function arrange(NavigationPlan $plan, int $root): int
    {
        $moved = 0;
        foreach ($plan->order() as $parent => $children) {
            $pages = $this->pages($plan, $root);
            $pid = $pages[$parent]['uid'] ?? null;
            if ($pid === null) {
                continue;
            }
            $wanted = [];
            foreach ($children as $child) {
                if (isset($pages[$child['path']])) {
                    $wanted[$child['path']] = $pages[$child['path']]['uid'];
                } elseif (!$child['separator']) {
                    $this->output->writeln('<comment>No page ' . $child['path'] . '.</comment>');
                }
            }
            $present = $this->pool->getConnectionForTable('pages')
                ->select(['uid'], 'pages', self::LIVE + ['pid' => $pid, 'sys_language_uid' => 0], [], ['sorting' => 'ASC', 'uid' => 'ASC'])
                ->fetchFirstColumn();
            $present = array_map(intval(...), $present);
            if (array_values(array_intersect($present, $wanted)) === array_values($wanted)) {
                continue;
            }
            $target = $pid;
            foreach ($wanted as $path => $uid) {
                if ($pages[$path]['pid'] !== $pid) {
                    $this->output->writeln('Move ' . $pages[$path]['slug'] . ' below ' . $parent);
                }
                ++$moved;
                if ($this->apply) {
                    $this->process([], ['pages' => [$uid => ['move' => $target]]]);
                }
                $target = -$uid;
            }
        }

        return $moved;
    }

    /**
     * New paths, language by language. The most specific rule comes first and
     * parents before children, so EXT:redirects carries a whole branch to its
     * final address and never records a stop on the way.
     */
    private function renamePaths(NavigationPlan $plan, int $root): int
    {
        $rules = array_flip(array_keys($plan->moves));
        $todo = [];
        foreach ($this->rows($root) as $row) {
            $slug = (string)$row['slug'];
            $path = $plan->path($slug);
            if ($path === $slug) {
                continue;
            }
            foreach ($rules as $old => $rank) {
                if ($slug === $old || str_starts_with($slug, $old . '/')) {
                    $todo[] = [$rank, substr_count($slug, '/'), (int)$row['uid'], $slug, $path, (int)$row['sys_language_uid']];
                    break;
                }
            }
        }
        usort($todo, static fn (array $a, array $b): int => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]]);
        $connection = $this->pool->getConnectionForTable('pages');
        foreach ($todo as [, , $uid, $slug, $path, $language]) {
            if ($language === 0) {
                $this->output->writeln($slug . ' → ' . $path);
            }
            // The parent may have taken this page along already.
            if ($this->apply && $connection->select(['slug'], 'pages', ['uid' => $uid])->fetchOne() !== $path) {
                $this->data(['pages' => [$uid => ['slug' => $path]]]);
                $stored = $connection->select(['slug'], 'pages', ['uid' => $uid])->fetchOne();
                if ($stored !== $path) {
                    throw new \RuntimeException(sprintf('Page %d should be %s, TYPO3 stored %s. Another page uses that path.', $uid, $path, $stored));
                }
            }
        }

        return count($todo);
    }

    private function label(NavigationPlan $plan, int $root): int
    {
        $labels = [];
        foreach ($plan->order() as $children) {
            foreach ($children as $child) {
                if (isset($child['label'])) {
                    $labels[$child['path']] = $child['separator'] ? ['title' => $child['label']] : ['nav_title' => $child['label'], 'subtitle' => $child['hint'] ?? ''];
                }
            }
        }
        $data = [];
        foreach ($this->rows($root, ['title', 'nav_title', 'subtitle']) as $row) {
            $language = (int)$row['sys_language_uid'];
            $source = $language === 0 ? $row : $this->pool->getConnectionForTable('pages')->select(['slug'], 'pages', ['uid' => (int)$row['l10n_parent']])->fetchAssociative();
            $fields = $labels[$plan->path((string)($source['slug'] ?? ''))] ?? null;
            if ($fields === null || ($language !== 0 && !isset($this->memories[$language]))) {
                continue;
            }
            foreach ($fields as $field => $text) {
                if ($language !== 0 && $text !== '') {
                    $text = $this->memories[$language]->entry($text) ?? throw new \RuntimeException('Missing translation in language ' . $language . ': ' . $text);
                }
                if ((string)$row[$field] !== $text) {
                    $data['pages'][(int)$row['uid']][$field] = $text;
                }
            }
        }
        if ($data !== [] && $this->apply) {
            $this->data($data);
        }

        return count($data['pages'] ?? []);
    }

    /** Hides an overview page another page took over; redirects() points its path there. */
    private function replaceOverviews(NavigationPlan $plan, int $root): int
    {
        $data = [];
        foreach ($this->rows($root, ['hidden', 'nav_hide']) as $row) {
            if (isset($plan->replaced[(string)$row['slug']]) && ((int)$row['hidden'] !== 1 || (int)$row['nav_hide'] !== 1)) {
                $this->output->writeln(sprintf('Hide %s (language %d), replaced by %s', $row['slug'], $row['sys_language_uid'], $plan->replaced[(string)$row['slug']]));
                $data['pages'][(int)$row['uid']] = ['hidden' => 1, 'nav_hide' => 1];
            }
        }
        if ($data !== [] && $this->apply) {
            $this->data($data);
        }

        return count($data['pages'] ?? []);
    }

    /** Most links are t3://page references and need nothing. The rest gets its new path here. */
    private function rewriteLinks(NavigationPlan $plan, int $root): int
    {
        $pids = [$root];
        foreach ($this->rows($root) as $row) {
            if ((int)$row['sys_language_uid'] === 0) {
                $pids[] = (int)$row['uid'];
            }
        }
        $data = [];
        foreach (self::LINK_FIELDS as $table => $fields) {
            $connection = $this->pool->getConnectionForTable($table);
            $columns = implode(',', array_map($connection->quoteIdentifier(...), $fields));
            $rows = $connection->executeQuery(
                'SELECT uid,' . $columns . ' FROM ' . $connection->quoteIdentifier($table) . ' WHERE pid IN (?) AND deleted=0 AND t3ver_wsid=0',
                [$pids],
                [ArrayParameterType::INTEGER],
            );
            foreach ($rows->iterateAssociative() as $row) {
                foreach ($fields as $field) {
                    $old = (string)$row[$field];
                    // In a rich text only link targets count, never the running text.
                    $new = $field === 'bodytext'
                        ? (preg_replace_callback('~(?<=href=")[^"]+(?=")~', static fn (array $match): string => $plan->rewrite($match[0]), $old) ?? $old)
                        : $plan->rewrite($old);
                    if ($new !== $old) {
                        $data[$table][(int)$row['uid']][$field] = $new;
                    }
                }
            }
        }
        if ($data !== [] && $this->apply) {
            $this->data($data);
        }

        return array_sum(array_map(count(...), $data));
    }

    private function redirects(NavigationPlan $plan, int $root): int
    {
        $connection = $this->pool->getConnectionForTable('sys_redirect');
        $rows = $connection->select(['uid', 'source_path', 'target', 'is_regexp', 'creation_type', 'target_statuscode', 'keep_query_parameters'], 'sys_redirect', ['deleted' => 0])->fetchAllAssociative();
        $paths = [];
        foreach ($this->rows($root) as $row) {
            $paths[$plan->path((string)$row['slug'])] = true;
        }
        $data = $commands = $known = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            $source = (string)$row['source_path'];
            $known[$source] = true;
            // An old redirect that starts at a page's new address would hide the page.
            $path = (string)preg_replace('~^/(?:de|zh|hu)(?=/)~', '', '/' . trim($source, '/'));
            if ((int)$row['is_regexp'] === 0 && isset($paths[$path]) && !isset($plan->replaced[$path]) && $plan->path($path) === $path) {
                $this->output->writeln('Remove the redirect that hides ' . $source);
                $commands['sys_redirect'][$uid]['delete'] = 1;
                continue;
            }
            // Straight to the new address, without a second redirect in between.
            $target = str_starts_with((string)$row['target'], 't3://') ? (string)$row['target'] : $plan->rewrite((string)$row['target']);
            if ($target !== (string)$row['target']) {
                $data['sys_redirect'][$uid]['target'] = $target;
            }
            // The moves are permanent, and campaign parameters should survive; TYPO3 drops the query string by default.
            if ((int)$row['creation_type'] === 0 && $plan->target((string)$path) !== $path) {
                foreach (['target_statuscode' => 301, 'keep_query_parameters' => 1] as $field => $value) {
                    if ((int)$row[$field] !== $value) {
                        $data['sys_redirect'][$uid][$field] = $value;
                    }
                }
            }
        }

        $rules = [];
        foreach (self::DETAIL_ADDRESSES as $old => $tail) {
            $rules[] = ['#^/((?:de/|zh/|hu/)?)' . preg_quote(substr($old, 1), '#') . '/(' . $tail . ')$#', '/$1' . substr($plan->target($old), 1) . '/$2', 1, $old];
        }
        $rules[] = [
            '#^/((?:de/|zh/|hu/)?)desiderio/extensions/shop/(collection-[0-9]+)/?$#',
            '/$1extensions/shop/catalogue/$2/', 1, 'Nook catalogue pages',
        ];
        foreach (['', ...array_values(self::LANGUAGES)] as $code) {
            $prefix = $code === '' ? '' : '/' . $code;
            foreach ($plan->replaced as $old => $new) {
                $rules[] = [$prefix . $old . '/', $prefix . $new . '/', 0, $old];
            }
            // The old login address opened the form, and the Jev forms never had an overview.
            $rules[] = [$prefix . '/features/login/', $prefix . '/extensions/login/form/', 0, 'Login form'];
            foreach (['/resources/desiderio-powermail-jev/', '/desiderio/forms/jev/', '/extensions/powermail/forms/jev/'] as $path) {
                $rules[] = [$prefix . $path, $prefix . '/extensions/powermail/forms/', 0, $path];
            }
        }
        $new = 0;
        foreach ($rules as [$source, $target, $regexp, $name]) {
            if (isset($known[$source])) {
                continue;
            }
            $data['sys_redirect']['NEWredirect' . ++$new] = [
                'pid' => $root, 'source_host' => '*', 'source_path' => $source, 'target' => $target, 'is_regexp' => $regexp,
                'target_statuscode' => 301, 'keep_query_parameters' => 1, 'creation_type' => 1,
                'description' => 'Desiderio navigation: ' . $name,
            ];
        }
        if ($this->apply && ($data !== [] || $commands !== [])) {
            $this->process($data, $commands);
        }

        return count($data['sys_redirect'] ?? []) + count($commands['sys_redirect'] ?? []);
    }

    /**
     * Default-language pages of the site, keyed by the path they will have.
     *
     * @return array<string, array{uid: int, pid: int, slug: string}>
     */
    private function pages(NavigationPlan $plan, int $root): array
    {
        $pages = ['/' => ['uid' => $root, 'pid' => 0, 'slug' => '/']];
        foreach ($this->rows($root) as $row) {
            if ((int)$row['sys_language_uid'] !== 0) {
                continue;
            }
            $path = $plan->path((string)$row['slug']);
            if (isset($pages[$path]) && $path !== '/') {
                throw new \RuntimeException(sprintf('Pages %d and %d would both be %s.', $pages[$path]['uid'], $row['uid'], $path));
            }
            $pages[$path] = ['uid' => (int)$row['uid'], 'pid' => (int)$row['pid'], 'slug' => (string)$row['slug']];
        }

        return $pages;
    }

    /**
     * Live pages below the site root in every language, parents first.
     *
     * @param list<string> $fields
     * @return list<array<string, mixed>>
     */
    private function rows(int $root, array $fields = []): array
    {
        $connection = $this->pool->getConnectionForTable('pages');
        $columns = implode(',', ['uid', 'pid', 'slug', 'sys_language_uid', 'l10n_parent', ...$fields]);
        $parents = [$root];
        $result = [];
        while ($parents !== []) {
            $rows = $connection->executeQuery(
                'SELECT ' . $columns . ' FROM pages WHERE pid IN (?) AND deleted=0 AND t3ver_wsid=0 AND is_siteroot=0 ORDER BY sorting, uid',
                [$parents],
                [ArrayParameterType::INTEGER],
            )->fetchAllAssociative();
            $parents = [];
            foreach ($rows as $row) {
                $result[] = $row;
                if ((int)$row['sys_language_uid'] === 0) {
                    $parents[] = (int)$row['uid'];
                }
            }
        }

        return $result;
    }

    /** @param array<string, array<int|string, array<string, mixed>>> $data */
    private function data(array $data): DataHandler
    {
        return $this->process($data, []);
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @param array<string, array<int, array<string, mixed>>> $commands
     */
    private function process(array $data, array $commands): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException("The DataHandler refused a change:\n" . implode("\n", array_map(strval(...), $handler->errorLog)));
        }

        return $handler;
    }
}
