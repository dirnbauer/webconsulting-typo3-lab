<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Api;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Symfony\Component\RateLimiter\RateLimit;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use Webconsulting\WebconOpenData\Catalog;
use Webconsulting\WebconOpenData\Token\TokenStore;

final readonly class ExportEndpoint
{
    public const int PAGE_SIZE = 500;

    public function __construct(
        private Catalog $catalog,
        private SolrReader $solr,
        private TokenStore $tokens,
        private Throttle $throttle,
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
    ) {}

    public function handle(ServerRequestInterface $request, Site $site, SiteLanguage $language, string $resource): ResponseInterface
    {
        if ($request->getMethod() !== 'GET') {
            return new JsonResponse(['error' => 'method_not_allowed'], 405, ['Allow' => 'GET']);
        }
        if (!preg_match('/^([a-z][a-z0-9_-]*)\.([a-z]+)$/D', $resource, $matches)
            || !in_array($matches[2], Catalog::formats($site), true)) {
            return new JsonResponse(['error' => 'not_found'], 404);
        }
        [, $name, $format] = $matches;
        $identifier = $site->getIdentifier();
        $token = $this->tokens->authenticate($site, self::secret($request));
        if ($token === null) {
            $ip = $request->getAttribute('normalizedParams')?->getRemoteAddress() ?? 'unknown';
            $failed = $this->throttle->consume('unauthorized', $identifier . ':' . $ip, 30);
            return $failed->isAccepted()
                ? new JsonResponse(['error' => 'invalid_token'], 401, ['WWW-Authenticate' => 'Bearer realm="Open Data"'])
                : self::tooMany($failed);
        }
        $budget = $this->throttle->consume('export', $identifier . ':' . $token['owner'], Catalog::limit($site));
        if (!$budget->isAccepted()) {
            return self::tooMany($budget);
        }
        $dataset = $this->catalog->datasets($site, $language)[$name] ?? null;
        if ($dataset === null) {
            return new JsonResponse(['error' => 'not_found'], 404);
        }
        $page = self::page($request->getQueryParams());
        if ($page === null) {
            return new JsonResponse(['error' => 'invalid_pagination'], 400);
        }
        [$offset, $limit] = $page;
        $result = $this->solr->read($site, $language, $dataset, $offset, $limit);
        $body = Encoder::encode($format, array_keys($dataset['fields']), $result['records']);
        $this->tokens->markUsed($token['token_id']);
        return $this->responses->createResponse()
            ->withBody($this->streams->createStream($body))
            ->withHeader('Content-Type', Catalog::FORMATS[$format] . '; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $resource . '"')
            ->withHeader('X-Total-Count', (string)$result['total'])
            ->withHeader('X-RateLimit-Limit', (string)$budget->getLimit())
            ->withHeader('X-RateLimit-Remaining', (string)$budget->getRemainingTokens());
    }

    /**
     * @param array<string, mixed> $params
     * @return array{int, int}|null
     */
    public static function page(array $params): ?array
    {
        $limit = $params['limit'] ?? (string)self::PAGE_SIZE;
        $offset = $params['offset'] ?? '0';
        if (array_diff(array_keys($params), ['limit', 'offset']) || !is_string($limit) || !is_string($offset)
            || !preg_match('/^[1-9][0-9]{0,2}$/D', $limit) || (int)$limit > self::PAGE_SIZE
            || !preg_match('/^(0|[1-9][0-9]{0,5})$/D', $offset)) {
            return null;
        }
        return [(int)$offset, (int)$limit];
    }

    public static function secret(ServerRequestInterface $request): string
    {
        $authorization = $request->getHeaderLine('Authorization');
        // A reverse proxy may already need the Authorization header for HTTP Basic.
        if ($request->hasHeader('X-Open-Data-Token') && ($authorization === '' || stripos($authorization, 'Basic ') === 0)) {
            return $request->getHeaderLine('X-Open-Data-Token');
        }
        if (!$request->hasHeader('X-Open-Data-Token') && preg_match('/^Bearer +([^ ]+)$/iD', $authorization, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private static function tooMany(RateLimit $budget): JsonResponse
    {
        return new JsonResponse(['error' => 'rate_limit'], 429, [
            'Retry-After' => (string)max(1, $budget->getRetryAfter()->getTimestamp() - time()),
            'X-RateLimit-Limit' => (string)$budget->getLimit(),
            'X-RateLimit-Remaining' => '0',
        ]);
    }
}
