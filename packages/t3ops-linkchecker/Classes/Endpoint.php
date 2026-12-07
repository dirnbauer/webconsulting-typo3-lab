<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\JsonResponse;

final class Endpoint
{
    public function __construct(private readonly RequestAuth $auth, private readonly Store $store, private readonly Repair $repair) {}
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $input = $this->auth->verify($request);
            $action = $input['action'] ?? '';
            $id = $input['requestId'] ?? '';
            if (in_array($action, ['check', 'status', 'repair', 'repair-status'], true) && (!is_string($id) || !preg_match('/^[a-f0-9-]{36}$/D', $id))) throw new \RuntimeException('Invalid request identity.', 400);
            $response = match ($action) {
                'health' => ['schemaVersion' => 1] + $this->store->identity(),
                'check' => $this->status($this->store->put($id, 'check', [])),
                'status' => $this->status($this->required($id, 'check')),
                'preview' => $this->repair->preview((string)($input['checkId'] ?? ''), (array)($input['ids'] ?? []), (string)($input['replacement'] ?? '')),
                'repair' => $this->repairStatus($this->repair->queue($id, (string)($input['token'] ?? ''), substr((string)($input['actor'] ?? ''), 0, 255))),
                'repair-status' => $this->repairStatus($this->required($id, 'repair')),
                'targets' => ['targets' => $this->repair->targets((string)($input['checkId'] ?? ''), (string)($input['findingId'] ?? ''), substr((string)($input['query'] ?? ''), 0, 100))],
                default => throw new \RuntimeException('Unknown operation.', 400),
            };
            return new JsonResponse($response, 200, ['Cache-Control' => 'no-store']);
        } catch (\Throwable $error) {
            $code = in_array($error->getCode(), [400, 401, 403, 404, 409, 422], true) ? $error->getCode() : 500;
            if ($code === 500) \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Log\LogManager::class)->getLogger(self::class)->error('Link-check request failed', ['exception' => $error]);
            $message = in_array($code, [403, 409, 422], true) && $error::class === \RuntimeException::class && str_starts_with($error->getFile(), __DIR__ . DIRECTORY_SEPARATOR) ? $error->getMessage() : match ($code) { 401 => 'Authentication failed.', 403 => 'Connector permissions are incomplete.', 409 => 'The operation or content changed.', 422 => 'The selected replacement cannot be applied.', default => 'The connector could not complete this request. Check the TYPO3 log and connector setup, then retry.' };
            return new JsonResponse(['error' => $message], $code, ['Cache-Control' => 'no-store']);
        }
    }
    private function required(string $id, string $kind): array
    {
        $job = $this->store->get($id);
        if (!$job || $job['kind'] !== $kind) throw new \RuntimeException('Request not found.', 404);
        InstallationIdentity::assertJob($job);
        return $job;
    }
    private function status(array $job): array { return ['requestId' => $job['id'], 'status' => $job['status']] + $job['result']; }
    private function repairStatus(array $job): array
    {
        return in_array($job['status'], ['complete', 'failed'], true) ? $job['result'] : ['requestId' => $job['id'], 'queued' => true];
    }
}
