<?php
declare(strict_types=1);

namespace Webconsulting\T3ops\Inventory;

use Composer\InstalledVersions;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class InstalledVersionsProvider
{
    public function collect(bool &$complete): array
    {
        $manager = GeneralUtility::makeInstance(PackageManager::class);
        $fallback = $this->installedInventory();
        $extensions = [];
        foreach ($manager->getAvailablePackages() as $package) {
            $key = $package->getPackageKey();
            $meta = $package->getPackageMetaData();
            if (!$meta->isExtensionType() || $meta->isFrameworkType()) {
                continue;
            }
            $info = $this->metadata($package->getPackagePath(), $key);
            $state = $info['state'] ?? 'stable';
            $reported = $info['version'] ?? $meta->getVersion();
            $extensions[$key] = [
                'key' => $key,
                'title' => mb_substr((string)($info['title'] ?? $meta->getTitle() ?: $key), 0, 200),
                'description' => mb_substr((string)($info['description'] ?? $meta->getDescription()), 0, 500),
                'version' => $reported, 'reportedVersion' => $reported,
                'versionSource' => $reported ? 'extension-metadata' : 'unknown',
                'composerName' => null, 'reference' => null,
                'state' => is_int($state) ? $state : (['beta' => 1, 'alpha' => 2, 'experimental' => 3, 'obsolete' => 5][$state] ?? 0),
                'loaded' => $manager->isPackageActive($key), 'modified' => (bool)($info['isModified'] ?? false),
            ];
            $extension = &$extensions[$key];
            try {
                $name = $package->getValueFromComposerManifest('name');
                $reportedName = $name;
                $actualPath = realpath($package->getPackagePath());
                $matches = [];
                if ($actualPath !== false) {
                    foreach ($fallback as $installedName => $installed) {
                        if ($installed['_path'] !== null && realpath($installed['_path']) === $actualPath
                            && is_string($installed['version'] ?? null) && $installed['version'] !== '') {
                            $matches[] = $installedName;
                        }
                    }
                }
                // A package may rename itself in composer.json before the installed
                // Composer identity changes. A unique actual installation path proves it.
                if (count($matches) === 1) {
                    $name = $matches[0];
                    if ($reportedName !== $name) {
                        $extension['reportedComposerName'] = $reportedName;
                    }
                }
                if (!is_string($name) || !preg_match('~^[a-z0-9_.-]+/[a-z0-9_.-]+$~', $name)) {
                    continue;
                }
                $extension['composerName'] = $name;
                $version = null;
                if (class_exists(InstalledVersions::class)) {
                    try {
                        // Provided/replaced packages have no installed version or path. Never infer one.
                        if (InstalledVersions::isInstalled($name)) {
                            $installedPath = InstalledVersions::getInstallPath($name);
                            if ($installedPath !== null && realpath($installedPath) !== false && realpath($installedPath) === realpath($package->getPackagePath())) {
                                $version = InstalledVersions::getPrettyVersion($name);
                                if (is_string($version) && $version !== '') {
                                    $extension['versionSource'] = 'composer-runtime';
                                    $extension['reference'] = InstalledVersions::getReference($name);
                                }
                            }
                        }
                    } catch (\Throwable) {
                        // Composer 1 or a broken runtime cache: consult the installed inventory below.
                    }
                }
                if (!$version && isset($fallback[$name])) {
                    $row = $fallback[$name];
                    $path = $row['_path'];
                    // Composer 1 inventories have no install-path. The name was read from the live TYPO3 package manifest.
                    if ($path === null || (realpath($path) !== false && realpath($path) === realpath($package->getPackagePath()))) {
                        $version = $row['version'] ?? null;
                        if (is_string($version) && $version !== '') {
                            $extension['versionSource'] = 'composer-installed';
                            $extension['reference'] = $row['source']['reference'] ?? $row['dist']['reference'] ?? null;
                        }
                    }
                }
                if (is_string($version) && $version !== '') {
                    $extension['version'] = $version;
                }
            } catch (\Throwable) {
                $complete = false;
            }
        }
        return array_values($extensions);
    }

    private function metadata(string $path, string $_EXTKEY): array
    {
        $EM_CONF = [];
        if (is_file($path . 'ext_emconf.php')) {
            include $path . 'ext_emconf.php';
        }
        return $EM_CONF[$_EXTKEY] ?? [];
    }

    private function installedInventory(): array
    {
        if (!Environment::isComposerMode()) {
            return [];
        }
        try {
            $root = Environment::getProjectPath();
            $manifest = json_decode((string)@file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($manifest)) {
                return [];
            }
            $vendor = $manifest['config']['vendor-dir'] ?? 'vendor';
            if (!is_string($vendor) || $vendor === '') {
                return [];
            }
            $vendor = str_starts_with($vendor, '/') ? $vendor : $root . '/' . $vendor;
            $directory = $vendor . '/composer';
            $inventory = json_decode((string)@file_get_contents($directory . '/installed.json'), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($inventory)) {
                return [];
            }
            $packages = $inventory['packages'] ?? $inventory;
            if (!is_array($packages)) {
                return [];
            }
            $result = [];
            foreach ($packages as $row) {
                if (!is_array($row) || !is_string($row['name'] ?? null)) {
                    continue;
                }
                // Composer 2 records install-path relative to vendor/composer.
                $installPath = $row['install-path'] ?? null;
                $row['_path'] = is_string($installPath) ? $directory . '/' . $installPath : null;
                $result[$row['name']] = $row;
            }
            return $result;
        } catch (\Throwable) {
            return [];
        }
    }
}
