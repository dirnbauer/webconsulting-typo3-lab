<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Social;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Social\XThread;

final class XThreadTest extends TestCase
{
    public function testSingleAndThreadPreserveTextAndChronology(): void
    {
        $posts = json_decode((string)file_get_contents(dirname(__DIR__, 3) . '/Resources/Private/Data/Content/debugging/posts.json'), true, 16, JSON_THROW_ON_ERROR);
        $url = 'https://x.com/LDT0545/status/2131534063345291743?s=43';
        $fetch = static fn(string $handle, string $id): array => array_column($posts, null, 'id')[$id];
        self::assertSame([$posts[1]['text']], array_column(XThread::collect($url, false, $fetch), 'text'));
        self::assertSame(array_column($posts, 'text'), array_column(XThread::collect($url, true, $fetch), 'text'));
    }

    public function testStopsAtForeignAuthorOrCycle(): void
    {
        $fetch = static fn(string $handle, string $id): array => [
            'id' => $id, 'author' => ['screen_name' => $handle, 'id' => $id === '1' ? '123' : '456'],
            'created_timestamp' => 100, 'replying_to_status' => $id === '2' ? '1' : $id,
        ];
        self::assertCount(1, XThread::collect('https://twitter.com/test/status/2', true, $fetch));
        self::assertCount(1, XThread::collect('https://x.com/test/status/3', true, $fetch));
        self::assertNull(XThread::parse('https://x.com.example.org/test/status/2'));
        self::assertSame([], XThread::collect('https://x.com/test/status/3', true, static fn(): array => []));
    }
}
