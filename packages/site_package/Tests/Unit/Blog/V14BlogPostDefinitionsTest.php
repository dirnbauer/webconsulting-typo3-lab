<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Blog;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The posts of the TYPO3 v14 blog come from Build/Data/v14-blog/extension-posts.json,
 * turned into a payload by Build/Scripts/build-blog-posts-payload.php and applied by
 * sitepackage:content:apply. A screenshot that is missing, a picture without an
 * alternative text or a payload that was not written again after an edit would only
 * show up on the page; these checks catch them before.
 */
final class V14BlogPostDefinitionsTest extends TestCase
{
    private const DEFINITIONS = 'Build/Data/v14-blog/extension-posts.json';
    private const PAYLOAD = 'Resources/Private/Data/Content/v14-blog/extension-posts.payload.json';

    /**
     * @return array<string, mixed>
     */
    private static function json(string $relativePath): array
    {
        $path = dirname(__DIR__, 3) . '/' . $relativePath;
        $data = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data, $relativePath);

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function posts(): array
    {
        $posts = self::json(self::DEFINITIONS)['posts'] ?? null;
        self::assertIsArray($posts);

        return array_values($posts);
    }

    public function testKeysAndSlugsAreUnique(): void
    {
        $posts = self::posts();
        $keys = array_column($posts, 'key');
        $slugs = array_column($posts, 'slug');

        self::assertCount(count($posts), array_unique($keys));
        self::assertCount(count($posts), array_unique($slugs));
    }

    public function testEveryPictureOfSitePackageExistsAndHasAnAlternativeText(): void
    {
        $root = dirname(__DIR__, 3) . '/';
        foreach (self::posts() as $post) {
            $pictures = [$post['featuredImage']];
            foreach ($post['content'] as $section) {
                if (is_array($section['image'] ?? null)) {
                    $pictures[] = $section['image'];
                }
            }
            foreach ($pictures as $picture) {
                $label = $post['key'] . ': ' . ($picture['source'] ?? $picture['file'] ?? '?');
                self::assertGreaterThan(20, mb_strlen(trim((string)($picture['alternative'] ?? ''))), $label);
                $source = (string)($picture['source'] ?? '');
                if (str_starts_with($source, 'EXT:site_package/')) {
                    self::assertFileExists($root . substr($source, strlen('EXT:site_package/')), $label);
                }
            }
        }
    }

    public function testThePayloadWasWrittenFromTheCurrentDefinitions(): void
    {
        $records = self::json(self::PAYLOAD)['records'] ?? null;
        self::assertIsArray($records);
        $pages = [];
        $payloadSlugs = [];
        $payloadHeaders = [];
        foreach ($records as $record) {
            if ($record['table'] === 'pages') {
                $payloadSlugs[] = $record['set']['slug'];
                $pages[$record['set']['slug']] = $record['set'];
            }
            if ($record['table'] === 'tt_content') {
                $payloadHeaders[] = $record['set']['header'];
            }
        }
        $posts = self::posts();
        $headers = [];
        foreach ($posts as $post) {
            $page = $pages[$post['slug']];
            self::assertSame($post['seoTitle'] ?? $post['title'], $page['og_title']);
            self::assertSame($post['seoTitle'] ?? null, $page['seo_title'] ?? null);
            self::assertSame($post['twitterDescription'] ?? null, $page['twitter_description'] ?? null);
            self::assertSame($post['description'], $page['description']);
            self::assertSame($post['description'], $page['og_description']);
            foreach ($post['content'] as $section) {
                $headers[] = $section['header'];
            }
        }

        sort($payloadSlugs);
        $slugs = array_column($posts, 'slug');
        sort($slugs);
        self::assertSame($slugs, $payloadSlugs);
        sort($payloadHeaders);
        sort($headers);
        self::assertSame($headers, $payloadHeaders);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function atlasSections(): iterable
    {
        yield 'first section' => ['first'];
        yield 'last section' => ['last'];
    }

    #[DataProvider('atlasSections')]
    public function testTheAtlasPostLinksTheAtlasAtTheTopAndAtTheEnd(string $which): void
    {
        $atlas = array_values(array_filter(
            self::posts(),
            static fn (array $post): bool => $post['key'] === 'european-civilization-atlas',
        ));
        self::assertCount(1, $atlas);
        $content = $atlas[0]['content'];
        $section = $which === 'first' ? $content[0] : $content[count($content) - 1];

        self::assertStringContainsString('<a href="https://atlas.webconsulting.at/">', $section['body']);
    }
}
