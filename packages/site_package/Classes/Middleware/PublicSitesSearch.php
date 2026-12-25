<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use Webconsulting\SitePackage\PublicSites\Directory;

final readonly class PublicSitesSearch implements MiddlewareInterface
{
    public function __construct(private Directory $directory) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $params = $request->getQueryParams();
        if (($params['publicSites'] ?? '') !== '1' || $request->getMethod() !== 'GET'
            || $request->getAttribute('site')?->getIdentifier() !== 'desiderio' || $request->getUri()->getPath() !== '/') {
            return $handler->handle($request);
        }
        $get = static fn(string $key): string => is_string($params[$key] ?? null) ? trim($params[$key]) : '';
        $language = $get('lang');
        if (!isset(Directory::LANGUAGES[$language])) {
            return new JsonResponse(['error' => 'Unsupported language'], 400);
        }
        return new JsonResponse(
            $this->directory->search($language, $get('q'), $get('region'), $get('category'), (int)$get('page')),
            200,
            ['Cache-Control' => 'public, max-age=120', 'X-Robots-Tag' => 'noindex'],
        );
    }
}
