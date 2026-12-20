<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Glossary;

use Symfony\Component\Yaml\Yaml;

/**
 * The sample glossary: the YAML files in
 * Resources/Private/Data/Content/glossary/, each term in English, German,
 * Chinese and Hungarian. 10-typo3.yaml explains the keys.
 *
 * @phpstan-type Wording array{name: string, english?: bool, short: string, text: string, also: list<string>}
 * @phpstan-type Term array{key: string, type?: string, case?: bool, parse?: bool, related: list<string>, en: Wording, de: Wording, zh: Wording, hu: Wording}
 */
final class GlossaryData
{
    /** Language key of the files => uid of the language in the site configuration. */
    public const array LANGUAGES = ['en' => 0, 'de' => 1, 'zh' => 2, 'hu' => 3];

    /** The terms the "selected" preview shows. */
    public const array SELECTED = ['design-token', 'prompt-injection', 'site-set'];

    private const array HEADINGS = [
        'en' => ['Explanation', 'More terms on this topic'],
        'de' => ['Erklärung', 'Weitere Begriffe zum Thema'],
        'zh' => ['说明', '同一主题的其他术语'],
        'hu' => ['Magyarázat', 'További fogalmak a témában'],
    ];

    /**
     * @param list<Term> $terms
     */
    private function __construct(public readonly array $terms) {}

    public static function fromDirectory(?string $directory = null): self
    {
        $directory ??= dirname(__DIR__, 3) . '/Resources/Private/Data/Content/glossary';
        $terms = [];
        $files = glob($directory . '/*.yaml');
        foreach ($files === false ? [] : $files as $file) {
            /** @var list<Term> $entries */
            $entries = Yaml::parseFile($file);
            $terms = [...$terms, ...$entries];
        }

        return new self($terms);
    }

    /**
     * What would break the glossary or make a term unusable in one language.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];
        $keys = array_column($this->terms, 'key');
        foreach (array_keys(array_filter(array_count_values($keys), static fn(int $count): bool => $count > 1)) as $key) {
            $problems[] = sprintf('%s: the key is used twice.', $key);
        }
        foreach (array_diff(self::SELECTED, $keys) as $key) {
            $problems[] = sprintf('%s: selected for the preview but not defined.', $key);
        }
        $used = [];
        foreach ($this->terms as $term) {
            $key = $term['key'];
            if (preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $key) !== 1) {
                $problems[] = sprintf('%s: the key is not a slug.', $key);
            }
            if (!in_array($term['type'] ?? '', ['', 'definition', 'abbreviation', 'acronym'], true)) {
                $problems[] = sprintf('%s: unknown type.', $key);
            }
            foreach ($term['related'] as $related) {
                if ($related === $key || !in_array($related, $keys, true)) {
                    $problems[] = sprintf('%s: related term %s does not exist.', $key, $related);
                }
            }
            foreach (array_keys(self::LANGUAGES) as $language) {
                $wording = $term[$language];
                // A translated synonym belongs to one synonym of the default
                // language; without a partner it would never be shown.
                if (count($wording['also']) !== count($term['en']['also'])) {
                    $problems[] = sprintf('%s (%s): needs as many synonyms as English.', $key, $language);
                }
                if (mb_strlen($wording['short']) > 160) {
                    $problems[] = sprintf('%s (%s): the short definition has %d characters, 160 are allowed.', $key, $language, mb_strlen($wording['short']));
                }
                foreach ([$wording['name'], ...$wording['also']] as $name) {
                    $owner = $used[$language][mb_strtolower($name)] ?? null;
                    if ($owner !== null) {
                        $problems[] = sprintf('%s (%s): "%s" already belongs to %s.', $key, $language, $name, $owner);
                    }
                    $used[$language][mb_strtolower($name)] = $key;
                }
            }
        }

        return $problems;
    }

    /**
     * Fields of the term record in one language.
     *
     * @param Term $term
     * @return array<string, int|string>
     */
    public static function fields(array $term, string $language): array
    {
        $wording = self::wording($term, $language);

        return [
            'name' => $wording['name'],
            'url_segment' => $term['key'],
            'tooltiptext' => $wording['short'],
            'meta_description' => $wording['short'],
            'term_type' => $term['type'] ?? '',
            'term_lang' => ($wording['english'] ?? false) ? 'en' : '',
            'case_sensitive' => (int)($term['case'] ?? false),
            'exclude_from_parsing' => (int)!($term['parse'] ?? true),
        ];
    }

    /**
     * @param Term $term
     * @return list<array{name: string}>
     */
    public static function synonyms(array $term, string $language): array
    {
        return array_map(static fn(string $name): array => ['name' => $name], self::wording($term, $language)['also']);
    }

    /**
     * The longer text, then the links to the related terms. Each link comes with
     * the short definition, so that nobody takes the term for a synonym.
     *
     * @param Term $term
     * @param array<string, int> $uids key => uid of the term in the default language
     * @return list<array{meaning: string, text: string}>
     */
    public function descriptions(array $term, string $language, array $uids): array
    {
        $others = [];
        foreach ($this->terms as $other) {
            $others[$other['key']] = self::wording($other, $language);
        }
        $colon = $language === 'zh' ? '：' : ': ';
        $links = '';
        foreach ($term['related'] as $key) {
            $links .= sprintf(
                '<li><a href="t3://record?identifier=glossary&amp;uid=%d">%s</a>%s%s</li>',
                $uids[$key] ?? 0,
                htmlspecialchars($others[$key]['name'] ?? $key, ENT_NOQUOTES | ENT_HTML5),
                $colon,
                htmlspecialchars($others[$key]['short'] ?? '', ENT_NOQUOTES | ENT_HTML5),
            );
        }
        [$detail, $related] = self::HEADINGS[$language] ?? self::HEADINGS['en'];

        return [
            ['meaning' => $detail, 'text' => self::html(self::wording($term, $language)['text'])],
            ['meaning' => $related, 'text' => '<ul>' . $links . '</ul>'],
        ];
    }

    /**
     * Plain text to HTML: an empty line starts a paragraph, `x` is code.
     */
    public static function html(string $text): string
    {
        $paragraphs = preg_split('/\n\s*\n/', trim($text));
        $html = '';
        foreach ($paragraphs === false ? [] : $paragraphs as $paragraph) {
            $escaped = htmlspecialchars(trim($paragraph), ENT_NOQUOTES | ENT_HTML5);
            $html .= '<p>' . preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped) . '</p>';
        }

        return $html;
    }

    /**
     * @param Term $term
     * @return Wording
     */
    private static function wording(array $term, string $language): array
    {
        return match ($language) {
            'de' => $term['de'],
            'zh' => $term['zh'],
            'hu' => $term['hu'],
            default => $term['en'],
        };
    }
}
