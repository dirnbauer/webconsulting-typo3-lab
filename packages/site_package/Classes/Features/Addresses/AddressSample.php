<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Addresses;

use Symfony\Component\Yaml\Yaml;

/**
 * The sample addresses of the topic "addresses" (folder "Address" of the
 * Desiderio site), read from Resources/Private/Data/Content/addresses/:
 * companies and people, real cities, and the two category trees. Every text
 * comes in English, German, Chinese and Hungarian.
 *
 * All names of people and companies are invented, e-mail addresses and
 * websites use hosts reserved by RFC 2606, telephone numbers come from ranges
 * reserved for fiction (+1 … 555 01xx, +44 20 7946 0xxx, +44 7700 900xxx).
 */
final readonly class AddressSample
{
    /** Position of a language's text in the YAML lists. */
    public const array LANGUAGES = [0 => 'en', 1 => 'de', 2 => 'zh', 3 => 'hu'];

    public const string PORTRAITS = 'EXT:desiderio/Resources/Public/Styleguide/People/';

    public const array ROOT_CATEGORIES = [
        'industry' => ['Industries', 'Branchen', '行业', 'Iparágak'],
        'service' => ['Services', 'Leistungen', '服务', 'Szolgáltatások'],
    ];

    /**
     * @param array<string, list<string>> $positions
     * @param list<array{key: string, title: list<string>, role: list<string>, text: list<list<string>>, services: list<array{key: string, title: list<string>, text: list<string>}>}> $industries
     * @param array<string, array{name: list<string>, zip: string, region: list<string>, country: string, latitude: float, longitude: float}> $cities
     * @param array<string, array{name: string, industry: string, services: list<string>, size: string, hours: string, languages: list<string>, city: string, street: string, text: int, phone?: string}> $companies
     * @param list<array{email: string, first: string, last: string, gender: string, company: string, position: string, phone: string, title?: string, www?: string, languages?: list<string>, image?: string}> $people
     */
    public function __construct(
        private array $positions,
        private array $industries,
        private array $cities,
        private array $companies,
        private array $people,
    ) {}

    public static function fromDirectory(?string $directory = null): self
    {
        $directory ??= dirname(__DIR__, 3) . '/Resources/Private/Data/Content/addresses';
        $read = static function (string $file) use ($directory): array {
            $data = Yaml::parseFile($directory . '/' . $file);

            return is_array($data) ? $data : throw new \RuntimeException($file . ' is no list.');
        };

        // The unit test checks the shape the constructor declares.
        return new self(...array_map($read, [ // @phpstan-ignore argument.type, argument.type
            '00-positions.yaml', '10-industries.yaml', '20-cities.yaml', '30-companies.yaml', '40-people.yaml',
        ]));
    }

    /**
     * The categories: key => title per language and key of the parent ('' for a root).
     *
     * @return array<string, array{parent: string, title: list<string>}>
     */
    public function categories(): array
    {
        $categories = [];
        foreach (self::ROOT_CATEGORIES as $root => $title) {
            $categories[$root] = ['parent' => '', 'title' => $title];
        }
        foreach ($this->industries as $industry) {
            $categories['industry-' . $industry['key']] = ['parent' => 'industry', 'title' => $industry['title']];
        }
        foreach ($this->industries as $industry) {
            foreach ($industry['services'] as $service) {
                $categories['service-' . $service['key']] = ['parent' => 'service', 'title' => $service['title']];
            }
        }

        return $categories;
    }

    /**
     * The addresses: first the fields every language shares, then the texts of
     * each language. `email` is the key of a record.
     *
     * @return list<array{email: string, fields: array<string, int|float|string>, industry: string, services: list<string>, image: string, texts: array<int, array<string, string>>}>
     */
    public function addresses(): array
    {
        $addresses = [];
        foreach ($this->companies as $key => $company) {
            if (isset($company['phone'])) {
                $addresses[] = $this->address($key, $company, [
                    'email' => 'office@' . $key . '.example',
                    'phone' => $company['phone'],
                    'position' => 'reception',
                ]);
            }
        }
        foreach ($this->people as $person) {
            $company = $this->companies[$person['company']] ?? throw new \RuntimeException('Unknown company ' . $person['company']);
            $addresses[] = $this->address($person['company'], $company, $person);
        }

        return $addresses;
    }

    /**
     * @param array{name: string, industry: string, services: list<string>, size: string, hours: string, languages: list<string>, city: string, street: string, text: int} $company
     * @param array{email: string, phone: string, position: string, first?: string, last?: string, gender?: string, title?: string, www?: string, languages?: list<string>, image?: string} $contact
     * @return array{email: string, fields: array<string, int|float|string>, industry: string, services: list<string>, image: string, texts: array<int, array<string, string>>}
     */
    private function address(string $key, array $company, array $contact): array
    {
        $city = $this->cities[$company['city']] ?? throw new \RuntimeException('Unknown city ' . $company['city']);
        $industry = $this->industry($company['industry']);
        $first = $contact['first'] ?? '';
        $last = $contact['last'] ?? '';
        $name = trim($first . ' ' . $last);
        $position = $contact['position'] === 'role' ? $industry['role'] : $this->positions[$contact['position']];

        $texts = [];
        foreach (array_keys(self::LANGUAGES) as $language) {
            $texts[$language] = [
                'position' => $position[$language],
                'city' => $city['name'][$language],
                'region' => $city['region'][$language],
                'description' => $this->description($industry, $company, $language),
            ];
        }

        return [
            'email' => $contact['email'],
            'fields' => [
                'name' => $name !== '' ? $name : $company['name'],
                'first_name' => $first,
                'middle_name' => '',
                'last_name' => $last,
                'title' => $contact['title'] ?? '',
                'gender' => $contact['gender'] ?? '',
                'slug' => self::slug($name !== '' ? $name : $company['name']),
                'company' => $company['name'],
                'email' => $contact['email'],
                'www' => $contact['www'] ?? 'https://' . $key . '.example',
                'phone' => $contact['phone'],
                'mobile' => '',
                'fax' => '',
                'address' => $company['street'],
                'zip' => $city['zip'],
                'country' => $city['country'],
                'latitude' => sprintf('%.8F', $city['latitude']),
                'longitude' => sprintf('%.8F', $city['longitude']),
                'tx_desiderio_languages' => implode(',', $contact['languages'] ?? $company['languages']),
                'tx_desiderio_company_size' => $company['size'],
                'tx_desiderio_opening_hours' => str_replace('; ', "\n", $company['hours']),
                // A network name that nobody registered for this sample could
                // belong to a real person.
                ...array_fill_keys(['twitter', 'facebook', 'instagram', 'tiktok', 'linkedin', 'linkedincompany', 'bluesky', 'whatsapp', 'youtubechannel'], ''),
            ],
            'industry' => 'industry-' . $company['industry'],
            'services' => array_map(static fn(string $service): string => 'service-' . $service, $company['services']),
            'image' => $contact['image'] ?? '',
            'texts' => $texts,
        ];
    }

    /**
     * The opening sentence of the industry and one sentence for each of the
     * first two services.
     *
     * @param array{key: string, title: list<string>, role: list<string>, text: list<list<string>>, services: list<array{key: string, title: list<string>, text: list<string>}>} $industry
     * @param array{services: list<string>, text: int} $company
     */
    private function description(array $industry, array $company, int $language): string
    {
        $sentences = [$industry['text'][$company['text']][$language]];
        foreach (array_slice($company['services'], 0, 2) as $key) {
            $sentences[] = $this->service($key)['text'][$language];
        }

        return implode($language === 2 ? '' : ' ', $sentences);
    }

    /** @return array{key: string, title: list<string>, role: list<string>, text: list<list<string>>, services: list<array{key: string, title: list<string>, text: list<string>}>} */
    private function industry(string $key): array
    {
        foreach ($this->industries as $industry) {
            if ($industry['key'] === $key) {
                return $industry;
            }
        }

        throw new \RuntimeException('Unknown industry ' . $key);
    }

    /** @return array{key: string, title: list<string>, text: list<string>} */
    private function service(string $key): array
    {
        foreach ($this->industries as $industry) {
            foreach ($industry['services'] as $service) {
                if ($service['key'] === $key) {
                    return $service;
                }
            }
        }

        throw new \RuntimeException('Unknown service ' . $key);
    }

    /** Ä as ae, like the domain names of the sample. */
    public static function slug(string $name): string
    {
        $name = strtr(mb_strtolower($name), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $latin = transliterator_transliterate('Any-Latin; Latin-ASCII', $name);

        return trim((string)preg_replace('/[^a-z0-9]+/', '-', is_string($latin) ? $latin : $name), '-');
    }
}
