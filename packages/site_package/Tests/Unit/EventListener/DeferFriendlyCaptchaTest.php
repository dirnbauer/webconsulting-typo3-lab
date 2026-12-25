<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\EventListener;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Page\Event\BeforeJavaScriptsRenderingEvent;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;
use TYPO3\CMS\Core\SystemResource\Type\PublicResourceInterface;
use Webconsulting\SitePackage\EventListener\DeferFriendlyCaptcha;

final class DeferFriendlyCaptchaTest extends TestCase
{
    #[Test]
    public function defersTheBundledSiteSdkWithoutResolvingAnExtensionPath(): void
    {
        $listener = new DeferFriendlyCaptcha(
            $this->createStub(SystemResourceFactory::class),
            $this->createStub(SystemResourcePublisherInterface::class),
        );
        $assets = new AssetCollector();
        $path = '/_assets/vite/friendlycaptcha/1.1.1/site.compat.min.js';
        $assets->addJavaScript('friendlycaptcha', $path);
        $listener(new BeforeJavaScriptsRenderingEvent($assets, false, false));
        $script = $assets->getJavaScripts()['friendlycaptcha'];
        self::assertStringEndsWith('/captcha-on-demand.js', $script['source']);
        self::assertSame($path, $script['attributes']['data-sdk']);
    }

    #[Test]
    public function onlyTheLocalSdkIsDeferredOnceInItsOwnRenderingPass(): void
    {
        $path = 'EXT:friendlycaptcha_official/Resources/Public/JavaScript/lib/sdk@0.1.26-site.compat.min.js';
        $factory = $this->createMock(SystemResourceFactory::class);
        $resource = $this->createStub(PublicResourceInterface::class);
        $factory->expects(self::once())->method('createPublicResource')->with($path)->willReturn($resource);
        $publisher = $this->createMock(SystemResourcePublisherInterface::class);
        $publisher->expects(self::once())->method('generateUri')->with($resource, null)->willReturn(new Uri('/_assets/hash/sdk.js?v=12'));
        $listener = new DeferFriendlyCaptcha($factory, $publisher);
        $assets = new AssetCollector();
        $event = new BeforeJavaScriptsRenderingEvent($assets, false, false);
        $listener($event);
        self::assertSame([], $assets->getJavaScripts());
        $assets->addJavaScript('other', 'other.js');
        $assets->addJavaScript('friendlycaptcha', $path, ['async' => true]);
        $listener(new BeforeJavaScriptsRenderingEvent($assets, true, false));
        $listener(new BeforeJavaScriptsRenderingEvent($assets, false, true));
        self::assertSame($path, $assets->getJavaScripts()['friendlycaptcha']['source']);
        $listener($event);
        $listener($event);
        $result = $assets->getJavaScripts();
        self::assertSame('other.js', $result['other']['source']);
        self::assertStringEndsWith('/captcha-on-demand.js', $result['friendlycaptcha']['source']);
        self::assertSame(['defer' => true, 'data-sdk' => '/_assets/hash/sdk.js?v=12'], $result['friendlycaptcha']['attributes']);
        self::assertTrue($result['friendlycaptcha']['options']['csp']);
    }
}
