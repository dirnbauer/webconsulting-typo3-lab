<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DeveloperTools;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\DeveloperTools\ModelBenchmarks;

final class ModelBenchmarksTest extends TestCase
{
    public function testTheOverviewAndEachGuideHaveOneSharedComparison(): void
    {
        $snapshot = ModelBenchmarks::snapshot();
        $guides = array_column($snapshot['models'], 'guide');
        $pages = DeveloperToolsPayload::fromDirectory()->pages();
        $expected = [];
        foreach ($pages as $page) {
            $guide = $page['parent'] === 'localmodels' && !in_array($page['key'], ['hardware', 'germanproviders'], true);
            if ($guide) {
                $expected[] = basename($page['slug']);
            }
            $charts = array_filter($page['blocks'], static fn (array $block): bool => $block['type'] === 'benchmarks');
            self::assertCount($guide || $page['key'] === 'localmodels' ? 1 : 0, $charts, $page['slug']);
        }
        self::assertEqualsCanonicalizing($expected, $guides);
        self::assertSame([], array_diff($snapshot['featured'], $guides));
    }

    public function testTheSnapshotAndLabelsAreComplete(): void
    {
        $snapshot = ModelBenchmarks::snapshot();
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $snapshot['date']);
        self::assertNotEmpty($snapshot['version']);
        self::assertStringStartsWith('https://artificialanalysis.ai/', $snapshot['source']);
        self::assertStringStartsWith('https://', $snapshot['original']);
        $labels = Yaml::parseFile(dirname(__DIR__, 3) . '/ContentBlocks/ContentElements/model-benchmarks/labels.yaml');
        foreach (DeveloperToolsPayload::LANGUAGES as $language) {
            self::assertSame(array_keys($labels['en']), array_keys(array_filter($labels[$language])));
        }
        $names = [];
        foreach ($snapshot['models'] as $model) {
            self::assertNotEmpty($model['name']);
            self::assertContains($model['access'], ['open', 'restricted', 'proprietary']);
            self::assertIsInt($model['score']);
            self::assertGreaterThanOrEqual(0, $model['score']);
            self::assertArrayHasKey('usd', $model);
            if ($model['usd'] !== null) {
                self::assertTrue(is_int($model['usd']) || is_float($model['usd']));
                self::assertGreaterThanOrEqual(0, $model['usd']);
            }
            $names[] = $model['name'] . '/' . ($model['effort'] ?? '');
        }
        self::assertSame($names, array_unique($names));
    }

    public function testEditingOneRowUpdatesRankingScaleAndFrontierTogether(): void
    {
        $snapshot = ['featured' => ['a', 'b'], 'models' => [
            ['guide' => 'a', 'score' => 40, 'usd' => 0.10],
            ['guide' => 'b', 'score' => 39, 'usd' => 1.00],
            ['guide' => 'c', 'score' => 45, 'usd' => 10],
            ['guide' => 'd', 'score' => 44, 'usd' => 10],
            ['guide' => 'e', 'score' => 50, 'usd' => null],
            ['guide' => 'f', 'score' => 22, 'usd' => 0],
        ]];
        $chart = ModelBenchmarks::charts($snapshot, 'local-models', 'de');
        $rows = array_column($chart['models'], null, 'guide');
        self::assertSame(['e', 'c', 'd', 'a', 'b', 'f'], array_keys($rows));
        self::assertSame(['a', 'b'], array_keys(array_filter($rows, static fn (array $row): bool => $row['active'])));
        self::assertSame('0,10', $rows['a']['price']);
        self::assertSame('—', $rows['e']['price']);
        self::assertSame('0,00', $rows['f']['price']);
        self::assertArrayNotHasKey('left', $rows['e']);
        self::assertArrayNotHasKey('left', $rows['f']);
        self::assertEqualsWithDelta($rows['b']['left'], ($rows['a']['left'] + $rows['c']['left']) / 2, 0.001);
        self::assertSame($rows['a']['left'] . ',20 ' . $rows['c']['left'] . ',10', $chart['frontier']);

        $snapshot['models'][1] = ['guide' => 'b', 'score' => 80, 'usd' => 0.0125];
        $updated = ModelBenchmarks::charts($snapshot, 'b', 'en');
        $first = $updated['models'][0];
        self::assertSame('b', $first['guide']);
        self::assertTrue($first['active']);
        self::assertSame(100.0, $first['height']);
        self::assertSame('0.0125', $first['price']);
        self::assertSame($first['left'] . ',0', $updated['frontier']);
    }
}
