<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

use TYPO3\CMS\Core\Localization\LanguageService;

final readonly class Labels
{
    // Only the six editorial labels have translations. Respect renamed and imported topics.
    private const TOPICS = [
        'Hitze in der Stadt' => 'topic.heat',
        'Sauberes Trinkwasser' => 'topic.water',
        'Bestäubung & Vielfalt' => 'topic.flowers',
        'Lebensmittel retten' => 'topic.food',
        'Boden & Kohlenstoff' => 'topic.soil',
        'Luft & Gesundheit' => 'topic.air',
    ];

    public function __construct(private LanguageService $language) {}

    /** @param array<string, mixed> $arguments */
    public function get(string $key, array $arguments = []): string
    {
        return (string)$this->language->translate($key, 'site_package.research', $arguments);
    }

    public function code(): string
    {
        return $this->language->getLocale()?->getLanguageCode() ?? 'en';
    }

    /**
     * @param array<string, mixed> $topic
     * @return array<string, mixed>
     */
    public function topic(array $topic): array
    {
        $key = self::TOPICS[$topic['title']] ?? null;
        if ($key && $topic['title_language'] === 'de') {
            $topic['title'] = $this->get($key);
            $topic['title_language'] = $this->code();
        }
        return $topic;
    }

    /** @return list<string> */
    public function preferredLanguages(): array
    {
        $locale = $this->language->getLocale();
        return array_values(array_unique([(string)$locale, $this->code()]));
    }

    public function date(string $iso): string
    {
        return match ($this->code()) {
            'de' => implode('.', array_reverse(explode('-', $iso))),
            'hu' => str_replace('-', '. ', $iso) . '.',
            'zh' => str_replace('-', '/', $iso),
            default => $iso,
        };
    }
}
