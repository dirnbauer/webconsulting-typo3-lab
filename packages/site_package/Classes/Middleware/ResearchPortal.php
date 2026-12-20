<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use Webconsulting\SitePackage\Research\Sources;
use Webconsulting\SitePackage\Research\Catalog;

final readonly class ResearchPortal implements MiddlewareInterface
{
    public function __construct(private Catalog $catalog, private Sources $sources) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $params = $request->getQueryParams();
        $path = rtrim($request->getUri()->getPath(), '/');
        if ($request->getAttribute('site')?->getIdentifier() !== 'desiderio'
            || !in_array($path, [Catalog::SLUG, '/de' . Catalog::SLUG], true)) {
            return $handler->handle($request);
        }
        // Uncached GET form. Only the portal consumes these parameters, outside TYPO3 routing.
        $filters = $params['r'] ?? [];
        if (isset($filters['related']) && is_string($filters['related'])) {
            $topic = $this->catalog->records(Catalog::TOPIC)[$filters['related']] ?? null;
            if (!$topic) {
                return new JsonResponse([], 404);
            }
            try {
                return new JsonResponse($this->sources->related($topic), 200, ['X-Robots-Tag' => 'noindex']);
            } catch (\Throwable) {
                $snapshot = $this->sources->snapshot($topic);
                return $snapshot ? new JsonResponse($snapshot + ['stale' => true]) : new JsonResponse([], 503);
            }
        }
        unset($params['r']);
        return $handler->handle($request->withQueryParams($params)->withAttribute('researchFilters', $filters))
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
