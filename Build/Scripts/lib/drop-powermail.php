<?php

declare(strict_types=1);

/*
 * Removes Powermail 14, Powermail Conditions 14 and Powermail Studio from this
 * checkout's composer.json, composer.lock and patches.lock.json, and their site
 * sets from the site configurations, so that `composer install` works without an
 * in2code Early Access token and every site still renders.
 *
 * install.sh runs it when IN2CODE_PACKAGIST_TOKEN is not set. Nothing is
 * resolved again: the lock keeps every other package at its locked version, and
 * both hashes are recomputed with the algorithms make-starter-package.php uses.
 * Forms built with Powermail then show a notice (without-powermail.typoscript); everything else works.
 *
 * Usage: php Build/Scripts/lib/drop-powermail.php [<checkout root>]
 */

namespace Webconsulting\Lab\Build;

require_once dirname(__DIR__) . '/make-starter-package.php';

const POWERMAIL_PACKAGES = ['in2code/powermail', 'in2code/powermail_cond', 'webconsulting/powermail-studio'];
// Site sets that come from those packages or depend on them.
const POWERMAIL_SETS = '(in2code\/powermail[a-z-]*|webconsulting\/desiderio-powermail|webconsulting\/powermail-studio)';
const POWERMAIL_REPOSITORIES = ['https://in2code.repo.packagist.com/webconsulting/', 'https://github.com/dirnbauer/typo3-powermail-studio.git'];

function readJson(string $path): \stdClass
{
    $data = json_decode((string)file_get_contents($path), false, 512, \JSON_THROW_ON_ERROR);
    if (!$data instanceof \stdClass) {
        throw new \RuntimeException($path . ' is not a JSON object.');
    }
    return $data;
}

function encode(\stdClass $data, string $indent): string
{
    $json = json_encode($data, \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    return preg_replace_callback('/^( {4})+/m', static fn(array $m): string => str_repeat($indent, intdiv(strlen($m[0]), 4)), $json) . "\n";
}

$root = rtrim($argv[1] ?? getcwd(), '/');
$json = readJson($root . '/composer.json');
$lock = readJson($root . '/composer.lock');

foreach (POWERMAIL_PACKAGES as $name) {
    unset($json->require->{$name});
    if (isset($json->{'require-dev'})) {
        unset($json->{'require-dev'}->{$name});
    }
    if (isset($json->extra->patches)) {
        unset($json->extra->patches->{$name});
    }
}
$json->repositories = array_values(array_filter(
    (array)$json->repositories,
    static fn(mixed $repository): bool => !($repository instanceof \stdClass && in_array($repository->url ?? '', POWERMAIL_REPOSITORIES, true)),
));

$dependents = [];
$lock->packages = array_values(array_filter($lock->packages, static function (\stdClass $package) use (&$dependents): bool {
    if (in_array($package->name, POWERMAIL_PACKAGES, true)) {
        return false;
    }
    foreach (array_keys((array)($package->require ?? [])) as $required) {
        if (in_array($required, POWERMAIL_PACKAGES, true)) {
            $dependents[] = $package->name . ' requires ' . $required;
        }
    }
    return true;
}));
if ($dependents !== []) {
    fwrite(\STDERR, 'Cannot drop Powermail, other packages need it: ' . implode('; ', $dependents) . "\n");
    exit(1);
}
if (isset($lock->{'stability-flags'})) {
    foreach (POWERMAIL_PACKAGES as $name) {
        unset($lock->{'stability-flags'}->{$name});
    }
}

$composerJson = encode($json, "\t");
$lock->{'content-hash'} = StarterPackageBuilder::composerContentHash($composerJson);
file_put_contents($root . '/composer.json', $composerJson);
file_put_contents($root . '/composer.lock', encode($lock, '    '));

if (is_file($root . '/patches.lock.json')) {
    $patches = readJson($root . '/patches.lock.json');
    if (isset($patches->patches)) {
        foreach (POWERMAIL_PACKAGES as $name) {
            unset($patches->patches->{$name});
        }
    }
    $patches->_hash = '';
    $patches->_hash = StarterPackageBuilder::patchesLockHash(encode($patches, '    '));
    file_put_contents($root . '/patches.lock.json', encode($patches, '    '));
}

// A site that lists a set from a missing package does not render at all
// ("Site … depends on unavailable sets"), so the sites drop those sets too.
// Only whole list items are removed, plus a comment line directly above one
// that names Powermail; the rest of each file keeps its formatting.
foreach (glob($root . '/config/sites/*/config.yaml') ?: [] as $siteConfig) {
    $lines = file($siteConfig);
    if ($lines === false) {
        continue;
    }
    $kept = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*-\s*[\'"]?' . POWERMAIL_SETS . '[\'"]?\s*$/', $line) === 1) {
            $previous = end($kept);
            if (is_string($previous) && preg_match('/^\s*#.*powermail/i', $previous) === 1) {
                array_pop($kept);
            }
            continue;
        }
        $kept[] = $line;
    }
    if (count($kept) !== count($lines)) {
        file_put_contents($siteConfig, implode('', $kept));
        // The database still holds form elements; they show a notice instead.
        file_put_contents(dirname($siteConfig) . '/setup.typoscript', (string)file_get_contents(__DIR__ . '/without-powermail.typoscript'), \FILE_APPEND);
        echo 'Powermail sets removed from ' . substr($siteConfig, strlen($root) + 1) . ".\n";
    }
}

echo "Powermail removed from composer.json, composer.lock and patches.lock.json.\n";
