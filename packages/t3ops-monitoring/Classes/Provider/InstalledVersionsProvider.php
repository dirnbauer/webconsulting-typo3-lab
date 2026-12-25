<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Provider;

use Composer\InstalledVersions;
use T3Monitor\T3monitoringClient\Provider\DataProviderInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** No new endpoint or credentials: runs inside the existing authenticated provider chain. */
final class InstalledVersionsProvider implements DataProviderInterface
{
    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function get(array $data): array
    {
        $data['core']['typo3Version'] = (new Typo3Version())->getVersion();
        $data['core']['versionSource'] = 'runtime-core';
        $manager = GeneralUtility::makeInstance(PackageManager::class);
        $fallback = $this->installedInventory();
        $packagesByPath = [];
        foreach ($fallback as $installedName => $installed) {
            if ($installed['_realPath'] !== null
                && is_string($installed['version'] ?? null)
                && $installed['version'] !== '') {
                $packagesByPath[$installed['_realPath']][] = $installedName;
            }
        }
        foreach (array_keys(is_array($data['extensions'] ?? null) ? $data['extensions'] : []) as $key) {
            $extension = &$data['extensions'][$key];
            if (!is_array($extension)) {
                continue;
            }
            $extension['reportedVersion'] = $extension['version'] ?? null;
            $extension['versionSource'] = empty($extension['version']) ? 'unknown' : 'extension-metadata';
            try {
                $package = $manager->getPackage($key);
                $name = $package->getValueFromComposerManifest('name');
                $reportedName = $name;
                $actualPath = realpath($package->getPackagePath());
                $matches = $actualPath !== false ? ($packagesByPath[$actualPath] ?? []) : [];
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
                            $realInstalledPath = $installedPath !== null ? realpath($installedPath) : false;
                            if ($actualPath !== false && $realInstalledPath !== false && $realInstalledPath === $actualPath) {
                                $version = InstalledVersions::getPrettyVersion($name);
                                if (is_string($version) && $version !== '') {
                                    $extension['versionSource'] = 'composer-runtime';
                                    $extension['versionReference'] = InstalledVersions::getReference($name);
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
                    $realPath = $row['_realPath'];
                    // Composer 1 inventories have no install-path. The name was read from the live TYPO3 package manifest.
                    if ($path === null || ($actualPath !== false && $realPath !== null && $realPath === $actualPath)) {
                        $version = $row['version'] ?? null;
                        if (is_string($version) && $version !== '') {
                            $extension['versionSource'] = 'composer-installed';
                            $extension['versionReference'] = $row['source']['reference'] ?? $row['dist']['reference'] ?? null;
                        }
                    }
                }
                if (is_string($version) && $version !== '') {
                    $extension['composerVersion'] = $version;
                    $extension['version'] = $version;
                }
            } catch (\Throwable) {
                // One unavailable package must not make the whole monitoring import fail.
            }
        }
        unset($extension);
        $data['extra']['info']['Installed version inventory'] = 'Live Composer inventory; unavailable packages retain labelled extension metadata';
        return $data;
    }

    /** @return array<string, array<string, mixed>> */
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
                $resolvedPath = is_string($installPath) ? $directory . '/' . $installPath : null;
                $realPath = $resolvedPath !== null ? realpath($resolvedPath) : false;
                $row['_path'] = $resolvedPath;
                $row['_realPath'] = $realPath !== false ? $realPath : null;
                $result[$row['name']] = $row;
            }
            return $result;
        } catch (\Throwable) {
            return [];
        }
    }
}
