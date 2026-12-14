<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;
use Webconsulting\Lab\Build\StarterPackageBuilder;

/**
 * Verifies Build/Scripts/make-starter-package.php produces a clean,
 * public-only TYPO3 v14 starter archive without DB dumps, Fileadmin files,
 * secrets, or private packages.
 */
final class MakeStarterPackageTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once self::root() . '/Build/Scripts/make-starter-package.php';
    }

    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }

    public function testBuildsCleanPublicStarterZipFromRepository(): void
    {
        $output = sys_get_temp_dir() . '/typo3-lab-starter-test-' . bin2hex(random_bytes(6)) . '.zip';
        try {
            $count = StarterPackageBuilder::writeZip(self::root(), $output);
            self::assertGreaterThanOrEqual(8, $count);
            self::assertFileExists($output);

            $zip = new \ZipArchive();
            self::assertTrue($zip->open($output) === true);
            try {
                $entries = [];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    self::assertIsString($name);
                    $entries[] = $name;
                }

                foreach ([
                    'typo3-lab-starter/composer.json',
                    'typo3-lab-starter/composer.lock',
                    'typo3-lab-starter/patches.lock.json',
                    'typo3-lab-starter/package.json',
                    'typo3-lab-starter/vite.config.js',
                    'typo3-lab-starter/.ddev/config.yaml',
                    'typo3-lab-starter/.gitignore',
                    'typo3-lab-starter/README.md',
                ] as $expected) {
                    self::assertContains($expected, $entries);
                }

                // Zero database dumps, Fileadmin files, or secret configs.
                foreach ($entries as $entry) {
                    self::assertDoesNotMatchRegularExpression('/(\.sql|fileadmin|settings\.php|auth\.json|\.env)/i', $entry);
                }

                // The public project has no Lab site package or its diagram build plugin.
                $vite = (string)$zip->getFromName('typo3-lab-starter/vite.config.js');
                self::assertStringNotContainsString('diagram-themes', $vite);
                self::assertStringNotContainsString('vite.lab.config.js', (string)$zip->getFromName('typo3-lab-starter/package.json'));

                $composerJson = (string)$zip->getFromName('typo3-lab-starter/composer.json');
                $composerLock = (string)$zip->getFromName('typo3-lab-starter/composer.lock');
                $patchesLock = (string)$zip->getFromName('typo3-lab-starter/patches.lock.json');

                self::assertStringNotContainsString('packagist.com', $composerJson);
                self::assertStringNotContainsString('gitlab.webconsulting.at', $composerJson);
                self::assertStringNotContainsString('repo.packagist.com', $composerLock);
                self::assertStringNotContainsString('gitlab.webconsulting.at', $composerLock);

                $decodedJson = json_decode($composerJson, true, 512, JSON_THROW_ON_ERROR);
                $decodedLock = json_decode($composerLock, true, 512, JSON_THROW_ON_ERROR);
                $decodedPatches = json_decode($patchesLock, true, 512, JSON_THROW_ON_ERROR);

                self::assertIsArray($decodedJson);
                self::assertIsArray($decodedLock);
                self::assertIsArray($decodedPatches);

                foreach ($decodedLock['packages'] ?? [] as $pkg) {
                    $srcUrl = is_string($pkg['source']['url'] ?? null) ? $pkg['source']['url'] : '';
                    $distUrl = is_string($pkg['dist']['url'] ?? null) ? $pkg['dist']['url'] : '';
                    self::assertStringNotContainsString('packagist.com', $srcUrl);
                    self::assertStringNotContainsString('packagist.com', $distUrl);
                    self::assertStringNotContainsString('gitlab.webconsulting.at', $srcUrl);
                    self::assertStringNotContainsString('gitlab.webconsulting.at', $distUrl);
                }

                // Excluded private / lab-internal packages are absent.
                foreach (StarterPackageBuilder::EXCLUDED_PACKAGES as $excluded) {
                    self::assertArrayNotHasKey($excluded, $decodedJson['require'] ?? []);
                }
                self::assertArrayNotHasKey('require-dev', $decodedJson);
                self::assertSame([], $decodedLock['packages-dev'] ?? null);

                // Key public packages — including newly public Poppy and Webcon Templates — are present.
                foreach ([
                    'typo3/cms-core',
                    'webconsulting/desiderio',
                    'webconsulting/astryx-typo3',
                    'webconsulting/innesto',
                    'webconsulting/typo3-poppy',
                    'webconsulting/webcon-templates',
                    'webconsulting/agent-nexus',
                    'netresearch/nr-llm',
                ] as $required) {
                    self::assertArrayHasKey($required, $decodedJson['require'] ?? [], $required . ' must be in the starter package');
                }

                // Hashes match Composer and cweagans/composer-patches 2 expectations.
                self::assertSame(
                    StarterPackageBuilder::composerContentHash($composerJson),
                    $decodedLock['content-hash'] ?? null,
                );
                self::assertSame(
                    StarterPackageBuilder::patchesLockHash($patchesLock),
                    $decodedPatches['_hash'] ?? null,
                );

                // Every declared patch file is bundled inside the zip.
                foreach ($decodedPatches['patches'] ?? [] as $packagePatches) {
                    foreach ($packagePatches as $patch) {
                        self::assertContains('typo3-lab-starter/' . $patch['url'], $entries);
                    }
                }
            } finally {
                $zip->close();
            }
        } finally {
            @unlink($output);
        }
    }

    public function testDockerfileBuildsStarterPackage(): void
    {
        $dockerfile = (string)file_get_contents(self::root() . '/Dockerfile.coolify');
        self::assertStringContainsString('php Build/Scripts/make-starter-package.php --output=public/starter/typo3-lab-starter.zip', $dockerfile);
    }
}
