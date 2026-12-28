<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Navigation;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Resolves live default-language pages by slug within a single site root.
 *
 * Slugs repeat across the lab's sites, and UIDs differ between local DDEV and
 * production. Resolving below a site root keeps seeders idempotent and fails
 * loudly if a slug is ambiguous instead of silently treating duplicates as missing.
 */
final class RootScopedPageFinder
{
    public static function findOne(ConnectionPool $pool, string $slug, int $root, bool $includeHidden = true): int
    {
        $matches = self::matchingUids($pool, $slug, $root, $includeHidden);
        if (count($matches) !== 1) {
            throw new \RuntimeException(
                sprintf('Expected one page "%s" within site root %d, found %d.', $slug, $root, count($matches)),
                1794000207,
            );
        }

        return $matches[0];
    }

    public static function findOptional(ConnectionPool $pool, string $slug, int $root, bool $includeHidden = true): ?int
    {
        $matches = self::matchingUids($pool, $slug, $root, $includeHidden);
        if ($matches === []) {
            return null;
        }
        if (count($matches) > 1) {
            throw new \RuntimeException(
                sprintf('Expected at most one page "%s" within site root %d, found %d.', $slug, $root, count($matches)),
                1794000208,
            );
        }

        return $matches[0];
    }

    /** @return list<int> */
    private static function matchingUids(ConnectionPool $pool, string $slug, int $root, bool $includeHidden): array
    {
        $candidates = self::pagesQuery($pool, $includeHidden)
            ->select('uid')
            ->andWhere('slug = :slug', 'sys_language_uid = 0')
            ->setParameter('slug', $slug)
            ->executeQuery()
            ->fetchFirstColumn();

        $matches = [];
        foreach ($candidates as $candidate) {
            $candidateUid = is_numeric($candidate) ? (int)$candidate : 0;
            $uid = $candidateUid;
            $visited = [];
            while ($uid > 0 && !isset($visited[$uid])) {
                if ($uid === $root) {
                    $matches[] = $candidateUid;
                    break;
                }
                $visited[$uid] = true;
                $parent = self::pagesQuery($pool, $includeHidden)
                    ->select('pid')
                    ->andWhere('uid = :uid')
                    ->setParameter('uid', $uid, Connection::PARAM_INT)
                    ->executeQuery()
                    ->fetchOne();
                $uid = is_numeric($parent) ? (int)$parent : 0;
            }
        }

        return $matches;
    }

    private static function pagesQuery(ConnectionPool $pool, bool $includeHidden): \TYPO3\CMS\Core\Database\Query\QueryBuilder
    {
        $queryBuilder = $pool->getQueryBuilderForTable('pages');
        if ($includeHidden) {
            $queryBuilder->getRestrictions()->removeAll();
        }

        return $queryBuilder
            ->from('pages')
            ->where('deleted = 0', 't3ver_wsid = 0');
    }
}
