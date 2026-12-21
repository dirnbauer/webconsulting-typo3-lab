<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Backend;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Backend\Module\BeforeModuleCreationEvent;
use Webconsulting\SitePackage\Backend\ModuleIcons;

final class ModuleIconsTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function overrides(): iterable
    {
        yield 'applications' => ['jobapplications_backend', 'module-site-applications'];
        yield 'cache' => ['web_staticfilecache', 'module-site-staticfilecache'];
        yield 'newsletter' => ['webcon_newsletter', 'module-site-newsletter'];
    }

    #[Test]
    #[DataProvider('overrides')]
    public function replacesOnlyTheIconWithARegisteredSvg(string $module, string $icon): void
    {
        $settings = ['access' => 'admin', 'routes' => ['_default' => ['target' => 'Controller::index']]];
        $event = new BeforeModuleCreationEvent($module, $settings + [
            'icon' => 'EXT:example/Resources/Public/Icons/logo.svg',
            'iconIdentifier' => 'old-icon',
        ]);
        (new ModuleIcons())($event);

        self::assertSame($settings + ['iconIdentifier' => $icon], $event->getConfiguration());
        $root = dirname(__DIR__, 3);
        $icons = require $root . '/Configuration/Icons.php';
        self::assertFileExists(str_replace('EXT:site_package/', $root . '/', $icons[$icon]['source']));
    }

    #[Test]
    public function leavesOtherModulesUntouched(): void
    {
        $settings = ['icon' => 'EXT:example/Resources/Public/Icons/logo.svg'];
        $event = new BeforeModuleCreationEvent('other_module', $settings);
        (new ModuleIcons())($event);

        self::assertSame($settings, $event->getConfiguration());
    }
}
