<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Backend;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Backend\Module\BeforeModuleCreationEvent;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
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

    /** @return iterable<string, array{string, string}> */
    public static function blogModules(): iterable
    {
        yield 'blog' => ['blog_BlogBlog', 'module-site-blog'];
        yield 'posts' => ['blog_BlogBlogPosts', 'module-site-blog-posts'];
        yield 'comments' => ['blog_BlogBlogComments', 'module-site-blog-comments'];
        yield 'setup' => ['blog_BlogBlogSetup', 'module-site-blog-setup'];
    }

    #[Test]
    #[DataProvider('overrides')]
    #[DataProvider('blogModules')]
    public function replacesOnlyTheIconWithARegisteredSvg(string $module, string $icon): void
    {
        $settings = ['access' => 'admin', 'routes' => ['_default' => ['target' => 'Controller::index']]];
        $event = new BeforeModuleCreationEvent($module, $settings + [
            'icon' => 'EXT:example/Resources/Public/Icons/logo.svg',
            'iconIdentifier' => 'old-icon',
        ]);
        $this->listener('1')($event);

        self::assertSame($settings + ['iconIdentifier' => $icon], $event->getConfiguration());
        $root = dirname(__DIR__, 3);
        $icons = require $root . '/Configuration/Icons.php';
        $file = str_replace('EXT:site_package/', $root . '/', $icons[$icon]['source']);
        self::assertFileExists($file);
        $svg = simplexml_load_file($file);
        self::assertNotFalse($svg);
        self::assertSame('0 0 64 64', (string)$svg['viewBox']);
    }

    #[Test]
    #[DataProvider('blogModules')]
    public function disabledSettingPreservesOriginalBlogIcons(string $module, string $icon): void
    {
        $settings = ['iconIdentifier' => str_replace('module-site-', 'module-', $icon)];
        $event = new BeforeModuleCreationEvent($module, $settings);
        $this->listener('0')($event);

        self::assertSame($settings, $event->getConfiguration());
    }

    #[Test]
    public function leavesOtherModulesUntouched(): void
    {
        $settings = ['icon' => 'EXT:example/Resources/Public/Icons/logo.svg'];
        $event = new BeforeModuleCreationEvent('other_module', $settings);
        $this->listener('1')($event);

        self::assertSame($settings, $event->getConfiguration());
    }

    private function listener(string $enabled): ModuleIcons
    {
        $configuration = self::createStub(ExtensionConfiguration::class);
        $configuration->method('get')->willReturnMap([['site_package', 'useBlogModuleIcons', $enabled]]);
        return new ModuleIcons($configuration);
    }
}
