<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\{MiddlewareInterface, RequestHandlerInterface};
use Symfony\Component\DependencyInjection\Attribute\Lazy;
use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Core\Http\{JsonResponse, Response};
use TYPO3\CMS\Core\Log\LogManager;
use Webconsulting\T3ops\{Pairing, Registry, Signature, Store};
use Webconsulting\T3ops\Inventory\HardeningProvider;

final readonly class Api implements MiddlewareInterface
{
    private const PREFIX = '/_t3ops/v1/';
    private const ERRORS = [
        400 => ['bad_request', 'Invalid request.'], 401 => ['unauthorized', 'Authentication required.'],
        403 => ['scope_missing', 'Permission denied.'], 404 => ['not_found', 'Resource not found.'],
        409 => ['conflict', 'Request conflicts with existing data.'], 422 => ['unprocessable', 'The action cannot be applied.'],
        429 => ['rate_limited', 'Try again later.'], 500 => ['internal', 'The request could not be completed.'],
    ];

    /** This class sees every request of the website. What only the API needs is built after the path has matched. */
    public function __construct(
        #[Lazy] private Registry $registry,
        #[Lazy] private Status $status,
        #[Lazy] private Signature $signature,
        #[Lazy] private Store $store,
        private LogManager $logs,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, self::PREFIX)) {
            return $handler->handle($request);
        }
        try {
            $response = $this->route($request, substr($path, strlen(self::PREFIX)));
        } catch (\Throwable $error) {
            $status = isset(self::ERRORS[$error->getCode()]) ? $error->getCode() : 500;
            if ($status === 500) {
                $this->logs->getLogger(self::class)->error('T3 Ops request failed', ['exception' => $error]);
            }
            [$code, $message] = self::ERRORS[$status];
            if ($status === 409 && $error->getMessage() === 'wrong_instance') {
                [$code, $message] = ['wrong_instance', 'Different installation.'];
            }
            $response = new JsonResponse(['error' => compact('code', 'message') + ['requestId' => (string)Uuid::v4()]], $status);
            if ($status === 429) {
                $response = $response->withHeader('Retry-After', '60');
            }
        }
        return $response->withHeader('Cache-Control', 'private, no-store')->withHeader('X-Robots-Tag', 'noindex');
    }

    private function route(ServerRequestInterface $request, string $path): ResponseInterface
    {
        $method = $request->getMethod();
        $address = $request->getAttribute('normalizedParams')?->getRemoteAddress() ?? $request->getServerParams()['REMOTE_ADDR'] ?? '';
        if ($method === 'GET' && $path === 'ping') {
            try {
                $this->store->limit('ping:' . $address, 30);
                $last = $this->registry->workerLastRun();
                $ok = $last && $last >= time() - 900 && $last <= time();
            } catch (\Throwable $error) {
                if ($error->getCode() === 429) {
                    throw $error;
                }
                $ok = false;
            }
            return $this->text($ok ? 'ok' : 'fail', $ok ? 200 : 503);
        }
        $action = $method === 'POST' && str_starts_with($path, 'actions/') ? substr($path, 8) : null;
        $scope = $action !== null ? (Pairing::ACTIONS[$action] ?? null) : ($method === 'GET' ? match (true) {
            $path === 'status', $path === 'inventory', str_starts_with($path, 'runs/') => 'read',
            $path === 'metrics' => 'metrics', default => null,
        } : null);
        if (!$scope) {
            throw new \RuntimeException('', 404);
        }
        $stream = $request->getBody();
        $body = '';
        while (!$stream->eof() && strlen($body) <= 262144) {
            $bytes = $stream->read(262145 - strlen($body));
            if ($bytes === '') {
                break;
            }
            $body .= $bytes;
        }
        if (strlen($body) > 262144 || (int)$request->getHeaderLine('Content-Length') > 262144) {
            throw new \RuntimeException('', 400);
        }
        try {
            $this->signature->verify($request, $body, $scope);
        } catch (\RuntimeException $error) {
            if ($error->getCode() === 401) {
                // Past the limit nothing is logged either, or anyone could fill the log.
                $this->store->limit('denied:' . $address, 10);
                $this->logs->getLogger(self::class)->warning('T3 Ops authentication failed', ['reason' => $error->getMessage()]);
            }
            throw $error;
        }
        $this->store->limit('signed', 60);
        if ($action !== null) {
            try {
                $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new \RuntimeException('', 400);
            }
            if (!is_array($data) || ($data['schema'] ?? null) !== 1 || !is_string($data['id'] ?? null)
                || !Uuid::isValid($data['id']) || !is_string($data['actor'] ?? '')) {
                throw new \RuntimeException('', 400);
            }
            $id = $data['id'];
            $actor = $data['actor'] ?? '';
            unset($data['schema'], $data['id'], $data['actor']);
            if ($action === 'checks.run' && !$data && !$this->registry->run($id)) {
                $this->store->limit('refresh', 1);
            }
            $run = $this->registry->requestRun($action, $data, $id, $actor);
            // A run-only key must never recover findings by repeating a completed POST.
            return new JsonResponse(['id' => $run->id, 'action' => $run->action, 'state' => $run->state], 202);
        }
        if ($body !== '') {
            throw new \RuntimeException('', 400);
        }
        return match ($path) {
            'status' => new JsonResponse($this->status->report()),
            'inventory' => new JsonResponse($this->inventory($request)),
            'metrics' => $this->text($this->registry->metrics(), 200, 'text/plain; version=0.0.4'),
            default => new JsonResponse((array)($this->registry->run(substr($path, 5)) ?? throw new \RuntimeException('', 404))),
        };
    }

    /** The worker collects on the command line; this request knows the web server it could not see. */
    private function inventory(ServerRequestInterface $request): array
    {
        $inventory = $this->registry->inventory();
        if (($inventory['hardening']['uploads']['server'] ?? '') === 'unknown') {
            $inventory['hardening']['uploads']['server'] = HardeningProvider::server((string)($request->getServerParams()['SERVER_SOFTWARE'] ?? ''));
        }
        return $inventory;
    }

    private function text(string $body, int $status, string $type = 'text/plain'): ResponseInterface
    {
        $response = new Response('php://temp', $status, ['Content-Type' => $type]);
        $response->getBody()->write($body);
        return $response;
    }
}
