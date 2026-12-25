<?php

declare(strict_types=1);

namespace Webconsulting\Lab\Tests\Unit\Deployment;

use Leuchtfeuer\SecureDownloads\Domain\Transfer\ExtensionConfiguration;
use Leuchtfeuer\SecureDownloads\Service\SecureDownloadService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[RunTestsInSeparateProcesses]
final class SecureDownloadsTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function environments(): iterable
    {
        yield 'DDEV' => ['additional.php.example', 'true', '1'];
        yield 'Coolify' => ['additional.coolify.php', 'false', '0'];
    }

    #[DataProvider('environments')]
    public function testSettingsAreEffectiveBeforeExtensionsLoad(string $file, string $ddev, string $logging): void
    {
        putenv('IS_DDEV_PROJECT=' . $ddev);
        putenv('TYPO3_ENCRYPTION_KEY=synthetic-test-key');
        putenv('TYPO3_VAULT_MASTER_KEY_FILE');
        $GLOBALS['TYPO3_CONF_VARS'] = ['EXTENSIONS' => ['secure_downloads' => [
            'securedDirs' => 'typo3temp|fileadmin',
            'allowPublicAccess' => '1',
            'enableGroupCheck' => '1',
            'groupCheckDirs' => 'fileadmin',
            'log' => $logging,
        ]]];

        require dirname(__DIR__, 3) . '/config/system/' . $file;

        // TYPO3 can construct this singleton before it loads ext_localconf.php.
        $settings = new ExtensionConfiguration();
        $service = new SecureDownloadService($settings);
        self::assertFalse($service->pathShouldBeSecured('/fileadmin/member-area/member-area-guide.pdf'));
        self::assertFalse($service->pathShouldBeSecured('fileadmin/_processed_/preview.jpg'));
        self::assertFalse($service->pathShouldBeSecured('/typo3temp/preview.png'));
        self::assertFalse($settings->isAllowPublicAccess());
        self::assertFalse($settings->isEnableGroupCheck());
        self::assertSame('', $settings->getGroupCheckDirs());
        self::assertSame((bool)$logging, $settings->isLog());
    }
}
