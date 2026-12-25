<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Token;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Core\Site\Entity\Site;
use Webconsulting\WebconOpenData\Api\Throttle;

final readonly class MemberEndpoint
{
    public function __construct(
        private Context $context,
        private TokenStore $tokens,
        private MemberAccess $access,
        private Throttle $throttle,
    ) {}

    public function handle(ServerRequestInterface $request, Site $currentSite): ResponseInterface
    {
        $site = $currentSite->getIdentifier();
        $owner = MemberAccess::owner($request);
        if ($owner === null) {
            return new JsonResponse(['error' => 'login_required'], 401);
        }
        if (!$this->access->eligible($currentSite, $owner)) {
            return new JsonResponse(['error' => 'registration_required'], 403);
        }
        $method = $request->getMethod();
        if (!in_array($method, ['GET', 'POST'], true)) {
            return new JsonResponse(['error' => 'method_not_allowed'], 405, ['Allow' => 'GET, POST']);
        }
        if ($request->getQueryParams() !== [] || !in_array($request->getHeaderLine('Sec-Fetch-Site'), ['', 'same-origin'], true)) {
            return new JsonResponse(['error' => 'invalid_request'], 403);
        }
        $budget = $this->throttle->consume('manage', $site . ':' . $owner, 20);
        if (!$budget->isAccepted()) {
            return new JsonResponse(['error' => 'rate_limit'], 429, ['Retry-After' => (string)max(1, $budget->getRetryAfter()->getTimestamp() - time())]);
        }
        $session = MemberAccess::sessionScope($request, $currentSite, $owner);
        if ($method === 'GET') {
            $security = SecurityAspect::provideIn($this->context);
            return new JsonResponse([
                'requestToken' => RequestToken::create(self::scope($site, $owner, $session))->toHashSignedJwt($security->provideNonce()),
                'tokens' => $this->tokens->active($site, $owner, $session),
            ]);
        }
        if (!$this->verified($request, $site, $owner, $session)) {
            return new JsonResponse(['error' => 'invalid_request_token'], 403);
        }

        $body = $request->getParsedBody();
        if (!is_array($body)) {
            return new JsonResponse(['error' => 'invalid_request'], 400);
        }
        $action = $body['action'] ?? '';
        if ($action === 'delete' && is_string($body['id'] ?? null) && preg_match('/^[0-9a-f]{24}$/D', $body['id'])) {
            if (!$this->tokens->delete($site, $owner, $body['id'], $session)) {
                return new JsonResponse(['error' => 'not_found'], 404);
            }
            return new JsonResponse(['tokens' => $this->tokens->active($site, $owner, $session)]);
        }
        $label = is_string($body['label'] ?? null) ? trim($body['label']) : '';
        $days = $body['days'] ?? null;
        $allowedDays = $session === '' ? array_map('strval', TokenStore::DAYS) : ['0'];
        if ($action !== 'create' || !TokenStore::validLabel($label) || !in_array($days, $allowedDays, true)) {
            return new JsonResponse(['error' => 'invalid_request'], 400);
        }
        $credential = $this->tokens->issue($site, $owner, $label, (int)$days, $session);
        if ($credential === null) {
            return new JsonResponse(['error' => 'token_limit'], 409);
        }
        return new JsonResponse($credential + ['tokens' => $this->tokens->active($site, $owner, $session)], 201);
    }

    /** A signed-in member can use an active token without retrieving its secret.
     * @return array{token_id: string, owner: int}|null
     */
    public function downloadToken(ServerRequestInterface $request, Site $site): ?array
    {
        $owner = MemberAccess::owner($request);
        $body = $request->getParsedBody();
        if ($request->getMethod() !== 'POST' || $owner === null || !is_array($body) || !is_string($body['id'] ?? null)
            || !$this->access->eligible($site, $owner)) {
            return null;
        }
        $session = MemberAccess::sessionScope($request, $site, $owner);
        $identifier = $site->getIdentifier();
        if (!$this->verified($request, $identifier, $owner, $session)) {
            return null;
        }
        foreach ($this->tokens->active($identifier, $owner, $session) as $token) {
            if ($token['token_id'] === $body['id']) {
                return ['token_id' => $token['token_id'], 'owner' => $owner];
            }
        }
        return null;
    }

    private static function scope(string $site, int $owner, string $session): string
    {
        return 'webcon_open_data/tokens/' . $site . '/' . $owner . ($session === '' ? '' : '/' . $session);
    }

    private function verified(ServerRequestInterface $request, string $site, int $owner, string $session): bool
    {
        $csrf = SecurityAspect::provideIn($this->context)->getReceivedRequestToken();
        return in_array($request->getHeaderLine('Sec-Fetch-Site'), ['', 'same-origin'], true)
            && $request->hasHeader(RequestToken::HEADER_NAME) && $csrf instanceof RequestToken
            && $csrf->scope === self::scope($site, $owner, $session) && $csrf->time->getTimestamp() >= time() - 3600;
    }
}
