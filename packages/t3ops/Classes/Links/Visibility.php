<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\{DeletedRestriction, FrontendGroupRestriction, WorkspaceRestriction};
use TYPO3\CMS\Core\Site\{Entity\Site, SiteFinder};

final readonly class Visibility
{
    public function __construct(private ConnectionPool $pool, private SiteFinder $sites) {}

    public function query(string $table): QueryBuilder
    {
        $qb = $this->pool->getQueryBuilderForTable($table);
        // Default restrictions already exclude deleted, hidden, future and expired records.
        $qb->getRestrictions()->add(new FrontendGroupRestriction([0, -1]))->add(new WorkspaceRestriction(0));
        return $qb;
    }

    public function pageIds(Site $site): array
    {
        $root = $site->getRootPageId();
        $otherRoots = [];
        foreach ($this->sites->getAllSites() as $candidate) {
            if ($candidate->getRootPageId() !== $root) {
                $otherRoots[$candidate->getRootPageId()] = true;
            }
        }
        $ids = $seen = [];
        $queue = [$root];
        $field = 'uid';
        while ($queue) {
            $next = [];
            foreach (array_chunk($queue, 500) as $chunk) {
                $all = $this->pool->getQueryBuilderForTable('pages');
                $all->getRestrictions()->removeAll()->add(new DeletedRestriction())->add(new WorkspaceRestriction(0));
                $rows = $this->pages($all, $field, $chunk);
                $public = $this->pages($this->query('pages'), $field, $chunk);
                foreach ($rows as $uid => $closesSubpages) {
                    if (isset($otherRoots[$uid]) || isset($seen[$uid])) {
                        continue;
                    }
                    $seen[$uid] = true;
                    if (isset($public[$uid])) {
                        $ids[] = $uid;
                    } elseif ($closesSubpages) {
                        continue;
                    }
                    // TYPO3 keeps the pages below a hidden or restricted page online, unless "extend to subpages" is set.
                    $next[] = $uid;
                    if (count($seen) > 50000) {
                        throw new \RuntimeException('Site exceeds the 50,000-page scan bound.');
                    }
                }
            }
            $field = 'pid';
            $queue = $next;
        }
        return $ids;
    }

    /** @return array<int, bool> page id => does it close the pages below as well? */
    private function pages(QueryBuilder $qb, string $field, array $values): array
    {
        return array_map('boolval', $qb->select('uid', 'extendToSubpages')->from('pages')->where(
            $qb->expr()->in($field, $qb->createNamedParameter($values, ArrayParameterType::INTEGER)),
            $qb->expr()->eq('sys_language_uid', 0)
        )->executeQuery()->fetchAllKeyValue());
    }

    public function records(string $table, array $pages): iterable
    {
        foreach (array_chunk($pages, 500) as $chunk) {
            $qb = $this->query($table);
            $ids = $qb->createNamedParameter($chunk, ArrayParameterType::INTEGER);
            $where = $table === 'pages' ? $qb->expr()->or($qb->expr()->in('uid', $ids),
                $qb->expr()->in('l10n_parent', $qb->createNamedParameter($chunk, ArrayParameterType::INTEGER))) : $qb->expr()->in('pid', $ids);
            $rows = $qb->select('*')->from($table)->where($where)->executeQuery();
            foreach ($rows->iterateAssociative() as $row) {
                if ((int)($row['t3ver_wsid'] ?? 0) === 0 && (int)($row['t3ver_state'] ?? 0) <= 0) {
                    yield $row;
                }
            }
        }
    }

    /** An image or a related link belongs to another record. Without that record, or while it is hidden, no visitor sees it. */
    public function shown(string $table, array $row, int $depth = 0): bool
    {
        $child = false;
        foreach ($GLOBALS['TCA'] as $owner => $tca) {
            foreach ($tca['columns'] ?? [] as $column) {
                $config = $column['config'] ?? [];
                if (($config['foreign_table'] ?? '') !== $table || !isset($config['foreign_field'])) {
                    continue;
                }
                $uid = (int)($row[$config['foreign_field']] ?? 0);
                if ($uid <= 0 || ($row[$config['foreign_table_field'] ?? ''] ?? $owner) !== $owner) {
                    // Content elements also stand alone. Records that editors never see in a list do not.
                    $child = $child || !empty($GLOBALS['TCA'][$table]['ctrl']['hideTable']);
                    continue;
                }
                $child = true;
                $parent = $this->destination($owner, $uid);
                if ($parent && ($depth > 9 || $this->shown($owner, $parent, $depth + 1))) {
                    return true;
                }
            }
        }
        return !$child;
    }

    public function destination(string $table, int $uid): ?array
    {
        $qb = $this->query($table);
        $row = $qb->select('*')->from($table)->where($qb->expr()->eq('uid', $qb->createNamedParameter($uid)))->executeQuery()->fetchAssociative();
        if (!$row || (int)($row['t3ver_wsid'] ?? 0) !== 0 || (int)($row['t3ver_state'] ?? 0) > 0) {
            return null;
        }
        return $row;
    }
}
