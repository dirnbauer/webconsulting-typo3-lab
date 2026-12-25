<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The UI and the API share the same allowlist. Only administrators can add Solr fields.
 *
 * @phpstan-type Dataset array{type: string, label: string, fields: array<string, string>, pageType?: int, items?: string}
 */
final readonly class Catalog
{
    public const string PATH = '/open-data/v1/';
    public const array FORMATS = ['json' => 'application/json', 'csv' => 'text/csv', 'xml' => 'application/xml'];

    public function __construct(private ExtensionConfiguration $configuration) {}

    public static function enabled(Site $site): bool
    {
        return $site->getSettings()->get('openData.enabled') === true;
    }

    public static function limit(Site $site): int
    {
        return max(1, (int)$site->getSettings()->get('openData.requestsPerMinute', 60));
    }

    /** @return list<string> */
    public static function formats(Site $site): array
    {
        return array_values(array_intersect(array_keys(self::FORMATS), (array)$site->getSettings()->get('openData.formats')));
    }

    /** @return array<string, Dataset> */
    public function datasets(Site $site, SiteLanguage $language): array
    {
        $path = (string)$this->configuration->get('webcon_open_data', 'catalogFile');
        if (!preg_match('~^EXT:[a-z0-9_]+/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.ya?ml$~D', $path)) {
            throw new \UnexpectedValueException('The Open Data catalogue must be an EXT path to a YAML file.');
        }
        $definitions = Yaml::parseFile(GeneralUtility::getFileAbsFileName($path));
        $datasets = [];
        foreach ((array)$site->getSettings()->get('openData.endpoints') as $name) {
            $datasets[$name] = self::dataset($name, $definitions[$name] ?? [], $language->getLocale()->getLanguageCode());
        }
        return $datasets;
    }

    /**
     * @param array<string, mixed> $definition
     * @return Dataset
     */
    public static function dataset(string $name, array $definition, string $locale): array
    {
        $type = $definition['type'] ?? '';
        $fields = $definition['fields'] ?? [];
        // Raw Solr queries, field aliases, transformers and wildcards are not field names.
        if (!preg_match('/^[a-z][a-z0-9_-]{0,62}$/D', $name) || !is_string($type) || !preg_match('/^[a-z][a-z0-9_]*$/D', $type)
            || in_array($type, ['fe_users', 'be_users', 'tx_webconopendata_token'], true) || !is_array($fields) || !$fields) {
            throw new \UnexpectedValueException('Invalid Open Data dataset configuration.');
        }
        foreach ($fields as $column => $field) {
            if (!is_string($column) || !preg_match('/^[a-z][a-zA-Z0-9_]*$/D', $column)
                || !is_string($field) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/D', $field)
                || (str_starts_with($field, 'openData') && $field !== 'openDataPageType_intS')
                || in_array($field, ['access', 'id', 'variantId', 'siteHash', 'typo3Context', 'rootline', 'endtime'], true)) {
                throw new \UnexpectedValueException('Invalid Open Data column mapping.');
            }
        }
        $label = (string)($definition['labels'][$locale] ?? $definition['labels']['en'] ?? $name);
        $dataset = compact('type', 'label', 'fields');
        if (isset($definition['pageType'])) {
            if ($type !== 'pages' || !is_int($definition['pageType']) || $definition['pageType'] <= 0) {
                throw new \UnexpectedValueException('Only a positive page type can restrict a pages dataset.');
            }
            $dataset['pageType'] = $definition['pageType'];
        }
        if (isset($definition['items'])) {
            if ($type !== 'pages' || !is_string($definition['items']) || !preg_match('/^openData[A-Z][a-zA-Z0-9]*_stringM$/D', $definition['items'])) {
                throw new \UnexpectedValueException('Expected an Open Data item collection on a public page.');
            }
            $dataset['items'] = $definition['items'];
        }
        return $dataset;
    }
}
