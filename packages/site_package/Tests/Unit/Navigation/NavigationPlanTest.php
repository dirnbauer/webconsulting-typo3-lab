<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Navigation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Navigation\FeatureCatalogue;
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

    public function testEveryFeatureHasItsScreenshotAndCreatorCredit(): void
    {
        $features = array_merge(...array_column(NavigationPlan::fromFile()->features(), 'features'));
        $labels = FeatureCatalogue::labels();
        self::assertCount(48, $features);
        foreach (['en', 'de', 'zh', 'hu'] as $language) {
            self::assertArrayHasKey($language, $labels);
            self::assertStringContainsString('{creator}', $labels[$language]['by']);
        }
        foreach ($features as $feature) {
            self::assertFileExists(self::RESOURCES . 'Public/Features/' . basename($feature['image']));
            self::assertNotSame('', trim($feature['creator']), 'Missing creator for ' . $feature['page']);
            if ($feature['contribution'] !== null) {
                self::assertNotSame('webconsulting', $feature['creator'], 'Own extension should not also set contribution: ' . $feature['page']);
                foreach (['en', 'de', 'zh', 'hu'] as $language) {
                    self::assertNotEmpty($labels[$language]['contribution'][$feature['contribution']] ?? '', $feature['page'] . ' in ' . $language);
                }
            }
        }
    }

    #[DataProvider('attributionCases')]
    public function testFeatureAttributionFormatsInAllLanguages(string $language, string $creator, ?string $contribution, string $expectedCreator, string $expectedContribution): void
    {
        $formatted = FeatureCatalogue::formatAttribution($creator, $contribution, $language);
        self::assertSame($expectedCreator, $formatted['creatorLabel']);
        self::assertSame($expectedContribution, $formatted['contributionLabel']);
    }

    public static function attributionCases(): iterable
    {
        yield 'en own' => ['en', 'webconsulting', null, 'By webconsulting', ''];
        yield 'de own' => ['de', 'webconsulting', null, 'Von webconsulting', ''];
        yield 'zh own' => ['zh', 'webconsulting', null, '作者：webconsulting', ''];
        yield 'hu own' => ['hu', 'webconsulting', null, 'Készítő: webconsulting', ''];
        yield 'en template' => ['en', 'Sven Wappler', 'template', 'By Sven Wappler', 'Template by webconsulting'];
        yield 'de template' => ['de', 'Sven Wappler', 'template', 'Von Sven Wappler', 'Template von webconsulting'];
        yield 'zh template' => ['zh', 'Sven Wappler', 'template', '作者：Sven Wappler', '模板：webconsulting'];
        yield 'hu template' => ['hu', 'Sven Wappler', 'template', 'Készítő: Sven Wappler', 'Sablon: webconsulting'];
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
