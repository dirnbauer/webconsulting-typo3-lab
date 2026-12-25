<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Middleware;

use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ResponseFactory;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use Webconsulting\SitePackage\Media\MapTiles;
use Webconsulting\SitePackage\Middleware\MapTile;

#[BackupGlobals(true)]
final class MapTileTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] = 'test-fixture';
    }

    public function testOnlyTilesNearThePublishedMapAreServed(): void
    {
        $tiles = new MapTiles(new HashService());
        $path = $tiles->path(51.45450, -2.58790, 15);
        self::assertSame('15/16148/10903.png', $tiles->tile($path . '/15/16148/10903'));
        self::assertNull($tiles->tile($path . '/15/0/0'));
        self::assertNull($tiles->tile($path . '/19/258368/174448'));
        self::assertNull($tiles->tile($path . '/15/16148/10903/other'));
    }

    public function testOnlyThePngCrossesTheBoundaryAndCachedTilesNeedNoRequest(): void
    {
        $tiles = new MapTiles(new HashService());
        $path = $tiles->path(51.45450, -2.58790, 15) . '/15/16148/10903';
        $request = (new ServerRequest('https://example.org' . $path))
            ->withAttribute('site', new Site('desiderio', 505, ['base' => 'https://example.org/']))
            ->withHeader('Cookie', 'session=test')
            ->withHeader('X-Forwarded-For', '192.0.2.1')
            ->withHeader('Referer', 'https://example.org/private?query=test');
        $png = "\x89PNG\r\n\x1a\n" . 'sample';
        $upstream = (new Response())->withHeader('Set-Cookie', 'upstream=test');
        $upstream->getBody()->write($png);
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::once())->method('request')->with(
            'https://tile.openstreetmap.org/15/16148/10903.png',
            'GET',
            self::callback(static function (array $options): bool {
                self::assertFalse($options['cookies']);
                self::assertFalse($options['allow_redirects']);
                self::assertSame('https://example.org/', $options['headers']['Referer']);
                self::assertSame(['User-Agent', 'Referer', 'Accept'], array_keys($options['headers']));
                return true;
            }),
        )->willReturn($upstream);
        $cache = $this->createMock(FrontendInterface::class);
        $cache->expects(self::exactly(2))->method('get')->willReturn(false, $png);
        $cache->expects(self::once())->method('set')->with('lab_map_15_16148_10903_png', $png, [], 604800);
        $middleware = new MapTile($tiles, $http, new ResponseFactory(), $cache);
        $handler = $this->createStub(RequestHandlerInterface::class);
        for ($i = 0; $i < 2; ++$i) {
            $response = $middleware->process($request, $handler);
            self::assertSame(200, $response->getStatusCode());
            self::assertFalse($response->hasHeader('Set-Cookie'));
            self::assertSame($png, (string)$response->getBody());
        }
        self::assertSame(404, $middleware->process($request->withHeader('Sec-Fetch-Site', 'cross-site'), $handler)->getStatusCode());
    }
}
