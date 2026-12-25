<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DeveloperTools;

use Symfony\Component\Yaml\Yaml;

/** Both figures use the same dated selection, including the same reasoning effort. */
final class ModelBenchmarks
{
    /** @return array<string, mixed> */
    public static function snapshot(): array
    {
        return Yaml::parseFile(dirname(DeveloperToolsPayload::directory()) . '/model-benchmarks.yaml');
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public static function charts(array $snapshot, string $guide, string $language): array
    {
        $models = $snapshot['models'];
        usort($models, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $ceiling = max(10, (int)ceil($models[0]['score'] / 10) * 10);
        $decimal = in_array($language, ['de', 'hu'], true) ? ',' : '.';
        $format = static fn (float $n): string => str_replace('.', $decimal, (string)$n);
        $prices = array_filter(array_column($models, 'usd'), static fn ($price): bool => $price > 0);
        // Keep the log scale stable across small price changes, with room for new extremes.
        $min = min(0.06, min($prices ?: [1]) / 1.15);
        $max = max(32, max($prices ?: [1]) * 1.15);
        $x = static fn (float $price): float => round(100 * log($price / $min) / log($max / $min), 3);
        $y = static fn (int $score): float => round(100 * $score / $ceiling, 3);

        $ticks = [];
        for ($power = floor(log10($min)); $power <= ceil(log10($max)); $power++) {
            foreach ([1, 2, 5] as $factor) {
                $tick = $factor * 10 ** $power;
                if ($tick > $min && $tick < $max) {
                    $ticks[] = ['at' => $x($tick), 'label' => $format($tick), 'major' => $factor === 1];
                }
            }
        }
        $levels = [];
        foreach (range(0, $ceiling, 10) as $score) {
            $levels[] = ['at' => $y($score), 'label' => $score];
        }
        $focus = $guide === 'local-models' ? $snapshot['featured'] : [$guide];
        $points = [];
        foreach ($models as $index => $model) {
            $price = $model['usd'];
            $models[$index]['active'] = in_array($model['guide'] ?? null, $focus, true);
            $models[$index]['height'] = $y($model['score']);
            $models[$index]['price'] = match (true) {
                $price === null => '—',
                round($price, 2) === (float)$price => number_format($price, 2, $decimal, ''),
                default => $format($price),
            };
            if ($price > 0) {
                $models[$index]['left'] = $x($price);
                $points[] = $models[$index];
            }
        }
        // Cheapest first, highest score first for equal prices. Only strict improvements
        // form the Pareto frontier of the models actually shown on the logarithmic plot.
        usort($points, static fn (array $a, array $b): int => $a['usd'] <=> $b['usd'] ?: $b['score'] <=> $a['score']);
        $best = -1;
        $line = [];
        foreach ($points as $point) {
            if ($point['score'] > $best) {
                $best = $point['score'];
                $line[] = $point['left'] . ',' . (100 - $point['height']);
            }
        }
        return ['models' => $models, 'ticks' => $ticks, 'levels' => $levels, 'frontier' => implode(' ', $line)] + $snapshot;
    }
}
