<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\PublicSites;

/** The API counts URL associations. Keep them all, but serve only one profile per address. */
final class Snapshot
{
    private const DATA = __DIR__ . '/../../Resources/Private/Data/';
    private const SOURCES = [
        'bka' => 'Bundeskanzleramt Österreich',
        'bmfwf' => 'BMFWF · Universitäten',
        'schulen-online' => 'BMB · Schulen-Online',
        'elfi' => 'oesterreich.gv.at · ELFI',
        'statistik-austria-municipalities' => 'Statistik Austria · oesterreich.gv.at',
        'statistik-austria-localities' => 'Statistik Austria · Ortschaften',
        'bmasgpk-hospitals' => 'BMASGPK · Krankenanstalten',
        'bmasgpk-hospital-operators' => 'BMASGPK · Krankenanstaltenträger',
    ];

    /** @return array<string, mixed> */
    private static function read(string $name): array
    {
        $contents = gzdecode((string)file_get_contents(self::DATA . $name . '.json.gz'));
        return json_decode((string)$contents, true, 32, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> */
    public static function totals(): array
    {
        return self::read('public-sites')['totals'];
    }

    /** @return \Generator<int, array<string, mixed>> */
    public static function profiles(): \Generator
    {
        $base = self::read('public-sites');
        $more = self::read('public-profiles');
        $review = json_decode((string)file_get_contents(self::DATA . 'public-sites-reviewed.json'), true, 8, JSON_THROW_ON_ERROR);
        $groups = $aliases = [];
        foreach ($base['records'] as $row) {
            $url = $row['canonicalUrl'];
            $groups[$url][] = $row;
            $aliases[self::alias($url)] = $url;
        }
        if (count($groups) !== $base['totals']['websites'] || count($base['records']) !== $base['totals']['relationships']) {
            throw new \RuntimeException('Incomplete register snapshot.');
        }
        // Supplementary federal lists may cite another scheme or www prefix.
        // Match only the same path and query. Never trim service-page paths.
        foreach ($more['extra'] as $row) {
            $url = $aliases[self::alias($row['canonicalUrl'])] ?? $row['canonicalUrl'];
            $groups[$url][] = $row;
        }
        $seen = [];
        foreach ($groups as $url => $group) {
            $id = ((int)hexdec(substr(hash('sha256', $url), 0, 8)) % 2147483647) + 1;
            if (isset($seen[$id])) {
                throw new \RuntimeException('Public site id collision for ' . $url);
            }
            $seen[$id] = true;
            $profile = $more['profiles'][$url] ?? [];
            $evidence = $regions = $categories = [];
            $primary = $group[0];
            $rank = 0;
            foreach ($group as $row) {
                $code = $row['source'];
                $weight = match ($code) {
                    'statistik-austria-municipalities' => 5,
                    'bka', 'bmfwf' => 4,
                    'schulen-online' => 3,
                    'statistik-austria-localities' => 1,
                    default => 2,
                };
                if ($weight > $rank) {
                    $primary = $row;
                    $rank = $weight;
                }
                if (!empty($row['bundesland'])) {
                    $regions[$row['bundesland']] = true;
                }
                $categories[$row['category']] = true;
                $evidence[] = ['name' => trim($row['name']), 'source' => self::SOURCES[$code], 'url' => $row['evidenceUrl']];
                if ($profile === [] && isset($more['profiles'][$row['canonicalUrl']])) {
                    $profile = $more['profiles'][$row['canonicalUrl']];
                }
            }
            $domain = mb_strtolower($primary['domain']);
            $name = self::displayName($primary['name']);
            // Vienna lists separate district offices under the city name.
            if ($name === 'Wien' && preg_match('~/kontakt/mba([0-9]+)~', $url, $district)) {
                $numbers = array_map('intval', str_split($district[1], 2));
                $name .= ' · Magistratisches Bezirksamt ' . implode('. und ', $numbers) . '. Bezirk';
            }
            // Apply editorial checks only to the exact address, never to an entire host.
            $address = preg_replace('~^https?://~i', '', rtrim($url, '/'));
            $reviewed = $review['entries'][$address] ?? null;
            if ($reviewed !== null && ($profile['checked'] ?? '') <= $review['checked']) {
                [$profile['imprint'], $profile['operator']] = $reviewed;
                $profile['checked'] = $review['checked'];
            }
            $profile['operator'] = self::institution($profile['operator'] ?? '', $name);
            $profile['imprint'] ??= '';
            $profile['checked'] ??= '';
            $profile['topics'] ??= [];
            $slug = trim((string)preg_replace('/[^a-z0-9]+/', '-', substr($domain, 0, 130)), '-') . '-' . dechex($id);
            yield $id => $profile + [
                'title' => $name, 'url' => $url, 'domain' => $domain, 'slug' => $slug,
                'regions' => array_keys($regions), 'categories' => array_keys($categories),
                'key' => $primary['category'], 'source' => $primary['source'], 'evidence' => $evidence,
            ];
        }
    }

    private static function displayName(string $name): string
    {
        $name = trim($name, ' "');
        $name = (string)preg_replace('/\s+,\s*/u', ', ', $name);
        return (string)preg_replace('/,\s*0?(\d{1,2})\.\s*Bez\.?\s*:\s*/iu', ', $1. Bezirk · ', $name);
    }

    private static function alias(string $url): string
    {
        return (string)preg_replace('~^https?://(?:www\.)?~i', '', rtrim($url, '/'));
    }

    public static function institution(string $operator, string $name): string
    {
        if (str_contains($operator, 'Ã') || str_contains($operator, 'Â')) {
            $bytes = mb_convert_encoding($operator, 'ISO-8859-1', 'UTF-8');
            $operator = mb_check_encoding($bytes, 'UTF-8') ? $bytes : '';
        }
        // Keep only the institution. A role holder or contact never belongs in the catalogue.
        $operator = trim((string)(preg_split('/\b(?:Bgm|Dir|Bürgermeister|Leitung|Obmann|Amtsleitung|Direktion|Ansprechpartner|Kontakt|Name|vertreten|Schulleit\w*|v[.]d[.])\b/ui', $operator)[0] ?? ''), " ,.-");
        if (preg_match('~(?:@|\d|Ã|Â|�|\b(?:Herr|Frau|Mag|Dr|Dipl|Ing|Prof|Direktor\w*|Direktrix|StR|OSR|SR|MSc|BEd|MA|Tel|Straße|Gasse)\b)~ui', $operator)) {
            return '';
        }
        if (substr_count($operator, '(') !== substr_count($operator, ')') || !str_contains($operator, ' ')) {
            return '';
        }
        if (str_starts_with($operator, 'Bundesministerium') && str_starts_with($name, $operator . ',')) {
            return $name;
        }
        return $operator;
    }

    /** @param array<string, mixed> $profile
     *  @return array<string, mixed>
     */
    public static function localize(array $profile, string $language): array
    {
        $copy = Directory::copy($language);
        $category = $copy['categories'][$profile['key']];
        $region = implode(', ', $profile['regions']);
        $topics = array_map(static fn(string $topic): string => $copy['topics'][$topic], $profile['topics']);
        $count = count($profile['evidence']);
        $feature = $topics === [] ? '' : sprintf($copy['links'], implode(' · ', $topics));
        if ($count > 1) {
            $feature = trim(sprintf($copy['shared'], $count) . ' ' . $feature);
        }
        if ($feature === '') {
            $feature = sprintf($copy['source'], $profile['evidence'][0]['source'], $profile['domain']);
        }
        $kind = match ($profile['source']) {
            'schulen-online' => 'school',
            'bmfwf' => 'university',
            default => $profile['key'],
        };
        $place = $region === '' || str_contains($profile['title'], $region) ? '' : ' (' . $region . ')';
        $pattern = $copy['introductions'][$kind] ?? $copy['summary'];
        $summary = sprintf($pattern, $profile['title'] . $place, $profile['domain'], $category);
        $names = array_map(self::displayName(...), array_column($profile['evidence'], 'name'));
        $related = array_slice(array_diff(array_unique($names), [$profile['title']]), 0, 3);
        if ($related !== []) {
            $summary .= ' ' . sprintf($copy['related'], implode(' · ', $related));
        }
        return $profile + [
            'category' => $category, 'region' => $region,
            'summary' => $summary,
            'purpose' => $copy['purpose'][$kind],
            'feature' => $feature,
            'detailUrl' => Directory::base($language) . 'profile/' . $profile['slug'] . '/',
        ];
    }
}
