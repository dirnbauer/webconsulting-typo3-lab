<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Search;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\ServerRequest;
use Webconsulting\SitePackage\Search\SampleSearches;
use Webconsulting\SitePackage\Search\SearchStatisticsPolicy;

final class SearchStatisticsPolicyTest extends TestCase
{
    public function testProbesAndOptOutsAreNotTracked(): void
    {
        $request = new ServerRequest('https://example.org/search/');
        self::assertFalse(SearchStatisticsPolicy::isUntracked($request, '203.0.113.7'));
        self::assertFalse(SearchStatisticsPolicy::isUntracked($request->withHeader('DNT', '0'), '192.168.97.4'));
        self::assertTrue(SearchStatisticsPolicy::isUntracked($request, '127.0.0.1'));
        self::assertTrue(SearchStatisticsPolicy::isUntracked($request, '::1'));
        foreach (['DNT', 'Sec-GPC', 'X-Lab-Preview'] as $header) {
            self::assertTrue(SearchStatisticsPolicy::isUntracked($request->withHeader($header, '1'), '203.0.113.7'), $header);
        }
    }

    public function testSurplusKeepsOneSearchPerTermRangeAndDay(): void
    {
        $now = 1800000000;
        $start = $now - 3 * 86400;
        $row = static fn(int $uid, array $change = []): array => $change + [
            'uid' => $uid, 'root' => 1, 'language' => 0, 'page' => 10, 'time' => $start, 'address' => '203.0.113.0', 'keywords' => 'typo3',
        ];
        $rows = [
            $row(1, ['time' => $now - 31 * 86400]),
            $row(2),
            $row(3, ['time' => $start + 60, 'keywords' => 'TYPO3']),
            $row(4, ['language' => 1]),
            $row(5, ['address' => '198.51.100.0']),
            $row(6, ['address' => '127.0.0.0']),
            $row(7, ['page' => 20, 'keywords' => 'skill']),
            $row(8, ['time' => $start + 86400]),
            $row(9, ['time' => $start + 86500]),
        ];
        self::assertSame([1, 3, 6, 7, 9], SearchStatisticsPolicy::surplus($rows, [20 => true], $now));
    }

    public function testThereAreOneHundredSampleEntries(): void
    {
        $total = 0;
        foreach (SampleSearches::catalogue() as $site => $languages) {
            self::assertFileExists(dirname(__DIR__, 5) . "/config/sites/$site/config.yaml");
            foreach ($languages as $entries) {
                self::assertLessThanOrEqual(10, count($entries));
                foreach ($entries as $entry) {
                    self::assertGreaterThan(0, $entry['results']);
                    $total += $entry['count'];
                }
            }
        }
        self::assertSame(100, $total);
    }

    public function testSideSearchesRecordNothing(): void
    {
        foreach (['EventSearch', 'JobSearch'] as $set) {
            $setup = (string)file_get_contents(dirname(__DIR__, 3) . "/Configuration/Sets/$set/setup.typoscript");
            self::assertStringContainsString('plugin.tx_solr.statistics = 0', $setup, $set);
        }
    }
}
