<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Research;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Research\Comparison;

final class ComparisonTest extends TestCase
{
    #[Test]
    public function columnsShareAScaleAndTheTableKeepsTheValues(): void
    {
        $chart = Comparison::parse("Menge in kg | Mo | Di\r\nA | 1,5 | 6\r\nB | 2.4 | 0");
        self::assertNotNull($chart);
        self::assertSame('Menge in kg', $chart['label']);
        self::assertSame('Di', $chart['columns'][1]['title']);
        self::assertSame(['2,4', '0'], $chart['rows'][1]['values']);
        self::assertEquals([25, 40], array_column($chart['columns'][0]['bars'], 'percent'));
        self::assertEquals([100, 0], array_column($chart['columns'][1]['bars'], 'percent'));
    }

    #[Test]
    public function measurementsCanAllBeZero(): void
    {
        $chart = Comparison::parse("Anzahl|Mai\nA|0\nB|0");
        self::assertNotNull($chart);
        self::assertSame([0, 0], array_column($chart['columns'][0]['bars'], 'percent'));
    }

    #[Test]
    public function rejectsIncompleteTablesAndInvalidMeasurements(): void
    {
        foreach (['', "Menge|Tag\nA|1", "Menge|Tag\nA|1\nB|", "Menge|Tag\nA|1\nB|2|3", "Menge|Tag\nA|1\nB|-1", "Menge|Tag\nA|1\nB|NaN"] as $input) {
            self::assertNull(Comparison::parse($input));
        }
    }
}
