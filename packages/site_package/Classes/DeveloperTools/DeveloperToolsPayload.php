<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DeveloperTools;

use Symfony\Component\Yaml\Yaml;
use Webconsulting\SitePackage\Translation\TranslationMemory;

/**
 * The Developer tools section of the Desiderio site: one YAML file per page in
 * Resources/Private/Data/Content/developer-tools/, each text given in English,
 * German, Chinese and Hungarian (or once, when it reads the same in every
 * language).
 *
 * From that single source this class builds
 * - the sitepackage:content:apply payload (English, pages and Desiderio
 *   elements with their collection items and images),
 * - the update payload that links each collection to its items once their
 *   uids are known (content:apply compares a collection field by its related
 *   uids, so a second run changes nothing),
 * - the order of the elements on each page and of the pages below the section,
 * - the translation memory fragments `<lang>.d/developer-tools.json`.
 *
 * Block types: hero, section, text, video, xpost, benchmarks, directory, workflow, code, table, cards,
 * steps, stats, accordion, callout, highlight, plugin, gallery, signup, sources. See the YAML files for their fields.
 *
 * The pages that show an extension (Content/features/<topic>/)
 * use two more things. A `plugin` block places a frontend plugin: `ctype`,
 * `pages` (the page key of the record folder), `set` (further tt_content
 * fields) and `flexform` (sheet => field => value). "@page:<key>" inside a
 * FlexForm value becomes the uid of that page. The LMS3 plugin also
 * takes `scorm: {name, file}` for its package record and ZIP fixture.
 * A page with `plain: true`
 * shows its own title and needs no hero; `doktype: 254` makes it a folder,
 * `nav_hide: true` keeps it out of the menu, `no_index` and `no_search` out of
 * search engines and the site search, `fe_group` protects it. `uid` is
 * the uid a new page gets, for a page the site settings name by uid.
 *
 * How a block sits: a block directly after a section heading is joined to it
 * (space_before_class "joined": no seam, the reading gap), so a heading sits
 * on its content; `space: joined` joins any other block to the one above,
 * `space: default` keeps the section rhythm. `anchor` names a block (and its
 * steps or accordion items, "#anchor-2"). A page with `layout: reading` is a
 * Desiderio reading page (one text measure, tighter rhythm). A page with
 * `layout: stage-wall` uses the home layout. Its `split` hero puts the image
 * beside the film on wide screens and below it on phones. A hero with an
 * `image` uses an illustration by default, or a product screenshot with
 * `layout: dashboard`. Sources with `collapsed: true` are
 * an accordion, one item per `group`.
 */
final class DeveloperToolsPayload
{
    public const LANGUAGES = ['de', 'zh', 'hu'];
    public const ARCHITECTURE_SLUG = '/desiderio/shadcn-architecture';
    public const STYLEGUIDE_SLUG = '/desiderio/styleguide';

    public const PREDICTIONS_SLUG = '/resources/ai-predictions-2027';

    public const DEBUGGING_SLUG = '/developers/debugging-with-ai';
    public const HOSTING_SLUG = '/developers/hosting-with-coolify';
    public const LOCAL_MODELS_SLUG = '/developers/local-models';
    public const SECTION_SLUG = '/developers';
    public const IMAGE_DIRECTORY = 'EXT:site_package/Resources/Public/Images/DeveloperTools/';
    public const IMAGE_FOLDER = '1:/user_upload/developer-tools/';
    public const MARKER_PREFIX = 'devtools:';
    public const SOURCES_DATE = [
        'en' => 'read on 5 December 2026',
        'de' => 'gelesen am 5. Dezember 2026',
        'zh' => '2026 年 12 月 5 日查阅',
        'hu' => 'olvasva: 2026. december 5.',
    ];
    /** A source read on another day names it on the item: `read: '2026-12-06'`. `read: none` is our own record, which has no reading date. */
    public const SOURCES_DATES = [
        '2027-01-02' => [
            'en' => 'read on 2 January 2027',
            'de' => 'gelesen am 2. Januar 2027',
            'zh' => '2027 年 1 月 2 日查阅',
            'hu' => 'olvasva: 2027. január 2.',
        ],
        '2026-12-30' => [
            'en' => 'read on 30 December 2026',
            'de' => 'gelesen am 30. Dezember 2026',
            'zh' => '2026 年 12 月 30 日查阅',
            'hu' => 'olvasva: 2026. december 30.',
        ],
        '2026-12-25' => [
            'en' => 'read on 25 December 2026',
            'de' => 'gelesen am 25. Dezember 2026',
            'zh' => '2026 年 12 月 25 日查阅',
            'hu' => 'olvasva: 2026. december 25.',
        ],
        '2026-12-21' => [
            'en' => 'read on 21 December 2026',
            'de' => 'gelesen am 21. Dezember 2026',
            'zh' => '2026 年 12 月 21 日查阅',
            'hu' => 'olvasva: 2026. december 21.',
        ],
        '2026-12-20' => [
            'en' => 'read on 20 December 2026',
            'de' => 'gelesen am 20. Dezember 2026',
            'zh' => '2026 年 12 月 20 日查阅',
            'hu' => 'olvasva: 2026. december 20.',
        ],
        '2026-12-19' => [
            'en' => 'read on 19 December 2026',
            'de' => 'gelesen am 19. Dezember 2026',
            'zh' => '2026 年 12 月 19 日查阅',
            'hu' => 'olvasva: 2026. december 19.',
        ],
        '2026-12-18' => [
            'en' => 'read on 18 December 2026',
            'de' => 'gelesen am 18. Dezember 2026',
            'zh' => '2026 年 12 月 18 日查阅',
            'hu' => 'olvasva: 2026. december 18.',
        ],
        '2026-12-15' => [
            'en' => 'read on 15 December 2026',
            'de' => 'gelesen am 15. Dezember 2026',
            'zh' => '2026 年 12 月 15 日查阅',
            'hu' => 'olvasva: 2026. december 15.',
        ],
        '2026-12-12' => [
            'en' => 'read on 12 December 2026',
            'de' => 'gelesen am 12. Dezember 2026',
            'zh' => '2026 年 12 月 12 日查阅',
            'hu' => 'olvasva: 2026. december 12.',
        ],
        '2026-12-06' => [
            'en' => 'read on 6 December 2026',
            'de' => 'gelesen am 6. Dezember 2026',
            'zh' => '2026 年 12 月 6 日查阅',
            'hu' => 'olvasva: 2026. december 6.',
        ],
    ];
    public const SOURCES_HEADER = ['en' => 'Sources', 'de' => 'Quellen', 'zh' => '来源', 'hu' => 'Források'];

    /** Collection field of each parent type: [parent table, field, child table, tablenames/fieldname needed]. */
    private const COLLECTIONS = [
        'cards' => ['tt_content', 'desiderio_benefitcards_items', 'desiderio_icon_card_link', true],
        'steps' => ['tt_content', 'desiderio_howtosteps_items', 'how_to_steps_items', false],
        'stats' => ['tt_content', 'desiderio_stats_stats', 'stats_stats', false],
        'accordion' => ['tt_content', 'desiderio_accordion_items', 'accordion_items', false],
        'gallery' => ['tt_content', 'desiderio_gallery_items', 'gallery_items', false],
        'signup' => ['tt_content', 'desiderio_newslettersignup_points', 'newsletter_signup_points', false],
        'columns' => ['tt_content', 'desiderio_datatable_column_definitions', 'data_table_columns', false],
        'rows' => ['tt_content', 'desiderio_datatable_rows', 'data_table_rows', false],
        'cells' => ['data_table_rows', 'cells', 'data_table_cells', false],
    ];

    /** @var list<array<string, mixed>> */
    private array $pages;

    /** @param list<array<string, mixed>> $pages */
    public function __construct(array $pages)
    {
        $this->pages = $pages;
    }

    public static function openings(): self
    {
        return new self(Yaml::parseFile(dirname(self::directory()) . '/openings.yaml'));
    }

    public static function featureSlug(string $topic): string
    {
        return match ($topic) {
            // These three overviews are already maintained by the styleguide.
            'blog' => '/extensions/blog/posts',
            'news' => '/extensions/news/list',
            'solr' => '/extensions/solr/search',
            default => '/extensions/' . $topic,
        };
    }

    public static function architecture(): self
    {
        return self::fromDirectory(dirname(self::directory()) . '/architecture');
    }

    public static function styleguide(): self
    {
        return self::fromDirectory(dirname(self::directory()) . '/styleguide');
    }

    public static function predictions(): self
    {
        return self::fromDirectory(dirname(self::directory()) . '/predictions');
    }

    public static function debugging(): self
    {
        return self::fromDirectory(dirname(self::directory()) . '/debugging');
    }

    public static function practice(): self
    {
        return self::fromDirectory(dirname(self::directory()) . '/practice');
    }

    public static function localModels(): self
    {
        $pages = [];
        foreach (self::fromDirectory()->pages() as $page) {
            if ($page['slug'] === self::LOCAL_MODELS_SLUG) {
                $page['parent'] = 'root';
            } elseif (!str_starts_with($page['slug'], self::LOCAL_MODELS_SLUG . '/')) {
                continue;
            }
            $pages[] = $page;
        }

        return new self($pages);
    }

    public static function hosting(): self
    {
        return self::fromDirectory(dirname(self::directory()) . '/hosting');
    }

    /** The feature page of one extension topic and its live pages. */
    public static function feature(string $topic): self
    {
        $directory = dirname(self::directory()) . '/features/' . $topic;
        if (preg_match('/^[a-z0-9-]+$/', $topic) !== 1 || !is_dir($directory)) {
            throw new \InvalidArgumentException(sprintf('There is no feature topic "%s".', $topic));
        }

        return self::fromDirectory($directory);
    }

    /** @return list<string> */
    public static function featureTopics(): array
    {
        $directories = glob(dirname(self::directory()) . '/features/*', GLOB_ONLYDIR) ?: [];
        sort($directories);

        return array_map(basename(...), $directories);
    }

    public static function directory(): string
    {
        return dirname(__DIR__, 2) . '/Resources/Private/Data/Content/developer-tools';
    }

    public static function fromDirectory(?string $directory = null): self
    {
        $files = glob(($directory ?? self::directory()) . '/*.yaml') ?: [];
        sort($files);
        $pages = [];
        foreach ($files as $file) {
            $page = Yaml::parseFile($file);
            if (!is_array($page)) {
                throw new \RuntimeException(sprintf('%s is not a page definition.', basename($file)));
            }
            $pages[] = $page;
        }

        return new self($pages);
    }

    /** @return list<array<string, mixed>> */
    public function pages(): array
    {
        return $this->pages;
    }

    public static function pageKey(string $page): string
    {
        return 'NEW_devtools_page_' . $page;
    }

    public static function elementKey(string $page, string $block): string
    {
        return 'NEW_devtools_' . $page . '_' . str_replace('-', '_', $block);
    }

    public static function marker(string $page, string $block): string
    {
        return self::MARKER_PREFIX . $page . ':' . $block;
    }

    /**
     * A text in one language: the value itself when it is the same everywhere,
     * otherwise its entry for that language.
     */
    public static function text(mixed $value, string $language = 'en'): string
    {
        if (is_array($value)) {
            $text = $value[$language] ?? null;
            return is_scalar($text) ? (string)$text : '';
        }

        return is_scalar($value) ? (string)$value : '';
    }

    /**
     * Inconsistencies that would break the seeder or leave a text untranslated.
     *
     * @return list<string>
     */
    public function problems(?string $imageDirectory = null, string $sectionSlug = self::SECTION_SLUG): array
    {
        $problems = [];
        $keys = [];
        $slugs = [];
        foreach ($this->pages as $page) {
            $key = (string)($page['key'] ?? '');
            $keys[$key] = true;
            $slugs[] = (string)($page['slug'] ?? '');
        }
        if (count($slugs) !== count(array_unique($slugs))) {
            $problems[] = 'Two pages share a slug.';
        }
        foreach ($this->pages as $page) {
            $key = (string)($page['key'] ?? '');
            $parent = (string)($page['parent'] ?? '');
            if ($key === '' || !preg_match('/^[a-z0-9]+$/', $key)) {
                $problems[] = sprintf('Page key "%s" must be lower-case letters and digits.', $key);
            }
            if ($parent !== 'root' && !isset($keys[$parent])) {
                $problems[] = sprintf('%s: unknown parent "%s".', $key, $parent);
            }
            if ($parent === 'root' && ($page['slug'] ?? '') !== $sectionSlug) {
                $problems[] = sprintf('%s: only %s sits below the site root.', $key, $sectionSlug);
            }
            if ($parent !== 'root' && !str_starts_with((string)($page['slug'] ?? ''), $sectionSlug . '/')) {
                $problems[] = sprintf('%s: its slug must start with %s/.', $key, $sectionSlug);
            }
            $ids = [];
            $hero = 0;
            foreach ($page['blocks'] ?? [] as $block) {
                $id = (string)($block['id'] ?? '');
                if ($id === '' || isset($ids[$id])) {
                    $problems[] = sprintf('%s: block id "%s" is empty or repeated.', $key, $id);
                }
                $ids[$id] = true;
                $hero += ($block['type'] ?? '') === 'hero' ? 1 : 0;
                if (!in_array($block['type'] ?? '', ['hero', 'section', 'text', 'comparison', 'video', 'xpost', 'benchmarks', 'directory', 'workflow', 'code', 'table', 'cards', 'steps', 'stats', 'accordion', 'callout', 'highlight', 'plugin', 'gallery', 'signup', 'sources'], true)) {
                    $problems[] = sprintf('%s:%s: unknown block type "%s".', $key, $id, (string)($block['type'] ?? ''));
                }
                if (($block['type'] ?? '') === 'comparison') {
                    if (count($block['items'] ?? []) !== 2) {
                        $problems[] = sprintf('%s:%s: a comparison needs a before and an after image.', $key, $id);
                    }
                    foreach ($block['items'] ?? [] as $item) {
                        $file = (string)($item['file'] ?? '');
                        if ($file === '' || basename($file) !== $file || ($imageDirectory !== null && !is_file(rtrim($imageDirectory, '/') . '/' . $file))) {
                            $problems[] = sprintf('%s:%s: comparison image %s is missing.', $key, $id, $file);
                        }
                    }
                }
                if (($block['type'] ?? '') === 'gallery') {
                    foreach ($block['items'] ?? [] as $item) {
                        $file = (string)($item['file'] ?? '');
                        if (preg_match('~^[a-z0-9-]+(?:/[a-z0-9-]+)*\.(?:webp|png|jpg)$~', $file) !== 1 || ($imageDirectory !== null && !is_file(rtrim($imageDirectory, '/') . '/' . $file))) {
                            $problems[] = sprintf('%s:%s: gallery image %s is missing.', $key, $id, $file);
                        }
                        if (trim(self::text($item['alt'] ?? '')) === '') {
                            $problems[] = sprintf('%s:%s: gallery image %s has no alternative text.', $key, $id, $file);
                        }
                    }
                }
                if (($block['type'] ?? '') === 'plugin') {
                    if (preg_match('/^[a-z0-9_]+$/', (string)($block['ctype'] ?? '')) !== 1) {
                        $problems[] = sprintf('%s:%s: a plugin needs its ctype.', $key, $id);
                    }
                    if (isset($block['scorm'])) {
                        $file = (string)($block['scorm']['file'] ?? '');
                        if (($block['ctype'] ?? '') !== 'lms3scormplayer_scormplayeriframe'
                            || !is_array($block['flexform']['sDEF'] ?? null)
                            || trim((string)($block['scorm']['name'] ?? '')) === ''
                            || !preg_match('/^[a-z0-9-]+\.zip$/', $file)
                            || !is_file(dirname(__DIR__, 2) . '/Resources/Private/Fixtures/Scorm/' . $file)
                        ) {
                            $problems[] = sprintf('%s:%s: invalid SCORM player or missing ZIP fixture.', $key, $id);
                        }
                    }
                    foreach (self::pluginPages($block) as $target) {
                        if (!isset($keys[$target])) {
                            $problems[] = sprintf('%s:%s: the plugin names the unknown page "%s".', $key, $id, $target);
                        }
                    }
                }
                if (($block['type'] ?? '') === 'steps' && count($block['items'] ?? []) < 2) {
                    $problems[] = sprintf('%s:%s: How-to Steps needs at least two items.', $key, $id);
                }
                if (isset($block['image'])) {
                    $file = (string)($block['image']['file'] ?? '');
                    if ($imageDirectory !== null && !isset($block['image']['library']) && !is_file(rtrim($imageDirectory, '/') . '/' . $file)) {
                        $problems[] = sprintf('%s:%s: image %s is missing.', $key, $id, $file);
                    }
                }
                foreach ($this->links($block) as $link) {
                    if (str_starts_with($link, '@page:') && !isset($keys[substr($link, 6)])) {
                        $problems[] = sprintf('%s:%s: link to unknown page %s.', $key, $id, $link);
                    }
                }
            }
            if ($key === 'resources' && $parent === 'root' && $sectionSlug === '/resources') {
                if ($hero !== 0) {
                    $problems[] = 'The existing resource hub already has a hero.';
                }
            } elseif (self::isPlain($page)) {
                if ($hero !== 0) {
                    $problems[] = sprintf('%s: a plain page or folder shows its title and has no hero.', $key);
                }
            } elseif ($hero !== 1 || ($page['blocks'][0]['type'] ?? '') !== 'hero') {
                $problems[] = sprintf('%s: the first block, and only that one, must be the hero.', $key);
            }
            foreach ($this->translatable($page) as $value) {
                if (is_array($value)) {
                    foreach (['en', ...self::LANGUAGES] as $language) {
                        if (trim(self::text($value, $language)) === '') {
                            $problems[] = sprintf('%s: a text has no %s version: %s', $key, $language, mb_strimwidth(self::text($value), 0, 60, '…'));
                        }
                    }
                }
            }
        }

        return $problems;
    }

    /**
     * The sitepackage:content:apply payload, in English.
     *
     * @param null|callable(string): int $resolvePage Resolve site-relative slugs when seeding an installation.
     * @return array{version: int, site: string, root: int, language: int, languageCode: string, records: list<array<string, mixed>>}
     */
    public function payload(int $root, ?callable $resolvePage = null): array
    {
        $records = [];
        foreach ($this->pages as $page) {
            $key = (string)$page['key'];
            $parent = (string)$page['parent'];
            // The Resources landing page is owned by Desiderio. Only add the
            // marked cards there, never replace its title, layout or intro.
            if ($key === 'resources') {
                continue;
            }
            $pid = in_array($parent, ['root', 'resources'], true) ? $root : '@' . self::pageKey($parent);
            $records[] = [
                'table' => 'pages',
                'action' => 'create',
                'key' => self::pageKey($key),
                'pid' => $pid,
                'match' => ['pid' => $pid, 'slug' => $page['slug'], 'sys_language_uid' => 0],
                'set' => (isset($page['doktype']) ? ['doktype' => (int)$page['doktype']] : [])
                    + (isset($page['fe_group']) ? ['fe_group' => (string)$page['fe_group']] : [])
                    + (($page['layout'] ?? '') === 'stage-wall' ? ['backend_layout' => 'pagets__StageWall'] : [])
                    + array_map(intval(...), array_intersect_key($page, ['no_index' => true, 'no_search' => true]))
                    + [
                    'slug' => $page['slug'],
                    'hidden' => (int)($page['hidden'] ?? false),
                    'nav_hide' => (int)($page['nav_hide'] ?? false),
                    'sys_language_uid' => 0,
                    'title' => self::text($page['title']),
                    'nav_title' => self::text($page['nav_title'] ?? $page['title']),
                    'description' => self::text($page['description'] ?? ''),
                    'abstract' => self::text($page['abstract'] ?? ''),
                    'tx_desiderio_h1_sronly' => self::isPlain($page) ? 0 : 1,
                    'layout' => ($page['layout'] ?? '') === 'reading' ? 1 : 0,
                ],
            ] + (isset($page['uid']) ? ['uid' => (int)$page['uid']] : []);
        }
        // Content after every page, so a card can link a page that comes later.
        foreach ($this->pages as $page) {
            $key = (string)$page['key'];
            $previous = null;
            foreach ($page['blocks'] ?? [] as $block) {
                $block['_after'] = $previous;
                $previous = (string)($block['type'] ?? '');
                foreach ($this->blockRecords($key, $block) as $record) {
                    if ($key === 'resources') {
                        $record['pid'] = $record['match']['pid'] = $root;
                    }
                    foreach (['content', 'link'] as $field) {
                        if ($resolvePage !== null && isset($record['set'][$field])) {
                            $record['set'][$field] = preg_replace_callback(
                                '~t3://page\?uid=@(/[a-z0-9/-]+)~',
                                static fn (array $match): string => 't3://page?uid=' . $resolvePage($match[1]),
                                $record['set'][$field],
                            );
                        }
                    }
                    $records[] = $record;
                }
            }
        }

        return ['version' => 1, 'site' => 'desiderio', 'root' => $root, 'language' => 0, 'languageCode' => 'en', 'records' => $records];
    }

    /**
     * Add blocks to existing pages without managing the pages themselves.
     *
     * @param array<string, int> $pages
     * @return array<string, mixed>
     */
    public function additionalContent(array $pages): array
    {
        $records = [];
        foreach ($this->pages as $page) {
            $pid = $pages[$page['key']];
            foreach ($page['blocks'] ?? [] as $block) {
                foreach ($this->blockRecords($page['key'], $block) as $record) {
                    $record['pid'] = $record['match']['pid'] = $pid;
                    $records[] = $record;
                }
            }
        }

        return ['version' => 1, 'site' => 'desiderio', 'language' => 0, 'records' => $records];
    }

    /**
     * Each collection field with its item keys in order:
     * list of [parent table, parent key, field, child keys].
     *
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>}>
     */
    public function collections(): array
    {
        $links = [];
        foreach ($this->pages as $page) {
            $pageKey = (string)$page['key'];
            foreach ($page['blocks'] ?? [] as $block) {
                $parent = self::elementKey($pageKey, (string)$block['id']);
                $type = (string)$block['type'];
                if (in_array($type, ['cards', 'steps', 'stats', 'accordion', 'gallery', 'signup'], true) || self::isCollapsedSources($block)) {
                    $type = self::isCollapsedSources($block) ? 'accordion' : $type;
                    $children = [];
                    foreach (array_values(self::collapsedItems($block)) as $index => $item) {
                        $children[] = $parent . '_' . ($index + 1);
                    }
                    $links[] = [self::COLLECTIONS[$type][0], $parent, self::COLLECTIONS[$type][1], $children];
                }
                if ($type === 'table') {
                    $columns = [];
                    foreach (array_keys(array_values($block['columns'])) as $index) {
                        $columns[] = $parent . '_col' . ($index + 1);
                    }
                    $links[] = ['tt_content', $parent, self::COLLECTIONS['columns'][1], $columns];
                    $rows = [];
                    foreach (array_values($block['rows']) as $rowIndex => $row) {
                        $rowKey = $parent . '_row' . ($rowIndex + 1);
                        $rows[] = $rowKey;
                        $cells = [];
                        foreach (array_keys(array_slice($row, 1)) as $cellIndex) {
                            $cells[] = $rowKey . '_cell' . ($cellIndex + 1);
                        }
                        if ($cells !== []) {
                            $links[] = ['data_table_rows', $rowKey, 'cells', $cells];
                        }
                    }
                    $links[] = ['tt_content', $parent, self::COLLECTIONS['rows'][1], $rows];
                }
            }
        }

        return $links;
    }

    /**
     * The update payload that links every collection, from the keys content:apply
     * reported. A field already holding these uids in this order is unchanged.
     *
     * @param array<string, int|string> $keys
     * @return array{version: int, site: string, language: int, records: list<array<string, mixed>>}
     */
    public function linkPayload(array $keys): array
    {
        $records = [];
        foreach ($this->collections() as [$table, $parent, $field, $children]) {
            if (!isset($keys[$parent])) {
                throw new \RuntimeException(sprintf('content:apply reported no uid for %s.', $parent));
            }
            $uids = [];
            foreach ($children as $child) {
                if (!isset($keys[$child]) || !is_numeric($keys[$child])) {
                    throw new \RuntimeException(sprintf('content:apply reported no uid for %s.', $child));
                }
                $uids[] = (int)$keys[$child];
            }
            $records[] = ['table' => $table, 'uid' => (int)$keys[$parent], 'action' => 'update', 'set' => [$field => implode(',', $uids)]];
        }

        foreach ($this->pages as $page) {
            foreach ($page['blocks'] ?? [] as $block) {
                if (($block['type'] ?? '') === 'plugin' && is_array($block['flexform'] ?? null)) {
                    $element = self::elementKey((string)$page['key'], (string)$block['id']);
                    if (isset($block['scorm'])) {
                        // This spelling is part of LMS3's FlexForm schema.
                        $block['flexform']['sDEF']['settings.scrompackage'] = $keys[$element . '_package']
                            ?? throw new \RuntimeException('Missing SCORM package for ' . $element);
                    }
                    $records[] = [
                        'table' => 'tt_content',
                        'uid' => (int)$keys[$element],
                        'action' => 'update',
                        'set' => ['pi_flexform' => self::flexForm($block['flexform'], $keys)],
                    ];
                }
            }
        }

        return ['version' => 1, 'site' => 'desiderio', 'language' => 0, 'records' => $records];
    }

    /**
     * @param array<string, array<string, mixed>> $sheets
     * @param array<string, int|string> $keys
     */
    private static function flexForm(array $sheets, array $keys): string
    {
        $xml = '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>' . "\n<T3FlexForms>\n    <data>\n";
        foreach ($sheets as $sheet => $fields) {
            $xml .= sprintf("        <sheet index=\"%s\">\n            <language index=\"lDEF\">\n", $sheet);
            foreach ($fields as $field => $value) {
                $text = preg_replace_callback(
                    '/@page:([a-z0-9]+)/',
                    static fn (array $match): string => (string)($keys[self::pageKey($match[1])] ?? throw new \RuntimeException('No uid for page ' . $match[1])),
                    is_bool($value) ? (string)(int)$value : (string)$value,
                );
                $xml .= sprintf("                <field index=\"%s\">\n                    <value index=\"vDEF\">%s</value>\n                </field>\n", $field, htmlspecialchars((string)$text, ENT_XML1 | ENT_QUOTES));
            }
            $xml .= "            </language>\n        </sheet>\n";
        }

        return $xml . "    </data>\n</T3FlexForms>";
    }

    /** @param array<string, mixed> $page */
    private static function isPlain(array $page): bool
    {
        return !empty($page['plain']) || (int)($page['doktype'] ?? 1) === 254;
    }

    /**
     * The page keys a plugin block names, as record storage or in its FlexForm.
     *
     * @param array<string, mixed> $block
     * @return list<string>
     */
    private static function pluginPages(array $block): array
    {
        $pages = isset($block['pages']) ? [(string)$block['pages']] : [];
        preg_match_all('/@page:([a-z0-9]+)/', (string)json_encode($block['flexform'] ?? [], JSON_UNESCAPED_SLASHES), $matches);

        return array_values(array_unique([...$pages, ...$matches[1]]));
    }

    /**
     * The markers of each page's elements in payload order.
     *
     * @return array<string, list<string>> page key => markers
     */
    public function contentOrder(): array
    {
        $order = [];
        foreach ($this->pages as $page) {
            foreach ($page['blocks'] ?? [] as $block) {
                $order[(string)$page['key']][] = self::marker((string)$page['key'], (string)$block['id']);
            }
        }

        return $order;
    }

    /**
     * Elements of a page that this seeder created and whose block left the
     * YAML: rows whose rowDescription carries this page's marker
     * (devtools:<page>:<block>) for a block id the page no longer has. An
     * element without such a marker (added by an editor) is never returned,
     * whatever its position or title.
     *
     * @param list<array<string, mixed>> $rows default-language elements of the page (uid, rowDescription)
     * @return list<int> uids to delete
     */
    public function staleElements(string $pageKey, array $rows): array
    {
        $wanted = array_flip($this->contentOrder()[$pageKey] ?? []);
        $prefix = self::MARKER_PREFIX . $pageKey . ':';
        $stale = [];
        foreach ($rows as $row) {
            $marker = is_scalar($row['rowDescription'] ?? null) ? (string)$row['rowDescription'] : '';
            if (str_starts_with($marker, $prefix) && strlen($marker) > strlen($prefix) && !isset($wanted[$marker])) {
                $stale[] = is_numeric($row['uid'] ?? null) ? (int)$row['uid'] : 0;
            }
        }

        return $stale;
    }

    /**
     * The child pages of each page, in file order.
     *
     * @return array<string, list<string>> parent key => child keys
     */
    public function pageOrder(): array
    {
        $order = [];
        foreach ($this->pages as $page) {
            $order[(string)$page['parent']][] = (string)$page['key'];
        }

        return $order;
    }

    /**
     * English source => translation for one language, as the translator looks
     * the stored texts up. Language-neutral texts (numbers, versions) need no
     * entry. A text that reads the same in every language becomes an identity
     * entry, unless $existing already translates it (then that translation is
     * used and nothing is written). $conflicts receives the texts $existing
     * translates differently than the YAML does.
     *
     * @param list<string> $conflicts
     * @return array<string, string>
     */
    public function memory(string $language, ?TranslationMemory $existing = null, array &$conflicts = []): array
    {
        $strings = [];
        foreach ($this->pages as $page) {
            foreach ($this->translatable($page) as $value) {
                $source = self::text($value);
                if (trim($source) === '' || TranslationMemory::isLanguageNeutral(TranslationMemory::key($source))) {
                    continue;
                }
                $translation = is_array($value) ? self::text($value, $language) : $source;
                $known = $existing?->translate($source);
                if ($known !== null) {
                    if ($known !== $translation && is_array($value)) {
                        $conflicts[] = sprintf('%s: "%s" is "%s" in the memory, "%s" in the YAML.', $language, mb_strimwidth($source, 0, 60, '…'), mb_strimwidth($known, 0, 60, '…'), mb_strimwidth($translation, 0, 60, '…'));
                    }
                    continue;
                }
                if (isset($strings[$source]) && $strings[$source] !== $translation) {
                    $conflicts[] = sprintf('%s: "%s" has two translations in the YAML.', $language, mb_strimwidth($source, 0, 60, '…'));
                }
                $strings[$source] = $translation;
            }
        }

        return $strings;
    }

    /**
     * Every text of a page the translator reads, as its YAML value
     * (string or language map). Sources lists are composed per language.
     *
     * @param array<string, mixed> $page
     * @return list<mixed>
     */
    private function translatable(array $page): array
    {
        $values = [$page['title'], $page['nav_title'] ?? $page['title'], $page['description'] ?? '', $page['abstract'] ?? ''];
        if (isset($page['example']['label'])) {
            $values[] = $page['example']['label'];
        }
        foreach ($page['blocks'] ?? [] as $block) {
            foreach (['eyebrow', 'header', 'text', 'html', 'link_text', 'link2_text', 'privacy'] as $field) {
                if (isset($block[$field])) {
                    $values[] = $block[$field];
                }
            }
            if (isset($block['image'])) {
                $values[] = $block['image']['alt'] ?? '';
                $values[] = $block['image']['caption'] ?? '';
            }
            foreach ($block['items'] ?? [] as $item) {
                if (($block['type'] ?? '') === 'sources') {
                    if (isset($item['group'])) {
                        $values[] = $item['group'];
                    }
                    continue;
                }
                $values[] = $item['title'] ?? '';
                $values[] = $item['text'] ?? '';
                if (($block['type'] ?? '') === 'gallery') {
                    $values[] = $item['alt'] ?? '';
                }
                if (($block['type'] ?? '') === 'stats') {
                    $values[] = $item['value'] ?? '';
                }
            }
            if (($block['type'] ?? '') === 'sources') {
                $values[] = self::SOURCES_HEADER;
                if (self::isCollapsedSources($block)) {
                    foreach (self::collapsedItems($block) as $item) {
                        $values[] = $item['text'];
                    }
                } else {
                    $values[] = $this->sourcesHtmlByLanguage($block);
                }
            }
            if (($block['type'] ?? '') === 'table') {
                foreach ($block['columns'] as $column) {
                    $values[] = $column;
                }
                foreach ($block['rows'] as $row) {
                    foreach ($row as $cell) {
                        $values[] = $cell;
                    }
                }
            }
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $block
     * @return list<string>
     */
    private function links(array $block): array
    {
        $links = [];
        if (is_string($block['link'] ?? null)) {
            $links[] = $block['link'];
        }
        foreach ($block['items'] ?? [] as $item) {
            if (is_string($item['link'] ?? null) && ($block['type'] ?? '') !== 'sources') {
                $links[] = $item['link'];
            }
        }

        return $links;
    }

    private static function link(string $link): string
    {
        return str_starts_with($link, '@page:') ? '@' . self::pageKey(substr($link, 6)) : $link;
    }

    /**
     * @param array<string, mixed> $block
     * @return array<string, string>
     */
    private function sourcesHtmlByLanguage(array $block): array
    {
        $html = [];
        foreach (['en', ...self::LANGUAGES] as $language) {
            $html[$language] = self::sourcesList(array_values($block['items']), $language);
        }

        return $html;
    }

    /**
     * @param array<string, mixed> $block
     * @return list<array<string, mixed>>
     */
    private function blockRecords(string $pageKey, array $block): array
    {
        $type = (string)$block['type'];
        $id = (string)$block['id'];
        $key = self::elementKey($pageKey, $id);
        $pid = '@' . self::pageKey($pageKey);
        $marker = self::marker($pageKey, $id);
        $set = ['colPos' => 0, 'hidden' => 0, 'sys_language_uid' => 0, 'rowDescription' => $marker, 'space_before_class' => self::spaceBefore($block)];
        if (isset($block['anchor']) && $type !== 'section') {
            $set['tx_desiderio_anchor'] = (string)$block['anchor'];
        }
        $text = static fn (string $field): string => self::text($block[$field] ?? '');
        $files = null;
        $children = [];

        switch ($type) {
            case 'hero':
                $layout = $block['layout'] ?? '';
                $dashboard = $layout === 'dashboard';
                if (!$dashboard && $layout !== 'centered' && !isset($block['image'])) {
                    $set += ['CType' => 'desiderio_headerpage', 'eyebrow' => $text('eyebrow'), 'header' => $text('header'), 'subheadline' => $text('text'), 'variant' => 'left'];
                    break;
                }
                $set += ['header' => $text('header'), 'subheadline' => $text('text')];
                $hero = in_array($layout, ['split', 'centered'], true);
                $set += match (true) {
                    $hero => ['CType' => 'desiderio_hero', 'variant' => $layout, 'image_position' => 'right', 'badge_text' => $text('eyebrow')],
                    $dashboard => ['CType' => 'desiderio_herosaas'],
                    default => ['CType' => 'desiderio_heroillustration', 'image_position' => 'right'],
                };
                if (isset($block['link'])) {
                    $set += ['primary_button_link' => self::link((string)$block['link']), 'primary_button_text' => $text('link_text')];
                }
                if (isset($block['link2'])) {
                    $set += ['secondary_button_link' => self::link((string)$block['link2']), 'secondary_button_text' => $text('link2_text')];
                }
                if (!isset($block['image'])) {
                    // The linked model guides present their diagram in the hardware section.
                    $files = $hero ? ['hero_image' => []] : ['illustration' => [], 'dashboard_image' => []];
                    break;
                }
                $library = $block['image']['library'] ?? null;
                $field = $hero ? 'hero_image' : ($dashboard ? 'dashboard_image' : 'illustration');
                $files = [$field => [[
                    'source' => ($library ? 'EXT:desiderio/Resources/Public/Styleguide/' . $library . '/' : self::IMAGE_DIRECTORY) . $block['image']['file'],
                    'folder' => $library ? '1:/desiderio-styleguide/' : self::IMAGE_FOLDER,
                    'alternative' => self::text($block['image']['alt'] ?? ''),
                    'title' => '',
                    'description' => self::text($block['image']['caption'] ?? ''),
                ]]];
                break;
            case 'section':
                $set += ['CType' => 'desiderio_headersection', 'header' => $text('header'), 'subheadline' => $text('text'), 'tx_desiderio_anchor' => (string)($block['anchor'] ?? ''), 'variant' => 'left'];
                break;
            case 'video':
                $set += ['CType' => 'desiderio_featurevideo', 'header' => $text('header'), 'video_url' => $block['url']];
                break;
            case 'directory':
                $set += ['CType' => 'sitepackage_publicsites', 'header' => $text('header')];
                break;
            case 'workflow':
                $set += ['CType' => 'sitepackage_upgradeworkflow', 'variant' => $block['variant'] ?? 'upgrade', 'header' => $text('header'), 'subheader' => $text('link_text'), 'bodytext' => $text('text')];
                break;
            case 'benchmarks':
                $set += ['CType' => 'sitepackage_modelbenchmarks', 'header' => $text('header')];
                break;
            case 'xpost':
                $set += [
                    'CType' => 'sitepackage_xpost',
                    'tx_sitepackage_x_url' => $block['url'],
                    'tx_sitepackage_xthread' => (int)($block['thread'] ?? false),
                ];
                break;
            case 'comparison':
                $set += ['CType' => 'sitepackage_comparison', 'header' => $text('header')];
                $files = ['media' => []];
                foreach ($block['items'] as $image) {
                    $files['media'][] = [
                        'source' => self::IMAGE_DIRECTORY . $image['file'],
                        'folder' => self::IMAGE_FOLDER,
                        'alternative' => self::text($image['title']),
                        'description' => self::text($image['text']),
                    ];
                }
                break;
            case 'text':
                $set += ['CType' => 'desiderio_textmedia', 'header' => $text('header'), 'content' => $text('html'), 'shadcn_layout' => (string)($block['layout'] ?? 'media-right'), 'media_rounded' => 1];
                if (isset($block['link'])) {
                    $set += ['button_link' => self::link((string)$block['link']), 'button_text' => $text('link_text')];
                }
                $files = ['media' => []];
                if (isset($block['image'])) {
                    $files['media'][] = [
                        'source' => self::IMAGE_DIRECTORY . $block['image']['file'],
                        'folder' => self::IMAGE_FOLDER,
                        'alternative' => self::text($block['image']['alt'] ?? ''),
                        'title' => '',
                        'description' => self::text($block['image']['caption'] ?? ''),
                    ];
                }
                break;
            case 'code':
                $set += ['CType' => 'desiderio_codeblock', 'header' => $text('header'), 'language' => (string)($block['language'] ?? ''), 'code' => (string)$block['code'], 'filename' => (string)($block['filename'] ?? '')];
                if (isset($block['frame'])) {
                    // A muted band: no section seam between a step's text and its commands.
                    $set['frame_class'] = (string)$block['frame'];
                }
                break;
            case 'plugin':
                if (isset($block['scorm'])) {
                    $package = $block['scorm'];
                    $children[] = [
                        'table' => 'tx_lms3scormplayer_domain_model_scormpackage',
                        'action' => 'create',
                        'key' => $key . '_package',
                        'pid' => $pid,
                        'match' => ['pid' => $pid, 'name' => $package['name'], 'sys_language_uid' => 0],
                        'set' => ['name' => $package['name'], 'sys_language_uid' => 0],
                        'files' => ['zip_file' => [[
                            'source' => 'EXT:site_package/Resources/Private/Fixtures/Scorm/' . basename($package['file']),
                            'folder' => '1:/lab-scorm/',
                        ]]],
                    ];
                }
                $set += ['CType' => (string)$block['ctype'], 'header' => $text('header')]
                    + (isset($block['pages']) ? ['pages' => '@' . self::pageKey((string)$block['pages'])] : [])
                    + (array)($block['set'] ?? []);
                break;
            case 'gallery':
                $set += ['CType' => 'desiderio_gallery', 'header' => $text('header'), 'subheadline' => $text('text'), 'columns' => (string)($block['columns'] ?? '3')];
                foreach (array_values($block['items']) as $index => $item) {
                    $children[] = $this->child('gallery_items', $key . '_' . ($index + 1), $pid, $key, $index + 1, ['title' => self::text($item['title']), 'description' => self::text($item['text'] ?? '')])
                        + ['files' => ['image' => [[
                            'source' => self::IMAGE_DIRECTORY . $item['file'],
                            'folder' => self::IMAGE_FOLDER . (str_contains((string)$item['file'], '/') ? dirname((string)$item['file']) . '/' : ''),
                            'alternative' => self::text($item['alt']),
                            'title' => '',
                            'description' => '',
                        ]]]];
                }
                break;
            case 'signup':
                // Desiderio's sign-up form (Form Framework), with the form that the extension ships.
                $set += ['CType' => 'desiderio_newslettersignup', 'eyebrow' => $text('eyebrow'), 'header' => $text('header'), 'subheadline' => $text('text'), 'privacy_text' => $text('privacy')];
                foreach (array_values($block['items'] ?? []) as $index => $item) {
                    $children[] = $this->child('newsletter_signup_points', $key . '_' . ($index + 1), $pid, $key, $index + 1, ['text' => self::text($item['title'])]);
                }
                break;
            case 'callout':
                $set += ['CType' => 'desiderio_callout', 'header' => $text('header'), 'content' => $text('html'), 'variant' => (string)($block['variant'] ?? 'info')];
                break;
            case 'highlight':
                $set += ['CType' => 'desiderio_contenthighlight', 'header' => $text('header'), 'content' => $text('html'), 'variant' => 'bordered', 'alignment' => (string)($block['alignment'] ?? 'left')];
                if (isset($block['link'])) {
                    $set += ['link' => self::link((string)$block['link']), 'link_text' => $text('link_text')];
                }
                break;
            case 'sources':
                if (self::isCollapsedSources($block)) {
                    $set += ['CType' => 'desiderio_accordion', 'header' => self::SOURCES_HEADER['en'], 'allow_multiple' => 1];
                    foreach (array_values(self::collapsedItems($block)) as $index => $item) {
                        $children[] = $this->child('accordion_items', $key . '_' . ($index + 1), $pid, $key, $index + 1, ['title' => self::text($item['title']), 'content' => self::text($item['text']), 'open_by_default' => 0]);
                    }
                    break;
                }
                $set += ['CType' => 'desiderio_textmedia', 'header' => self::SOURCES_HEADER['en'], 'content' => $this->sourcesHtmlByLanguage($block)['en'], 'shadcn_layout' => 'media-right', 'media_rounded' => 1];
                $files = ['media' => []];
                break;
            case 'accordion':
                $set += ['CType' => 'desiderio_accordion', 'header' => $text('header'), 'allow_multiple' => 1];
                foreach (array_values($block['items']) as $index => $item) {
                    $children[] = $this->child('accordion_items', $key . '_' . ($index + 1), $pid, $key, $index + 1, ['title' => self::text($item['title']), 'content' => self::text($item['text'] ?? ''), 'open_by_default' => !empty($item['open']) ? 1 : 0]);
                }
                break;
            case 'cards':
                $set += ['CType' => 'desiderio_benefitcards', 'eyebrow' => $text('eyebrow'), 'header' => $text('header'), 'subheadline' => $text('text'), 'columns' => (string)($block['columns'] ?? '3')];
                foreach (array_values($block['items']) as $index => $item) {
                    $item += ['icon' => 'sparkles'];
                    $childSet = [
                        'icon' => (string)$item['icon'],
                        'title' => self::text($item['title']),
                        'description' => self::text($item['text'] ?? ''),
                        'link' => isset($item['link']) ? self::link((string)$item['link']) : '',
                        'tablenames' => 'tt_content',
                        'fieldname' => 'desiderio_benefitcards_items',
                    ];
                    if (isset($item['hidden'])) {
                        $childSet['hidden'] = (int)$item['hidden'];
                    }
                    $children[] = $this->child('desiderio_icon_card_link', $key . '_' . ($index + 1), $pid, $key, $index + 1, $childSet, ['tablenames' => 'tt_content', 'fieldname' => 'desiderio_benefitcards_items']);
                }
                break;
            case 'steps':
                $set += ['CType' => 'desiderio_howtosteps', 'header' => $text('header'), 'description' => $text('text')];
                foreach (array_values($block['items']) as $index => $item) {
                    $children[] = $this->child('how_to_steps_items', $key . '_' . ($index + 1), $pid, $key, $index + 1, ['title' => self::text($item['title']), 'content' => self::text($item['text'] ?? '')]);
                }
                break;
            case 'stats':
                $set += ['CType' => 'desiderio_stats', 'eyebrow' => $text('eyebrow'), 'header' => $text('header'), 'subheadline' => $text('text'), 'columns' => (string)($block['columns'] ?? '3')];
                foreach (array_values($block['items']) as $index => $item) {
                    $children[] = $this->child('stats_stats', $key . '_' . ($index + 1), $pid, $key, $index + 1, ['value' => self::text($item['value']), 'label' => self::text($item['title']), 'description' => self::text($item['text'] ?? '')]);
                }
                break;
            case 'table':
                $set += ['CType' => 'desiderio_datatable', 'header' => $text('header'), 'show_header_row' => 1, 'show_caption' => 0];
                foreach (array_values($block['columns']) as $index => $column) {
                    $children[] = $this->child('data_table_columns', $key . '_col' . ($index + 1), $pid, $key, $index + 1, ['column_label' => self::text($column), 'column_align' => 'left']);
                }
                foreach (array_values($block['rows']) as $rowIndex => $row) {
                    $row = array_values($row);
                    $rowKey = $key . '_row' . ($rowIndex + 1);
                    $children[] = $this->child('data_table_rows', $rowKey, $pid, $key, $rowIndex + 1, ['row_label' => self::text($row[0])]);
                    foreach (array_slice($row, 1) as $cellIndex => $cell) {
                        $children[] = $this->child('data_table_cells', $rowKey . '_cell' . ($cellIndex + 1), $pid, $rowKey, $cellIndex + 1, ['value' => self::text($cell)]);
                    }
                }
                break;
        }

        $record = [
            'table' => 'tt_content',
            'action' => 'create',
            'key' => $key,
            'pid' => $pid,
            'match' => ['pid' => $pid, 'rowDescription' => $marker, 'sys_language_uid' => 0],
            'set' => $set,
        ];
        if ($files !== null) {
            $record['files'] = $files;
        }

        return [$record, ...$children];
    }

    /**
     * How a block sits under the one above: joined directly after a section
     * heading or when it says `space: joined`, otherwise the section rhythm.
     *
     * @param array<string, mixed> $block
     */
    private static function spaceBefore(array $block): string
    {
        $space = (string)($block['space'] ?? '');
        $type = (string)($block['type'] ?? '');
        if ($space === 'joined') {
            return 'joined';
        }
        if ($space === '' && ($block['_after'] ?? null) === 'section' && !in_array($type, ['hero', 'section'], true)) {
            return 'joined';
        }

        return '';
    }

    /** @param array<string, mixed> $block */
    private static function isCollapsedSources(array $block): bool
    {
        return ($block['type'] ?? '') === 'sources' && !empty($block['collapsed']);
    }

    /**
     * The items of a collection block. Collapsed sources become one accordion
     * item per group: the group's title, and its sources as a dated list in
     * every language.
     *
     * @param array<string, mixed> $block
     * @return list<array<string, mixed>>
     */
    private static function collapsedItems(array $block): array
    {
        if (!self::isCollapsedSources($block)) {
            return array_values($block['items'] ?? []);
        }
        $groups = [];
        foreach ($block['items'] as $item) {
            $group = $item['group'] ?? self::SOURCES_HEADER;
            $name = self::text($group);
            $groups[$name] ??= ['title' => $group, 'sources' => []];
            $groups[$name]['sources'][] = $item;
        }
        $items = [];
        foreach ($groups as $group) {
            $html = [];
            foreach (['en', ...self::LANGUAGES] as $language) {
                $html[$language] = self::sourcesList($group['sources'], $language);
            }
            $items[] = ['title' => $group['title'], 'text' => $html];
        }

        return $items;
    }

    /** @param list<array<string, mixed>> $items */
    private static function sourcesList(array $items, string $language): string
    {
        $list = '';
        foreach ($items as $item) {
            $title = htmlspecialchars(self::text($item['title'], $language), ENT_QUOTES | ENT_HTML5);
            $url = (string)($item['url'] ?? '');
            $label = $url === '' ? $title : sprintf('<a href="%s">%s</a>', htmlspecialchars($url, ENT_QUOTES | ENT_HTML5), $title);
            $read = (string)($item['read'] ?? '');
            if ($read === 'none') {
                $list .= sprintf('<li>%s</li>', $label);
                continue;
            }
            $list .= sprintf('<li>%s, %s</li>', $label, self::SOURCES_DATES[$read][$language] ?? self::SOURCES_DATE[$language]);
        }

        return '<ul>' . $list . '</ul>';
    }

    /**
     * @param array<string, mixed> $set
     * @param array<string, string> $extraMatch
     * @return array<string, mixed>
     */
    private function child(string $table, string $key, string $pid, string $parent, int $position, array $set, array $extraMatch = []): array
    {
        return [
            'table' => $table,
            'action' => 'create',
            'key' => $key,
            'pid' => $pid,
            'match' => ['pid' => $pid, 'foreign_table_parent_uid' => '@' . $parent] + $extraMatch + ['_position' => $position, 'sys_language_uid' => 0],
            'set' => $set + ['foreign_table_parent_uid' => '@' . $parent, 'sys_language_uid' => 0, 'hidden' => 0],
        ];
    }
}
