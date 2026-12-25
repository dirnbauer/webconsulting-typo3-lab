<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Events;

/**
 * A text in the four languages of the Desiderio site.
 */
final readonly class Text
{
    public const array LANGUAGES = ['en', 'de', 'zh', 'hu'];

    /**
     * @param array<string, string> $texts
     */
    private function __construct(private array $texts) {}

    /**
     * From YAML: a map of the four languages, or one value that reads the same
     * in all of them (a name, an address).
     */
    public static function from(mixed $value): self
    {
        if (is_scalar($value)) {
            return new self(array_fill_keys(self::LANGUAGES, (string)$value));
        }
        $texts = [];
        foreach (self::LANGUAGES as $language) {
            $text = is_array($value) ? $value[$language] ?? null : null;
            if (!is_scalar($text) || trim((string)$text) === '') {
                throw new \InvalidArgumentException(sprintf('A sample text has no "%s" version: %s', $language, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)), 1797850001);
            }
            $texts[$language] = (string)$text;
        }

        return new self($texts);
    }

    /**
     * @param callable(string): string $text Returns the text for a language code.
     */
    public static function each(callable $text): self
    {
        $texts = [];
        foreach (self::LANGUAGES as $language) {
            $texts[$language] = $text($language);
        }

        return new self($texts);
    }

    public function in(string $language): string
    {
        return $this->texts[$language] ?? $this->texts['en'];
    }
}
