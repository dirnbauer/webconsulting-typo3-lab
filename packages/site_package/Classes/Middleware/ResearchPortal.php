<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use Webconsulting\SitePackage\Research\Catalog;
use Webconsulting\SitePackage\Research\Search;
use Webconsulting\SitePackage\Research\Sources;

final readonly class ResearchPortal implements MiddlewareInterface
{
    public function __construct(private Catalog $catalog, private Sources $sources, private Search $search) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $params = $request->getQueryParams();
        $path = rtrim($request->getUri()->getPath(), '/');
        if ($request->getAttribute('site')?->getIdentifier() !== 'desiderio'
            || !in_array($path, [Catalog::SLUG, '/de' . Catalog::SLUG], true)) {
            return $handler->handle($request);
        }
        // Uncached GET form. Only the portal consumes these parameters, outside TYPO3 routing.
        $filters = is_array($params['r'] ?? null) ? $params['r'] : [];
        if (isset($filters['suggest'])) {
            $query = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
            $documents = [];
            if (mb_strlen($query) >= 3) {
                try {
                    $matches = $this->search->find(['p' => '1', 'size' => '10'] + $filters);
                    foreach (array_slice($matches['items'], 0, 5) as $item) {
                        $documents[] = [
                            'title' => $item['title'] . ($item['domain'] ? ' · Extern · ' . $item['domain'] : ''),
                            'link' => $item['origin'] ?: $item['detailUrl'],
                            'content' => $item['subject'],
                        ];
                    }
                } catch (\Throwable) {
                    return new JsonResponse([], 503);
                }
            }
            return new JsonResponse(['documents' => $documents], 200, ['Cache-Control' => 'private, no-store']);
        }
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
        if (isset($filters['id'])) {
            $id = $filters['id'];
            $item = is_string($id) && ctype_digit($id) ? $this->search->detail((int)$id) : [];
            if (!$item) {
                return new HtmlResponse(
                    '<!doctype html><html lang="de"><meta name="viewport" content="width=device-width, initial-scale=1">'
                    . '<title>Beitrag nicht gefunden</title><main><h1>Beitrag nicht gefunden</h1>'
                    . '<a href="?r[view]=picks">Zum Forschungsportal</a></main></html>',
                    404,
                    ['Cache-Control' => 'private, no-store'],
                );
            }
            $request = $request->withAttribute('researchDetail', $item);
        }
        unset($params['r']);
        return $handler->handle($request->withQueryParams($params)->withAttribute('researchFilters', $filters))
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
