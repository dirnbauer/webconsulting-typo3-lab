<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Http\RequestFactory;
use Webconsulting\SitePackage\Media\MapTiles;

/** Serve only PNGs. Never forward browser cookies, IP headers or upstream cookies. */
final readonly class MapTile implements MiddlewareInterface
{
    public function __construct(
        private MapTiles $tiles,
        private RequestFactory $http,
        private ResponseFactoryInterface $responses,
        private FrontendInterface $cache,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, MapTiles::PREFIX)) {
            return $handler->handle($request);
        }
        $site = $request->getAttribute('site');
        $tile = $this->tiles->tile($path);
        if ($tile === null || $request->getMethod() !== 'GET'
            || $site?->getIdentifier() !== 'desiderio'
            || !in_array($request->getHeaderLine('Sec-Fetch-Site'), ['', 'same-origin'], true)) {
            return $this->responses->createResponse(404);
        }
        $key = 'lab_map_' . str_replace(['/', '.'], '_', $tile);
        $png = $this->cache->get($key);
        if (!is_string($png)) {
            try {
                // Use the site's public origin as the referrer, never the visitor's page or query.
                $source = $this->http->request('https://tile.openstreetmap.org/' . $tile, 'GET', [
                    'headers' => [
                        'User-Agent' => 'Webconsulting-TYPO3-Lab/1.0 (+https://typo3-lab.webconsulting.at/)',
                        'Referer' => (string)$site->getBase(),
                        'Accept' => 'image/png',
                    ],
                    'allow_redirects' => false,
                    'cookies' => false,
                    'timeout' => 5,
                ]);
                $png = (string)$source->getBody();
                if ($source->getStatusCode() !== 200 || !str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
                    return $this->responses->createResponse(502);
                }
            } catch (GuzzleException) {
                return $this->responses->createResponse(502);
            }
            // OSM requires at least seven days when using a fixed cache lifetime.
            $this->cache->set($key, $png, [], 7 * 86400);
        }
        $response = $this->responses->createResponse()
            ->withHeader('Content-Type', 'image/png')
            ->withHeader('Cache-Control', 'public, max-age=604800')
            ->withHeader('Cross-Origin-Resource-Policy', 'same-origin')
            ->withHeader('X-Robots-Tag', 'noindex');
        $response->getBody()->write($png);
        return $response;
    }
}
