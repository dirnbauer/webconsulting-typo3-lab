<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Social;

use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\RequestFactory;
use Webconsulting\SitePackage\Social\XPostHook;
use Webconsulting\SitePackage\Social\XThread;

final class XThreadTest extends TestCase
{
    public function testSingleAndThreadPreserveTextAndChronology(): void
    {
        $posts = json_decode((string)file_get_contents(dirname(__DIR__, 3) . '/Resources/Private/Data/Content/debugging/posts.json'), true, 16, JSON_THROW_ON_ERROR);
        $url = 'https://x.com/LDT0545/status/2131534063345291743?s=43';
        $fetch = static fn(string $handle, string $id): array => array_column($posts, null, 'id')[$id];
        self::assertSame([$posts[1]['text']], array_column(XThread::collect($url, false, $fetch), 'text'));
        self::assertSame(array_column(array_slice($posts, 0, 2), 'text'), array_column(XThread::collect($url, true, $fetch), 'text'));
        self::assertCount(6, $posts);
        $hook = new XPostHook($this->createStub(RequestFactory::class));
        foreach ([$posts[0]['id'], $posts[1]['id'], $posts[5]['id']] as $id) {
            $fields = [
                'CType' => 'sitepackage_xpost',
                'tx_sitepackage_x_url' => 'https://x.com/LDT0545/status/' . $id,
                'tx_sitepackage_xthread' => 1,
            ];
            $hook->processDatamap_postProcessFieldArray('new', 'tt_content', 'NEW', $fields);
            $result = json_decode($fields['tx_sitepackage_xsnapshot'], true, 16, JSON_THROW_ON_ERROR);
            self::assertSame(array_column($posts, 'text'), array_column($result, 'text'));
        }
    }

    public function testDiscoveryRequiresConnectedRepliesByTheSameAccount(): void
    {
        $items = 'conversationthread-13-tweet-13 conversationthread-12-tweet-12 conversationthread-12-tweet-12 '
            . 'conversationthread-14-tweet-14 conversationthread-15-tweet-15 conversationthread-16-tweet-16 '
            . 'conversationthread-17-tweet-178';
        $items = str_replace(' ', ' "display_type":"SelfThread" ', $items . ' ');
        $items .= 'conversationthread-18-tweet-18 "display_type":"Tweet"';
        self::assertSame(['13', '12', '14', '15', '16'], XThread::replyIds(json_encode($items, JSON_THROW_ON_ERROR)));
        $ids = XThread::replyIds($items);
        $fetch = static fn(string $handle, string $id): array => [
            'id' => $id,
            'author' => ['screen_name' => $handle, 'id' => $id === '14' ? 'other' : 'owner'],
            'created_timestamp' => 100,
            'text' => $id,
            'replying_to_status' => match ($id) {
                '10' => null, '13' => '12', '15' => '99', '16' => '14', default => '10',
            },
        ];
        $result = XThread::collect('https://x.com/test/status/11', true, $fetch, static fn() => $ids);
        self::assertSame(['10', '11', '12', '13'], array_column($result, 'text'));
        $single = XThread::collect('https://x.com/test/status/11', false, $fetch, static fn() => self::fail());
        self::assertSame(['11'], array_column($single, 'text'));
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
