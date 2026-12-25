<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\PagePassword;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\SiteInterface;
use TYPO3\CMS\Frontend\Cache\CacheInstruction;
use Webconsulting\SitePackage\Features\PagePassword\Demo;
use Webconsulting\SitePackage\Middleware\PagePasswordDemo;

final class DemoTest extends TestCase
{
    public function testTheInvitationLeadsToAProtectedPageWithASeparateLoginForm(): void
    {
        $config = Yaml::parseFile(dirname(__DIR__, 6) . '/config/sites/desiderio/config.yaml');
        $pages = Demo::pages(42);
        $content = Demo::content();
        self::assertSame('t3://page?uid=' . Demo::UNLOCK, $config['pagepassword_default_login_page']);
        self::assertSame(0, $pages[Demo::INTRO]['nav_hide']);
        self::assertStringContainsString(Demo::PASSWORD, $content['guide']['content']);
        self::assertSame('t3://page?uid=' . Demo::SECRET, $content['intro']['button_link']);
        self::assertSame('pagepassword_form', $content['form']['CType']);
        self::assertSame(Demo::UNLOCK, $content['form']['pid']);
        self::assertSame(1, $pages[Demo::SECRET]['tx_pagepassword_enable']);
        self::assertSame(Demo::SECRET, $content['notes']['pid']);

        foreach ([Demo::UNLOCK, Demo::SECRET] as $uid) {
            self::assertSame(Demo::INTRO, $pages[$uid]['pid']);
            self::assertSame(1, $pages[$uid]['nav_hide']);
            self::assertSame(1, $pages[$uid]['no_search']);
            self::assertSame(1, $pages[$uid]['no_index']);
            self::assertSame(0, $pages[$uid]['tx_staticfilecache_cache']);
            self::assertSame(0, $pages[$uid]['tx_staticfilecache_cache_force']);
        }
    }

    /** @return iterable<string, array{int, string, bool}> */
    public static function routes(): iterable
    {
        yield 'password form' => [Demo::UNLOCK, 'desiderio', true];
        yield 'session content' => [Demo::SECRET, 'desiderio', true];
        yield 'public invitation' => [Demo::INTRO, 'desiderio', false];
        yield 'other site' => [Demo::SECRET, 'other', false];
    }

    #[DataProvider('routes')]
    public function testOnlySessionPagesDisableCachingBeforeRendering(int $uid, string $identifier, bool $private): void
    {
        $site = $this->createStub(SiteInterface::class);
        $site->method('getIdentifier')->willReturn($identifier);
        $request = (new ServerRequest())->withAttribute('site', $site)
            ->withAttribute('routing', new PageArguments($uid, '0', []));
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->willReturnCallback(
            static function (ServerRequestInterface $request) use ($private): Response {
                $cache = $request->getAttribute('frontend.cache.instruction') ?? new CacheInstruction();
                self::assertSame(!$private, $cache->isCachingAllowed());
                return (new Response())->withHeader('Cache-Control', 'public');
            },
        );
        $response = (new PagePasswordDemo())->process($request, $handler);
        self::assertSame($private ? 'private, no-store' : 'public', $response->getHeaderLine('Cache-Control'));
        self::assertSame($private ? 'noindex, nofollow' : '', $response->getHeaderLine('X-Robots-Tag'));
    }
}
