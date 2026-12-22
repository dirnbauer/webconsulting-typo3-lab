<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\WebconOpenData\Catalog;
use Webconsulting\WebconOpenData\Token\MemberEndpoint;

final readonly class Middleware implements MiddlewareInterface
{
    public function __construct(private MemberEndpoint $members, private ExportEndpoint $exports, private LoggerInterface $logger) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');
        if (!$site instanceof Site || !$language instanceof SiteLanguage || !$language->isEnabled()) {
            return $handler->handle($request);
        }
        $base = rtrim($language->getBase()->getPath(), '/') . Catalog::PATH;
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, $base) || !Catalog::enabled($site)) {
            return $handler->handle($request);
        }
        $resource = substr($path, strlen($base));
        try {
            if (!$request->getAttribute('normalizedParams')?->isHttps()) {
                $response = new JsonResponse(['error' => 'https_required'], 403);
            } elseif ($resource === 'tokens') {
                $response = $this->members->handle($request, $site);
            } else {
                $response = $this->exports->handle($request, $site, $language, $resource);
            }
        } catch (\Throwable $error) {
            // Do not log request headers, payloads, query strings or exception arguments.
            $this->logger->error('Open Data request failed ({type}, {file}:{line})', [
                'type' => $error::class, 'file' => basename($error->getFile()), 'line' => $error->getLine(),
            ]);
            $response = new JsonResponse(['error' => 'unavailable'], 503);
        }
        return $response
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->withHeader('X-Robots-Tag', 'noindex');
    }
}
