<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ContentAudit;

use Symfony\Component\Yaml\Yaml;

/**
 * The content canon: limits, facts, forbidden phrases, spelling and address
 * rules, read from Resources/Private/Data/Content/canon.yaml.
 *
 * A second file beside it, canon.local.yaml (git-ignored, same format), is
 * merged in when it exists: rules that must not be published themselves,
 * such as patterns that name real streets or telephone numbers, live there.
 * Lists are appended, maps merged key by key, a scalar of the local file wins.
 *
 * Only reads and normalises. CanonChecker applies it.
 */
final readonly class Canon
{
    public const DEFAULT_PATH = __DIR__ . '/../../Resources/Private/Data/Content/canon.yaml';

    /**
     * @param array<string, array<string, int>> $hardLimits
     * @param array<string, array<string, int>> $softLimits
     * @param array<string, array<string, int|float>> $pageLimits
     * @param list<array{pattern: string, message: string, sites: list<string>, skip_legal: bool}> $forbidden
     * @param list<string> $bannedHard
     * @param list<string> $bannedSoft
     * @param list<string> $leftovers
     * @param array<string, string> $spellingUk
     * @param list<string> $properNames names that keep their own spelling (products, plugins)
     * @param array<string, array{root: int, language: string, address: string}> $sites
     * @param array<string, string> $address
     * @param array<string, array<string, string>> $glossary
     * @param list<array{payload: string, record: string, field: string, text: string, language: string, rules: list<string>}> $quotedCopy
     *        faithful quotations of third-party text whose listed rule groups are waived (see quotedRules())
     */
    public function __construct(
        public array $hardLimits,
        public array $softLimits,
        public array $pageLimits,
        public array $forbidden,
        public array $bannedHard,
        public array $bannedSoft,
        public array $leftovers,
        public array $spellingUk,
        public array $properNames,
        public array $sites,
        public array $address,
        public array $glossary,
        public array $quotedCopy = [],
    ) {}

    /**
     * @param string|null $localPath the local addition; null: `<name>.local.yaml` beside $path, '' for none
     */
    public static function fromFile(string $path = self::DEFAULT_PATH, ?string $localPath = null): self
    {
        $data = Yaml::parseFile($path);
        if (!is_array($data)) {
            throw new \InvalidArgumentException(sprintf('Canon %s is not a YAML map.', $path), 1790000001);
        }

        $localPath ??= self::localPathFor($path);
        if ($localPath !== '' && is_file($localPath)) {
            $local = Yaml::parseFile($localPath);
            if ($local !== null && !is_array($local)) {
                throw new \InvalidArgumentException(sprintf('Canon %s is not a YAML map.', $localPath), 1790000004);
            }
            $data = self::merge($data, $local ?? []);
        }

        return self::fromArray($data, dirname($path));
    }

    public static function localPathFor(string $path): string
    {
        return (string)preg_replace('/\.ya?ml$/', '', $path) . '.local.yaml';
    }

    /**
     * Lists are appended, maps merged key by key, anything else of $local wins;
     * an empty list or map in $local changes nothing.
     *
     * @param array<mixed> $base
     * @param array<mixed> $local
     * @return array<mixed>
     */
    public static function merge(array $base, array $local): array
    {
        foreach ($local as $key => $value) {
            if (!array_key_exists($key, $base)) {
                $base[$key] = $value;
            } elseif ($value === [] && is_array($base[$key])) {
                continue;
            } elseif (is_array($value) && is_array($base[$key]) && array_is_list($value) && array_is_list($base[$key])) {
                $base[$key] = [...$base[$key], ...$value];
            } elseif (is_array($value) && is_array($base[$key]) && !array_is_list($value) && !array_is_list($base[$key])) {
                $base[$key] = self::merge($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    /**
     * @param array<mixed> $data
     * @param string $directory where the files of `quoted_copy` are, relative to it
     */
    public static function fromArray(array $data, string $directory = ''): self
    {
        $limits = self::map($data['limits'] ?? []);

        $forbidden = [];
        foreach (self::list($data['forbidden'] ?? []) as $rule) {
            $rule = self::map($rule);
            $forbidden[] = [
                'pattern' => self::string($rule['pattern'] ?? ''),
                'message' => self::string($rule['message'] ?? ''),
                'sites' => array_map(self::string(...), self::list($rule['sites'] ?? [])),
                'skip_legal' => (bool)self::scalar($rule['skip_legal'] ?? false),
            ];
        }

        $sites = [];
        foreach (self::map($data['sites'] ?? []) as $key => $site) {
            $site = self::map($site);
            $sites[(string)$key] = [
                'root' => (int)self::scalar($site['root'] ?? 0),
                'language' => self::string($site['language'] ?? 'en'),
                'address' => self::string($site['address'] ?? ''),
            ];
        }

        $glossary = [];
        foreach (self::map($data['glossary'] ?? []) as $language => $terms) {
            $glossary[(string)$language] = self::stringMap($terms);
        }
        $banned = self::map($data['banned'] ?? []);

        return new self(
            hardLimits: self::limitMap($limits['hard'] ?? []),
            softLimits: self::limitMap($limits['soft'] ?? []),
            pageLimits: self::pageLimitMap($limits['page'] ?? []),
            forbidden: $forbidden,
            bannedHard: array_map(self::string(...), self::list($banned['hard'] ?? [])),
            bannedSoft: array_map(self::string(...), self::list($banned['soft'] ?? [])),
            leftovers: array_map(self::string(...), self::list($data['leftovers'] ?? [])),
            spellingUk: self::stringMap($data['spelling_uk'] ?? []),
            properNames: array_map(self::string(...), self::list($data['proper_names'] ?? [])),
            sites: $sites,
            address: self::stringMap($data['address'] ?? []),
            glossary: $glossary,
            quotedCopy: self::quotedCopy(array_map(self::string(...), self::list($data['quoted_copy'] ?? [])), $directory),
        );
    }

    /**
     * Rule groups waived for this text: `limits` (length, words, sentence
     * length) and `address` (the German form of address). Only for an exact
     * quotation listed in a `quoted_copy` file: a payload check names the
     * record key and field as well; the audit of the live database, which
     * has no payload keys, matches the text and the language.
     *
     * @return list<string>
     */
    public function quotedRules(string $text, string $language, ?string $record = null, ?string $field = null): array
    {
        $plain = trim(CopyMetrics::plainText($text));
        $rules = [];
        foreach ($this->quotedCopy as $entry) {
            if ($entry['language'] !== $language || trim(CopyMetrics::plainText($entry['text'])) !== $plain) {
                continue;
            }
            if ($record !== null && ($entry['record'] !== $record || $entry['field'] !== $field)) {
                continue;
            }
            array_push($rules, ...$entry['rules']);
        }

        return array_values(array_unique($rules));
    }

    /**
     * @param list<string> $files relative to $directory
     * @return list<array{payload: string, record: string, field: string, text: string, language: string, rules: list<string>}>
     */
    private static function quotedCopy(array $files, string $directory): array
    {
        $entries = [];
        foreach ($files as $file) {
            $path = $directory . '/' . $file;
            $data = is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
            if (!is_array($data) || !is_array($data['entries'] ?? null)) {
                throw new \InvalidArgumentException(sprintf('quoted_copy file %s is missing or has no "entries".', $file), 1790000002);
            }
            foreach ($data['entries'] as $entry) {
                $entry = self::map($entry);
                $rules = array_values(array_intersect(array_map(self::string(...), self::list($entry['rules'] ?? [])), ['limits', 'address']));
                if ($rules === [] || self::string($entry['text'] ?? '') === '') {
                    throw new \InvalidArgumentException(sprintf('quoted_copy file %s: every entry needs a text and the rules it waives (limits, address).', $file), 1790000003);
                }
                $entries[] = [
                    'payload' => self::string($entry['payload'] ?? ''),
                    'record' => self::string($entry['record'] ?? ''),
                    'field' => self::string($entry['field'] ?? ''),
                    'text' => self::string($entry['text'] ?? ''),
                    'language' => self::string($entry['language'] ?? 'en'),
                    'rules' => $rules,
                ];
            }
        }

        return $entries;
    }

    /**
     * @return array{root: int, language: string, address: string}|null
     */
    public function site(string $key): ?array
    {
        return $this->sites[$key] ?? null;
    }

    public function siteKeyForRoot(int $root): ?string
    {
        foreach ($this->sites as $key => $site) {
            if ($site['root'] === $root) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @return array<string, array<string, int>>
     */
    private static function limitMap(mixed $value): array
    {
        $result = [];
        foreach (self::map($value) as $role => $limits) {
            foreach (self::map($limits) as $name => $limit) {
                $result[(string)$role][(string)$name] = (int)self::scalar($limit);
            }
        }

        return $result;
    }

    /**
     * @return array<string, array<string, int|float>>
     */
    private static function pageLimitMap(mixed $value): array
    {
        $result = [];
        foreach (self::map($value) as $metric => $byLanguage) {
            foreach (self::map($byLanguage) as $language => $limit) {
                $limit = self::scalar($limit);
                $result[(string)$metric][(string)$language] = is_float($limit) ? $limit : (int)$limit;
            }
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private static function stringMap(mixed $value): array
    {
        $result = [];
        foreach (self::map($value) as $key => $item) {
            $result[(string)$key] = self::string($item);
        }

        return $result;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return list<mixed>
     */
    private static function list(mixed $value): array
    {
        return is_array($value) ? array_values($value) : [];
    }

    private static function string(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }

    private static function scalar(mixed $value): int|float|string|bool
    {
        return is_scalar($value) ? $value : 0;
    }
}
