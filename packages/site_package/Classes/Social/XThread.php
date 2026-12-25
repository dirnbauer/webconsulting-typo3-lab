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
     * X sometimes groups parallel replies to the opener rather than chaining
     * each post to the previous one. These IDs are hints, never trusted text.
     *
     * @return list<string>
     */
    public static function replyIds(string $html): array
    {
        // X embeds the timeline in a JSON string. Ignore ordinary replies
        // before making any additional requests for post details.
        $html = str_replace('\\"', '"', $html);
        $ids = [];
        foreach (array_slice(explode('conversationthread-', $html), 1) as $entry) {
            if (preg_match('~^([1-9][0-9]{0,19})-tweet-\1(?![0-9])~', $entry, $id)
                && preg_match('~"display_type"\s*:\s*"([^"]+)"~', $entry, $type)
                && $type[1] === 'SelfThread') {
                $ids[] = $id[1];
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param callable(string,string):array<string,mixed> $fetch
     * @param null|callable(string,string):list<string> $discover
     * @return list<array<string,mixed>>
     */
    public static function collect(string $url, bool $thread, callable $fetch, ?callable $discover = null): array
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
            $posts[$id] = $data;
            $id = (string)($data['replying_to_status'] ?? '');
            if (!$thread || !preg_match('/^[1-9][0-9]{0,19}$/D', $id)
                || strcasecmp($handle, $data['replying_to'] ?? $handle) !== 0) {
                break;
            }
        }
        if ($thread && $discover !== null && $posts !== [] && count($posts) < 25) {
            $root = (string)array_key_last($posts);
            $ids = $discover($handle, $root);
            // Snowflake IDs increase chronologically. Load parents before children.
            sort($ids, SORT_NATURAL);
            foreach (array_slice($ids, 0, 25) as $candidate) {
                if (count($posts) >= 25) {
                    break;
                }
                if (!preg_match('/^[1-9][0-9]{0,19}$/D', $candidate) || isset($posts[$candidate])) {
                    continue;
                }
                $data = $fetch($handle, $candidate);
                if (($data['id'] ?? null) === $candidate && ($data['author']['id'] ?? null) === $owner
                    && strcasecmp($handle, $data['author']['screen_name'] ?? '') === 0
                    && isset($posts[$data['replying_to_status'] ?? ''])) {
                    $posts[$candidate] = $data;
                }
            }
        }
        ksort($posts, SORT_NATURAL);
        $result = [];
        foreach ($posts as $data) {
            $author = $data['author'];
            $handle = $author['screen_name'];
            $result[] = [
                'name' => $author['name'] ?? $handle,
                'handle' => $handle,
                'url' => "https://x.com/$handle/status/" . $data['id'],
                'date' => gmdate('Y-m-d', (int)$data['created_timestamp']),
                'lang' => $data['lang'] ?? 'und',
                'text' => $data['text'] ?? '',
            ];
        }
        return $result;
    }
}
