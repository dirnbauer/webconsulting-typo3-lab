<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Localization\DateFormatter;

/**
 * The sample records of /desiderio/extensions/jobs as rows for DataHandler, read from
 * Resources/Private/Data/Content/jobs. Every record has a key; a relation names
 * the keys of its targets, because uids differ between installations.
 *
 * @phpstan-type Row array{table: string, fields: array<string, int|string>, relations: array<string, list<string>>, translations: array<int, array<string, string>>}
 */
final class SampleJobs
{
    public const string DIRECTORY = __DIR__ . '/../../../Resources/Private/Data/Content/jobs';

    public const string POSTING = 'tx_jobapplications_domain_model_posting';
    public const string CONTACT = 'tx_jobapplications_domain_model_contact';
    public const string LOCATION = 'tx_jobapplications_domain_model_location';
    public const string REQUIREMENT = 'tx_jobapplications_domain_model_locationrequirement';
    public const string STATUS = 'tx_jobapplications_domain_model_status';
    public const string APPLICATION = 'tx_jobapplications_domain_model_application';

    private const array LANGUAGES = [1 => 'de', 2 => 'zh', 3 => 'hu'];
    private const array LOCALES = ['en' => 'en-US', 'de' => 'de-AT', 'zh' => 'zh-CN', 'hu' => 'hu-HU'];

    /** @var array<string, array<string, mixed>> */
    private array $files = [];

    public function __construct(private readonly string $directory = self::DIRECTORY) {}

    /**
     * Targets before the records that name them.
     *
     * @return array<string, Row>
     */
    public function rows(): array
    {
        return $this->categories() + $this->places() + $this->contacts() + $this->postings() + $this->applications();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function postingSources(): array
    {
        $result = [];
        foreach (['austria', 'germany', 'switzerland', 'hungary', 'china'] as $country) {
            $result += $this->map('postings-' . $country, 'postings');
        }

        return $result;
    }

    /**
     * @return array<string, Row>
     */
    private function categories(): array
    {
        $title = ['en' => 'Industries', 'de' => 'Branchen', 'zh' => '行业', 'hu' => 'Iparágak'];
        $rows = ['category.industries' => self::row('sys_category', ['title' => $title])];
        foreach ($this->map('companies', 'industries') as $key => $name) {
            $rows['category.' . $key] = self::row('sys_category', ['title' => $name], [], ['parent' => ['category.industries']]);
        }

        return $rows;
    }

    /**
     * @return array<string, Row>
     */
    private function places(): array
    {
        $rows = [];
        foreach ($this->map('locations', 'locations') as $key => $place) {
            $isCity = $place['country'] !== '';
            $rows['location.' . $key] = self::row(
                self::LOCATION,
                ['name' => $place['name']] + ($isCity ? ['address_city' => $place['name']] : []) + (isset($place['region']) ? ['address_region' => $place['region']] : []),
                ['address_post_code' => (string)$place['postalCode'], 'address_country' => (string)$place['country']],
            );
        }
        foreach ($this->map('locations', 'requirements') as $key => $area) {
            $rows['requirement.' . $key] = self::row(self::REQUIREMENT, ['name' => $area['name']], ['type' => (string)$area['type']]);
        }

        return $rows;
    }

    /**
     * @return array<string, Row>
     */
    private function contacts(): array
    {
        $rows = [];
        foreach ($this->map('companies', 'companies') as $key => $company) {
            [$firstName, $lastName, $email, $phone] = array_map(strval(...), $company['contact']);
            $rows['contact.' . $key] = self::row(
                self::CONTACT,
                ['division' => $this->map('companies', 'contactDivision')],
                ['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email, 'phone' => $phone],
            );
        }

        return $rows;
    }

    /**
     * @return array<string, Row>
     */
    private function postings(): array
    {
        $companies = $this->map('companies', 'companies');
        $sources = $this->postingSources();
        uasort($sources, static fn(array $a, array $b): int => strcmp((string)$b['posted'], (string)$a['posted']));
        $rows = [];
        foreach ($sources as $key => $job) {
            $company = $companies[$job['company']];
            $note = $this->map('vocabulary', 'salaryNotes')[$job['note']];
            $sample = $this->map('vocabulary', 'sampleNote');
            $texts = [
                'title' => $job['title'],
                'division' => $this->map('vocabulary', 'divisions')[$job['division']],
                'career_level' => $this->map('vocabulary', 'careerLevels')[$job['careerLevel']],
                'terms_of_employment' => $this->terms($job),
                'company_description' => self::each(static fn(string $language): string => '<p>' . self::html($company['description'][$language]) . '</p>'),
                'job_description' => self::each(static fn(string $language): string => '<p>' . self::html($job['intro'][$language]) . '</p>'),
                'role_description' => self::each(static fn(string $language): string => self::list($job['tasks'][$language])),
                'skill_requirements' => self::each(static fn(string $language): string => self::list($job['profile'][$language])),
                'benefits' => self::each(fn(string $language): string => self::list(array_map(
                    fn(string $benefit): string => $this->map('vocabulary', 'benefits')[$benefit][$language],
                    $job['benefits'],
                ))),
                'required_documents' => $this->map('vocabulary', 'documents')[$job['documents']],
                'company_information' => self::each(static fn(string $language): string => '<p>' . self::html($note[$language]) . '</p><p>' . self::html($sample[$language]) . '</p>'),
            ];
            $fields = [
                'slug' => (string)$key,
                'date_posted' => (string)$job['posted'],
                'endtime' => (int)(new \DateTimeImmutable($job['until'] . ' 23:59:00', new \DateTimeZone('Europe/Vienna')))->getTimestamp(),
                'employment_type' => implode(',', $job['employmentType']),
                'base_salary' => (string)$job['salary'][0],
                'base_salary_max_value' => (string)$job['salary'][1],
                'salary_unit' => (string)$job['salary'][2],
                'homeoffice' => $job['remote'] === '' ? 0 : 1,
                'tx_desiderio_employer' => (string)$company['name'],
                'tx_desiderio_employer_website' => (string)$company['website'],
            ];
            $rows['posting.' . $key] = self::row(self::POSTING, $texts, $fields, [
                'locations' => array_map(static fn(string $place): string => 'location.' . $place, array_values($job['locations'])),
                'locationrequirements' => $job['remote'] === '' ? [] : ['requirement.' . $job['remote']],
                'contact' => ['contact.' . $job['company']],
                'categories' => ['category.' . $company['industry']],
            ]);
        }

        return $rows;
    }

    /**
     * @return array<string, Row>
     */
    private function applications(): array
    {
        $rows = [];
        foreach ($this->map('applications', 'statuses') as $key => $status) {
            $rows['status.' . $key] = self::row(self::STATUS, [], [
                'name' => (string)$status['name'],
                'is_new_status' => (int)$status['isNew'],
                'is_end_status' => (int)$status['isEnd'],
            ], ['followers' => array_map(static fn(string $next): string => 'status.' . $next, array_values($status['next']))]);
        }
        foreach ($this->map('applications', 'applications') as $key => $application) {
            $rows['application.' . $key] = self::row(self::APPLICATION, [], [
                'first_name' => (string)$application['firstName'],
                'last_name' => (string)$application['lastName'],
                'email' => $key . '@example.org',
                'phone' => (string)$application['phone'],
                'salary_expectation' => (string)$application['salary'],
                'earliest_date_of_joining' => (string)$application['start'],
                'message' => (string)$application['message'],
                'privacy_agreement' => 1,
            ], ['posting' => ['posting.' . $application['posting']], 'status' => ['status.' . $application['status']]]);
        }

        return $rows;
    }

    /**
     * "Permanent contract, from March 1, 2027" in every language.
     *
     * @param array<string, mixed> $job
     * @return array<string, string>
     */
    private function terms(array $job): array
    {
        $contract = $this->map('vocabulary', 'contracts')[$job['contract']];
        $pattern = $this->map('vocabulary', 'start');
        $start = new \DateTimeImmutable((string)$job['start'] . ' 12:00:00');

        return self::each(static fn(string $language): string => strtr($pattern[$language], [
            '{contract}' => $contract[$language],
            '{date}' => (new DateFormatter())->format($start, 'LONGDATE', self::LOCALES[$language]),
        ]));
    }

    /**
     * @param array<string, array<string, string>> $texts field => language => text
     * @param array<string, int|string> $fields the same in every language
     * @param array<string, list<string>> $relations field => keys
     * @return Row
     */
    private static function row(string $table, array $texts, array $fields = [], array $relations = []): array
    {
        $translations = [];
        foreach ($texts === [] ? [] : self::LANGUAGES as $id => $language) {
            $translations[$id] = array_map(static fn(array $text): string => $text[$language], $texts);
        }

        return [
            'table' => $table,
            'fields' => array_map(static fn(array $text): string => $text['en'], $texts) + $fields,
            'relations' => $relations,
            'translations' => $translations,
        ];
    }

    /**
     * @param \Closure(string): string $text
     * @return array<string, string>
     */
    private static function each(\Closure $text): array
    {
        return array_combine(array_keys(self::LOCALES), array_map($text, array_keys(self::LOCALES)));
    }

    /**
     * @param array<string> $items
     */
    private static function list(array $items): string
    {
        return '<ul>' . implode('', array_map(static fn(string $item): string => '<li>' . self::html($item) . '</li>', $items)) . '</ul>';
    }

    private static function html(string $text): string
    {
        return htmlspecialchars($text, ENT_NOQUOTES);
    }

    /**
     * @return array<string, mixed>
     */
    private function map(string $file, string $key): array
    {
        $this->files[$file] ??= (array)Yaml::parseFile($this->directory . '/' . $file . '.yaml');
        $value = $this->files[$file][$key] ?? null;

        return is_array($value) ? $value : throw new \RuntimeException(sprintf('%s.yaml has no "%s".', $file, $key), 1797800101);
    }
}
