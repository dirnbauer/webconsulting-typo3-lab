<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

use TYPO3\CMS\Core\Database\ConnectionPool;

final readonly class Catalog
{
    public const ENTRY = 'tx_sitepackage_research';
    public const TOPIC = self::ENTRY . 'topic';
    public const INSTITUTION = self::ENTRY . 'institution';
    public const GUIDE_SLUG = '/extensions/forschungsdatenbank';
    public const SLUG = self::GUIDE_SLUG . '/forschungsatlas';
    public const PREVIOUS_SLUG = '/resources/forschungsatlas';
    public const TYPES = ['project' => 'briefcase', 'paper' => 'book-open'];

    public function __construct(private ConnectionPool $pool) {}

    public function guidePid(): int
    {
        return $this->pageId(1068, self::GUIDE_SLUG);
    }

    public function resourcePid(string $slug): int
    {
        return $this->pageId($this->pageId(505, '/resources'), $slug);
    }

    public function pid(): int
    {
        // A rolling release serves the old tree until the database move commits.
        return $this->pageId($this->guidePid(), self::SLUG) ?: $this->resourcePid(self::PREVIOUS_SLUG);
    }

    public function pageId(int $parent, string $slug): int
    {
        if (!$parent) {
            return 0;
        }
        return (int)$this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'pid' => $parent, 'slug' => $slug, 'deleted' => 0, 'sys_language_uid' => 0, 't3ver_wsid' => 0,
        ])->fetchOne();
    }

    /**
     * Fetch only the current Solr page, rechecking publication state.
     *
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function entries(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $query = $this->pool->getQueryBuilderForTable(self::ENTRY);
        return array_column($query->select('*')->from(self::ENTRY)->where(
            $query->expr()->in('uid', $query->createNamedParameter($ids, \TYPO3\CMS\Core\Database\Connection::PARAM_INT_ARRAY)),
            $query->expr()->eq('pid', $query->createNamedParameter($this->pid())),
            $query->expr()->eq('hidden', 0),
            $query->expr()->eq('deleted', 0),
        )->executeQuery()->fetchAllAssociative(), null, 'uid');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function records(string $table): array
    {
        $pid = $this->pid();
        if (!$pid) {
            return [];
        }
        $where = ['pid' => $pid, 'deleted' => 0];
        if ($table === self::ENTRY) {
            $where['hidden'] = 0;
        }
        return array_column($this->pool->getConnectionForTable($table)
            ->select(['*'], $table, $where)->fetchAllAssociative(), null, 'uid');
    }
}
