<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;

final readonly class Signature
{
    public function __construct(private Pairing $pairing, private ConnectionPool $pool) {}

    public function verify(ServerRequestInterface $request, string $body, string $scope): void
    {
        $config = $this->pairing->current();
        $time = $request->getHeaderLine('T3Ops-Time');
        $nonce = $request->getHeaderLine('T3Ops-Nonce');
        $audience = $request->getHeaderLine('T3Ops-Audience');
        $encoded = $request->getHeaderLine('T3Ops-Signature');
        if (!$config || !hash_equals($config['id'] . '.k1', $request->getHeaderLine('T3Ops-Key'))) {
            $this->deny('key');
        }
        if (!preg_match('/^\d{10}$/D', $time) || abs(time() - (int)$time) > 300) {
            $this->deny('clock_skew');
        }
        if (!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $nonce)
            || !preg_match('/^(?:-|[a-f0-9]{64})$/D', $audience) || !preg_match('/^[A-Za-z0-9_-]{86}$/D', $encoded)) {
            $this->deny('format');
        }
        $target = $request->getServerParams()['REQUEST_URI'] ?? $request->getRequestTarget();
        $message = implode("\n", ['t3ops-v1', $request->getMethod(), $target, $time, $nonce, $audience, hash('sha256', $body)]);
        try {
            $signature = sodium_base642bin($encoded, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
            $valid = sodium_crypto_sign_verify_detached($signature, $message, base64_decode($config['key'], true));
        } catch (\SodiumException|\TypeError) {
            $valid = false;
        }
        if (!$valid) {
            $this->deny('signature');
        }
        try {
            $this->pool->getConnectionForTable('tx_t3ops_nonce')->insert('tx_t3ops_nonce', ['nonce' => $nonce, 'created_at' => time()]);
        } catch (UniqueConstraintViolationException) {
            $this->deny('replay');
        }
        $instance = $this->pairing->instance();
        $discover = $audience === '-' && $request->getMethod() === 'GET' && $request->getUri()->getPath() === '/_t3ops/v1/status';
        if (!hash_equals($config['instance'], $instance) || (!$discover && !hash_equals($instance, $audience))) {
            throw new \RuntimeException('wrong_instance', 409);
        }
        if (!in_array($scope, $config['scopes'], true)) {
            throw new \RuntimeException('scope_missing', 403);
        }
    }

    /** The reason is for the TYPO3 log only. The caller gets one text for every reason. */
    private function deny(string $reason): never
    {
        throw new \RuntimeException($reason, 401);
    }
}
