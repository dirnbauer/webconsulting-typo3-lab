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
        return (string)stream_get_contents(self::stream($format, $columns, $records));
    }

    /**
     * @param list<string> $columns
     * @param iterable<array<string, mixed>> $records
     * @return resource
     */
    public static function stream(string $format, array $columns, iterable $records)
    {
        // Spill to private temporary storage after 2 MiB. Never send a partial file on a Solr failure.
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) {
            throw new \RuntimeException('Cannot open export stream.');
        }
        match ($format) {
            'csv' => self::csv($stream, $columns, $records),
            'xml' => self::xml($stream, $records),
            'json' => self::json($stream, $records),
            default => throw new \InvalidArgumentException('Unsupported export format.'),
        };
        rewind($stream);
        return $stream;
    }

    /**
     * @param resource $stream
     * @param iterable<array<string, mixed>> $records
     */
    private static function json($stream, iterable $records): void
    {
        $separator = '[';
        foreach ($records as $record) {
            $line = $separator . json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            if (fwrite($stream, $line) !== strlen($line)) {
                throw new \RuntimeException('Cannot write JSON record.');
            }
            $separator = ',';
        }
        $end = $separator === '[' ? '[]' : ']';
        if (fwrite($stream, $end) !== strlen($end)) {
            throw new \RuntimeException('Cannot finish JSON export.');
        }
    }

    /**
     * @param resource $stream
     * @param list<string> $columns
     * @param iterable<array<string, mixed>> $records
     */
    private static function csv($stream, array $columns, iterable $records): void
    {
        if (fputcsv($stream, $columns, ',', '"', '', "\r\n") === false) {
            throw new \RuntimeException('Cannot write CSV header.');
        }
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
            if (fputcsv($stream, $cells, ',', '"', '', "\r\n") === false) {
                throw new \RuntimeException('Cannot write CSV record.');
            }
        }
    }

    /**
     * @param resource $stream
     * @param iterable<array<string, mixed>> $records
     */
    private static function xml($stream, iterable $records): void
    {
        $xml = \XMLWriter::toStream($stream);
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
        $xml->flush();
    }
}
