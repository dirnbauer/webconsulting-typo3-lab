<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

/** A database copied to staging must never replay production content repairs. */
final class InstallationIdentity
{
    public static function stamp(array $payload): array
    {
        $config = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops_linkchecker'] ?? [];
        $secret = (string)($config['secret'] ?? '');
        $url = (string)($config['backendUrl'] ?? '');
        if (strlen($secret) < 32 || !str_starts_with($url, 'https://')) throw new \RuntimeException('Configure this installation before queuing link checks.', 403);
        $payload['_installation'] = hash_hmac('sha256', $url, $secret);
        return $payload;
    }

    public static function assertJob(?array $job): void
    {
        $actual = $job['payload']['_installation'] ?? '';
        $expected = self::stamp([])['_installation'];
        if (!is_string($actual) || !hash_equals($expected, $actual)) throw new \RuntimeException('This request belongs to another installation or predates safe queue identities. Start a new check on this installation; do not replay the copied request.', 409);
    }
}
