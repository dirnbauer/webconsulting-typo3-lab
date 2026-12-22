<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Api;

final class Encoder
{
    /**
     * @param list<string> $columns
     * @param list<array<string, mixed>> $records
     */
    public static function encode(string $format, array $columns, array $records): string
    {
        return match ($format) {
            'csv' => self::csv($columns, $records),
            'xml' => self::xml($records),
            'json' => json_encode($records, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            default => throw new \InvalidArgumentException('Unsupported export format.'),
        };
    }

    /**
     * @param list<string> $columns
     * @param list<array<string, mixed>> $records
     */
    private static function csv(array $columns, array $records): string
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw new \RuntimeException('Cannot open CSV stream.');
        }
        try {
            fputcsv($stream, $columns, ',', '"', '', "\r\n");
            foreach ($records as $record) {
                $cells = [];
                foreach ($columns as $column) {
                    $value = $record[$column] ?? null;
                    $cell = is_array($value) ? implode(' | ', $value) : (string)$value;
                    // Spreadsheets can evaluate formulae even when CSV fields are quoted.
                    if (preg_match('/^(?:[\r\n\t]|[\p{Z}\p{C}]*[=+@\-＝＋＠－])/u', $cell)) {
                        $cell = "'" . $cell;
                    }
                    $cells[] = $cell;
                }
                fputcsv($stream, $cells, ',', '"', '', "\r\n");
            }
            rewind($stream);
            return (string)stream_get_contents($stream);
        } finally {
            fclose($stream);
        }
    }

    /** @param list<array<string, mixed>> $records */
    private static function xml(array $records): string
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('records');
        foreach ($records as $record) {
            $xml->startElement('record');
            foreach ($record as $column => $value) {
                $xml->startElement($column);
                foreach ((array)$value as $item) {
                    $text = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x{FFFE}\x{FFFF}]/u', '', (string)$item) ?? '';
                    if (is_array($value)) {
                        $xml->writeElement('item', $text);
                    } else {
                        $xml->text($text);
                    }
                }
                $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();
        return $xml->outputMemory();
    }
}
