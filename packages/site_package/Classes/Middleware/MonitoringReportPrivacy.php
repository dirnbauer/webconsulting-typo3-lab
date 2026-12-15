<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\NormalizedParams;

final readonly class MonitoringReportPrivacy implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $body = $request->getParsedBody();
        $endpoint = (is_array($body) ? ($body['eID'] ?? null) : null) ?? $request->getQueryParams()['eID'] ?? null;
        if ($endpoint !== 't3monitoring') {
            return $handler->handle($request);
        }

        // TYPO3 builds report returnUrl links from normalizedParams. Do not copy
        // the monitoring secret into them. Client authentication still receives
        // the original query parameters and decides whether to allow access.
        $server = $request->getServerParams();
        $server['REQUEST_URI'] = '/index.php';
        $server['QUERY_STRING'] = '';
        $params = NormalizedParams::createFromServerParams($server);
        $response = $handler->handle($request->withAttribute('normalizedParams', $params));

        return $response->withHeader('Cache-Control', 'private, no-store');
    }
}
