<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * EXT:blog publishes a comment at once unless
 * plugin.tx_blog.settings.comments.moderation is 1 or 2 (its default is 0).
 * Every site that configures a blog (a blogUid) must hold comments back.
 */
final class BlogCommentModerationTest extends TestCase
{
    /**
     * Site settings may be nested or written as dotted keys.
     *
     * @param array<mixed> $settings
     */
    private static function setting(array $settings, string $path): mixed
    {
        if (array_key_exists($path, $settings)) {
            return $settings[$path];
        }
        $value = $settings;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    public function testEverySiteWithABlogModeratesComments(): void
    {
        $blogs = 0;
        foreach (glob(dirname(__DIR__, 3) . '/config/sites/*/settings.yaml') ?: [] as $file) {
            $settings = Yaml::parseFile($file);
            if (!is_array($settings) || self::setting($settings, 'plugin.tx_blog.settings.blogUid') === null) {
                continue;
            }
            $blogs++;
            self::assertContains(
                self::setting($settings, 'plugin.tx_blog.settings.comments.moderation'),
                [1, 2],
                basename(dirname($file)) . ': blog comments must wait for approval'
            );
        }
        self::assertGreaterThanOrEqual(4, $blogs, 'the lab has at least four blog sites');
    }
}
