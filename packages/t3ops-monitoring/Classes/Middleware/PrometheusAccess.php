<?php

declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\Response;

final class PrometheusAccess implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $enabled = $GLOBALS['TYPO3_CONF_VARS']['EXT']['t3ops_monitoring']['protectPrometheus'] ?? false;
        if ($request->getUri()->getPath() !== '/metrics' || $enabled !== true) {
            return $handler->handle($request);
        }

        $token = $_ENV['T3OPS_PROMETHEUS_TOKEN'] ?? getenv('T3OPS_PROMETHEUS_TOKEN');
        if (is_string($token) && preg_match('/\A[A-Za-z0-9._~-]{32,200}\z/', $token) === 1
            && hash_equals('Bearer ' . $token, $request->getHeaderLine('Authorization'))) {
            return $handler->handle($request);
        }

        return new Response('php://temp', 401, [
            'WWW-Authenticate' => 'Bearer',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
