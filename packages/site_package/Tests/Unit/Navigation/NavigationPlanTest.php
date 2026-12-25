<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Navigation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Navigation\NavigationPlan;
use Webconsulting\SitePackage\Translation\TranslationMemory;

final class NavigationPlanTest extends TestCase
{
    private const string RESOURCES = __DIR__ . '/../../../Resources/';

    public function testTheMenuNamesEachPageOnceAndUsesNoOldPath(): void
    {
        $plan = NavigationPlan::fromFile();
        $paths = [];
        foreach ($plan->order() as $children) {
            array_push($paths, ...array_column($children, 'path'));
        }
        self::assertSame($paths, array_values(array_unique($paths)));
        foreach ($paths as $path) {
            self::assertSame($path, $plan->target($path), $path . ' is an old path');
        }
    }

    public function testEveryExtensionSitsOnTheFirstDropdownLevelWithAHint(): void
    {
        $order = NavigationPlan::fromFile()->order();
        $extensions = array_filter($order['/extensions'], static fn (array $page): bool => !$page['separator']);
        self::assertCount(30, $extensions);
        foreach ($extensions as $page) {
            self::assertMatchesRegularExpression('~^/extensions/[^/]+$~', $page['path']);
            self::assertNotEmpty($page['hint'] ?? '', $page['path']);
        }
    }

    public function testTheTenElementCategoriesStayUnderTheirOverview(): void
    {
        $order = NavigationPlan::fromFile()->order();
        $overview = '/desiderio/content-elements';
        self::assertContains($overview, array_column($order['/desiderio'], 'path'));
        $categories = array_filter($order[$overview], static fn (array $page): bool => !$page['separator']);
        self::assertCount(10, $categories);
        foreach ($categories as $page) {
            self::assertSame($overview, dirname($page['path']));
            self::assertNotEmpty($page['hint'] ?? '', $page['path']);
        }
    }

    public function testEveryFeatureHasItsScreenshot(): void
    {
        $features = array_merge(...array_column(NavigationPlan::fromFile()->features(), 'features'));
        self::assertCount(48, $features);
        foreach ($features as $feature) {
            self::assertFileExists(self::RESOURCES . 'Public/Features/' . basename($feature['image']));
        }
    }

    #[DataProvider('links')]
    public function testOldLinksPointToTheNewPath(string $old, string $new): void
    {
        self::assertSame($new, NavigationPlan::fromFile()->rewrite($old));
    }

    public static function links(): iterable
    {
        yield 'page' => ['/features/innesto', '/desiderio/innesto'];
        yield 'section' => ['/features/news/', '/extensions/news/'];
        yield 'language, query and anchor' => ['/de/desiderio/extensions/jobs/search/?q=a#top', '/de/extensions/jobs/search/?q=a#top'];
        yield 'inside rich text' => ['<p><a href="/themes">Themes</a></p>', '<p><a href="/desiderio/themes">Themes</a></p>'];
        yield 'similar name' => ['/features-of-spring', '/features-of-spring'];
        yield 'current path' => ['/extensions/news', '/extensions/news'];
    }

    #[DataProvider('languages')]
    public function testLabelsAndHintsAreTranslated(string $language): void
    {
        $memory = TranslationMemory::fromFiles(self::RESOURCES . 'Private/Data/Translations/desiderio/' . $language . '.json', $language);
        foreach (NavigationPlan::fromFile()->order() as $children) {
            foreach ($children as $page) {
                foreach (array_filter([$page['label'] ?? '', $page['hint'] ?? '']) as $text) {
                    self::assertNotNull($memory->translate($text), $text);
                }
            }
        }
    }

    public static function languages(): iterable
    {
        foreach (['de', 'zh', 'hu'] as $language) {
            yield $language => [$language];
        }
    }
}
