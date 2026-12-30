<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

/** Exact destination spans; never deserialize/rewrite an entire RTE field. */
final class LinkField
{
    public static function targets(string $value, bool $richText): array
    {
        return array_values(array_unique(array_column(self::spans($value, $richText), 'target')));
    }

    private static function spans(string $value, bool $richText): array
    {
        if (!$richText) {
            // Preserve typolink parameters (target, title, class) byte for byte.
            if (!preg_match('/^([^\s<>"\']+)/u', $value, $match)) {
                return [];
            }
            return [['target' => html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'raw' => $match[1], 'offset' => 0, 'quote' => '']];
        }
        // Tokenize tags without reserializing HTML. A word-boundary href regex
        // also matches data-href and text inside another quoted attribute.
        $spans = []; $cursor = 0; $length = strlen($value);
        while (($start = strpos($value, '<', $cursor)) !== false) {
            if (substr($value, $start, 4) === '<!--') {
                $end = strpos($value, '-->', $start + 4);
                if ($end === false) break;
                $cursor = $end + 3; continue;
            }
            if (!preg_match('/\G<([a-z][a-z0-9:-]*)\b/i', $value, $tag, 0, $start)) { $cursor = $start + 1; continue; }
            $name = strtolower($tag[1]); $attributes = $start + strlen($tag[0]);
            $quote = ''; $end = $attributes;
            for (; $end < $length; $end++) {
                $char = $value[$end];
                if ($quote !== '') { if ($char === $quote) $quote = ''; }
                elseif ($char === '"' || $char === "'") $quote = $char;
                elseif ($char === '>') break;
            }
            if ($end === $length) break;
            $cursor = $end + 1;
            if (in_array($name, ['script', 'style', 'textarea', 'title'], true)) {
                $close = stripos($value, '</' . $name, $cursor);
                if ($close === false) break;
                $cursor = $close; continue;
            }
            if ($name !== 'a') continue;
            $tagSpans = [];
            while ($attributes < $end && preg_match('/\G\s+([^\s=<>\'"\/]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/s', $value, $attribute, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $attributes)) {
                $attributes += strlen($attribute[0][0]);
                if (strtolower($attribute[1][0]) !== 'href') continue;
                foreach ([2 => '"', 3 => "'", 4 => ''] as $index => $delimiter) {
                    if (($attribute[$index][1] ?? -1) < 0) continue;
                    $raw = $attribute[$index][0];
                    $tagSpans[] = ['target' => html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'raw' => $raw, 'offset' => $attribute[$index][1], 'quote' => $delimiter];
                    break;
                }
            }
            // Malformed/duplicate attributes need a native editor decision.
            if (count($tagSpans) === 1 && trim(substr($value, $attributes, $end - $attributes), " \t\r\n/") === '') $spans[] = $tagSpans[0];
        }
        return $spans;
    }

    public static function replace(string $value, bool $richText, string $before, string $after): array
    {
        if (preg_match('/[\s<>"\'\x00-\x1f]/u', $after) || !preg_match('#^(https?://|mailto:|tel:|t3://(?:page|file|folder|record)\?)#i', $after)) {
            throw new \RuntimeException('Unsupported replacement destination.');
        }
        $spans = array_values(array_filter(self::spans($value, $richText), static fn(array $span): bool => $span['target'] === $before));
        if (!$spans) {
            throw new \RuntimeException('The original link is no longer present.');
        }
        foreach (array_reverse($spans) as $span) {
            $replacement = $richText ? htmlspecialchars($after, ENT_QUOTES | ENT_HTML5, 'UTF-8', false) : $after;
            $value = substr_replace($value, $replacement, $span['offset'], strlen($span['raw']));
        }
        return ['value' => $value, 'occurrences' => count($spans)];
    }

    public static function classify(string $target): string
    {
        if (preg_match('#^t3://(page|file|folder|record)\?#i', $target, $match)) return strtolower($match[1]);
        if (preg_match('/^(?:\d+(?:#c?\d+)?|#.+)$/D', $target)) return 'page';
        if (str_starts_with(strtolower($target), 'mailto:') || filter_var($target, FILTER_VALIDATE_EMAIL)) return 'email';
        if (str_starts_with(strtolower($target), 'tel:')) return 'telephone';
        if (preg_match('#^https?://#i', $target)) return 'external';
        if (preg_match('#^/?fileadmin/#', $target)) return 'file';
        return 'unknown';
    }
}
