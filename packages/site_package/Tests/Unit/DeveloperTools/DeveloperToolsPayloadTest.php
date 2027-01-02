<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DeveloperTools;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Translation\TranslationMemory;

final class DeveloperToolsPayloadTest extends TestCase
{
    private const ROOT = 505;

    /** Fields each element type may set, besides the ones every element has. */
    private const FIELDS = [
        'sitepackage_modelbenchmarks' => ['header'],
        'desiderio_hero' => ['header', 'subheadline', 'variant', 'image_position', 'badge_text', 'primary_button_link', 'primary_button_text'],
        'desiderio_featurevideo' => ['header', 'video_url'],
        'desiderio_headerpage' => ['eyebrow', 'header', 'subheadline', 'variant'],
        'desiderio_headersection' => ['header', 'subheadline', 'tx_desiderio_anchor', 'variant'],
        'desiderio_textmedia' => ['header', 'content', 'shadcn_layout', 'media_rounded', 'button_link', 'button_text'],
        'desiderio_codeblock' => ['header', 'language', 'code', 'filename', 'frame_class'],
        'desiderio_callout' => ['header', 'content', 'variant'],
        'desiderio_contenthighlight' => ['header', 'content', 'variant', 'alignment', 'link', 'link_text'],
        'desiderio_benefitcards' => ['eyebrow', 'header', 'subheadline', 'columns'],
        'desiderio_howtosteps' => ['header', 'description'],
        'desiderio_stats' => ['eyebrow', 'header', 'subheadline', 'columns'],
        'desiderio_herosaas' => ['header', 'subheadline', 'primary_button_link', 'primary_button_text', 'secondary_button_link', 'secondary_button_text'],
        'desiderio_heroillustration' => ['header', 'subheadline', 'image_position', 'primary_button_link', 'primary_button_text', 'secondary_button_link', 'secondary_button_text'],
        'desiderio_accordion' => ['header', 'allow_multiple'],
        'desiderio_datatable' => ['header', 'show_header_row', 'show_caption'],
    ];
    private const COMMON = ['CType', 'colPos', 'hidden', 'sys_language_uid', 'rowDescription', 'space_before_class', 'tx_desiderio_anchor'];

    private static function section(): DeveloperToolsPayload
    {
        return DeveloperToolsPayload::fromDirectory();
    }

    /** @return list<array<string, mixed>> */
    private static function records(): array
    {
        return self::section()->payload(self::ROOT)['records'];
    }

    public function testTheSourceIsConsistent(): void
    {
        self::assertSame([], self::section()->problems(dirname(__DIR__, 3) . '/Resources/Public/Images/DeveloperTools'));
    }

    public function testPracticeOverviewUsesTheHomeStageWithVisibleProjectLogos(): void
    {
        $records = array_column(DeveloperToolsPayload::practice()->payload(self::ROOT)['records'], null, 'key');
        $page = $records[DeveloperToolsPayload::pageKey('updates')]['set'];
        $hero = $records[DeveloperToolsPayload::elementKey('updates', 'hero')];
        self::assertSame('pagets__StageWall', $page['backend_layout']);
        self::assertArrayNotHasKey('backend_layout_next_level', $page);
        self::assertSame('desiderio_hero', $hero['set']['CType']);
        self::assertSame('split', $hero['set']['variant']);
        self::assertStringEndsWith('/updates.webp', $hero['files']['hero_image'][0]['source']);
    }

    public function testPracticeSeedsPairedScreenshots(): void
    {
        $section = DeveloperToolsPayload::practice();
        self::assertSame([], $section->problems(dirname(__DIR__, 3) . '/Resources/Public/Images/DeveloperTools', '/resources'));
        $pairs = [
            '@NEW_devtools_page_saferinternet' => 0,
            '@NEW_devtools_page_guetezeichen' => 0,
            '@NEW_devtools_page_combsol' => 0,
        ];
        $screenshots = [];
        foreach ($section->payload(self::ROOT)['records'] as $record) {
            $fields = $record['set'];
            if (($fields['CType'] ?? '') === 'sitepackage_comparison') {
                self::assertArrayHasKey($record['pid'], $pairs);
                $number = ++$pairs[$record['pid']];
                self::assertStringStartsWith($number . '. ', $fields['header']);
                self::assertCount(2, $record['files']['media']);
                foreach ($record['files']['media'] as $index => $image) {
                    self::assertStringEndsWith($index === 0 ? '-before.webp' : '-after.webp', $image['source']);
                    self::assertNotEmpty($image['alternative']);
                    self::assertNotEmpty($image['description']);
                    $screenshots[] = $image['source'];
                }
            }
        }
        foreach ($pairs as $page => $count) {
            self::assertSame(10, $count, $page);
        }
        self::assertCount(60, array_unique($screenshots));
    }

    public function testEveryModelHasTheSameCoreAndACaptionedFilmAfterTheHero(): void
    {
        $core = ['hero', 'stats', 'benchmarks', 'section', 'code', 'text', 'text', 'text', 'callout'];
        $count = 0;
        foreach (self::section()->pages() as $page) {
            if (($page['parent'] ?? '') !== 'localmodels' || in_array($page['key'], ['hardware', 'germanproviders'], true)) {
                continue;
            }
            ++$count;
            $blocks = $page['blocks'];
            self::assertSame($core, array_column(array_slice($blocks, 0, count($core)), 'type'), $page['key']);
            self::assertSame(['check', 'cost', 'local', 'licence'], array_column(array_slice($blocks, 5, 4), 'id'));
            self::assertCount(3, $blocks[1]['items']);
            self::assertSame('sources', end($blocks)['type']);
            $manifest = dirname(__DIR__, 3) . '/Resources/Private/Fixtures/Films/' . basename($page['slug']) . '/film.json';
            $film = json_decode((string)file_get_contents($manifest), true, 16, JSON_THROW_ON_ERROR);
            self::assertSame($page['slug'], $film['placements'][0]['slug']);
            self::assertSame($blocks[0]['header'], $film['placements'][0]['after']['header']);
            self::assertSame(['en', 'de', 'zh', 'hu'], array_keys($film['captionTracks']));
            self::assertStringContainsString('Artificial Analysis', $film['transcript'][1]['text']);
        }
        self::assertGreaterThanOrEqual(5, $count);
    }

    public function testASingleStepCannotBePublishedAsAHowToSection(): void
    {
        $pages = self::section()->pages();
        $pages[0]['blocks'][] = ['type' => 'steps', 'id' => 'one-step', 'items' => [['title' => 'Only item']]];
        self::assertContains(
            'overview:one-step: How-to Steps needs at least two items.',
            (new DeveloperToolsPayload($pages))->problems(),
        );
    }

    public function testLocalModelsCanBeSeededUnderDevelopersIndependently(): void
    {
        $section = DeveloperToolsPayload::localModels();
        self::assertSame([], $section->problems(null, DeveloperToolsPayload::LOCAL_MODELS_SLUG));
        self::assertSame([
            'root' => ['localmodels'],
            'localmodels' => self::section()->pageOrder()['localmodels'],
        ], $section->pageOrder());
        self::assertContains('germanproviders', $section->pageOrder()['localmodels']);
        self::assertSame(self::ROOT, $section->payload(self::ROOT)['records'][0]['pid']);
    }

    public function testTheSectionHasItsPagesBelowOneOverview(): void
    {
        $pages = array_values(array_filter(self::records(), static fn (array $record): bool => $record['table'] === 'pages'));
        self::assertSame([
            '/developers',
            '/developers/scheduler-and-settings',
            '/developers/scheduler-advisor',
            '/developers/openidea-t3-idea',
            '/developers/t3-code',
            '/developers/claude-workflows',
            '/developers/software-factories',
            '/developers/software-factories/devin',
            '/developers/local-models',
            '/developers/local-models/inkling-small',
            '/developers/local-models/qwen-4-35b',
            '/developers/local-models/deepseek-v4-1-flash-1214',
            '/developers/local-models/mistral-5-flash',
            '/developers/local-models/mistral-5-nano',
            '/developers/local-models/hardware',
            '/developers/local-models/german-providers',
        ], array_map(static fn (array $page): string => $page['set']['slug'], $pages));
        self::assertSame(self::ROOT, $pages[0]['pid'], 'the overview sits below the site root');
        foreach (array_slice($pages, 1) as $page) {
            self::assertStringStartsWith('@NEW_devtools_page_', (string)$page['pid']);
            self::assertSame(0, $page['set']['nav_hide'], 'every page is in the menu');
        }
        self::assertSame(['root' => ['overview'], 'overview' => ['scheduler', 'scheduleradvisor', 'openidea', 't3code', 'claudeworkflows', 'factories', 'localmodels'], 'factories' => ['devin'], 'localmodels' => ['inkling', 'qwen', 'deepseek', 'mistralflash', 'mistralnano', 'hardware', 'germanproviders']], self::section()->pageOrder());
    }

    public function testPagesComeFirstAndEveryReferenceNamesAnEarlierRecord(): void
    {
        $seen = [];
        $contentStarted = false;
        foreach (self::records() as $record) {
            if ($record['table'] === 'pages') {
                self::assertFalse($contentStarted, sprintf('%s comes after content', $record['key']));
            } else {
                $contentStarted = true;
            }
            $values = [$record['pid'], ...array_values($record['match']), ...array_values($record['set'])];
            foreach ($values as $value) {
                if (is_string($value) && str_starts_with($value, '@')) {
                    self::assertArrayHasKey(substr($value, 1), $seen, sprintf('%s refers to %s before it exists', $record['key'], $value));
                }
            }
            self::assertArrayNotHasKey($record['key'], $seen, 'keys are unique');
            $seen[$record['key']] = true;
        }
    }

    public function testElementsUseOnlyFieldsTheirTypeHas(): void
    {
        foreach (self::records() as $record) {
            if ($record['table'] !== 'tt_content') {
                continue;
            }
            $type = (string)$record['set']['CType'];
            self::assertArrayHasKey($type, self::FIELDS, $record['key']);
            self::assertSame([], array_diff(array_keys($record['set']), [...self::COMMON, ...self::FIELDS[$type]]), $record['key']);
            self::assertStringStartsWith(DeveloperToolsPayload::MARKER_PREFIX, (string)$record['set']['rowDescription']);
            if ($type === 'desiderio_codeblock') {
                self::assertNotSame('', trim((string)$record['set']['code']), $record['key'] . ' has code');
            }
        }
    }

    public function testEveryPageStartsWithItsHeroAndEndsWithItsSources(): void
    {
        foreach (self::section()->contentOrder() as $page => $markers) {
            self::assertSame(DeveloperToolsPayload::marker($page, 'hero'), $markers[0]);
            self::assertSame(DeveloperToolsPayload::marker($page, 'sources'), $markers[array_key_last($markers)]);
            self::assertSame($markers, array_values(array_unique($markers)));
        }
    }

    public function testDeveloperToolScreenshotsAndModelDiagramUseFullWidthLayouts(): void
    {
        $blocks = [];
        foreach (self::records() as $record) {
            if ($record['table'] === 'tt_content') {
                $blocks[$record['set']['rowDescription']] = $record;
            }
        }
        foreach (['openidea', 't3code'] as $tool) {
            $hero = $blocks[DeveloperToolsPayload::marker($tool, 'hero')];
            self::assertSame('desiderio_herosaas', $hero['set']['CType']);
            self::assertNotEmpty($hero['files']['dashboard_image'][0]['alternative']);
            self::assertSame('t3://page?uid=current#install', $hero['set']['primary_button_link']);
        }
        $diagram = $blocks[DeveloperToolsPayload::marker('localmodels', 'needs')];
        self::assertSame('media-above', $diagram['set']['shadcn_layout']);
        self::assertStringEndsWith('local-model-stack.svg', $diagram['files']['media'][0]['source']);
        self::assertSame('desiderio_benefitcards', $blocks[DeveloperToolsPayload::marker('localmodels', 'needs-cards')]['set']['CType']);
    }

    public function testEveryGuideDiagramHasItsOwnRowAndThreeExplanationCards(): void
    {
        $count = 0;
        foreach ([self::section(), DeveloperToolsPayload::hosting()] as $section) {
            foreach ($section->pages() as $page) {
                foreach ($page['blocks'] as $index => $block) {
                    if (!str_ends_with($block['image']['file'] ?? '', '.svg')) {
                        continue;
                    }
                    ++$count;
                    self::assertSame('text', $block['type']);
                    self::assertSame('media-above', $block['layout']);
                    $cards = $page['blocks'][$index + 1];
                    self::assertSame('cards', $cards['type']);
                    self::assertCount(3, $cards['items']);
                }
            }
        }
        self::assertGreaterThanOrEqual(9, $count);
    }

    public function testDiagramCardsLeaveExistingAiPagesAlone(): void
    {
        $source = dirname(__DIR__, 3) . '/Resources/Private/Data/Content/diagram-cards.json';
        $section = new DeveloperToolsPayload(json_decode((string)file_get_contents($source), true, 32, JSON_THROW_ON_ERROR));
        $records = $section->additionalContent(['skills' => 101, 'connector' => 102])['records'];
        self::assertSame([101, 101, 101, 101, 102, 102, 102, 102], array_column($records, 'pid'));
        foreach ($records as $record) {
            self::assertContains($record['table'], ['tt_content', 'desiderio_icon_card_link']);
            self::assertSame($record['pid'], $record['match']['pid']);
        }
    }

    public function testTheSourcesListLinksAndDatesEveryEntry(): void
    {
        $records = self::records();
        foreach ($records as $record) {
            if (!str_ends_with((string)($record['set']['rowDescription'] ?? ''), ':sources')) {
                continue;
            }
            $html = (string)($record['set']['content'] ?? '');
            if (($record['set']['CType'] ?? '') === 'desiderio_accordion') {
                // Collapsed sources: one accordion item per group holds the list.
                $items = array_filter($records, static fn (array $item): bool => $item['table'] === 'accordion_items'
                    && ($item['set']['foreign_table_parent_uid'] ?? '') === '@' . $record['key']);
                self::assertNotEmpty($items, $record['key']);
                $html = implode('', array_map(static fn (array $item): string => (string)$item['set']['content'], $items));
            }
            self::assertSame('Sources', $record['set']['header']);
            // Every linked source names the day it was read, once, at its end. A record of our own
            // (no link) may go without a date (`read: none`), and never names two.
            preg_match_all('#<li>(.*?)</li>#s', $html, $entries);
            self::assertNotEmpty($entries[1], $record['key']);
            foreach ($entries[1] as $entry) {
                self::assertLessThanOrEqual(1, substr_count($entry, 'read on'), $record['key'] . ': ' . $entry);
                if (str_contains($entry, 'href=') || str_contains($entry, 'read on')) {
                    self::assertMatchesRegularExpression('#, read on (?:(?:[56]|15|18|25|30) December 2026|2 January 2027)$#', $entry, $record['key']);
                }
            }
            preg_match_all('/href="([^"]+)"/', $html, $links);
            foreach ($links[1] as $url) {
                self::assertMatchesRegularExpression('#^https://[a-z0-9.-]+\.[a-z]{2,}(/|$)#', html_entity_decode($url), $record['key']);
            }
        }
    }

    public function testTheThankYousNameWhatEachPersonPublished(): void
    {
        $byMarker = [];
        foreach (self::records() as $record) {
            $byMarker[(string)($record['set']['rowDescription'] ?? '')] = $record['set'];
        }
        self::assertSame('Thank you, Patrick Gaumond', $byMarker['devtools:openidea:thanks']['header']);
        self::assertSame('https://github.com/gaumondp/t3-idea', $byMarker['devtools:openidea:thanks']['link']);
        self::assertSame('Thank you, Theo', $byMarker['devtools:t3code:thanks']['header']);
        self::assertSame('https://github.com/pingdotgg/t3code', $byMarker['devtools:t3code:thanks']['link']);
        self::assertSame('Thank you, Mia', $byMarker['devtools:localmodels:thanks-mia']['header']);
        self::assertSame('https://mia-ai.net/', $byMarker['devtools:localmodels:thanks-mia']['link']);
    }

    public function testABlockAfterASectionHeadingIsJoinedToIt(): void
    {
        $section = self::section();
        foreach ($section->pages() as $page) {
            $previous = null;
            $byMarker = [];
            foreach (self::records() as $record) {
                $byMarker[(string)($record['set']['rowDescription'] ?? '')] = $record['set'];
            }
            foreach ($page['blocks'] as $block) {
                $set = $byMarker[DeveloperToolsPayload::marker((string)$page['key'], (string)$block['id'])];
                $expected = ($block['space'] ?? '') === 'joined'
                    || (!isset($block['space']) && $previous === 'section' && !in_array($block['type'], ['hero', 'section'], true));
                self::assertSame($expected ? 'joined' : '', $set['space_before_class'], $page['key'] . ':' . $block['id']);
                $previous = $block['type'];
            }
        }
    }

    public function testAReadingPageIsDesideriosFrontendLayoutOne(): void
    {
        foreach (self::records() as $record) {
            if ($record['table'] !== 'pages') {
                continue;
            }
            self::assertContains($record['set']['layout'], [0, 1], (string)$record['key']);
        }
        $layouts = array_column(array_column(array_filter(self::records(), static fn (array $r): bool => $r['table'] === 'pages'), 'set'), 'layout', 'slug');
        self::assertSame(1, $layouts['/developers/local-models/inkling-small']);
        self::assertSame(1, $layouts['/developers/local-models/qwen-4-35b']);
    }

    public function testOnlyElementsOfTheSeederWhoseBlockLeftTheYamlAreStale(): void
    {
        $section = self::section();
        $rows = [
            ['uid' => 1, 'rowDescription' => 'devtools:inkling:hero'],
            ['uid' => 2, 'rowDescription' => 'devtools:inkling:a-block-that-left'],
            ['uid' => 3, 'rowDescription' => null],
            ['uid' => 4, 'rowDescription' => 'An editor’s note'],
            ['uid' => 5, 'rowDescription' => 'devtools:qwen:hero'],
            ['uid' => 6, 'rowDescription' => 'devtools:inkling:'],
            ['uid' => 7, 'rowDescription' => 'devtools:inklingx:hero'],
        ];
        self::assertSame([2], $section->staleElements('inkling', $rows));
        self::assertSame([], $section->staleElements('inkling', [['uid' => 1, 'rowDescription' => 'devtools:inkling:hero']]));
    }

    public function testNothingNamesTheLabOwner(): void
    {
        $json = (string)json_encode(self::records(), JSON_UNESCAPED_UNICODE);
        foreach (['dirnbauer', 'Kurt', '@webconsulting.at'] as $private) {
            self::assertStringNotContainsStringIgnoringCase($private, $json);
        }
    }

    public function testCardGridsHaveNoOrphansAndUseIconsTheSiteRenders(): void
    {
        $known = ['code', 'bot', 'server', 'file-code', 'layout-grid', 'messages', 'database', 'key-round', 'users', 'git-branch', 'monitor', 'shield-check', 'sparkles', 'zap', 'layers', 'terminal'];
        $columns = [];
        $counts = [];
        foreach (self::records() as $record) {
            if (($record['set']['CType'] ?? '') === 'desiderio_benefitcards') {
                $columns[(string)$record['key']] = (int)$record['set']['columns'];
                $counts[(string)$record['key']] = 0;
            }
            if ($record['table'] === 'desiderio_icon_card_link') {
                self::assertContains($record['set']['icon'], $known, $record['key']);
                $parent = substr((string)$record['set']['foreign_table_parent_uid'], 1);
                self::assertArrayHasKey($parent, $counts, $record['key']);
                $counts[$parent]++;
            }
        }
        foreach ($columns as $key => $width) {
            self::assertSame(0, $counts[$key] % $width, sprintf('%s: %d cards in %d columns', $key, $counts[$key], $width));
        }
    }

    public function testEveryCollectionIsLinkedToAllItsItemsInOrder(): void
    {
        $section = self::section();
        $keys = [];
        $uid = 100;
        foreach (self::records() as $record) {
            $keys[$record['key']] = $uid++;
        }
        $children = 0;
        foreach ($section->linkPayload($keys)['records'] as $link) {
            self::assertSame('update', $link['action']);
            [$field, $value] = [array_key_first($link['set']), (string)reset($link['set'])];
            $uids = array_map('intval', explode(',', $value));
            self::assertSame($uids, array_values(array_unique($uids)), $field);
            $sorted = $uids;
            sort($sorted);
            self::assertSame($sorted, $uids, 'items are linked in payload order');
            $children += count($uids);
        }
        $items = array_filter(self::records(), static fn (array $record): bool => !in_array($record['table'], ['pages', 'tt_content'], true));
        self::assertSame(count($items), $children, 'every collection item belongs to exactly one link');

        $this->expectException(\RuntimeException::class);
        $section->linkPayload([]);
    }

    /** @return iterable<string, array{string}> */
    public static function languages(): iterable
    {
        foreach (DeveloperToolsPayload::LANGUAGES as $language) {
            yield $language => [$language];
        }
    }

    #[DataProvider('languages')]
    public function testTheSiteMemoryTranslatesEveryTextAsTheSourceSays(string $language): void
    {
        $directory = dirname(__DIR__, 3) . '/Resources/Private/Data/Translations/desiderio';
        // fromFiles also fails when a fragment contradicts the rest of the memory.
        $memory = TranslationMemory::fromFiles($directory . '/' . $language . '.json', $language);
        foreach (self::section()->memory($language) as $source => $translation) {
            $found = $memory->translate($source);
            self::assertNotNull($found, sprintf('%s: no translation for "%s"; run Build/Scripts/build-developer-tools-memory.php', $language, $source));
            if ($translation !== $source) {
                self::assertSame($translation, $found, sprintf('%s: "%s"', $language, $source));
            }
        }
    }

    public function testTheGermanTextAddressesTheReaderFormally(): void
    {
        $german = implode(' ', self::section()->memory('de'));
        self::assertDoesNotMatchRegularExpression('/\b(du|dein|deine|deinen|dir|dich)\b/u', $german);
    }
}
