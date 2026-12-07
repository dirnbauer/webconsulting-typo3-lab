<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use TYPO3\CMS\Core\Database\ConnectionPool;

final class Store
{
    public function __construct(private readonly ConnectionPool $pool) {}
    public function identity(): array
    {
        $parameters = $this->pool->getConnectionForTable('tx_t3opslinks_job')->getParams();
        $file = \TYPO3\CMS\Core\Core\Environment::getProjectPath() . '/REVISION';
        $revision = is_file($file) && !is_link($file) && filesize($file) <= 64 ? trim((string)file_get_contents($file)) : '';
        return [
            'context' => (string)\TYPO3\CMS\Core\Core\Environment::getContext(),
            'databaseFingerprint' => hash('sha256', json_encode(array_map(static fn($key) => (string)($parameters[$key] ?? ''), ['driver', 'host', 'port', 'dbname', 'user']), JSON_THROW_ON_ERROR)),
            'sourceRevision' => preg_match('/^[a-f0-9]{40}$/D', $revision) ? $revision : '',
        ];
    }
    public function get(string $id): ?array
    {
        $row = $this->pool->getConnectionForTable('tx_t3opslinks_job')->select(['*'], 'tx_t3opslinks_job', ['id' => $id])->fetchAssociative();
        if (!$row) return null;
        $row['payload'] = json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR);
        $row['result'] = json_decode($row['result'], true, 512, JSON_THROW_ON_ERROR);
        return $row;
    }
    public function put(string $id, string $kind, array $payload, string $status = 'queued', array $result = []): array
    {
        $payload = InstallationIdentity::stamp($payload);
        if ($existing = $this->get($id)) {
            if ($existing['kind'] !== $kind || $existing['payload'] !== $payload) throw new \RuntimeException('Request identity already belongs to another operation.', 409);
            return $existing;
        }
        $this->pool->getConnectionForTable('tx_t3opslinks_job')->insert('tx_t3opslinks_job', ['id' => $id, 'kind' => $kind, 'status' => $status, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'result' => json_encode($result, JSON_THROW_ON_ERROR), 'created_at' => time(), 'updated_at' => time()]);
        return $this->get($id);
    }
    public function save(string $id, string $status, array $result): void
    {
        $this->pool->getConnectionForTable('tx_t3opslinks_job')->update('tx_t3opslinks_job', ['status' => $status, 'result' => json_encode($result, JSON_THROW_ON_ERROR), 'updated_at' => time()], ['id' => $id]);
    }
    public function pending(): array
    {
        return $this->pool->getConnectionForTable('tx_t3opslinks_job')->select(['id'], 'tx_t3opslinks_job', ['status' => 'queued'], [], ['created_at' => 'ASC'], 10)->fetchFirstColumn();
    }
    public function nonce(string $nonce): void
    {
        try { $this->pool->getConnectionForTable('tx_t3opslinks_nonce')->insert('tx_t3opslinks_nonce', ['nonce' => $nonce, 'created_at' => time()]); }
        catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException) { throw new \RuntimeException('Request already used.', 401); }
    }
    public function prune(): void
    {
        foreach (['tx_t3opslinks_nonce' => 600, 'tx_t3opslinks_job' => 30 * 86400] as $table => $age) {
            $query = $this->pool->getQueryBuilderForTable($table);
            $query->delete($table)->where($query->expr()->lt('created_at', $query->createNamedParameter(time() - $age)));
            if ($table === 'tx_t3opslinks_job') $query->andWhere($query->expr()->in('status', $query->createNamedParameter(['complete', 'failed', 'preview', 'claimed'], \Doctrine\DBAL\ArrayParameterType::STRING)));
            $query->executeStatement();
        }
    }
}
