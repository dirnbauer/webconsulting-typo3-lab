<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Deployment;

use PHPUnit\Framework\TestCase;
use Webconsulting\Lab\Build\CiDropPrivatePackages;

/**
 * GitHub has no copy of the in2code token, so the Quality job drops Powermail
 * and Powermail Conditions from its throw-away checkout
 * (Build/Scripts/ci-drop-private-packages.php). The expected hashes of the
 * fixtures were computed with Composer's own Locker::getContentHash().
 */
final class CiDropPrivatePackagesTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/Fixtures/CiDropPrivatePackages';

    public static function setUpBeforeClass(): void
    {
        require_once self::root() . '/Build/Scripts/ci-drop-private-packages.php';
    }

    private static function root(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function read(string $path): string
    {
        $contents = file_get_contents($path);
        self::assertIsString($contents, $path);

        return $contents;
    }

    public function testFixtureHashesAreComposersOwn(): void
    {
        self::assertSame('fc6db51fef2dfaf74d46408cc2a35bb7', CiDropPrivatePackages::composerContentHash(self::read(self::FIXTURES . '/input/composer.json')));
        self::assertSame('741b906b70c6ca952f6b73e1f583846b', CiDropPrivatePackages::composerContentHash(self::read(self::FIXTURES . '/expected/composer.json')));
    }

    /**
     * The repository's own files, before the drop (developer checkout) and
     * after it (CI checkout): the hash they carry is the one the script computes.
     */
    public function testRepositoryHashesMatchTheScript(): void
    {
        $lock = json_decode(self::read(self::root() . '/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($lock);
        self::assertSame($lock['content-hash'], CiDropPrivatePackages::composerContentHash(self::read(self::root() . '/composer.json')));
    }

    public function testDropProducesTheExpectedFiles(): void
    {
        $result = CiDropPrivatePackages::drop(
            self::read(self::FIXTURES . '/input/composer.json'),
            self::read(self::FIXTURES . '/input/composer.lock'),
        );

        self::assertSame(self::read(self::FIXTURES . '/expected/composer.json'), $result['composerJson']);
        self::assertSame(self::read(self::FIXTURES . '/expected/composer.lock'), $result['composerLock']);
        self::assertStringNotContainsString('in2code', $result['composerJson']);
        self::assertStringNotContainsString('in2code', $result['composerLock']);
        // Empty objects stay objects: Composer writes {} and so must we.
        self::assertStringContainsString('"stability-flags": {}', $result['composerLock']);
    }

    public function testASecondRunChangesNothing(): void
    {
        $composerJson = self::read(self::FIXTURES . '/expected/composer.json');
        $composerLock = self::read(self::FIXTURES . '/expected/composer.lock');

        $result = CiDropPrivatePackages::drop($composerJson, $composerLock);

        self::assertSame($composerJson, $result['composerJson']);
        self::assertSame($composerLock, $result['composerLock']);
        self::assertSame([], $result['messages']);
    }

    public function testTheRepositoryLockRoundTripsByteForByte(): void
    {
        $lock = self::read(self::root() . '/composer.lock');
        $decoded = json_decode($lock, false, 512, JSON_THROW_ON_ERROR);

        self::assertSame($lock, CiDropPrivatePackages::encode($decoded, '    '));
    }

    public function testStudioIsLockedToItsRepositoryAndRemovedFromPublicCi(): void
    {
        $composerJson = self::read(self::root() . '/composer.json');
        $composerLock = self::read(self::root() . '/composer.lock');
        $studio = array_values(array_filter(
            json_decode($composerLock, true, 512, JSON_THROW_ON_ERROR)['packages'],
            static fn (array $package): bool => $package['name'] === 'webconsulting/powermail-studio',
        ));
        if (!str_contains($composerJson, 'in2code/powermail')) {
            // GitHub CI after ci-drop-private-packages.php has already removed
            // the private Powermail stack from the throw-away checkout.
            self::assertSame([], $studio);
            self::assertStringNotContainsString('powermail-studio', $composerJson);
            self::assertStringNotContainsString('powermail-studio', $composerLock);

            return;
        }
        self::assertCount(1, $studio);
        self::assertSame('git', $studio[0]['source']['type']);
        self::assertSame('https://github.com/dirnbauer/typo3-powermail-studio.git', $studio[0]['source']['url']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{40}$/', $studio[0]['source']['reference']);
        self::assertSame($studio[0]['source']['reference'], $studio[0]['dist']['reference']);
        self::assertSame('zip', $studio[0]['dist']['type']);

        $public = CiDropPrivatePackages::drop($composerJson, $composerLock);
        self::assertStringNotContainsString('powermail-studio', $public['composerJson']);
        self::assertStringNotContainsString('powermail-studio', $public['composerLock']);
    }

    public function testAnotherPackageRequiringPowermailStopsTheDrop(): void
    {
        $lock = json_decode(self::read(self::FIXTURES . '/input/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($lock);
        $lock['packages'][2]['require']['in2code/powermail'] = '^14.0';

        $this->expectExceptionCode(1790200006);
        CiDropPrivatePackages::drop(
            self::read(self::FIXTURES . '/input/composer.json'),
            (string)json_encode($lock),
        );
    }

    public function testAPackageRequiringAReplacedNameStopsTheDrop(): void
    {
        $lock = json_decode(self::read(self::FIXTURES . '/input/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($lock);
        $lock['packages'][2]['require']['typo3-ter/powermail'] = '*';

        $this->expectExceptionCode(1790200006);
        CiDropPrivatePackages::drop(
            self::read(self::FIXTURES . '/input/composer.json'),
            (string)json_encode($lock),
        );
    }

    public function testAnUnknownComposerRepositoryStopsTheDrop(): void
    {
        $json = json_decode(self::read(self::FIXTURES . '/input/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        $json['repositories'][] = ['type' => 'composer', 'url' => 'https://example.repo.packagist.com/someone/'];

        $this->expectExceptionCode(1790200004);
        CiDropPrivatePackages::drop(
            (string)json_encode($json),
            self::read(self::FIXTURES . '/input/composer.lock'),
        );
    }

    public function testTheIn2codeRepositoryMustServeOnlyThePrivatePackages(): void
    {
        $json = json_decode(self::read(self::FIXTURES . '/input/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        $json['repositories'][0]['only'][] = 'in2code/luxletter';

        $this->expectExceptionCode(1790200005);
        CiDropPrivatePackages::drop(
            (string)json_encode($json),
            self::read(self::FIXTURES . '/input/composer.lock'),
        );
    }

    public function testPublicPackagistMayStay(): void
    {
        $json = json_decode(self::read(self::FIXTURES . '/input/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        $json['repositories'][] = ['type' => 'composer', 'url' => 'https://repo.packagist.org'];

        $result = CiDropPrivatePackages::drop(
            (string)json_encode($json),
            self::read(self::FIXTURES . '/input/composer.lock'),
        );

        self::assertStringContainsString('https://repo.packagist.org', $result['composerJson']);
    }

    public function testInstallerWithoutTokenAlsoDropsDependentSiteSets(): void
    {
        $directory = sys_get_temp_dir() . '/installer-' . bin2hex(random_bytes(6));
        $site = $directory . '/config/sites/desiderio';
        mkdir($site, 0700, true);
        try {
            foreach (['composer.json', 'composer.lock'] as $file) {
                copy(self::FIXTURES . '/input/' . $file, $directory . '/' . $file);
            }
            copy(self::root() . '/config/sites/desiderio/config.yaml', $site . '/config.yaml');
            $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(self::root() . '/Build/Scripts/lib/drop-powermail.php')
                . ' ' . escapeshellarg($directory);
            exec($command, $output, $status);
            self::assertSame(0, $status, implode("\n", $output));
            self::assertSame(self::read(self::FIXTURES . '/expected/composer.lock'), self::read($directory . '/composer.lock'));
            $config = self::read($site . '/config.yaml');
            self::assertStringContainsString('webconsulting/webcon-jev', $config);
            self::assertDoesNotMatchRegularExpression('/^\s*-.*(?:powermail|desiderio-conditions|femanager|desiderio-members|site-package-members|site-package-newsletter)/mi', $config);
            self::assertStringContainsString('tt_content.powermail_pi1 = TEXT', self::read($site . '/setup.typoscript'));
        } finally {
            foreach ([$directory . '/composer.json', $directory . '/composer.lock', $site . '/config.yaml', $site . '/setup.typoscript'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($site);
            rmdir($directory . '/config/sites');
            rmdir($directory . '/config');
            rmdir($directory);
        }
    }

    public function testItRefusesToRunOutsideCiWithoutForce(): void
    {
        $directory = sys_get_temp_dir() . '/ci-drop-' . bin2hex(random_bytes(6));
        mkdir($directory);
        try {
            foreach (['composer.json', 'composer.lock'] as $file) {
                copy(self::FIXTURES . '/input/' . $file, $directory . '/' . $file);
            }
            $before = self::read($directory . '/composer.lock');

            self::assertSame(1, CiDropPrivatePackages::main(['--root=' . $directory], [], $directory));
            self::assertSame(1, CiDropPrivatePackages::main(['--root=' . $directory], ['CI' => 'true'], $directory));
            self::assertSame($before, self::read($directory . '/composer.lock'));

            self::assertSame(0, CiDropPrivatePackages::main(['--root=' . $directory], ['CI' => 'true', 'GITHUB_ACTIONS' => 'true'], $directory));
            self::assertSame(self::read(self::FIXTURES . '/expected/composer.lock'), self::read($directory . '/composer.lock'));
        } finally {
            foreach (glob($directory . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    /**
     * The Quality workflow drops the packages instead of reading a token, and
     * the Docker build never sees the script.
     */
    public function testWorkflowAndImageBuildWiring(): void
    {
        $workflow = self::read(self::root() . '/.github/workflows/quality.yml');
        // The name may appear in a comment; no step may read the secret or an env of that name.
        self::assertDoesNotMatchRegularExpression('/secrets\.IN2CODE|\$\{?IN2CODE_PACKAGIST_TOKEN|IN2CODE_PACKAGIST_TOKEN\s*:/', $workflow);
        self::assertStringNotContainsString('in2code.repo.packagist.com', $workflow);
        self::assertStringNotContainsString('composer config --global --auth', $workflow);

        $drop = strpos($workflow, 'php Build/Scripts/ci-drop-private-packages.php');
        $install = strpos($workflow, 'composer install');
        self::assertIsInt($drop, 'The Quality job must drop the in2code packages.');
        self::assertIsInt($install);
        self::assertLessThan($install, $drop, 'The drop must run before composer install.');
        self::assertStringNotContainsString('--force', substr($workflow, $drop, 80));

        self::assertStringNotContainsString('ci-drop-private-packages', self::read(self::root() . '/Dockerfile.coolify'));
        self::assertMatchesRegularExpression('#^Build/Scripts/ci-drop-private-packages\.php$#m', self::read(self::root() . '/.dockerignore'));
    }
}
