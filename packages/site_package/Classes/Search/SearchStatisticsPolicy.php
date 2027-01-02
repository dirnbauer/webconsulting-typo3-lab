<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Search;

use Psr\Http\Message\ServerRequestInterface;

/**
 * What tx_solr_statistics holds, the source of the "Frequent searches" list.
 * EXT:solr records every search, so a crawler that walks the facet links of
 * one term fills the table and decides that list.
 */
final class SearchStatisticsPolicy
{
    /**
     * Off: no visitor search is recorded and the list shows the sample
     * entries of SampleSearches. Set to true to record real searches again.
     */
    public const bool RECORD_SEARCHES = false;

    public const string TABLE = 'tx_solr_statistics';

    /** EXT:solr's backend reports cover the same period. */
    public const int RETENTION_DAYS = 30;

    /** The same term from the same address range counts once in this period. */
    public const int REPEAT_SECONDS = 86400;

    /** Marks sample entries in the column `parameters`, which EXT:solr never reads. */
    public const string SAMPLE = 'lab-sample';

    public static function records(): bool
    {
        return self::RECORD_SEARCHES;
    }

    /**
     * The rollout and health probes of the lab call from inside the container
     * or send DNT. Visitors who send DNT or Global Privacy Control are left
     * out as well, as in the page statistics (docker/coolify/apache-vhost.conf).
     */
    public static function isUntracked(ServerRequestInterface $request, string $address): bool
    {
        return $request->getHeaderLine('DNT') === '1'
            || $request->getHeaderLine('Sec-GPC') === '1'
            || $request->hasHeader('X-Lab-Preview')
            || self::isInternal($address);
    }

    public static function isInternal(string $address): bool
    {
        $address = strtolower($address);
        return str_starts_with($address, '127.') || $address === '::1' || str_starts_with($address, '::ffff:127.');
    }

    /**
     * @param list<array{uid: int, root: int, language: int, page: int, time: int, address: string, keywords: string}> $rows oldest first
     * @param array<int, true> $silentPages pages whose searches are not recorded
     * @return list<int> uids of the rows the filter and the retention would not have kept
     */
    public static function surplus(array $rows, array $silentPages, int $now): array
    {
        $cutoff = $now - self::RETENTION_DAYS * 86400;
        $counted = [];
        $surplus = [];
        foreach ($rows as $row) {
            // The table's collation ignores case, so the lookup at search time does too.
            $key = $row['root'] . '|' . $row['language'] . '|' . $row['address'] . '|' . mb_strtolower($row['keywords']);
            if ($row['time'] < $cutoff || isset($silentPages[$row['page']]) || self::isInternal($row['address'])
                || (isset($counted[$key]) && $row['time'] - $counted[$key] < self::REPEAT_SECONDS)) {
                $surplus[] = $row['uid'];
                continue;
            }
            $counted[$key] = $row['time'];
        }
        return $surplus;
    }
}
