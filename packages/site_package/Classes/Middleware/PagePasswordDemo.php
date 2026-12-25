<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\Cache\CacheInstruction;
use Webconsulting\SitePackage\Features\PagePassword\Demo;

/** Run before TYPO3 reads the page cache. EXT:page_password handles access and redirects. */
final readonly class PagePasswordDemo implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $routing = $request->getAttribute('routing');
        if (!$routing instanceof PageArguments
            || !in_array($routing->getPageId(), [Demo::UNLOCK, Demo::SECRET], true)
            || $request->getAttribute('site')?->getIdentifier() !== 'desiderio') {
            return $handler->handle($request);
        }

        $cache = $request->getAttribute('frontend.cache.instruction') ?? new CacheInstruction();
        $cache->disableCache('EXT:site_package: session-specific Page Password demo');
        return $handler->handle($request->withAttribute('frontend.cache.instruction', $cache))
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
