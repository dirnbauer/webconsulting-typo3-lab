<?php

declare(strict_types=1);

namespace Webconsulting\WebconSecureDownloads;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;
use Leuchtfeuer\SecureDownloads\Domain\Repository\LogRepository;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

final readonly class DownloadLog
{
    private const PAGE_SIZE = 20;

    public function __construct(private ConnectionPool $pool) {}

    /**
     * @param list<int|string> $fileIds
     * @return array<int, int>
     */
    public function countsByFile(array $fileIds): array
    {
        if (!$fileIds) {
            return [];
        }
        $query = $this->pool->getQueryBuilderForTable(LogRepository::TABLENAME);
        return array_map('intval', $query->select('file_id')->addSelectLiteral('COUNT(*) AS downloads')
            ->from(LogRepository::TABLENAME)
            ->where($query->expr()->in('file_id', $query->createNamedParameter(array_map('strval', $fileIds), ArrayParameterType::STRING)))
            ->groupBy('file_id')->executeQuery()->fetchAllKeyValue());
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function read(int $pageId, int $fileId, array $params, bool $showNames): array
    {
        $scope = $this->pool->getQueryBuilderForTable(LogRepository::TABLENAME);
        $scope->from(LogRepository::TABLENAME);
        if ($pageId !== 0) {
            $scope->where($scope->expr()->eq('page', $scope->createNamedParameter($pageId, ParameterType::INTEGER)));
        }

        if ($fileId > 0) {
            $scope->andWhere($scope->expr()->eq('file_id', $scope->createNamedParameter((string)$fileId)));
        }
        $types = (clone $scope)->select('media_type')->groupBy('media_type')->orderBy('media_type')
            ->executeQuery()->fetchFirstColumn();
        if (!$types) {
            return ['hasHistory' => false];
        }
        $users = $this->users($scope, $showNames);
        $filter = [
            'viewer' => (int)($params['viewer'] ?? 0),
            'mime' => is_string($params['mime'] ?? null) ? $params['mime'] : '',
            'from' => is_string($params['from'] ?? null) ? $params['from'] : '',
            'until' => is_string($params['until'] ?? null) ? $params['until'] : '',
        ];
        $query = clone $scope;
        if ($filter['mime'] !== '') {
            $query->andWhere($query->expr()->eq('media_type', $query->createNamedParameter($filter['mime'])));
        }
        if ($filter['viewer'] === -1) {
            $query->andWhere($query->expr()->gt('user', 0));
        } elseif ($filter['viewer'] === -2 || $filter['viewer'] > 0) {
            $query->andWhere($query->expr()->eq('user', $query->createNamedParameter(max(0, $filter['viewer']), ParameterType::INTEGER)));
        }
        $from = self::minute($filter['from']);
        $until = self::minute($filter['until']);
        $invalid = ($filter['from'] !== '' && $from === null)
            || ($filter['until'] !== '' && $until === null)
            || ($from !== null && $until !== null && $until < $from);
        if ($invalid) {
            return [
                'hasHistory' => true,
                'types' => array_filter($types),
                'users' => $users,
                'filter' => $filter,
                'invalid' => true,
                'summary' => ['downloads' => 0, 'bytes' => 0],
                'rows' => [],
                'current' => 1,
                'last' => 1,
            ];
        }
        if ($from !== null) {
            $query->andWhere($query->expr()->gte('tstamp', $query->createNamedParameter($from, ParameterType::INTEGER)));
        }
        if ($until !== null) {
            $query->andWhere($query->expr()->lt('tstamp', $query->createNamedParameter($until + 60, ParameterType::INTEGER)));
        }
        $summary = (clone $query)->selectLiteral('COUNT(*) AS downloads', 'SUM(file_size) AS bytes')
            ->executeQuery()->fetchAssociative() ?: ['downloads' => 0, 'bytes' => 0];
        $last = max(1, (int)ceil($summary['downloads'] / self::PAGE_SIZE));
        $current = min($last, max(1, (int)($params['currentPage'] ?? 1)));
        $rows = $query->select('file_path', 'file_name', 'file_type', 'media_type', 'file_size', 'user', 'tstamp', 'page')
            ->orderBy('tstamp', 'DESC')->addOrderBy('uid', 'DESC')
            ->setFirstResult(($current - 1) * self::PAGE_SIZE)->setMaxResults(self::PAGE_SIZE)
            ->executeQuery()->fetchAllAssociative();
        return [
            'hasHistory' => true,
            'types' => array_filter($types),
            'users' => $users,
            'filter' => $filter,
            'invalid' => false,
            'summary' => $summary,
            'rows' => $rows,
            'current' => $current,
            'last' => $last,
        ];
    }

    /** @return array<int, string> */
    private function users(QueryBuilder $scope, bool $showNames): array
    {
        $ids = (clone $scope)->select('user')->andWhere($scope->expr()->gt('user', 0))
            ->groupBy('user')->orderBy('user')->executeQuery()->fetchFirstColumn();
        $users = [];
        foreach ($ids as $id) {
            $users[$id] = '#' . $id;
        }
        if ($showNames && $ids !== []) {
            $query = $this->pool->getQueryBuilderForTable('fe_users');
            $names = $query->select('uid', 'username')->from('fe_users')
                ->where($query->expr()->in('uid', $query->createNamedParameter($ids, ArrayParameterType::INTEGER)))
                ->executeQuery()->fetchAllKeyValue();
            $users = $names + $users;
            natcasesort($users);
        }
        return $users;
    }

    public static function minute(string $value): ?int
    {
        if (strlen($value) !== 16 || str_contains($value, "\0")) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        return $date && $date->format('Y-m-d\TH:i') === $value ? $date->getTimestamp() : null;
    }
}
