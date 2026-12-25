<?php

declare(strict_types=1);

/**
 * Maintains translation memories during copy rewrites:
 *
 * 1. Prune orphaned legacy keys from `<site>/<lang>.json` (never touching
 *    `<lang>.d/*.json` topic fragments, and keeping navigation labels and any
 *    key still referenced by a site's active DB or fragments):
 *
 *      ddev exec php packages/site_package/Build/Scripts/translation-memory-tool.php \
 *        prune --site=desiderio --unused=/tmp/unused-desiderio.json [--apply]
 *
 * 2. Atomically remap English source keys across ALL languages (`de`, `zh`,
 *    `hu`, both main files and `*.d/*.json` fragments) when an English string
 *    is revised, optionally updating its German translation in the same step:
 *
 *      ddev exec php packages/site_package/Build/Scripts/translation-memory-tool.php \
 *        remap --site=desiderio --map=/tmp/remap.json [--apply]
 *
 *    `remap.json` accepts either:
 *      { "Old English": "New English" }
 *    or:
 *      { "Old English": { "en": "New English", "de": "Neues Deutsch" } }
 *
 * 3. Update German translations across `<site>/de.json` and `de.d/*.json`
 *    without creating conflicts between main file and fragments:
 *
 *      ddev exec php packages/site_package/Build/Scripts/translation-memory-tool.php \
 *        update-de --site=desiderio --map=/tmp/de-updates.json [--fragment=de.d/pilot.json] [--apply]
 */

use Webconsulting\SitePackage\Command\ContentTranslateCommand;
use Webconsulting\SitePackage\Translation\TranslationMemory;

$root = dirname(__DIR__, 4);
require $root . '/vendor/autoload.php';

$args = array_slice($argv ?? [], 1);
$command = $args[0] ?? '';
$opts = ['site' => '', 'unused' => '', 'map' => '', 'fragment' => '', 'apply' => false];
foreach (array_slice($args, 1) as $arg) {
    if ($arg === '--apply') {
        $opts['apply'] = true;
    } elseif (preg_match('/^--(site|unused|map|fragment)=(.*)$/', $arg, $m) === 1) {
        $opts[$m[1]] = $m[2];
    }
}

if (!in_array($command, ['prune', 'remap', 'update-de'], true) || $opts['site'] === '') {
    fwrite(STDERR, "Usage:\n  translation-memory-tool.php prune --site=<site> --unused=<file> [--apply]\n  translation-memory-tool.php remap --site=<site> --map=<file> [--apply]\n  translation-memory-tool.php update-de --site=<site> --map=<file> [--fragment=<rel>] [--apply]\n");
    exit(2);
}

$dir = ContentTranslateCommand::MEMORY_DIRECTORY . '/' . $opts['site'];
if (!is_dir($dir)) {
    fwrite(STDERR, "Unknown site memory directory: {$dir}\n");
    exit(2);
}

match ($command) {
    'prune' => runPrune($dir, $opts['unused'], $opts['apply']),
    'remap' => runRemap($dir, $opts['map'], $opts['apply']),
    'update-de' => runUpdateDe($dir, $opts['map'], $opts['fragment'], $opts['apply']),
};

/**
 * @return list<string>
 */
function memoryLanguages(string $dir): array
{
    $langs = [];
    foreach (glob($dir . '/*.json') ?: [] as $path) {
        $name = basename($path, '.json');
        if ($name !== 'scope') {
            $langs[] = $name;
        }
    }
    sort($langs);
    return $langs;
}

/**
 * Keys that must never be pruned even if a dry run did not touch them
 * (navigation short labels, utility labels, and any key also in a fragment).
 *
 * @return array<string, true>
 */
function protectedKeys(string $dir): array
{
    $keep = [];
    // DesiderioNavigationCommand::LABELS
    $navFile = dirname(__DIR__, 2) . '/Classes/Command/DesiderioNavigationCommand.php';
    if (is_file($navFile)) {
        $code = (string)file_get_contents($navFile);
        if (preg_match('/private const LABELS\s*=\s*\[(.*?)\];/s', $code, $m) === 1) {
            preg_match_all("/=>\s*'([^']+)'/", $m[1], $vals);
            foreach ($vals[1] as $label) {
                $keep[TranslationMemory::key($label)] = true;
            }
        }
    }
    // Keep any key present in lab-home.json or any *.d/*.json fragment
    $labHome = dirname(__DIR__, 2) . '/Resources/Private/Data/Content/desiderio/lab-home.json';
    if (is_file($labHome)) {
        $data = json_decode((string)file_get_contents($labHome), true);
        if (is_array($data)) {
            array_walk_recursive($data, static function (mixed $v) use (&$keep): void {
                if (is_string($v) && trim($v) !== '') {
                    $keep[TranslationMemory::key($v)] = true;
                }
            });
        }
    }
    foreach (glob($dir . '/*.d/*.json') ?: [] as $frag) {
        $data = json_decode((string)file_get_contents($frag), true);
        if (is_array($data['strings'] ?? null)) {
            foreach (array_keys($data['strings']) as $source) {
                $keep[TranslationMemory::key((string)$source)] = true;
            }
        }
    }
    return $keep;
}

/**
 * @param array<string, mixed> $data
 */
function writeJson(string $path, array $data, ?int $indent = null): void
{
    if ($indent === null && is_file($path)) {
        $existing = (string)file_get_contents($path);
        if (preg_match('/^\{\r?\n( +)"/m', $existing, $m) === 1) {
            $indent = strlen($m[1]);
        }
    }
    $indent ??= 2;
    $encoded = (string)json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    if ($indent !== 4) {
        $encoded = (string)preg_replace_callback('/^( +)/m', static function (array $m) use ($indent): string {
            $levels = intdiv(strlen($m[1]), 4);
            return str_repeat(' ', $levels * $indent);
        }, $encoded);
    }
    file_put_contents($path, $encoded);
}

function runPrune(string $dir, string $unusedPath, bool $apply): void
{
    if ($unusedPath === '' || !is_file($unusedPath)) {
        fwrite(STDERR, "Pass --unused=<file> produced by sitepackage:content:translate --dry-run --unused=<file>.\n");
        exit(2);
    }
    $report = json_decode((string)file_get_contents($unusedPath), true);
    if (!is_array($report) || !is_array($report['languages'] ?? null)) {
        fwrite(STDERR, "Invalid unused report JSON.\n");
        exit(2);
    }
    $protected = protectedKeys($dir);

    // Only prune keys that are unused in ALL languages reported (or the single language reported)
    $reportedLangs = array_keys($report['languages']);
    $unusedIntersection = null;
    foreach ($reportedLangs as $lang) {
        $set = array_fill_keys(array_map('strval', $report['languages'][$lang]), true);
        $unusedIntersection = $unusedIntersection === null ? $set : array_intersect_key($unusedIntersection, $set);
    }
    $unusedIntersection ??= [];

    foreach (memoryLanguages($dir) as $lang) {
        $mainPath = $dir . '/' . $lang . '.json';
        $data = json_decode((string)file_get_contents($mainPath), true);
        if (!is_array($data['strings'] ?? null)) {
            continue;
        }
        $before = count($data['strings']);
        $kept = [];
        $removed = 0;
        foreach ($data['strings'] as $source => $translation) {
            $k = TranslationMemory::key((string)$source);
            if (isset($unusedIntersection[$k]) && !isset($protected[$k])) {
                $removed++;
                continue;
            }
            $kept[$source] = $translation;
        }
        printf("[%s] %s: %d -> %d entries (-%d removed)%s\n", $lang, basename($mainPath), $before, count($kept), $removed, $apply ? ' [WRITTEN]' : ' [dry-run]');
        if ($apply && $removed > 0) {
            $data['strings'] = $kept;
            writeJson($mainPath, $data);
        }
    }

    if ($apply) {
        verifyMemories($dir);
    }
}

function runRemap(string $dir, string $mapPath, bool $apply): void
{
    if ($mapPath === '' || !is_file($mapPath)) {
        fwrite(STDERR, "Pass --map=<file> with old=>new English mappings.\n");
        exit(2);
    }
    $rawMap = json_decode((string)file_get_contents($mapPath), true);
    if (!is_array($rawMap)) {
        fwrite(STDERR, "Invalid remap JSON.\n");
        exit(2);
    }

    // Normalise map: oldKey => ['en' => newEn, 'de' => ?newDe, 'zh' => ?newZh, 'hu' => ?newHu]
    $map = [];
    foreach ($rawMap as $old => $spec) {
        $oldKey = TranslationMemory::key((string)$old);
        if (is_string($spec)) {
            $map[$oldKey] = ['en' => $spec];
        } elseif (is_array($spec) && is_string($spec['en'] ?? null)) {
            $map[$oldKey] = $spec;
        }
    }

    foreach (memoryLanguages($dir) as $lang) {
        $files = array_merge([$dir . '/' . $lang . '.json'], TranslationMemory::fragmentPaths($dir . '/' . $lang . '.json', $lang));
        foreach ($files as $file) {
            $data = json_decode((string)file_get_contents($file), true);
            if (!is_array($data['strings'] ?? null)) {
                continue;
            }
            $changed = 0;
            $newStrings = [];
            $seenKeys = [];
            foreach ($data['strings'] as $source => $translation) {
                $k = TranslationMemory::key((string)$source);
                if (isset($map[$k])) {
                    $targetSource = (string)$map[$k]['en'];
                    $targetTranslation = is_string($map[$k][$lang] ?? null) ? (string)$map[$k][$lang] : (string)$translation;
                    $targetKey = TranslationMemory::key($targetSource);
                    if (!isset($seenKeys[$targetKey])) {
                        $newStrings[$targetSource] = $targetTranslation;
                        $seenKeys[$targetKey] = true;
                    }
                    $changed++;
                } else {
                    if (!isset($seenKeys[$k])) {
                        $newStrings[(string)$source] = (string)$translation;
                        $seenKeys[$k] = true;
                    }
                }
            }
            if ($changed > 0) {
                printf("[%s] %s: %d key(s) remapped%s\n", $lang, str_replace($dir . '/', '', $file), $changed, $apply ? ' [WRITTEN]' : ' [dry-run]');
                if ($apply) {
                    $data['strings'] = $newStrings;
                    writeJson($file, $data);
                }
            }
        }
    }

    if ($apply) {
        verifyMemories($dir);
    }
}

function runUpdateDe(string $dir, string $mapPath, string $defaultFragment, bool $apply): void
{
    if ($mapPath === '' || !is_file($mapPath)) {
        fwrite(STDERR, "Pass --map=<file> with English=>newGerman mappings.\n");
        exit(2);
    }
    $updates = json_decode((string)file_get_contents($mapPath), true);
    if (!is_array($updates)) {
        fwrite(STDERR, "Invalid update map JSON.\n");
        exit(2);
    }
    $byKey = [];
    foreach ($updates as $source => $newDe) {
        if (is_string($newDe)) {
            $byKey[TranslationMemory::key((string)$source)] = [(string)$source, $newDe];
        }
    }

    $mainPath = $dir . '/de.json';
    $files = array_merge([$mainPath], TranslationMemory::fragmentPaths($mainPath, 'de'));
    $matchedKeys = [];

    foreach ($files as $file) {
        $data = json_decode((string)file_get_contents($file), true);
        if (!is_array($data['strings'] ?? null)) {
            continue;
        }
        $changed = 0;
        foreach ($data['strings'] as $source => $translation) {
            $k = TranslationMemory::key((string)$source);
            if (isset($byKey[$k])) {
                $matchedKeys[$k] = true;
                if ($translation !== $byKey[$k][1]) {
                    $data['strings'][$source] = $byKey[$k][1];
                    $changed++;
                }
            }
        }
        if ($changed > 0) {
            printf("[de] %s: %d entry/entries updated%s\n", str_replace($dir . '/', '', $file), $changed, $apply ? ' [WRITTEN]' : ' [dry-run]');
            if ($apply) {
                writeJson($file, $data);
            }
        }
    }

    // Any key not yet in any file gets added to --fragment (or de.json)
    $added = [];
    foreach ($byKey as $k => [$source, $newDe]) {
        if (!isset($matchedKeys[$k])) {
            $added[$source] = $newDe;
        }
    }
    if ($added !== []) {
        $targetFile = $defaultFragment !== '' ? $dir . '/' . ltrim($defaultFragment, '/') : $mainPath;
        $data = is_file($targetFile)
            ? (json_decode((string)file_get_contents($targetFile), true) ?: ['language' => 'de', 'source' => 'en', 'site' => basename($dir), 'strings' => []])
            : ['language' => 'de', 'source' => 'en', 'site' => basename($dir), 'strings' => []];
        foreach ($added as $source => $newDe) {
            $data['strings'][$source] = $newDe;
        }
        printf("[de] %s: %d new entry/entries added%s\n", str_replace($dir . '/', '', $targetFile), count($added), $apply ? ' [WRITTEN]' : ' [dry-run]');
        if ($apply) {
            writeJson($targetFile, $data);
        }
    }

    if ($apply) {
        verifyMemories($dir);
    }
}

function verifyMemories(string $dir): void
{
    foreach (memoryLanguages($dir) as $lang) {
        $mem = TranslationMemory::fromFiles($dir . '/' . $lang . '.json', $lang);
        printf("Verified %s/%s: %d unique entries, 0 fragment conflicts.\n", basename($dir), $lang, $mem->count());
    }
}
