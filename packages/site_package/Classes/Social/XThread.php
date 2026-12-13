<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Social;

final class XThread
{
    /** @return array{string,string}|null */
    public static function parse(string $url): ?array
    {
        if (!preg_match('~^https://(?:(?:www|mobile)\.)?(?:twitter|x)\.com/([a-z0-9_]{1,15})/status/([1-9][0-9]{0,19})/?(?:[?#].*)?$~iD', trim($url), $match)) {
            return null;
        }
        return [$match[1], $match[2]];
    }

    /**
     * @param callable(string,string):array<string,mixed> $fetch
     * @return list<array<string,mixed>>
     */
    public static function collect(string $url, bool $thread, callable $fetch): array
    {
        $target = self::parse($url);
        if ($target === null) {
            return [];
        }
        [$handle, $id] = $target;
        $posts = [];
        $owner = null;
        while (count($posts) < 25 && !isset($posts[$id])) {
            $data = $fetch($handle, $id);
            $author = $data['author'] ?? [];
            $owner ??= $author['id'] ?? '';
            if ($owner === '' || ($author['id'] ?? null) !== $owner || ($data['id'] ?? null) !== $id
                || !preg_match('/^[a-z0-9_]{1,15}$/iD', $author['screen_name'] ?? '')) {
                break;
            }
            $handle = $author['screen_name'];
            $posts[$id] = [
                'name' => $author['name'] ?? $handle,
                'handle' => $handle,
                'url' => "https://x.com/$handle/status/$id",
                'date' => gmdate('Y-m-d', (int)$data['created_timestamp']),
                'lang' => $data['lang'] ?? 'und',
                'text' => $data['text'] ?? '',
            ];
            $id = (string)($data['replying_to_status'] ?? '');
            if (!$thread || !preg_match('/^[1-9][0-9]{0,19}$/D', $id)
                || strcasecmp($handle, $data['replying_to'] ?? $handle) !== 0) {
                break;
            }
        }
        return array_reverse(array_values($posts));
    }
}
