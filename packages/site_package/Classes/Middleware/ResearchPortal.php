<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use Webconsulting\SitePackage\Research\Catalog;
use Webconsulting\SitePackage\Research\Labels;
use Webconsulting\SitePackage\Research\Search;
use Webconsulting\SitePackage\Research\Sources;

final readonly class ResearchPortal implements MiddlewareInterface
{
    public function __construct(private Catalog $catalog, private Sources $sources, private Search $search, private LanguageServiceFactory $languages) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $params = $request->getQueryParams();
        $path = rtrim($request->getUri()->getPath(), '/');
        $language = $request->getAttribute('language');
        if (!$language || $request->getAttribute('site')?->getIdentifier() !== 'desiderio') {
            return $handler->handle($request);
        }
        $prefix = rtrim($language->getBase()->getPath(), '/');
        // Once moved, pass the complete query string through to TYPO3's redirect handler.
        if ($path !== $prefix . Catalog::SLUG
            && ($path !== $prefix . Catalog::PREVIOUS_SLUG || !$this->catalog->resourcePid(Catalog::PREVIOUS_SLUG))) {
            return $handler->handle($request);
        }
        $labels = new Labels($this->languages->createFromSiteLanguage($language));
        // Uncached GET form. Only the portal consumes these parameters, outside TYPO3 routing.
        $filters = is_array($params['r'] ?? null) ? $params['r'] : [];
        if (isset($filters['suggest'])) {
            $query = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';
            $documents = [];
            if (mb_strlen($query) >= 3 || preg_match('/^\p{Han}{2}$/u', $query)) {
                try {
                    $matches = $this->search->find($filters, suggest: true, labels: $labels);
                    foreach ($matches['items'] as $item) {
                        $documents[] = [
                            'title' => $item['title'] . ($item['domain'] ? ' · ' . $labels->get('external') . ' · ' . $item['domain'] : ''),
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
                $data = $this->sources->related($topic);
            } catch (\Throwable) {
                $snapshot = $this->sources->snapshot($topic);
                if (!$snapshot) {
                    return new JsonResponse([], 503);
                }
                $data = $snapshot + ['stale' => true];
            }
            $data['topic'] = $labels->topic($topic)['title'];
            $data['status'] = $labels->get($data['items'] ? 'updated' : 'noWorks', [
                'topic' => $data['topic'], 'date' => '@date@',
            ]);
            return new JsonResponse($data, 200, ['X-Robots-Tag' => 'noindex']);
        }
        if (isset($filters['id'])) {
            $id = $filters['id'];
            $item = is_string($id) && ctype_digit($id) ? $this->search->detail((int)$id, $labels) : [];
            if (!$item) {
                $message = htmlspecialchars($labels->get('notFound'));
                return new HtmlResponse(
                    '<!doctype html><html lang="' . htmlspecialchars($labels->code()) . '"><meta name="viewport" content="width=device-width, initial-scale=1">'
                    . '<title>' . $message . '</title><main><h1>' . $message . '</h1>'
                    . '<a href="?r[view]=picks">' . htmlspecialchars($labels->get('back')) . '</a></main></html>',
                    404,
                    ['Cache-Control' => 'private, no-store'],
                );
            }
            $request = $request->withAttribute('researchDetail', $item);
        }
        unset($params['r']);
        return $handler->handle($request->withQueryParams($params)->withAttribute('researchFilters', $filters)->withAttribute('researchLabels', $labels))
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
