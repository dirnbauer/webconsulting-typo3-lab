<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Search;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * The 100 sample entries behind "Frequent searches" while no visitor search
 * is recorded. Every term finds results on its site in that language.
 */
final readonly class SampleSearches
{
    private const string FILE = __DIR__ . '/../../Resources/Private/Data/Search/frequent-searches.json';

    public function __construct(private ConnectionPool $pool, private SiteFinder $sites) {}

    /** @return array<string, array<string, list<array{term: string, count: int, results: int}>>> site => language => terms */
    public static function catalogue(): array
    {
        return json_decode((string)file_get_contents(self::FILE), true, 8, JSON_THROW_ON_ERROR);
    }

    /** @return list<array{pid: int, root_pid: int, language: int, keywords: string, num_found: int}> */
    public function rows(): array
    {
        $catalogue = self::catalogue();
        $rows = [];
        foreach ($this->sites->getAllSites() as $site) {
            $languages = $catalogue[$site->getIdentifier()] ?? [];
            $settings = $site->getSettings();
            $page = $site->getRootPageId();
            foreach (['desiderio.search.targetPageId', 'astryx.search.targetPageId'] as $setting) {
                if ($settings->has($setting) && (int)$settings->get($setting) > 0) {
                    $page = (int)$settings->get($setting);
                }
            }
            foreach ($site->getLanguages() as $language) {
                foreach ($languages[$language->getLocale()->getLanguageCode()] ?? [] as $entry) {
                    for ($i = 0; $i < $entry['count']; $i++) {
                        $rows[] = [
                            'pid' => $page,
                            'root_pid' => $site->getRootPageId(),
                            'language' => $language->getLanguageId(),
                            'keywords' => $entry['term'],
                            'num_found' => $entry['results'],
                        ];
                    }
                }
            }
        }
        return $rows;
    }

    /**
     * Brings the sample entries in line with the catalogue, or removes them.
     * Their dates move along, so EXT:solr's 30-day reports keep showing them.
     *
     * @return bool whether entries were added or removed
     */
    public function sync(bool $wanted, int $now): bool
    {
        $table = SearchStatisticsPolicy::TABLE;
        $db = $this->pool->getConnectionForTable($table);
        $marker = ['parameters' => SearchStatisticsPolicy::SAMPLE];
        $rows = $wanted ? $this->rows() : [];
        $stored = array_map(
            static fn(array $row): string => implode('|', $row),
            $db->select(['pid', 'root_pid', 'language', 'keywords', 'num_found'], $table, $marker, [], ['uid' => 'ASC'])->fetchAllNumeric(),
        );
        if ($stored === array_map(static fn(array $row): string => implode('|', $row), $rows)) {
            if ($rows !== []) {
                $db->executeStatement("UPDATE $table SET tstamp = ? - MOD(uid, 20) * 86400 WHERE parameters = ?", [$now, SearchStatisticsPolicy::SAMPLE]);
            }
            return false;
        }
        $db->transactional(static function ($db) use ($table, $marker, $rows, $now): void {
            $db->delete($table, $marker);
            foreach ($rows as $i => $row) {
                $db->insert($table, $row + $marker + ['tstamp' => $now - ($i % 20) * 86400, 'filters' => serialize([]), 'page' => 1]);
            }
        });
        return true;
    }
}
