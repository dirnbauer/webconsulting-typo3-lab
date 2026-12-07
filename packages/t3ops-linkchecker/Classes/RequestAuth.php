<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use Psr\Http\Message\ServerRequestInterface;

final class RequestAuth
{
    public function __construct(private readonly Access $access, private readonly Store $store) {}
    public function verify(ServerRequestInterface $request): array
    {
        $body = (string)$request->getBody();
        $time = $request->getHeaderLine('X-T3Ops-Time');
        $nonce = $request->getHeaderLine('X-T3Ops-Nonce');
        $signature = $request->getHeaderLine('X-T3Ops-Signature');
        $secret = (string)($this->access->config()['secret'] ?? '');
        if ($request->getMethod() !== 'POST' || strlen($body) > 262144 || strlen($secret) < 32 || !ctype_digit($time) || abs(time() - (int)$time) > 300 || !preg_match('/^[a-f0-9-]{36}$/D', $nonce) || !preg_match('/^[a-f0-9]{64}$/D', $signature) || !hash_equals(hash_hmac('sha256', $time . "\n" . $nonce . "\n" . $body, $secret), $signature)) {
            throw new \RuntimeException('Authentication failed.', 401);
        }
        $this->store->nonce($nonce);
        $input = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($input) || ($input['schemaVersion'] ?? null) !== 1) throw new \RuntimeException('Unsupported protocol.', 400);
        return $input;
    }
    public function headers(string $body): array
    {
        $time = (string)time(); $nonce = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex(random_bytes(16)), 4));
        return ['Content-Type' => 'application/json', 'X-T3Ops-Time' => $time, 'X-T3Ops-Nonce' => $nonce, 'X-T3Ops-Signature' => hash_hmac('sha256', $time . "\n" . $nonce . "\n" . $body, (string)$this->access->config()['secret'])];
    }
}
