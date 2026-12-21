<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Research;

use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Http\RequestFactory;

final readonly class Sources
{
    public const PROVIDERS = [
        'openalex' => ['OpenAlex', 'researchTopics'],
        'wikidata' => ['Wikidata', 'terms'],
        'ror' => ['ROR', 'institutions'],
        'crossref' => ['Crossref', 'kind.paper'],
        'grants' => ['Crossref', 'kind.project'],
        'datacite' => ['DataCite', 'texts'],
    ];

    public function __construct(private RequestFactory $http, private Registry $registry) {}

    /**
     * @param array<string, string|int> $params
     * @return array<string, mixed>
     */
    private function get(string $endpoint, array $params): array
    {
        if (str_starts_with($endpoint, 'https://api.openalex.org/') && getenv('OPENALEX_API_KEY')) {
            $params['api_key'] = getenv('OPENALEX_API_KEY');
        }
        $response = $this->http->request($endpoint, 'GET', [
            'query' => $params, 'timeout' => 9, 'connect_timeout' => 4, 'allow_redirects' => false,
            'headers' => ['User-Agent' => 'WebconsultingResearchLab/1.0 (+https://webconsulting.at)', 'Accept' => 'application/json'],
        ]);
        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('Quelle nicht verfügbar.');
        }
        return json_decode((string)$response->getBody(), true, 64, JSON_THROW_ON_ERROR);
    }

    /**
     * Normalize only identifiers, titles and dates. Never import free-text abstracts.
     *
     * @return list<array<string, string>>
     */
    public function search(string $source, string $query): array
    {
        $query = mb_substr(trim($query), 0, 100);
        if (mb_strlen($query) < 2) {
            throw new \InvalidArgumentException('Mindestens zwei Zeichen eingeben.');
        }
        $rows = [];
        switch ($source) {
            case 'institution-topics':
            case 'openalex':
                if ($source === 'institution-topics') {
                    if (!preg_match('~^https://ror.org/[a-z0-9]{9}$~D', $query)) {
                        throw new \InvalidArgumentException('Ungültige ROR-ID.');
                    }
                    $data = $this->get('https://api.openalex.org/institutions/' . $query, ['select' => 'topics']);
                    $topics = $data['topics'];
                } else {
                    $data = $this->get('https://api.openalex.org/topics', ['search' => $query, 'per_page' => 12]);
                    $topics = $data['results'];
                }
                foreach ($topics as $item) {
                    $rows[] = ['title' => $item['display_name'], 'title_language' => 'en', 'origin' => $item['id'], 'keywords' => $item['display_name']];
                }
                break;
            case 'wikidata':
                $data = $this->get('https://www.wikidata.org/w/api.php', [
                    'action' => 'wbsearchentities', 'language' => 'de', 'uselang' => 'de', 'format' => 'json', 'search' => $query,
                ]);
                foreach ($data['search'] as $item) {
                    $rows[] = ['title' => $item['label'], 'title_language' => self::language($item['match']['language'] ?? 'de'), 'origin' => 'https://www.wikidata.org/wiki/' . $item['id'], 'keywords' => $item['label']];
                }
                break;
            case 'ror':
                $data = $this->get('https://api.ror.org/v2/organizations', ['query' => $query]);
                foreach ($data['items'] as $item) {
                    foreach ($item['names'] as $name) {
                        if (in_array('ror_display', $name['types'], true)) {
                            $rows[] = ['title' => $name['value'], 'title_language' => self::language($name['lang'] ?? ''), 'origin' => $item['id']];
                        }
                    }
                }
                break;
            case 'crossref':
            case 'grants':
                $grant = $source === 'grants';
                $data = $this->get('https://api.crossref.org/works', [
                    'filter' => $grant ? 'type:grant' : 'type:journal-article', 'query' => $query, 'rows' => 25,
                ]);
                foreach ($data['message']['items'] as $item) {
                    $date = $item[$grant ? 'award-start' : 'published']['date-parts'][0] ?? [];
                    if (count($date) !== 3) {
                        continue;
                    }
                    $titles = $grant ? ($item['project'][0]['project-title'] ?? []) : [];
                    $rows[] = [
                        'title_language' => self::language($titles[0]['language'] ?? $item['language'] ?? ''),
                        'source_titles' => self::translations(array_slice($titles, 1)),
                        'title' => $grant ? ($item['project'][0]['project-title'][0]['title'] ?? '') : ($item['title'][0] ?? ''),
                        'kind' => $grant ? 'project' : 'paper', 'origin' => 'https://doi.org/' . $item['DOI'],
                        'publication_date' => sprintf('%04d-%02d-%02d', ...$date),
                    ];
                }
                break;
            case 'datacite':
                $data = $this->get('https://api.datacite.org/dois', [
                    'query' => 'titles.title:"' . str_replace(['"', '\\'], '', $query) . '"', 'resource-type-id' => 'text',
                ]);
                foreach ($data['data'] as $item) {
                    $attr = $item['attributes'];
                    $date = array_column($attr['dates'] ?? [], 'date', 'dateType')['Issued'] ?? '';
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
                        continue;
                    }
                    $rows[] = ['title' => $attr['titles'][0]['title'] ?? '', 'kind' => 'paper',
                        'title_language' => self::language($attr['titles'][0]['lang'] ?? $attr['language'] ?? ''),
                        'source_titles' => self::translations(array_filter($attr['titles'] ?? [], static fn(array $t): bool => ($t['titleType'] ?? '') === 'TranslatedTitle')),
                        'origin' => 'https://doi.org/' . $item['id'], 'publication_date' => $date];
                }
                break;
            default:
                throw new \InvalidArgumentException('Unbekannte Quelle.');
        }
        $results = [];
        foreach ($rows as $record) {
            $record['title'] = trim(html_entity_decode(strip_tags($record['title'])));
            if ($record['title'] && strlen($record['origin']) <= 255 && self::validLink($record['origin'])) {
                $results[] = $record;
            }
        }
        return array_slice($results, 0, 12);
    }

    public static function language(string $code): string
    {
        $parts = explode('-', str_replace('_', '-', trim($code)));
        $code = strtolower($parts[0]) . (isset($parts[1]) ? '-' . strtoupper($parts[1]) : '');
        return count($parts) <= 2 && preg_match('/^[a-z]{2,3}(-[A-Z]{2})?$/D', $code) ? $code : 'und';
    }

    /** @param array<int, array<string, mixed>> $titles */
    private static function translations(array $titles): string
    {
        $translations = [];
        foreach ($titles as $title) {
            $lang = self::language($title['lang'] ?? $title['language'] ?? '');
            $text = trim(html_entity_decode(strip_tags($title['title'] ?? '')));
            if ($lang !== 'und' && $text !== '') {
                $translations[$lang] = $text;
            }
        }
        return json_encode($translations, JSON_THROW_ON_ERROR);
    }

    private static function validLink(string $url): bool
    {
        return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @param array<string, mixed> $topic
     */
    private static function cacheKey(array $topic): string
    {
        return 'topic_' . (int)$topic['uid'];
    }

    /**
     * MCP can only read the local snapshot, including its retrieval timestamp.
     *
     * @param array<string, mixed> $topic
     * @return array<string, mixed>|null
     */
    public function snapshot(array $topic): ?array
    {
        $value = $this->registry->get('site_package.research', self::cacheKey($topic));
        if (!is_array($value) || $value['topic'] !== $topic['title'] || $value['keywords'] !== $topic['keywords']
            || strtotime($value['fetched']) < time() - 86400) {
            return null;
        }
        unset($value['keywords']);
        return $value;
    }

    /**
     * Only editorial vocabulary leaves the site. No visitor search strings or identifiers.
     *
     * @param array<string, mixed> $topic
     * @return array<string, mixed>
     */
    public function related(array $topic): array
    {
        $term = mb_substr(trim($topic['keywords'] ?: $topic['title']), 0, 100);
        $cached = $this->snapshot($topic);
        if ($cached && strtotime($cached['fetched']) > time() - 900) {
            return $cached;
        }
        $data = $this->get('https://api.openalex.org/works', [
            'filter' => 'title.search:' . preg_replace('/[^\pL\pN -]/u', ' ', $term) . ',from_publication_date:' . date('Y-m-d', strtotime('-1 year')) . ',to_publication_date:' . date('Y-m-d') . ',is_retracted:false',
            'sort' => 'publication_date:desc', 'per_page' => 20,
            'select' => 'title,publication_date,doi,id,authorships,language',
        ]);
        $items = [];
        foreach ($data['results'] as $work) {
            $institution = $work['authorships'][0]['institutions'][0]['display_name'] ?? '';
            $url = $work['doi'] ?: $work['id'];
            if (!$institution || isset($items[$institution]) || !$work['title'] || !self::validLink($url)) {
                continue;
            }
            $items[$institution] = [
                'title' => strip_tags($work['title']), 'url' => $url, 'date' => $work['publication_date'],
                'institution' => $institution, 'language' => self::language($work['language'] ?? ''),
            ];
            if (count($items) === 3) {
                break;
            }
        }
        $result = ['topic' => $topic['title'], 'items' => array_values($items), 'fetched' => date(DATE_ATOM)];
        $this->registry->set('site_package.research', self::cacheKey($topic), $result + ['keywords' => $topic['keywords']]);
        return $result;
    }
}
