<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;

final readonly class Pairing
{
    public const ACTIONS = [
        'checks.run' => 'run', 'links.scan' => 'run', 'links.targets' => 'read',
        'links.preview' => 'repair', 'links.repair' => 'repair',
    ];

    public function __construct(private ConnectionPool $pool, private SiteFinder $sites) {}

    public function backendUrl(): string
    {
        $entry = $GLOBALS['TYPO3_CONF_VARS']['BE']['entryPoint'] ?? '/typo3';
        if (parse_url($entry, PHP_URL_HOST)) {
            return $entry;
        }
        $sites = $this->sites->getAllSites();
        ksort($sites);
        foreach ($sites as $site) {
            $base = $site->getBase();
            if ($base->getHost()) {
                return $base->getScheme() . '://' . $base->getAuthority() . '/' . ltrim($entry, '/');
            }
        }
        return $entry;
    }

    public function instance(): string
    {
        $db = $this->pool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME)->getParams();
        $identity = [(string)Environment::getContext()];
        foreach (['driver', 'host', 'port', 'dbname'] as $name) {
            $identity[] = (string)($db[$name] ?? '');
        }
        $identity[] = strtolower((string)parse_url($this->backendUrl(), PHP_URL_HOST));
        return hash('sha256', json_encode($identity, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function current(): array
    {
        $config = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops'] ?? [];
        if (getenv('T3OPS_SITE_ID') !== false || getenv('T3OPS_PUBLIC_KEY') !== false) {
            try {
                $environment = $this->settings((string)getenv('T3OPS_SITE_ID'), (string)getenv('T3OPS_PUBLIC_KEY'),
                    getenv('T3OPS_SCOPES') ?: 'read,metrics,run');
                // A container must not inherit another installation's service user.
                if (isset($config['backendUser']) && $config['id'] === $environment['id'] && $config['key'] === $environment['key']
                    && $config['instance'] === $environment['instance']) {
                    $environment['backendUser'] = $config['backendUser'];
                }
                $config = $environment;
            } catch (\InvalidArgumentException) {
                return [];
            }
        }
        return isset($config['id'], $config['key'], $config['instance'], $config['scopes']) ? $config : [];
    }

    public function settings(string $id, string $key, string $grants): array
    {
        $scopes = array_values(array_unique(array_map('trim', explode(',', $grants))));
        $bytes = preg_match('/^[a-f0-9]{64}$/iD', $key) ? hex2bin($key) : base64_decode(strtr($key, '-_', '+/'), true);
        if (!preg_match('/^[a-zA-Z0-9_-]{1,120}$/D', $id) || !$bytes || strlen($bytes) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || array_diff($scopes, ['read', 'metrics', 'run', 'repair'])) {
            throw new \InvalidArgumentException('Invalid site ID, public key or scopes.', 400);
        }
        return ['id' => $id, 'key' => base64_encode($bytes), 'scopes' => $scopes, 'instance' => $this->instance()];
    }

    public function stamp(): string
    {
        $config = $this->current();
        return hash('sha256', json_encode([
            $this->instance(), $config['id'] ?? '', $config['key'] ?? '', $config['backendUser'] ?? 0,
            $config['scopes'] ?? [], $config['instance'] ?? '',
        ], JSON_THROW_ON_ERROR));
    }

    public function assertCurrent(?array $row): void
    {
        if (!$row || !hash_equals($this->stamp(), $row['payload']['stamp'] ?? '')) {
            throw new \RuntimeException('Run belongs to another installation.', 409);
        }
    }
}
