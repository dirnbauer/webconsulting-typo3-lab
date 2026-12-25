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
use Webconsulting\WebconOpenData\Token\MemberEndpoint;
use Webconsulting\WebconOpenData\Token\TokenStore;
use ZipStream\ZipStream;

final readonly class ExportEndpoint
{
    public const int PAGE_SIZE = 500;

    public function __construct(
        private Catalog $catalog,
        private SolrReader $solr,
        private TokenStore $tokens,
        private MemberEndpoint $members,
        private Throttle $throttle,
        private ResponseFactoryInterface $responses,
        private StreamFactoryInterface $streams,
    ) {}

    public function handle(ServerRequestInterface $request, Site $site, SiteLanguage $language, string $resource): ResponseInterface
    {
        $complete = str_starts_with($resource, 'download/');
        $methods = $complete ? ['GET', 'POST'] : ['GET'];
        if (!in_array($request->getMethod(), $methods, true)) {
            return new JsonResponse(['error' => 'method_not_allowed'], 405, ['Allow' => implode(', ', $methods)]);
        }
        $file = $complete ? substr($resource, strlen('download/')) : $resource;
        if (!preg_match('/^([a-z][a-z0-9_-]*)\.([a-z]+)(\.zip)?$/D', $file, $matches)
            || !in_array($matches[2], Catalog::formats($site), true)
            || (isset($matches[3]) && (!$complete || $matches[1] !== 'all'))) {
            return new JsonResponse(['error' => 'not_found'], 404);
        }
        [, $name, $format] = $matches;
        $archive = isset($matches[3]);
        $identifier = $site->getIdentifier();
        $token = $request->getMethod() === 'POST'
            ? $this->members->downloadToken($request, $site)
            : $this->tokens->authenticate($site, self::secret($request));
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
        $datasets = $this->catalog->datasets($site, $language);
        if (!$datasets || (!$archive && !isset($datasets[$name]))) {
            return new JsonResponse(['error' => 'not_found'], 404);
        }
        $page = self::page($request->getQueryParams());
        if ($page === null || ($complete && $request->getQueryParams() !== [])) {
            return new JsonResponse(['error' => 'invalid_pagination'], 400);
        }

        $response = $this->responses->createResponse();
        if ($archive) {
            $body = fopen('php://temp', 'w+b');
            if ($body === false) {
                throw new \RuntimeException('Cannot open archive.');
            }
            $zip = new ZipStream(outputStream: $body, sendHttpHeaders: false);
            foreach ($datasets as $key => $dataset) {
                $records = $this->solr->records($site, $language, $dataset);
                $part = Encoder::stream($format, array_keys($dataset['fields']), $records);
                $zip->addFileFromStream($key . '.' . $format, $part);
                unset($part);
            }
            $zip->finish();
            rewind($body);
            $file = 'open-data-' . $format . '.zip';
            $type = 'application/zip';
        } else {
            [$offset, $limit] = $page;
            $dataset = $datasets[$name];
            $records = $this->solr->records($site, $language, $dataset, $offset, $complete ? null : $limit);
            $body = Encoder::stream($format, array_keys($dataset['fields']), $records);
            $response = $response->withHeader('X-Total-Count', (string)$records->getReturn());
            $type = Catalog::FORMATS[$format] . '; charset=utf-8';
        }
        $this->tokens->markUsed($token['token_id']);
        return $response
            ->withBody($this->streams->createStreamFromResource($body))
            ->withHeader('Content-Type', $type)
            ->withHeader('Content-Disposition', 'attachment; filename="' . $file . '"')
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
