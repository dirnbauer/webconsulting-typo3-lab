<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Site\Entity\Site;

final class RecordResolver
{
    public const PAGE_TYPE = 1977060326;
    private array $cache = [];
    public function __construct(private readonly RequestFactory $http, private readonly RequestAuth $auth, private readonly Access $access) {}
    public function check(Site $site, int $pageId, string $table, array $record, string $field, string $target): ?array
    {
        parse_str(parse_url($target, PHP_URL_QUERY) ?? '', $parts);
        $handler = (string)($parts['identifier'] ?? '');
        $review = ['state' => 'review', 'handler' => $handler ?: null, 'detailPageId' => null, 'resolvedUrl' => null, 'reason' => 'The record’s detail page could not be verified in its original site and language. Check this link in TYPO3 or retry after the site is reachable.'];
        if (!$handler || !ctype_digit((string)($parts['uid'] ?? ''))) return [...$review, 'state' => 'broken', 'reason' => 'The record link is missing its configuration or record identifier.'];
        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';
        if ($languageField && (int)($record[$languageField] ?? 0) === -1) return [...$review, 'reason' => 'This record is shared across languages. Review its detail link in each rendered language in TYPO3.'];
        $language = max(0, $languageField ? (int)($record[$languageField] ?? 0) : 0);
        $key = json_encode([$site->getIdentifier(), $pageId, $language, $table, $record['uid'], $field, $record, $target]);
        if (array_key_exists($key, $this->cache)) return $this->cache[$key];
        try {
            $uri = (string)$site->getRouter()->generateUri($pageId, ['_language' => $language, 'type' => self::PAGE_TYPE]);
            $base = (string)$site->getLanguageById($language)->getBase();
            if (!$this->sameOrigin($uri, $base)) return $review;
            $body = json_encode(['schemaVersion' => 1, 'action' => 'resolve', 'table' => $table, 'uid' => (int)$record['uid'], 'field' => $field, 'target' => $target, 'pageId' => $pageId, 'language' => $language], JSON_THROW_ON_ERROR);
            $options = ['timeout' => 15, 'allow_redirects' => false, 'http_errors' => false];
            $selfAuth = [$this->access->config()['selfAuthUsername'] ?? '', $this->access->config()['selfAuthPassword'] ?? ''];
            // Both URLs are checked against the original site origin; redirects
            // are disabled. Never send staging credentials to an external link.
            if (is_string($selfAuth[0]) && $selfAuth[0] !== '' && is_string($selfAuth[1]) && $selfAuth[1] !== '' && $this->sameOrigin($uri, (string)($this->access->config()['backendUrl'] ?? ''))) $options['auth'] = $selfAuth;
            $response = $this->http->request($uri, 'POST', $options + ['headers' => $this->auth->headers($body), 'body' => $body]);
            if ($response->getStatusCode() !== 200 || !str_contains($response->getHeaderLine('Content-Type'), 'application/json')) return $review;
            $raw = $response->getBody()->read(16385);
            if (strlen($raw) > 16384) return $review;
            $resolved = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            if (($resolved['target'] ?? '') !== $target || ($resolved['pageId'] ?? null) !== $pageId || ($resolved['language'] ?? null) !== $language) return $review;
            if (($resolved['status'] ?? '') === 'broken') return $this->cache[$key] = [...$review, 'state' => 'broken', 'reason' => 'TYPO3 cannot build this record link. The record or its detail-page configuration is missing or unavailable.'];
            if (($resolved['status'] ?? '') !== 'resolved' || !$this->sameOrigin($resolved['url'] ?? '', $base)) return $review;
            $url = $resolved['url'];
            $destination = $this->http->request($url, 'GET', $options + ['stream' => true]);
            $code = $destination->getStatusCode(); $destination->getBody()->close();
            if ($code >= 200 && $code < 300) return $this->cache[$key] = null;
            return $this->cache[$key] = [...$review, 'state' => in_array($code, [404, 410], true) ? 'broken' : 'review', 'resolvedUrl' => $url, 'detailPageId' => $resolved['detailPageId'] ?? null, 'reason' => 'The configured record detail page returned HTTP ' . $code . '. ' . ($code >= 300 && $code < 400 ? 'Review its redirect in TYPO3.' : 'Check the record’s visibility, language and detail-page configuration.')];
        } catch (\Throwable) { return $review; }
    }
    private function sameOrigin(string $url, string $base): bool
    {
        $a = parse_url($url); $b = parse_url($base);
        return $a && $b && ($a['scheme'] ?? '') === 'https' && !isset($a['user']) && !isset($a['pass']) && ($a['host'] ?? '') === ($b['host'] ?? '') && ($a['port'] ?? 443) === ($b['port'] ?? 443);
    }
}
