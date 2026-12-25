<?php

declare(strict_types=1);

namespace Webconsulting\WebconJobapplications;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Pagination\QueryBuilderPaginator;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

final readonly class ApplicationRepository
{
    private const PREFIX = 'tx_jobapplications_domain_model_';
    public const TABLE = self::PREFIX . 'application';
    public const STATUS = self::PREFIX . 'status';

    public function __construct(private ConnectionPool $pool) {}

    /** Use the same access scope for totals, filter choices, individual records and downloads. */
    private function applications(BackendUserAuthentication $user, ?int $onlyUid = null): QueryBuilder
    {
        $query = $this->pool->getQueryBuilderForTable(self::TABLE);
        // Keep applications visible when a related posting expires or a contact is deleted.
        $query->getRestrictions()->removeAll();
        $expr = $query->expr();
        $query->from(self::TABLE, 'a')
            ->where($expr->eq('a.t3ver_wsid', 0), $expr->eq('a.t3ver_oid', 0));
        foreach ([
            ['a', 'posting', 'p'],
            ['p', 'contact', 'c'],
            ['a', 'status', 's'],
        ] as [$source, $field, $alias]) {
            $query->leftJoin($source, self::PREFIX . $field, $alias, (string)$expr->and(
                $expr->eq($source . '.' . $field, $query->quoteIdentifier($alias . '.uid')),
                $expr->eq($alias . '.deleted', 0),
                $expr->eq($alias . '.t3ver_wsid', 0),
            ));
        }

        if (!$user->isAdmin()) {
            $scope = $this->pool->getQueryBuilderForTable(self::TABLE);
            $scope->getRestrictions()->removeAll();
            $scope->select('pid', 'sys_language_uid')->distinct()->from(self::TABLE)
                ->where($scope->expr()->eq('t3ver_wsid', 0), $scope->expr()->eq('t3ver_oid', 0));
            if ($onlyUid !== null) {
                $scope->andWhere($scope->expr()->eq('uid', $onlyUid));
            }
            $folders = $scope->executeQuery()->fetchAllAssociative();
            $allowed = [];
            $pageAccess = [];
            $permissions = $user->getPagePermsClause(Permission::PAGE_SHOW);
            foreach ($folders as $folder) {
                $pid = (int)$folder['pid'];
                $language = (int)$folder['sys_language_uid'];
                if (!$user->checkLanguageAccess($language)) {
                    continue;
                }
                $pageAccess[$pid] ??= (bool)BackendUtility::readPageAccess($pid, $permissions);
                if ($pageAccess[$pid]) {
                    $allowed[] = $expr->and($expr->eq('a.pid', $pid), $expr->eq('a.sys_language_uid', $language));
                }
            }
            $query->andWhere($allowed ? $expr->or(...$allowed) : '1=0');
        }
        return $query;
    }

    /** @return array{paginator: QueryBuilderPaginator, totals: array<string, int>, options: array<string, array<int, string>>, mine: ?int} */
    public function inbox(BackendUserAuthentication $user, Filters $filters): array
    {
        $query = $this->applications($user);
        $expr = $query->expr();
        // Only offer related records that actually occur in this user's inbox.
        $options = [
            'posting' => (clone $query)->select('p.uid', 'p.title AS label')->distinct()
                ->andWhere($expr->isNotNull('p.uid'))->orderBy('p.title')->executeQuery()->fetchAllKeyValue(),
            'status' => (clone $query)->select('s.uid', 's.name')->distinct()
                ->andWhere($expr->isNotNull('s.uid'))->orderBy('s.uid')->executeQuery()->fetchAllKeyValue(),
            'contact' => [],
        ];
        $contacts = (clone $query)->select('c.uid', 'c.first_name', 'c.last_name', 'c.be_user')->distinct()
            ->andWhere($expr->isNotNull('c.uid'))->orderBy('c.last_name')->executeQuery();
        $mine = null;
        foreach ($contacts->iterateAssociative() as $contact) {
            $options['contact'][$contact['uid']] = trim($contact['first_name'] . ' ' . $contact['last_name']);
            if ($contact['be_user'] && (int)$contact['be_user'] === (int)($user->user['uid'] ?? 0)) {
                $mine = (int)$contact['uid'];
            }
        }

        foreach (['posting' => 'a.posting', 'contact' => 'c.uid', 'status' => 'a.status'] as $key => $field) {
            if ($filters->$key !== 0) {
                $query->andWhere($expr->eq($field, max(0, $filters->$key)));
            }
        }
        foreach (preg_split('/\s+/u', $filters->q, 6, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $matches = [];
            foreach (['a.first_name', 'a.last_name', 'a.email', 'p.title'] as $field) {
                $matches[] = $expr->like($field, $query->createNamedParameter('%' . $query->escapeLikeWildcards($word) . '%'));
            }
            $query->andWhere($expr->or(...$matches));
        }

        $totals = array_fill_keys(Filters::VIEWS, 0);
        $groups = (clone $query)->select('a.archived', 's.is_new_status', 's.is_end_status')
            ->addSelectLiteral('COUNT(*) AS amount')->groupBy('a.archived', 's.is_new_status', 's.is_end_status')
            ->executeQuery();
        foreach ($groups->iterateAssociative() as $group) {
            if (!$group['archived']) {
                $totals['inbox'] += (int)$group['amount'];
            }
            $totals[self::stage($group)] += (int)$group['amount'];
        }

        $query->andWhere($expr->eq('a.archived', (int)($filters->view === 'archive')));
        if ($filters->view === 'new') {
            $query->andWhere($expr->eq('s.is_new_status', 1));
        } elseif ($filters->view === 'closed') {
            $query->andWhere($expr->eq('s.is_end_status', 1), $expr->eq('s.is_new_status', 0));
        } elseif ($filters->view === 'ongoing') {
            $query->andWhere($expr->or($expr->isNull('s.uid'), $expr->and(
                $expr->eq('s.is_new_status', 0), $expr->eq('s.is_end_status', 0),
            )));
        }
        $query->select('a.uid', 'a.first_name', 'a.last_name', 'a.email', 'a.crdate', 'a.posting',
            'a.archived', 'a.pid', 'a.status', 'p.title', 'p.division', 'c.first_name AS contactFirst',
            'c.last_name AS contactLast', 's.name AS statusName', 's.is_new_status', 's.is_end_status')
            ->orderBy(Filters::COLUMNS[$filters->sort], $filters->direction)
            ->addOrderBy('a.uid', $filters->direction);
        $paginator = new QueryBuilderPaginator($query, $filters->page, 10);
        return compact('paginator', 'totals', 'options', 'mine');
    }

    /** @param array<string, mixed> $row */
    public static function stage(array $row): string
    {
        return match (true) {
            (bool)$row['archived'] => 'archive',
            (bool)$row['is_new_status'] => 'new',
            (bool)$row['is_end_status'] => 'closed',
            default => 'ongoing',
        };
    }

    /** @return array<string, mixed>|false */
    public function find(BackendUserAuthentication $user, int $uid): array|false
    {
        $query = $this->applications($user, $uid);
        return $query->select('a.*', 'p.title', 'p.division', 'c.first_name AS contactFirst',
            'c.last_name AS contactLast', 's.name AS statusName', 's.is_new_status', 's.is_end_status')
            ->andWhere($query->expr()->eq('a.uid', $uid))->executeQuery()->fetchAssociative();
    }

    /** @return array<int, array<int, string>> Allowed successors indexed by current status. */
    public function transitions(): array
    {
        $query = $this->pool->getQueryBuilderForTable(self::STATUS);
        $query->getRestrictions()->add(new WorkspaceRestriction());
        $relations = $query->select('m.uid_local', 's.uid', 's.name')->from(self::STATUS, 's')
            ->join('s', self::STATUS . '_mm', 'm', $query->expr()->eq('m.uid_foreign', $query->quoteIdentifier('s.uid')))
            ->orderBy('m.sorting')->executeQuery();
        $result = [];
        foreach ($relations->iterateAssociative() as $relation) {
            $result[$relation['uid_local']][$relation['uid']] = $relation['name'];
        }
        return $result;
    }

    /** @return list<array<string, mixed>> */
    public function statuses(): array
    {
        $query = $this->pool->getQueryBuilderForTable(self::STATUS);
        $query->getRestrictions()->add(new WorkspaceRestriction());
        return $query->select('uid', 'pid', 'name', 'is_new_status', 'is_end_status')
            ->from(self::STATUS)->orderBy('pid')->addOrderBy('uid')->executeQuery()->fetchAllAssociative();
    }

    /** @param array<string, mixed> $row */
    public function change(array $row, string $action, int $status): bool
    {
        $changes = match ($action) {
            'archive' => !$row['archived'] ? ['archived' => 1] : [],
            'restore' => $row['archived'] ? ['archived' => 0] : [],
            'status' => !$row['archived'] && isset($this->transitions()[$row['status']][$status])
                ? ['status' => $status] : [],
            default => [],
        };
        if (!$changes) {
            return false;
        }
        // Compare both workflow fields to prevent simultaneous reviews from overwriting one another.
        return $this->pool->getConnectionForTable(self::TABLE)->update(
            self::TABLE,
            $changes + ['tstamp' => time()],
            ['uid' => $row['uid'], 'pid' => $row['pid'], 't3ver_wsid' => 0,
                'status' => $row['status'], 'archived' => $row['archived']],
        ) === 1;
    }
}
