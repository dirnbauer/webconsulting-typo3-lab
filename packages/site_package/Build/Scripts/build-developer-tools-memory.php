<?php

declare(strict_types=1);

/**
 * Writes the translation memory fragments of the Developer tools section,
 * Resources/Private/Data/Translations/desiderio/<lang>.d/developer-tools.json
 * for de, zh and hu, from the YAML files in
 * Resources/Private/Data/Content/developer-tools/.
 *
 * A text the rest of the memory already translates is left out (the existing
 * translation is used); a text the YAML translates differently than the rest
 * of the memory stops the script, because the translate command would stop
 * on it too. Run it in the web container after editing a YAML file:
 *
 *     ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php
 *     ddev exec php packages/site_package/Build/Scripts/build-developer-tools-memory.php --check
 *
 * --feature=<topic> builds the fragment of one page group below /features.
 *
 * --check writes nothing and exits 1 when a fragment is out of date.
 */

use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Translation\TranslationMemory;

$root = dirname(__DIR__, 4);
require $root . '/vendor/autoload.php';

$check = in_array('--check', $_SERVER['argv'] ?? [], true);
$openings = in_array('--openings', $_SERVER['argv'] ?? [], true);
$practice = in_array('--practice', $_SERVER['argv'] ?? [], true);
$hosting = in_array('--hosting', $_SERVER['argv'] ?? [], true);
$architecture = in_array('--architecture', $_SERVER['argv'] ?? [], true);
$debugging = in_array('--debugging', $_SERVER['argv'] ?? [], true);
$styleguide = in_array('--styleguide', $_SERVER['argv'] ?? [], true);
$predictions = in_array('--predictions', $_SERVER['argv'] ?? [], true);
$feature = (string)(getopt('', ['feature:', 'check'])['feature'] ?? '');
if (count(array_filter([$feature !== '', $openings, $debugging, $practice, $hosting, $architecture, $predictions, $styleguide])) > 1) {
    throw new InvalidArgumentException('Select one resource at a time.');
}
[$section, $slug, $name] = match (true) {
    $feature !== '' => [DeveloperToolsPayload::feature($feature), DeveloperToolsPayload::FEATURES_SLUG . '/' . $feature, 'feature-' . $feature],
    $architecture => [DeveloperToolsPayload::architecture(), DeveloperToolsPayload::ARCHITECTURE_SLUG, 'architecture'],
    $openings => [DeveloperToolsPayload::openings(), '', 'openings'],
    $styleguide => [DeveloperToolsPayload::styleguide(), DeveloperToolsPayload::STYLEGUIDE_SLUG, 'styleguide'],
    $predictions => [DeveloperToolsPayload::predictions(), DeveloperToolsPayload::PREDICTIONS_SLUG, 'predictions'],
    $debugging => [DeveloperToolsPayload::debugging(), DeveloperToolsPayload::DEBUGGING_SLUG, 'debugging'],
    $practice => [DeveloperToolsPayload::practice(), '/resources', 'practice'],
    $hosting => [DeveloperToolsPayload::hosting(), DeveloperToolsPayload::HOSTING_SLUG, 'hosting'],
    default => [DeveloperToolsPayload::fromDirectory(), DeveloperToolsPayload::SECTION_SLUG, 'developer-tools'],
};
$problems = $openings ? [] : $section->problems(dirname(__DIR__, 2) . '/Resources/Public/Images/DeveloperTools', $slug);
if ($problems !== []) {
    fwrite(STDERR, implode(PHP_EOL, $problems) . PHP_EOL);
    exit(1);
}

$directory = dirname(__DIR__, 2) . '/Resources/Private/Data/Translations/desiderio';
$status = 0;
foreach (DeveloperToolsPayload::LANGUAGES as $language) {
    $target = $directory . '/' . $language . '.d/' . $name . '.json';
    $conflicts = [];
    $strings = $section->memory($language, existingMemory($directory, $language, $target), $conflicts);
    if ($conflicts !== []) {
        fwrite(STDERR, implode(PHP_EOL, $conflicts) . PHP_EOL);
        $status = 1;
        continue;
    }
    $json = json_encode(
        ['language' => $language, 'source' => 'en', 'site' => 'desiderio', 'strings' => $strings],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    ) . "\n";
    $current = is_file($target) ? (string)file_get_contents($target) : '';
    if ($check) {
        if ($current !== $json) {
            fwrite(STDERR, sprintf('%s is out of date.%s', basename(dirname($target)) . '/' . basename($target), PHP_EOL));
            $status = 1;
        }
        continue;
    }
    file_put_contents($target, $json);
    printf("%s: %d entries\n", $language . '.d/' . $name . '.json', count($strings));
}
exit($status);

/** The memory of one language without the Developer tools fragment. */
function existingMemory(string $directory, string $language, string $exclude): TranslationMemory
{
    $strings = [];
    $files = [$directory . '/' . $language . '.json', ...TranslationMemory::fragmentPaths($directory . '/' . $language . '.json', $language)];
    foreach ($files as $file) {
        if (realpath($file) === realpath($exclude)) {
            continue;
        }
        $data = json_decode((string)file_get_contents($file), true);
        foreach (is_array($data['strings'] ?? null) ? $data['strings'] : [] as $source => $translation) {
            if (is_string($source) && is_string($translation)) {
                $strings[$source] ??= $translation;
            }
        }
    }

    return new TranslationMemory($language, $strings);
}
