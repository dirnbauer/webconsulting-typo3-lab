<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Translation;

/**
 * Translations of a site's copy into one language, keyed by the source text.
 *
 * Seeded sites get new record uids on every reseed, so a translation cannot
 * point at a row. It points at what the row says instead: the same English
 * headline gets the same German headline wherever it appears, and a source
 * text that changed has no translation until someone writes one, which the
 * command reports instead of showing a stale translation.
 *
 * Keys are compared after the same whitespace normalisation the content apply
 * command uses, because the RTE transformation rewrites whitespace between tags.
 * Link targets inside TYPO3 (`t3://page?uid=…`) do not count either: a seeder
 * that recreates pages gives them new uids, and the translation takes the
 * targets of the text it translates, whatever the memory recorded.
 */
final class TranslationMemory
{
    private const LINK_TARGET = '#t3://[^"\'\s<>]*#';

    /** @var array<string, string> normalised source => translation */
    private array $strings = [];

    /** @var array<string, string> normalised source => source as written in the memory */
    private array $sources = [];

    /** @var array<string, true> */
    private array $used = [];

    /**
     * @param array<string, string> $strings source => translation
     */
    public function __construct(public readonly string $language, array $strings = [])
    {
        foreach ($strings as $source => $translation) {
            $key = self::key((string)$source);
            $this->strings[$key] = $translation;
            $this->sources[$key] = (string)$source;
        }
    }

    /**
     * Reads `{"language": "de", "strings": {"source": "translation"}}`. A file
     * that does not exist yet is an empty memory, so the command can export
     * everything a new language needs.
     */
    public static function fromFile(string $path, string $language): self
    {
        if (!is_file($path)) {
            return new self($language);
        }
        $data = json_decode((string)file_get_contents($path), true);
        if (!is_array($data) || !is_array($data['strings'] ?? null)) {
            throw new \InvalidArgumentException(sprintf('%s is not a translation memory ({"strings": {…}}).', $path), 1790100001);
        }
        $strings = [];
        foreach ($data['strings'] as $source => $translation) {
            if (is_string($translation)) {
                $strings[(string)$source] = $translation;
            }
        }

        return new self($language, $strings);
    }

    /**
     * The memory of a language with its fragments: `<lang>.json` plus every
     * `<lang>.d/*.json` next to it, in file-name order. A fragment keeps a
     * self-contained set of entries (one topic, e.g. a talk) out of the big
     * shared file. An entry may repeat one from another file with the same
     * translation; a different translation for the same source text is an
     * error, never a silent override.
     */
    public static function fromFiles(string $path, string $language): self
    {
        $strings = self::fromFile($path, $language)->sourceStrings();
        $origin = array_fill_keys(array_keys($strings), basename($path));
        $keyed = [];
        foreach ($strings as $source => $translation) {
            $keyed[self::key($source)] = $source;
        }
        foreach (self::fragmentPaths($path, $language) as $fragment) {
            $data = json_decode((string)file_get_contents($fragment), true);
            if (!is_array($data) || ($data['language'] ?? null) !== $language) {
                throw new \InvalidArgumentException(sprintf('%s is not a "%s" translation memory fragment.', $fragment, $language), 1790100002);
            }
            if (!is_array($data['strings'] ?? null)) {
                throw new \InvalidArgumentException(sprintf('%s is not a translation memory ({"strings": {…}}).', $fragment), 1790100001);
            }
            $fragmentLabel = basename(dirname($fragment)) . '/' . basename($fragment);
            $fragmentStrings = [];
            foreach ($data['strings'] as $source => $translation) {
                if (is_string($translation)) {
                    $fragmentStrings[(string)$source] = $translation;
                }
            }
            foreach ((new self($language, $fragmentStrings))->sourceStrings() as $source => $translation) {
                $normalisedKey = self::key($source);
                $existing = $keyed[$normalisedKey] ?? null;
                if ($existing !== null && $strings[$existing] !== $translation) {
                    throw new \InvalidArgumentException(sprintf(
                        '%s translates "%s" differently than %s.',
                        $fragmentLabel,
                        mb_strimwidth($source, 0, 80, '…'),
                        $origin[$existing]
                    ), 1790100003);
                }
                if ($existing === null) {
                    $strings[$source] = $translation;
                    $origin[$source] = $fragmentLabel;
                    $keyed[$normalisedKey] = $source;
                }
            }
        }

        return new self($language, $strings);
    }

    /**
     * Fragment files of a memory: `<dir>/<lang>.d/*.json`, sorted.
     *
     * @return list<string>
     */
    public static function fragmentPaths(string $path, string $language): array
    {
        $paths = glob(dirname($path) . '/' . $language . '.d/*.json') ?: [];
        sort($paths);

        return $paths;
    }

    /**
     * Source text as written => translation.
     *
     * @return array<string, string>
     */
    private function sourceStrings(): array
    {
        $strings = [];
        foreach ($this->strings as $key => $translation) {
            $strings[$this->sources[$key]] = $translation;
        }

        return $strings;
    }

    /**
     * The memory's own entry for exactly this source, nothing derived: no
     * paragraph variant and no "language neutral, so the same" answer. A
     * link target (a `link` field) uses it: the original's target is the
     * translation's unless the memory names a different one for this language.
     */
    public function entry(string $source): ?string
    {
        $key = self::key($source);
        if ($key === '' || !isset($this->strings[$key])) {
            return null;
        }
        $this->used[$key] = true;

        return self::retarget($this->strings[$key], $this->sources[$key], $source);
    }

    /**
     * The translation of a source text, the text itself when it has nothing
     * to translate (a number, a percentage), or null when it is missing.
     */
    public function translate(string $source): ?string
    {
        $key = self::key($source);
        if ($key === '') {
            return $source;
        }
        if (isset($this->strings[$key])) {
            $this->used[$key] = true;

            return self::retarget($this->strings[$key], $this->sources[$key], $source);
        }
        $paragraph = $this->translateParagraphVariant($key, $source);
        if ($paragraph !== null) {
            return $paragraph;
        }

        return self::isLanguageNeutral($key) ? $source : null;
    }

    /**
     * The same text with or without one paragraph around it: a teaser field
     * stores "<p>…</p>" where the memory recorded the plain text (or the other
     * way round), depending on whether the field is a rich-text field. Without
     * this the English text stayed on the German, Chinese and Hungarian
     * features page (QA crawl 2026-12-05).
     */
    private function translateParagraphVariant(string $key, string $source): ?string
    {
        if (preg_match('#^<p>((?:(?!<p[\s>]|</p>).)*)</p>$#su', $key, $match) === 1) {
            $inner = $match[1];
            if (isset($this->strings[$inner])) {
                $this->used[$inner] = true;
                $innerSource = preg_replace('#^\s*<p>|</p>\s*$#u', '', $source) ?? $source;

                return '<p>' . self::retarget($this->strings[$inner], $this->sources[$inner], $innerSource) . '</p>';
            }

            return null;
        }
        $wrapped = '<p>' . $key . '</p>';
        if (isset($this->strings[$wrapped])) {
            $translation = $this->strings[$wrapped];
            if (preg_match('#^\s*<p>((?:(?!<p[\s>]|</p>).)*)</p>\s*$#su', $translation, $match) === 1) {
                $this->used[$wrapped] = true;

                return self::retarget($match[1], $this->sources[$wrapped], $source);
            }
        }

        return null;
    }

    /**
     * Match equivalent RTE line breaks and whitespace across installations.
     * The t3:// targets are restored from the current source on lookup.
     */
    public static function key(string $source): string
    {
        $text = str_replace(['<br />', '<br/>'], '<br>', self::normalise($source));
        return (string)preg_replace(self::LINK_TARGET, 't3://', $text);
    }

    /**
     * Points the translation's t3:// links where the current source points:
     * the n-th target of the recorded source becomes the n-th target of the
     * current one, wherever the translation placed that link.
     */
    private static function retarget(string $translation, string $recorded, string $current): string
    {
        preg_match_all(self::LINK_TARGET, $recorded, $old);
        preg_match_all(self::LINK_TARGET, $current, $new);
        if ($old[0] === $new[0] || count($old[0]) !== count($new[0])) {
            return $translation;
        }
        $map = [];
        foreach ($old[0] as $index => $target) {
            $map[$target] ??= $new[0][$index];
        }

        return (string)preg_replace_callback(
            self::LINK_TARGET,
            static fn (array $match): string => $map[$match[0]] ?? $match[0],
            $translation
        );
    }

    public function count(): int
    {
        return count($this->strings);
    }

    /**
     * Entries no record asked for in this run: source texts that changed or
     * were removed since the translation was written.
     *
     * @return list<string>
     */
    public function unused(): array
    {
        return array_values(array_filter(
            array_keys($this->strings),
            fn (string $key): bool => !isset($this->used[$key])
        ));
    }

    /**
     * Text without letters reads the same in every language: "244", "99.9 %",
     * "2026", "→". Amounts are the exception, because German writes "49 €".
     */
    public static function isLanguageNeutral(string $text): bool
    {
        $plain = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match('/\p{L}|\p{Sc}/u', $plain) !== 1;
    }

    public static function normalise(string $value): string
    {
        return trim((string)preg_replace(['/>\s+</u', '/\s+/u'], ['><', ' '], $value));
    }
}
