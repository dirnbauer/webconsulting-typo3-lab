<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Newsletter;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Webconsulting\SitePackage\Features\Newsletter\PinnedPageUids;

final class PinnedPageUidsTest extends TestCase
{
    public function testOnlyANewPageInTheDefaultLanguageIsPinned(): void
    {
        $page = ['slug' => '/newsletter/confirmed', 'title' => 'Confirmed'];
        self::assertSame(11062, PinnedPageUids::uidFor('NEWpage', $page));
        self::assertSame(11062, PinnedPageUids::uidFor('NEWpage', $page + ['sys_language_uid' => 0]));
        self::assertNull(PinnedPageUids::uidFor('NEWpage', $page + ['sys_language_uid' => 1]));
        self::assertNull(PinnedPageUids::uidFor(11062, $page));
        self::assertNull(PinnedPageUids::uidFor('NEWpage', ['slug' => '/newsletter/other']));
        self::assertNull(PinnedPageUids::uidFor('NEWpage', ['title' => 'No slug']));
    }

    public function testTheSettingsNameTheSameUids(): void
    {
        $settings = Yaml::parseFile(dirname(__DIR__, 6) . '/config/sites/desiderio/settings.yaml');
        $pages = [];
        foreach ($settings as $key => $value) {
            if (str_starts_with((string)$key, 'newsletter.signup.pages.')) {
                $pages[] = $value;
            }
        }
        self::assertSame([11061, 11062, 11063, 11064, 11065, 11066, 11067], $pages);
        self::assertSame($pages, array_values(array_intersect(PinnedPageUids::PAGES, $pages)));
    }

    public function testPagesInTheWayAreNamed(): void
    {
        self::assertSame([], PinnedPageUids::conflictsIn([
            ['uid' => 11060, 'slug' => '/newsletter', 'deleted' => 0, 'sys_language_uid' => 0],
        ]));
        self::assertSame([
            'The page /newsletter/confirmed has uid 12000, the settings name 11062.',
            'Uid 11061 is taken by the page /other.',
            'Uid 11064 is taken by the page /newsletter/link-expired.',
        ], PinnedPageUids::conflictsIn([
            ['uid' => 12000, 'slug' => '/newsletter/confirmed', 'deleted' => 0, 'sys_language_uid' => 0],
            ['uid' => 11061, 'slug' => '/other', 'deleted' => 0, 'sys_language_uid' => 0],
            // Deleted, but the uid is used up.
            ['uid' => 11064, 'slug' => '/newsletter/link-expired', 'deleted' => 1, 'sys_language_uid' => 0],
        ]));
    }
}
