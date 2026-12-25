<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Token;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Site\Entity\Site;

final readonly class TokenStore
{
    private const string TABLE = 'tx_webconopendata_token';
    public const array DAYS = [1, 7, 30, 90];
    public const int DEMO_SECONDS = 900;
    public const int MAX_ACTIVE = 5;

    public function __construct(private ConnectionPool $pool, private LockFactory $locks, private MemberAccess $access) {}

    /** @return list<array{token_id: string, label: string, created_at: int, expires_at: int, last_used_at: int}> */
    public function active(string $site, int $owner, string $session = ''): array
    {
        $query = $this->pool->getQueryBuilderForTable(self::TABLE);
        $rows = $query->select('token_id', 'label', 'created_at', 'expires_at', 'last_used_at')
            ->from(self::TABLE)
            ->where(
                $query->expr()->eq('site', $query->createNamedParameter($site)),
                $query->expr()->eq('owner', $query->createNamedParameter($owner, Connection::PARAM_INT)),
                $query->expr()->eq('session_scope', $query->createNamedParameter($session)),
                $query->expr()->gt('expires_at', time()),
            )
            ->orderBy('created_at', 'DESC')
            ->executeQuery()->fetchAllAssociative();
        return array_map(static fn(array $row): array => [
            'token_id' => (string)$row['token_id'],
            'label' => (string)$row['label'],
            'created_at' => (int)$row['created_at'],
            'expires_at' => (int)$row['expires_at'],
            'last_used_at' => (int)$row['last_used_at'],
        ], $rows);
    }

    /** @return array{id: string, secret: string}|null */
    public function issue(string $site, int $owner, string $label, int $days, string $session = ''): ?array
    {
        $demo = $session !== '';
        if ($owner < 1 || !self::validLabel($label) || ($demo ? $days !== 0 : !in_array($days, self::DAYS, true))) {
            throw new \InvalidArgumentException('Invalid token details.');
        }
        $lock = $this->locks->createLocker('open-data-create-' . $site . '-' . $owner);
        if (!$lock->acquire()) {
            throw new \RuntimeException('Token creation is busy.');
        }
        try {
            if (count($this->active($site, $owner, $session)) >= ($demo ? 1 : self::MAX_ACTIVE)) {
                return null;
            }
            $now = time();
            $id = bin2hex(random_bytes(12));
            $secret = 'od_' . bin2hex(random_bytes(32));
            $this->pool->getConnectionForTable(self::TABLE)->insert(self::TABLE, [
                'token_id' => $id,
                'site' => $site,
                'owner' => $owner,
                'label' => $label,
                'secret_hash' => hash('sha256', $secret),
                'created_at' => $now,
                'expires_at' => $now + ($demo ? self::DEMO_SECONDS : 86400 * $days),
                'session_scope' => $session,
            ]);
            return compact('id', 'secret');
        } finally {
            $lock->release();
        }
    }

    public static function validLabel(string $label): bool
    {
        return trim($label) !== '' && preg_match('/^[^\p{C}]{1,60}$/uD', $label) === 1;
    }

    public function delete(string $site, int $owner, string $id, string $session = ''): bool
    {
        return $this->pool->getConnectionForTable(self::TABLE)->delete(self::TABLE, [
            'token_id' => $id,
            'site' => $site,
            'owner' => $owner,
            'session_scope' => $session,
        ]) === 1;
    }

    /** @return array{token_id: string, owner: int}|null */
    public function authenticate(Site $site, #[\SensitiveParameter] string $secret): ?array
    {
        if (!preg_match('/^od_[a-f0-9]{64}$/D', $secret)) {
            return null;
        }
        $token = $this->pool->getConnectionForTable(self::TABLE)->select(
            ['token_id', 'owner', 'expires_at', 'session_scope'],
            self::TABLE,
            ['site' => $site->getIdentifier(), 'secret_hash' => hash('sha256', $secret)],
        )->fetchAssociative();
        if (!$token || (int)$token['expires_at'] <= time()) {
            return null;
        }
        $owner = (int)$token['owner'];
        if (MemberAccess::isDemo($site, $owner) !== ($token['session_scope'] !== '') || !$this->access->eligible($site, $owner)) {
            return null;
        }
        return ['token_id' => $token['token_id'], 'owner' => $owner];
    }

    public function markUsed(string $id): void
    {
        $this->pool->getConnectionForTable(self::TABLE)->update(self::TABLE, ['last_used_at' => time()], ['token_id' => $id]);
    }
}
