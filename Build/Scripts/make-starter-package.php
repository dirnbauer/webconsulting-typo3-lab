<?php

declare(strict_types=1);

/*
 * Builds the public TYPO3 v14 starter archive (public/starter/typo3-lab-starter.zip)
 * from the repository's current composer.json, composer.lock, patches.lock.json,
 * public patches, package.json and vite.config.js.
 *
 * The starter ships a clean DDEV + Composer + Vite base installation with every
 * public TYPO3 Lab package (Desiderio, Astryx, Innesto, Poppy, Webcon Templates,
 * Lufox AI stack, Solr 14, News 14, Blog 14 and all public webconsulting
 * extensions) — without any database dump, Fileadmin files or secrets.
 *
 * Only packages that cannot be installed publicly without an in2code Early
 * Access token or that belong to the lab deployment are excluded:
 * - in2code/powermail (in2code Early Access Packagist)
 * - in2code/powermail_cond (in2code Early Access Packagist)
 * - webconsulting/powermail-studio (public on GitHub, requires in2code/powermail)
 * - webconsulting/site-package (lab-internal path repository)
 * - webconsulting/t3ops-monitoring and t3monitor/t3monitoring_client (internal monitoring)
 *
 * Never modifies files in the lab checkout; all transformations happen in memory
 * and are written directly into the target zip archive.
 *
 * Usage: php Build/Scripts/make-starter-package.php [--root=<dir>] [--output=<path>]
 * Plain PHP 8.4+ with ext-zip, no vendor/ needed.
 */

namespace Webconsulting\Lab\Build;

final class StarterPackageBuilder
{
    public const ARCHIVE_ROOT = 'typo3-lab-starter';

    /** @var list<string> */
    public const EXCLUDED_PACKAGES = [
        'in2code/powermail',
        'in2code/powermail_cond',
        'in2code/femanager',
        'webconsulting/powermail-studio',
        'webconsulting/webcon-jobapplications',
        'webconsulting/webcon-secure-downloads',
        'webconsulting/site-package',
        'webconsulting/t3ops-monitoring',
        't3monitor/t3monitoring_client',
    ];

    /** @var list<string> */
    public const EXCLUDED_REPOSITORY_URLS = [
        'https://in2code.repo.packagist.com/webconsulting/',
        'https://github.com/dirnbauer/typo3-powermail-studio.git',
        'packages/webcon_jobapplications',
        'packages/webcon_secure_downloads',
        'packages/site_package',
        'packages/t3ops-monitoring',
    ];

    /** @var list<string> */
    public const PUBLIC_COMPOSER_REPOSITORIES = [
        'https://repo.packagist.org',
        'https://packagist.org',
    ];

    private const JSON_FLAGS = \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE;

    /**
     * Exact Composer\Package\Locker::getContentHash() algorithm.
     */
    public static function composerContentHash(string $composerJson): string
    {
        $content = json_decode($composerJson, true, 512, \JSON_THROW_ON_ERROR);
        if (!is_array($content)) {
            throw new \RuntimeException('composer.json is not a JSON object.', 1790300001);
        }
        $relevantKeys = [
            'name', 'version', 'require', 'require-dev', 'conflict', 'replace', 'provide',
            'minimum-stability', 'prefer-stable', 'repositories', 'extra',
        ];
        $relevant = [];
        foreach (array_intersect($relevantKeys, array_keys($content)) as $key) {
            $relevant[$key] = $content[$key];
        }
        if (is_array($content['config'] ?? null) && isset($content['config']['platform'])) {
            $relevant['config']['platform'] = $content['config']['platform'];
        }
        if (is_array($content['config'] ?? null) && isset($content['config']['policy'])) {
            $relevant['config']['policy'] = $content['config']['policy'];
        }
        ksort($relevant);

        return hash('md5', (string)json_encode($relevant, 0));
    }

    /**
     * Exact cweagans\Composer\Locker::getCollectionHash() algorithm.
     */
    public static function patchesLockHash(string $patchesLockJson): string
    {
        $data = json_decode($patchesLockJson, true, 512, \JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \RuntimeException('patches.lock.json is not a JSON object.', 1790300002);
        }
        unset($data['_hash']);
        ksort($data);

        return hash('sha256', (string)json_encode($data, 0));
    }

    /**
     * Builds the in-memory file map for the starter archive (paths relative to starter root).
     *
     * @return array<string, string>
     */
    public static function buildFiles(string $root): array
    {
        $root = rtrim($root, '/');
        $composerJsonRaw = self::readRequired($root . '/composer.json');
        $composerLockRaw = self::readRequired($root . '/composer.lock');
        $patchesLockPath = $root . '/patches.lock.json';
        $patchesLockRaw = is_file($patchesLockPath) ? self::readRequired($patchesLockPath) : null;
        $packageJsonRaw = self::readRequired($root . '/package.json');
        $viteConfigRaw = self::readRequired($root . '/vite.config.js');

        $transformed = self::transformComposer($composerJsonRaw, $composerLockRaw, $patchesLockRaw);

        $files = [
            'composer.json' => $transformed['composerJson'],
            'composer.lock' => $transformed['composerLock'],
            'package.json' => self::buildPackageJson($packageJsonRaw),
            'vite.config.js' => $viteConfigRaw,
            '.ddev/config.yaml' => self::buildDdevConfig(),
            '.gitignore' => self::buildGitignore(),
            'README.md' => self::buildReadme($transformed['publicPackageCount']),
        ];

        if ($transformed['patchesLock'] !== null) {
            $files['patches.lock.json'] = $transformed['patchesLock'];
        }

        foreach ($transformed['patchFiles'] as $relativePatchPath) {
            if (!str_starts_with($relativePatchPath, 'patches/') || str_contains($relativePatchPath, '..')) {
                throw new \RuntimeException(sprintf('Unexpected patch path "%s".', $relativePatchPath), 1790300010);
            }
            $files[$relativePatchPath] = self::readRequired($root . '/' . $relativePatchPath);
        }

        ksort($files);

        return $files;
    }

    /**
     * Writes the starter zip archive atomically and returns the number of archived files.
     */
    public static function writeZip(string $root, string $outputPath): int
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('PHP ext-zip (ZipArchive) is required to build the starter package.', 1790300011);
        }

        $files = self::buildFiles($root);
        $dir = dirname($outputPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException(sprintf('Could not create output directory "%s".', $dir), 1790300012);
        }

        $tmpPath = $outputPath . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        $zip = new \ZipArchive();
        $openResult = $zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if ($openResult !== true) {
            throw new \RuntimeException(sprintf('Could not open zip archive "%s" (error code %d).', $tmpPath, (int)$openResult), 1790300013);
        }

        try {
            foreach ($files as $relativePath => $contents) {
                $entryName = self::ARCHIVE_ROOT . '/' . $relativePath;
                if (!$zip->addFromString($entryName, $contents)) {
                    throw new \RuntimeException(sprintf('Failed to add "%s" to zip archive.', $entryName), 1790300014);
                }
            }
            if (!$zip->close()) {
                throw new \RuntimeException(sprintf('Failed to finalise zip archive "%s".', $tmpPath), 1790300015);
            }
            @chmod($tmpPath, 0644);
            if (!rename($tmpPath, $outputPath)) {
                throw new \RuntimeException(sprintf('Failed to move "%s" to "%s".', $tmpPath, $outputPath), 1790300016);
            }
        } catch (\Throwable $exception) {
            @unlink($tmpPath);
            throw $exception;
        }

        return count($files);
    }

    /**
     * @return array{
     *     composerJson: string,
     *     composerLock: string,
     *     patchesLock: ?string,
     *     patchFiles: list<string>,
     *     publicPackageCount: int
     * }
     */
    public static function transformComposer(string $composerJson, string $composerLock, ?string $patchesLock): array
    {
        $excluded = self::EXCLUDED_PACKAGES;
        $json = json_decode($composerJson, false, 512, \JSON_THROW_ON_ERROR);
        $lock = json_decode($composerLock, false, 512, \JSON_THROW_ON_ERROR);
        if (!$json instanceof \stdClass || !$lock instanceof \stdClass) {
            throw new \RuntimeException('composer.json and composer.lock must be JSON objects.', 1790300003);
        }

        $json->name = 'webconsulting/typo3-lab-starter';
        $json->description = 'Webconsulting TYPO3 v14 starter installation with all public TYPO3 Lab packages (no demo database or Fileadmin)';

        // 1. Filter repositories and refuse unknown private sources.
        if (isset($json->repositories)) {
            $repositories = $json->repositories;
            $isList = is_array($repositories);
            $kept = [];
            foreach ((array)$repositories as $key => $repository) {
                if (!$repository instanceof \stdClass) {
                    $kept[$key] = $repository;
                    continue;
                }
                $url = is_string($repository->url ?? null) ? $repository->url : '';
                $type = is_string($repository->type ?? null) ? $repository->type : '';
                if (in_array($url, self::EXCLUDED_REPOSITORY_URLS, true)) {
                    continue;
                }
                if ($type === 'path') {
                    throw new \RuntimeException(sprintf('Unexpected path repository "%s" in composer.json.', $url), 1790300004);
                }
                if (str_contains($url, 'gitlab.webconsulting.at') || str_contains($url, 'packagist.com')) {
                    throw new \RuntimeException(sprintf('Private repository "%s" cannot be shipped in the public starter package.', $url), 1790300005);
                }
                if ($type === 'composer' && !in_array(rtrim($url, '/'), self::PUBLIC_COMPOSER_REPOSITORIES, true)) {
                    throw new \RuntimeException(sprintf('Unknown composer repository "%s" in composer.json.', $url), 1790300006);
                }
                $kept[$key] = $repository;
            }
            $json->repositories = $isList ? array_values($kept) : (object)$kept;
        }

        // 2. Filter root require, drop require-dev and lab-specific Composer scripts.
        $publicPackageCount = 0;
        if (isset($json->require) && $json->require instanceof \stdClass) {
            foreach ($excluded as $name) {
                unset($json->require->{$name});
            }
            foreach (array_keys((array)$json->require) as $pkg) {
                if ($pkg !== 'php') {
                    $publicPackageCount++;
                }
            }
        }
        unset($json->{'require-dev'}, $json->scripts, $json->{'scripts-descriptions'});

        // 3. Filter extra.patches and collect retained local patch paths.
        $patchFiles = [];
        if (isset($json->extra) && $json->extra instanceof \stdClass && isset($json->extra->patches) && $json->extra->patches instanceof \stdClass) {
            foreach ($excluded as $name) {
                unset($json->extra->patches->{$name});
            }
            foreach ((array)$json->extra->patches as $definitions) {
                if ($definitions instanceof \stdClass || is_array($definitions)) {
                    foreach ((array)$definitions as $def) {
                        if (is_string($def)) {
                            $patchFiles[] = $def;
                        } elseif ($def instanceof \stdClass && is_string($def->url ?? null)) {
                            $patchFiles[] = $def->url;
                        }
                    }
                }
            }
        }
        $patchFiles = array_values(array_unique($patchFiles));
        sort($patchFiles);

        // 4. Filter composer.lock packages and empty packages-dev.
        $excludedAliases = $excluded;
        foreach (is_array($lock->packages ?? null) ? $lock->packages : [] as $package) {
            if ($package instanceof \stdClass && in_array($package->name ?? null, $excluded, true)) {
                foreach (['replace', 'provide'] as $field) {
                    foreach (array_keys((array)($package->{$field} ?? [])) as $alias) {
                        $excludedAliases[] = (string)$alias;
                    }
                }
            }
        }

        $keptPackages = [];
        $dependents = [];
        foreach (is_array($lock->packages ?? null) ? $lock->packages : [] as $package) {
            if (!$package instanceof \stdClass) {
                continue;
            }
            $name = is_string($package->name ?? null) ? $package->name : '';
            if (in_array($name, $excluded, true)) {
                continue;
            }
            $sourceUrl = is_string($package->source->url ?? null) ? $package->source->url : '';
            $distUrl = is_string($package->dist->url ?? null) ? $package->dist->url : '';
            foreach ([$sourceUrl, $distUrl] as $url) {
                if ($url !== '' && (str_contains($url, 'gitlab.webconsulting.at') || str_contains($url, 'packagist.com'))) {
                    throw new \RuntimeException(sprintf('Retained package "%s" references non-public URL "%s".', $name, $url), 1790300007);
                }
            }
            foreach ((array)($package->require ?? []) as $required => $constraint) {
                if (in_array((string)$required, $excludedAliases, true)) {
                    $dependents[] = sprintf('%s requires %s', $name, (string)$required);
                }
            }
            $keptPackages[] = $package;
        }
        if ($dependents !== []) {
            throw new \RuntimeException('Retained packages require excluded packages: ' . implode('; ', $dependents), 1790300008);
        }

        $lock->packages = $keptPackages;
        $lock->{'packages-dev'} = [];

        if (isset($lock->{'stability-flags'}) && $lock->{'stability-flags'} instanceof \stdClass) {
            foreach ($excluded as $name) {
                unset($lock->{'stability-flags'}->{$name});
            }
        }
        if (isset($lock->aliases) && is_array($lock->aliases)) {
            $lock->aliases = array_values(array_filter(
                $lock->aliases,
                static fn(mixed $alias): bool => !($alias instanceof \stdClass && in_array($alias->package ?? null, $excluded, true)),
            ));
        }

        $newComposerJson = self::encode($json, "\t");
        $lock->{'content-hash'} = self::composerContentHash($newComposerJson);
        $newComposerLock = self::encode($lock, '    ');

        // 5. Filter patches.lock.json and recompute its hash.
        $newPatchesLock = null;
        if ($patchesLock !== null) {
            $patches = json_decode($patchesLock, false, 512, \JSON_THROW_ON_ERROR);
            if (!$patches instanceof \stdClass) {
                throw new \RuntimeException('patches.lock.json is not a JSON object.', 1790300009);
            }
            if (isset($patches->patches) && $patches->patches instanceof \stdClass) {
                foreach ($excluded as $name) {
                    unset($patches->patches->{$name});
                }
            }
            $patches->_hash = '';
            $patches->_hash = self::patchesLockHash(self::encode($patches, '    '));
            $newPatchesLock = self::encode($patches, '    ');
        }

        return [
            'composerJson' => $newComposerJson,
            'composerLock' => $newComposerLock,
            'patchesLock' => $newPatchesLock,
            'patchFiles' => $patchFiles,
            'publicPackageCount' => $publicPackageCount,
        ];
    }

    private static function buildPackageJson(string $rootPackageJson): string
    {
        $root = json_decode($rootPackageJson, true, 512, \JSON_THROW_ON_ERROR);
        $dev = is_array($root) && is_array($root['devDependencies'] ?? null) ? $root['devDependencies'] : [];
        $vite = is_string($dev['vite'] ?? null) ? $dev['vite'] : '^8.4.1';
        $viteTypo3 = is_string($dev['vite-plugin-typo3'] ?? null) ? $dev['vite-plugin-typo3'] : '^3.1.0';

        $starter = [
            'name' => 'typo3-lab-starter',
            'private' => true,
            'type' => 'module',
            'license' => 'GPL-2.0-or-later',
            'scripts' => [
                'build' => 'vite build',
                'dev' => 'vite',
            ],
            'devDependencies' => [
                'vite' => $vite,
                'vite-plugin-typo3' => $viteTypo3,
            ],
        ];

        return self::encode($starter, '  ');
    }

    private static function buildDdevConfig(): string
    {
        return <<<'YAML'
name: typo3-lab-starter
type: typo3
docroot: public
php_version: "8.5"
webserver_type: apache-fpm
xdebug_enabled: false
performance_mode: mutagen
database:
  type: mariadb
  version: "10.11"
use_dns_when_possible: true
composer_version: "2"
nodejs_version: "26.15.1"
ddev_version_constraint: ">= v1.25.4"
web_environment:
  - TYPO3_CONTEXT=Development/DDEV
YAML . "\n";
    }

    private static function buildGitignore(): string
    {
        return <<<'GITIGNORE'
/node_modules/
/public/
/var/
/vendor/
/config/system/settings.php
/config/system/additional.php
.ddev/config.local.yaml
.env
.env.*
auth.json
.DS_Store
GITIGNORE . "\n";
    }

    private static function buildReadme(int $publicPackageCount): string
    {
        return <<<MD
# Webconsulting TYPO3 v14 Starter Installation

A clean TYPO3 v14 base installation preconfigured with {$publicPackageCount} public
Composer packages from the Webconsulting TYPO3 Lab — including Desiderio, Astryx,
Innesto, Visual Editor + Enhancements, Poppy, Webcon Templates, the Lufox AI
stack, Solr 14, News 14, Blog 14 and all public webconsulting extensions.

This archive contains **no database dump, no Fileadmin files and no secrets**.
`ddev typo3 setup` creates a fresh, empty TYPO3 v14 database with your own admin account.

## Requirements

- Docker or OrbStack
- DDEV `>= 1.25.4`
- Git

## Quick start (DDEV)

```bash
cd typo3-lab-starter
ddev start
ddev composer install
ddev npm install
ddev npm run build
ddev typo3 setup
```

When `ddev typo3 setup` asks for database details, accept the DDEV defaults
(`mysqli`, host `db`, port `3306`, database/user/password `db`), choose your own
admin username and password, and create the initial site for
`https://typo3-lab-starter.ddev.site/`.

Then open the backend and activate a Site Set (for example **Desiderio** or **Astryx**)
under **Site Management -> Sites -> Edit -> Sets for this site**, and flush caches:

```bash
ddev typo3 cache:flush
ddev launch /typo3/
```

## Optional add-ons

- **Apache Solr** (optional, for `apache-solr-for-typo3/solr`):
  ```bash
  ddev add-on get ddev/ddev-typo3-solr && ddev restart
  ```
- **Powermail 14 & Powermail Studio** (requires an in2code Early Access Packagist token):
  ```bash
  ddev composer config repositories.in2code composer https://in2code.repo.packagist.com/webconsulting/
  ddev composer config repositories.powermail-studio vcs https://github.com/dirnbauer/typo3-powermail-studio.git
  # Supply your in2code token via COMPOSER_AUTH, then:
  ddev composer require in2code/powermail:^14.3 in2code/powermail_cond:^14.0 webconsulting/powermail-studio:^0.1
  ```
- **AI / third-party API keys**: configure your own keys in the TYPO3 backend
  (**AI -> LLM Setup** / **Admin Tools -> Vault**) or via `.ddev/config.local.yaml`.

## Looking for the full demo database and Fileadmin?

The complete Webconsulting TYPO3 Lab runs online at
<https://typo3-lab.webconsulting.at/>. A prepared copy with demo database and
Fileadmin, or a guided demo, is available on request at
<https://www.webconsulting.at/kontakt>.
MD . "\n";
    }

    public static function encode(mixed $data, string $indent): string
    {
        $json = json_encode($data, self::JSON_FLAGS | \JSON_THROW_ON_ERROR);
        if ($indent !== '    ') {
            $json = (string)preg_replace_callback(
                '#^ {4,}#m',
                static fn(array $match): string => str_repeat($indent, intdiv(strlen($match[0]), 4)),
                $json,
            );
        }

        return $json . "\n";
    }

    private static function readRequired(string $path): string
    {
        if (!is_file($path)) {
            throw new \RuntimeException(sprintf('Required file "%s" is missing.', $path), 1790300017);
        }

        return (string)file_get_contents($path);
    }

    /** @param list<string> $arguments */
    public static function main(array $arguments, string $defaultRoot): int
    {
        $root = $defaultRoot;
        $output = null;
        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '--root=')) {
                $root = substr($argument, 7);
            } elseif (str_starts_with($argument, '--output=')) {
                $output = substr($argument, 9);
            } else {
                fwrite(\STDERR, "Usage: php Build/Scripts/make-starter-package.php [--root=<dir>] [--output=<path>]\n");

                return 2;
            }
        }
        $output ??= rtrim($root, '/') . '/public/starter/typo3-lab-starter.zip';

        try {
            $count = self::writeZip($root, $output);
        } catch (\Throwable $exception) {
            fwrite(\STDERR, 'Error: ' . $exception->getMessage() . "\n");

            return 1;
        }

        $bytes = is_file($output) ? (int)filesize($output) : 0;
        fwrite(\STDOUT, sprintf("Starter package written: %s (%d files, %d bytes).\n", $output, $count, $bytes));

        return 0;
    }
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    /** @var list<string> $arguments */
    $arguments = array_values(array_slice($_SERVER['argv'] ?? [], 1));
    exit(StarterPackageBuilder::main($arguments, dirname(__DIR__, 2)));
}
