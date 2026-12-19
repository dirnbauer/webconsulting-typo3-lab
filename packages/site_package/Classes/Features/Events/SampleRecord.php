<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Events;

/**
 * One record of the sample events with everything the seeder needs to find it
 * again, to write it and to translate it.
 *
 * A field value is the same in every language (scalar), a translated text
 * (`Text`), or a list of references to other sample records ("table:key").
 */
final readonly class SampleRecord
{
    /**
     * @param string $key Identifies the record among the sample records of its table.
     * @param array<string, string|int|float|Text|list<string>> $fields
     * @param array<string, list<SampleRecord>> $children Inline field => its records, in order.
     * @param array<string, string> $files File field => path below Desiderio's Resources/Public/Styleguide.
     */
    public function __construct(
        public string $table,
        public string $key,
        public array $fields,
        public array $children = [],
        public array $files = [],
    ) {}

    public function reference(): string
    {
        return $this->table . ':' . $this->key;
    }

    public function slug(): string
    {
        $slug = $this->fields['slug'] ?? '';

        return is_string($slug) ? $slug : '';
    }

    /**
     * @return array<string, string|int|float|list<string>>
     */
    public function defaultFields(): array
    {
        return array_map(static fn(mixed $value): mixed => $value instanceof Text ? $value->in('en') : $value, $this->fields);
    }

    /**
     * Only the texts: everything else follows the English record.
     *
     * @return array<string, string>
     */
    public function translatedFields(string $language): array
    {
        $texts = array_filter($this->fields, static fn(mixed $value): bool => $value instanceof Text);

        return array_map(static fn(Text $text): string => $text->in($language), $texts);
    }
}
