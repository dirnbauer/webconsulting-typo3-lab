<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Jobs;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Jobs\SampleJobs;

final class SampleJobsTest extends TestCase
{
    #[Test]
    public function thereAreFortyJobsAndFifteenApplications(): void
    {
        $tables = array_count_values(array_column((new SampleJobs())->rows(), 'table'));

        self::assertSame(40, $tables[SampleJobs::POSTING]);
        self::assertSame(15, $tables[SampleJobs::APPLICATION]);
    }

    #[Test]
    public function everyRelationNamesARecord(): void
    {
        $rows = (new SampleJobs())->rows();
        $missing = [];
        foreach ($rows as $key => $row) {
            foreach (array_merge(...array_values($row['relations'])) as $target) {
                if (!isset($rows[$target])) {
                    $missing[] = $key . ' -> ' . $target;
                }
            }
        }

        self::assertSame([], $missing);
    }

    #[Test]
    public function everyTextExistsInFourLanguages(): void
    {
        $empty = [];
        foreach ((new SampleJobs())->rows() as $key => $row) {
            if (in_array($row['table'], [SampleJobs::APPLICATION, SampleJobs::STATUS], true)) {
                continue;
            }
            self::assertSame([1, 2, 3], array_keys($row['translations']), $key);
            foreach ($row['translations'] as $language => $texts) {
                foreach ($texts as $field => $text) {
                    if (trim($text) === '' || trim((string)$row['fields'][$field]) === '') {
                        $empty[] = $key . ' ' . $field . ' ' . $language;
                    }
                }
            }
        }

        self::assertSame([], $empty);
    }

    #[Test]
    public function everyJobStatesASalaryAndAustrianJobsAMinimum(): void
    {
        foreach ((new SampleJobs())->postingSources() as $key => $job) {
            self::assertIsArray($job['salary'], $key);
            self::assertMatchesRegularExpression('/^([A-Z]{3} )?[1-9]/', (string)$job['salary'][0], $key);
            if ($job['note'] === 'AT') {
                self::assertSame('', $job['salary'][1], $key . ' is Austrian: a minimum, no range');
            }
        }
    }

    #[Test]
    public function addressesBelongToNobody(): void
    {
        foreach ((new SampleJobs())->rows() as $key => $row) {
            $email = (string)($row['fields']['email'] ?? '');
            if ($email !== '') {
                self::assertMatchesRegularExpression('/(@example\.org|\.example)$/', $email, $key);
            }
            $website = (string)($row['fields']['tx_desiderio_employer_website'] ?? '');
            if ($website !== '') {
                self::assertMatchesRegularExpression('#^https://[a-z.-]+\.example$#', $website, $key);
            }
        }
    }
}
