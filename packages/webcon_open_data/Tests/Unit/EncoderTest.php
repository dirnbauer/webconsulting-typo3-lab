<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\WebconOpenData\Api\Encoder;

final class EncoderTest extends TestCase
{
    private const array COLUMNS = ['id', 'title', 'topics', 'note'];
    private const array ROW = ['id' => 5, 'title' => 'Für "A", B & <C>', 'topics' => ['中文', 'Prága'], 'note' => null];

    #[Test]
    public function jsonPreservesNumbersListsAndMissingValues(): void
    {
        $json = Encoder::encode('json', self::COLUMNS, [self::ROW]);
        self::assertSame([self::ROW], json_decode($json, true, flags: JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function csvIncludesAnOrderedHeaderEvenForNoResults(): void
    {
        $header = "id,title,topics,note\r\n";
        self::assertSame($header, Encoder::encode('csv', self::COLUMNS, []));
        $csv = Encoder::encode('csv', self::COLUMNS, [array_reverse(self::ROW)]);
        self::assertStringStartsWith($header, $csv);
        self::assertSame(['5', self::ROW['title'], '中文 | Prága', ''], str_getcsv(substr($csv, strlen($header)), escape: ''));
    }

    #[Test]
    public function spreadsheetFormulaPrefixesAreNeutralizedWithoutChangingJson(): void
    {
        foreach (['=1+1', '+3', '-5', '@SUM(A1)', " \t=1", "\n+1", '＝1', "\u{FEFF}=1", '　＠x'] as $value) {
            $records = [['value' => $value]];
            $csv = Encoder::encode('csv', ['value'], $records);
            self::assertSame("'" . $value, str_getcsv(substr($csv, strlen("value\r\n")), escape: '')[0]);
            self::assertSame($records, json_decode(Encoder::encode('json', ['value'], $records), true));
        }
    }

    #[Test]
    public function xmlEscapesTextAndWritesMultiValueItems(): void
    {
        $record = self::ROW;
        $record['title'] .= "\x00\x0B";
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML(Encoder::encode('xml', self::COLUMNS, [$record])));
        self::assertSame('records', $dom->documentElement->tagName);
        self::assertSame(self::ROW['title'], $dom->getElementsByTagName('title')->item(0)->textContent);
        self::assertSame('Prága', $dom->getElementsByTagName('item')->item(1)->textContent);
        self::assertSame('', $dom->getElementsByTagName('note')->item(0)->textContent);
    }
}
