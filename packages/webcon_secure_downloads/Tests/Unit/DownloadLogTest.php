<?php

declare(strict_types=1);

namespace Webconsulting\WebconSecureDownloads\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webconsulting\WebconSecureDownloads\DownloadLog;

final class DownloadLogTest extends TestCase
{
    public function testDateTimeLocalStartsAtTheBeginningOfTheMinute(): void
    {
        self::assertSame(
            (new \DateTimeImmutable('2024-02-29 17:20:00'))->getTimestamp(),
            DownloadLog::minute('2024-02-29T17:20')
        );
    }

    public function testInvalidDatesDoNotRollOverOrAcceptRelativeTime(): void
    {
        foreach (['', 'tomorrow', '2025-02-29T11:00', '2025-04-04T24:00', "2025-04-04T00:0\0"] as $value) {
            self::assertNull(DownloadLog::minute($value));
        }
    }
}
