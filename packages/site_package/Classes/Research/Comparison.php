<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

/** Convert a small editorial data table into columns on a common zero-based scale. */
final class Comparison
{
    /** @return array<string, mixed>|null */
    public static function parse(string $text): ?array
    {
        $lines = preg_split('/\R/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        if (!$lines || count($lines) < 3) {
            return null;
        }
        $header = array_map('trim', explode('|', array_shift($lines)));
        $label = array_shift($header);
        if (!$label || !$header || in_array('', $header, true)) {
            return null;
        }
        $maximum = 0.0;
        $rows = [];
        foreach ($lines as $line) {
            $cells = array_map('trim', explode('|', $line));
            $name = array_shift($cells);
            if ($name === '' || count($cells) !== count($header)) {
                return null;
            }
            foreach ($cells as $value) {
                if (!preg_match('/^\d{1,12}([,.]\d{1,6})?$/D', $value)) {
                    return null;
                }
                $maximum = max($maximum, (float)str_replace(',', '.', $value));
            }
            $rows[] = ['name' => $name, 'values' => str_replace('.', ',', $cells)];
        }
        $columns = [];
        foreach ($header as $i => $title) {
            $bars = [];
            foreach ($rows as $row) {
                $value = $row['values'][$i];
                $percent = $maximum > 0 ? round(100 * (float)str_replace(',', '.', $value) / $maximum, 2) : 0;
                $bars[] = ['name' => $row['name'], 'value' => $value, 'percent' => $percent];
            }
            $columns[] = ['title' => $title, 'bars' => $bars];
        }
        return compact('label', 'columns', 'rows');
    }
}
