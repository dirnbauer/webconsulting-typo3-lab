<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\ContentAudit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Every count Desiderio's demo content states follows the canon.
 *
 * The canon (Resources/Private/Data/Content/canon.yaml, facts.desiderio) is
 * the one place that says how many components, content elements, theme
 * presets, ready forms and languages Desiderio has. The copy that states those
 * numbers lives in many places: the element fixtures, the showcase data, the
 * news seeder and the lab's Desiderio payloads. A film checked frame by frame
 * found "Fluid 5 components 62" on /desiderio/content-elements/data-dashboards/ three weeks
 * after the 63rd component, and "8 ready forms" outlived the ninth form in
 * nine places. This test reads every one of those sources and fails on a
 * stated count that differs from the canon.
 *
 * Read are prose ("63 Fluid components", "Nine ready forms") and number/label
 * pairs ({"value": "62", "label": "Fluid 5 components"}, PHP arrays alike).
 * Version numbers are not counts: "Fluid 5 components", "CKEditor 5 presets".
 * Content-element numbers below 100 are group sizes ("24 elements" in
 * Navigation) and are left alone. EXCEPTIONS lists the statements that are
 * deliberately not the current total, each with its reason.
 */
final class DesiderioCountsTest extends TestCase
{
    private const WORDS = [
        'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6, 'seven' => 7,
        'eight' => 8, 'nine' => 9, 'ten' => 10, 'eleven' => 11, 'twelve' => 12, 'thirteen' => 13,
        'fourteen' => 14, 'fifteen' => 15, 'sixteen' => 16, 'seventeen' => 17,
    ];

    /**
     * Statements that are not the current total, by file and phrase.
     *
     * @var list<array{file: string, phrase: string, reason: string}>
     */
    private const EXCEPTIONS = [
        ['file' => 'timeline/fixture.json', 'phrase' => 'joined the five presets', 'reason' => 'history: the five shadcn create presets before the house presets'],
        ['file' => 'ShowcaseAudiencePages.php', 'phrase' => 'three theme presets', 'reason' => 'an instruction to try three of them'],
        ['file' => 'ShowcaseSuccessStories.php', 'phrase' => 'Presets in use', 'reason' => 'how many presets one (fictional) customer uses'],
        ['file' => 'NewsDemoSeeder.php', 'phrase' => '6 Powermail demo forms', 'reason' => 'Powermail, not the Form Framework (canon powermail_forms)'],
        ['file' => 'NewsDemoSeeder.php', 'phrase' => '6 demo forms', 'reason' => 'the Powermail demo forms (canon powermail_forms)'],
        ['file' => 'CivilizationAtlas.php', 'phrase' => '24 languages', 'reason' => 'the languages of the European Civilization Atlas, not of the lab'],
        ['file' => 'CivilizationAtlas.php', 'phrase' => 'Languages', 'reason' => 'the Atlas in figures: its 24 languages'],
    ];

    /** @var array<string, int> */
    private static array $facts = [];

    private static function labRoot(): string
    {
        return dirname(__DIR__, 5);
    }

    /**
     * @return array<string, int>
     */
    private static function facts(): array
    {
        if (self::$facts !== []) {
            return self::$facts;
        }
        $canon = Yaml::parseFile(dirname(__DIR__, 3) . '/Resources/Private/Data/Content/canon.yaml');
        $desiderio = $canon['facts']['desiderio'];
        if (preg_match('/(\d+) atoms, (\d+) molecules, (\d+) layouts, (\d+) organisms/', (string)$desiderio['components']['detail'], $split) !== 1) {
            self::fail('canon: facts.desiderio.components.detail names the four layers');
        }
        self::$facts = [
            'components' => (int)$desiderio['components']['value'],
            'atoms' => (int)$split[1],
            'molecules' => (int)$split[2],
            'layouts' => (int)$split[3],
            'organisms' => (int)$split[4],
            'elements' => (int)$desiderio['elements']['value'],
            'presets' => (int)$desiderio['presets']['value'],
            'forms' => (int)$desiderio['forms']['value'],
            'languages' => (int)$desiderio['languages']['value'],
            // Desiderio's site also presents Astryx (its feature page): those
            // sentences state Astryx's counts, which the canon holds too.
            'astryx.elements' => (int)$canon['facts']['astryx']['elements']['value'],
            'astryx.components' => (int)$canon['facts']['astryx']['components']['value'],
        ];
        return self::$facts;
    }

    /**
     * @return list<string>
     */
    private static function sources(): array
    {
        $desiderio = self::labRoot() . '/packages/desiderio';
        $files = array_merge(
            glob($desiderio . '/ContentBlocks/ContentElements/*/fixture.json') ?: [],
            glob($desiderio . '/Classes/Data/*.php') ?: [],
            glob($desiderio . '/Classes/Data/*/*.php') ?: [],
            glob($desiderio . '/Classes/Data/*/*/*.php') ?: [],
            glob($desiderio . '/Classes/Command/*Seeder*.php') ?: [],
            glob($desiderio . '/Resources/Private/Data/*.json') ?: [],
            glob(dirname(__DIR__, 3) . '/Resources/Private/Data/Content/desiderio/*.json') ?: [],
        );
        sort($files);
        return $files;
    }

    private static function number(string $token): ?int
    {
        $token = strtolower(str_replace(',', '', $token));
        if (ctype_digit($token)) {
            return (int)$token;
        }
        return self::WORDS[$token] ?? null;
    }

    private static function excepted(string $file, string $context): bool
    {
        foreach (self::EXCEPTIONS as $exception) {
            if (str_ends_with($file, $exception['file']) && str_contains($context, $exception['phrase'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * The fact a label of a number/label pair speaks about, if any.
     */
    private static function factOfLabel(string $label): ?string
    {
        $label = strtolower(trim($label));
        return match (true) {
            str_contains($label, 'used wrongly'), str_contains($label, 'groups'), str_contains($label, 'in use') => null,
            (bool)preg_match('/\bmolecules?\b/', $label) => 'molecules',
            (bool)preg_match('/\batoms?\b/', $label) => 'atoms',
            (bool)preg_match('/\borganisms?\b/', $label) => 'organisms',
            (bool)preg_match('/\bcomponents?\b/', $label) => 'components',
            (bool)preg_match('/^(ready-made )?(content )?elements( available| in the library| shared across brands)?$/', $label) => 'elements',
            (bool)preg_match('/\b(theme )?presets\b/', $label) => 'presets',
            (bool)preg_match('/^(ready(-made)? )?forms$/', $label) => 'forms',
            $label === 'languages' => 'languages',
            default => null,
        };
    }

    /**
     * @return list<string> one line per stated count that differs from the canon
     */
    private static function mismatches(string $file, string $text): array
    {
        $facts = self::facts();
        $number = '(\d{1,3}(?:,\d{3})?|' . implode('|', array_keys(self::WORDS)) . ')';
        // A version number in front is not a count: Fluid 5, CKEditor 5, TYPO3, PHP 8.
        $notVersion = '(?<!Fluid )(?<!CKEditor )(?<!PHP )(?<!v)(?<!\d\.)';
        $prose = [
            'components' => '/\b' . $notVersion . $number . '\s+(?:typed\s+|Fluid\s+5\s+|Fluid\s+|reusable\s+)?components\b/i',
            'molecules' => '/\b' . $number . '\s+molecules\b/i',
            'atoms' => '/\b' . $number . '\s+atoms\b/i',
            'organisms' => '/\b' . $number . '\s+organisms\b/i',
            'layouts' => '/\b' . $number . '\s+layouts\b/i',
            'elements' => '/\b' . $number . '\s+(?:ready\s+|content\s+|ready-made\s+|Desiderio\s+)?elements\b/i',
            'presets' => '/\b' . $notVersion . $number . '\s+(?:theme\s+|colour\s+|color\s+)?presets\b/i',
            'forms' => '/\b' . $number . '\s+(?:ready(?:-made)?\s+|Form\s+Framework\s+)?forms\b/i',
            'languages' => '/\b' . $number . '\s+languages\b/i',
        ];
        $out = [];
        $report = static function (string $fact, int $stated, int $offset, string $context) use ($file, $text, &$out): void {
            $line = substr_count(substr($text, 0, $offset), "\n") + 1;
            $out[] = sprintf('%s:%d states %d %s (canon %d): %s', $file, $line, $stated, $fact, self::facts()[$fact], trim(preg_replace('/\s+/', ' ', $context) ?? ''));
        };

        foreach ($prose as $fact => $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);
            foreach ($matches[1] as $i => [$token, $offset]) {
                $stated = self::number($token);
                $whole = $matches[0][$i][1];
                $context = substr($text, max(0, $whole - 60), 60 + strlen($matches[0][$i][0]) + 60);
                if ($stated === null || self::excepted($file, $context)) {
                    continue;
                }
                // Group sizes ("24 elements" in Navigation, "24 layouts" for articles) are not the total.
                if (in_array($fact, ['elements', 'layouts'], true) && $stated < 100 && $stated !== $facts[$fact]) {
                    if ($fact === 'elements' || !preg_match('/\b(atoms|molecules|organisms)\b/i', $context)) {
                        continue;
                    }
                }
                // "five presets from shadcn/ui create and ten house presets": the two parts of the 15.
                if ($fact === 'presets' && preg_match('/shadcn|create|house/i', $context) && in_array($stated, [5, 10], true)) {
                    continue;
                }
                // A form count next to Powermail speaks about Powermail (canon powermail_forms).
                if ($fact === 'forms' && preg_match('/Powermail/i', substr($text, max(0, $whole - 40), 40))) {
                    continue;
                }
                $allowed = [$facts[$fact]];
                if ($fact === 'elements') {
                    $allowed[] = $facts['astryx.elements'];
                }
                if ($fact === 'components') {
                    $allowed[] = $facts['astryx.components'];
                }
                if (!in_array($stated, $allowed, true)) {
                    $report($fact, $stated, $whole, $context);
                }
            }
        }

        // Number/label pairs: JSON objects and PHP array literals.
        $pairs = [];
        preg_match_all('/\{[^{}]*\}/', $text, $objects, PREG_OFFSET_CAPTURE);
        foreach ($objects[0] as [$block, $offset]) {
            if (preg_match('/"(?:value|counter_target|number|count|stat_value)"\s*:\s*"([^"]*)"/', $block, $v)
                && preg_match('/"(?:label|title|stat_label)"\s*:\s*"([^"]*)"/', $block, $l)) {
                $pairs[] = [$v[1], $l[1], $offset, $block];
            }
        }
        preg_match_all('/\[[^\[\]]*\]/', $text, $arrays, PREG_OFFSET_CAPTURE);
        foreach ($arrays[0] as [$block, $offset]) {
            if (preg_match("/'(?:value|counter_target|number)'\s*=>\s*'([^']*)'/", $block, $v)
                && preg_match("/'(?:label|title|unit)'\s*=>\s*'([^']*)'/", $block, $l)) {
                $pairs[] = [$v[1], $l[1], $offset, $block];
            }
        }
        foreach ($pairs as [$value, $label, $offset, $block]) {
            $fact = self::factOfLabel($label);
            if ($fact === null || str_contains($value, '%') || self::excepted($file, $block)) {
                continue;
            }
            if (!preg_match('/^\s*(\d{1,3}(?:,\d{3})?)\b/', $value, $n)) {
                continue;
            }
            $stated = (int)str_replace(',', '', $n[1]);
            if ($stated !== $facts[$fact]) {
                $report($fact, $stated, $offset, $label . ' = ' . $value);
            }
        }

        // Series: chart data as "Label | value" lines in one string, or as a JSON
        // list of {"label", "value"} objects with numeric values. Each part is a
        // stated count, and a series of the four component layers states the
        // total the chart shows next to it ("Total 62 components").
        foreach (self::series($text) as [$items, $offset]) {
            $layers = [];
            foreach ($items as [$label, $stated]) {
                $fact = self::factOfLabel($label) ?? (strtolower(trim($label)) === 'layouts' ? 'layouts' : null);
                if ($fact === null || self::excepted($file, $label)) {
                    continue;
                }
                if ($stated !== $facts[$fact]) {
                    $report($fact, $stated, $offset, $label . ' = ' . $stated);
                }
                if (in_array($fact, ['atoms', 'molecules', 'layouts', 'organisms'], true)) {
                    $layers[$fact] = $stated;
                }
            }
            if (count($layers) === 4 && array_sum($layers) !== $facts['components']) {
                $report('components', array_sum($layers), $offset, 'series total of ' . implode(' + ', $layers));
            }
        }
        return $out;
    }

    /**
     * The label/value series in a text, each with its offset.
     *
     * @return list<array{list<array{string, int}>, int}>
     */
    private static function series(string $text): array
    {
        $found = [];
        // "Atoms | 17\nMolecules | 38\n…" inside a JSON or PHP string (escaped or real line breaks).
        preg_match_all('/"((?:[^"\\\\]|\\\\.)*\|(?:[^"\\\\]|\\\\.)*)"|\'((?:[^\'\\\\]|\\\\.)*\|(?:[^\'\\\\]|\\\\.)*)\'/', $text, $strings, PREG_OFFSET_CAPTURE);
        foreach ($strings[0] as $i => [, $offset]) {
            $string = $strings[1][$i][0] !== '' ? $strings[1][$i][0] : ($strings[2][$i][0] ?? '');
            $items = [];
            foreach (preg_split('/\\\\n|\n/', $string) ?: [] as $line) {
                if (preg_match('/^\s*([^|]+?)\s*\|\s*(\d{1,3}(?:,\d{3})?)\s*$/', $line, $m)) {
                    $items[] = [$m[1], (int)str_replace(',', '', $m[2])];
                }
            }
            if ($items !== []) {
                $found[] = [$items, $offset];
            }
        }
        // [{"label":"Atoms","value":17}, …], also as an escaped JSON string inside JSON.
        $unescaped = str_replace('\\"', '"', $text);
        preg_match_all('/\[\s*\{[^\[\]]*\}\s*\]/', $unescaped, $lists, PREG_OFFSET_CAPTURE);
        foreach ($lists[0] as [$list, $offset]) {
            preg_match_all('/\{[^{}]*"label"\s*:\s*"([^"]*)"[^{}]*"value"\s*:\s*(\d{1,3}(?:,\d{3})?)\s*[,}]/', $list, $objects, PREG_SET_ORDER);
            $items = array_map(static fn(array $m): array => [$m[1], (int)str_replace(',', '', $m[2])], $objects);
            if ($items !== []) {
                $found[] = [$items, $offset];
            }
        }
        return $found;
    }

    #[Test]
    public function blogAndFilmUseCurrentDesiderioCounts(): void
    {
        $build = dirname(__DIR__, 3) . '/Build/';
        $posts = json_decode((string)file_get_contents($build . 'Data/v14-blog/extension-posts.json'), true, 512, JSON_THROW_ON_ERROR);
        $desiderio = array_column($posts['posts'], null, 'key')['desiderio'];
        $article = json_encode($desiderio, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        self::assertStringContainsString('Fluid components', $article);
        self::assertSame([], self::mismatches('extension-posts.json', $article));
        self::assertSame([], self::mismatches('features.json', (string)file_get_contents($build . 'Film/data/features.json')));
    }

    #[Test]
    public function everyCountInDesiderioDemoContentFollowsTheCanon(): void
    {
        $files = self::sources();
        if (count($files) < 100) {
            self::markTestSkipped('packages/desiderio is not next to the site package (the lab clone is missing).');
        }
        $mismatches = [];
        foreach ($files as $file) {
            $relative = substr($file, strlen(self::labRoot()) + 1);
            $text = (string)file_get_contents($file);
            // A payload's "expect" block is the value it expects to replace,
            // not copy: blank it out (keeping the line numbers).
            if (str_ends_with($file, '.payload.json')) {
                $text = (string)preg_replace_callback(
                    '/"expect"\s*:\s*\{(?:[^"{}]|"(?:[^"\\\\]|\\\\.)*")*\}/',
                    static fn(array $m): string => (string)preg_replace('/[^\n]/', ' ', $m[0]),
                    $text,
                );
            }
            array_push($mismatches, ...self::mismatches($relative, $text));
        }
        self::assertSame([], $mismatches, "Counts that differ from canon.yaml:\n" . implode("\n", $mismatches));
    }

    #[Test]
    public function aWrongCountIsFound(): void
    {
        $found = self::mismatches('x/fixture.json', implode("\n", [
            '{"label": "Fluid 5 components", "value": "62"}',
            '{"label": "Content elements", "value": "94"}',
            '"text": "Eight ready forms and 6 theme presets"',
            "['value' => '37', 'label' => 'Molecules'],",
            '"text": "Fluid 5 components, CKEditor 5 presets, 24 elements in Navigation, five presets from shadcn/ui create"',
        ]));
        self::assertCount(5, $found, implode("\n", $found));
        $all = implode("\n", $found);
        foreach (['states 62 components', 'states 94 elements', 'states 8 forms', 'states 6 presets', 'states 37 molecules'] as $expected) {
            self::assertStringContainsString($expected, $all);
        }
    }

    #[Test]
    public function aSeriesWithAWrongPartOrTotalIsFound(): void
    {
        // The pie chart of /desiderio/content-elements/data-dashboards/ until 2026-12-06: "Molecules 37 … Total 62 components".
        $found = self::mismatches('chart-pie/fixture.json', implode("\n", [
            '"segments": "Atoms | 17\nMolecules | 37\nLayouts | 4\nOrganisms | 4",',
            '"chart_data": "[{\"label\":\"Atoms\",\"value\":17},{\"label\":\"Molecules\",\"value\":37},{\"label\":\"Layouts\",\"value\":4},{\"label\":\"Organisms\",\"value\":4}]",',
        ]));
        $all = implode("\n", $found);
        self::assertCount(8, $found, $all);
        self::assertSame(2, substr_count($all, 'states 17 atoms'), $all);
        self::assertSame(2, substr_count($all, 'states 37 molecules'), $all);
        self::assertSame(2, substr_count($all, 'states 4 layouts'), $all);
        self::assertSame(2, substr_count($all, 'states 62 components'), $all);

        $right = self::mismatches('chart-pie/fixture.json', implode("\n", [
            '"segments": "Atoms | 19\nMolecules | 47\nLayouts | 6\nOrganisms | 4",',
            '"chart_data": "[{\"label\":\"Atoms\",\"value\":19},{\"label\":\"Molecules\",\"value\":47},{\"label\":\"Layouts\",\"value\":6},{\"label\":\"Organisms\",\"value\":4}]",',
            '"segments": "Hero | 21\nNavigation | 24",',
        ]));
        self::assertSame([], $right, implode("\n", $right));
    }
}
