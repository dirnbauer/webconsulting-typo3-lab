<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\T3ops\Check\{AsCheck, Item, NextStep, Result, State, StoredResult};

final readonly class Store
{
    private const RESULTS = 'tx_t3ops_result';
    public const RUNS = 'tx_t3ops_run';

    public function __construct(private ConnectionPool $pool) {}

    public function rows(): array
    {
        return array_column($this->pool->getConnectionForTable(self::RESULTS)
            ->fetchAllAssociative("SELECT * FROM tx_t3ops_result WHERE id NOT IN ('@metrics', '@links')"), null, 'id');
    }

    public static function read(AsCheck $check, ?array $row, int $now): StoredResult
    {
        $time = (int)($row['checked_at'] ?? 0);
        if (!$row) {
            return new StoredResult($check, new Result(State::Unknown, 'pending', next: new NextStep('worker')), 0, 0);
        }
        try {
            $data = json_decode($row['payload'], true, 32, JSON_THROW_ON_ERROR);
            $items = array_map(static function (array $item) {
                if (isset($item['next'])) {
                    $item['next'] = new NextStep(...$item['next']);
                }
                return new Item(...$item);
            }, $data['items']);
            $result = new Result(State::from($data['state']), $data['message'], $data['arguments'],
                $data['evidence'], isset($data['next']) ? new NextStep(...$data['next']) : null, $items, $data['total'] ?? 0);
        } catch (\Throwable $error) {
            $result = self::unknown($error);
        }
        return new StoredResult($check, $result, $time, (int)$row['since_at'], $now - $time > max(300, 2 * $check->ttl));
    }

    public static function unknown(\Throwable $error): Result
    {
        $type = new \ReflectionClass($error);
        return new Result(State::Unknown, 'error', evidence: ['errorClass' => $type->isAnonymous() ? 'Throwable' : $type->getShortName()],
            next: new NextStep('worker'));
    }

    public function record(AsCheck $check, Result $result, ?array $previous): void
    {
        $now = time();
        $old = self::read($check, $previous, $now);
        $this->write($check->id, $result, $previous && !$old->stale && $old->state() === $result->state ? $old->since : $now);
    }

    public function write(string $id, array|Result $value, ?int $since = null): void
    {
        $db = $this->pool->getConnectionForTable(self::RESULTS);
        $fields = ['payload' => json_encode($value, JSON_THROW_ON_ERROR), 'checked_at' => time(), 'since_at' => $since ?? time()];
        if ($db->count('*', self::RESULTS, ['id' => $id])) {
            $db->update(self::RESULTS, $fields, ['id' => $id]);
        } else {
            $db->insert(self::RESULTS, ['id' => $id] + $fields);
        }
    }

    public function snapshot(string $id): array
    {
        $row = $this->pool->getConnectionForTable(self::RESULTS)->select(['payload'], self::RESULTS, ['id' => $id])->fetchOne();
        return $row ? json_decode($row, true, 32, JSON_THROW_ON_ERROR) : [];
    }

    public function jobs(): Connection
    {
        return $this->pool->getConnectionForTable(self::RUNS);
    }

    public function get(string $id): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id)) {
            return null;
        }
        $row = $this->jobs()->select(['*'], self::RUNS, ['id' => $id])->fetchAssociative();
        if (!$row || $row['id'] !== $id) {
            return null;
        }
        foreach (['payload', 'result'] as $field) {
            $row[$field] = json_decode($row[$field], true, 32, JSON_THROW_ON_ERROR);
        }
        return $row;
    }

    public function put(string $id, string $kind, array $payload, string $status = 'queued', array $result = []): array
    {
        try {
            $this->jobs()->insert(self::RUNS, [
                'id' => $id, 'kind' => $kind, 'status' => $status, 'created_at' => time(), 'updated_at' => time(),
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'result' => json_encode($result, JSON_THROW_ON_ERROR),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A concurrent retry may have won the insert.
        }
        $row = $this->get($id);
        if (!$row || $row['kind'] !== $kind || $row['payload'] !== $payload) {
            throw new \RuntimeException('Conflicting request', 409);
        }
        return $row;
    }

    public function save(string $id, string $status, array $result, int $duration = 0): void
    {
        $this->jobs()->update(self::RUNS, ['status' => $status, 'result' => json_encode($result, JSON_THROW_ON_ERROR),
            'updated_at' => time(), 'duration_ms' => $duration], ['id' => $id]);
    }

    public function prune(): void
    {
        $this->pool->getConnectionForTable('tx_t3ops_nonce')->executeStatement(
            'DELETE FROM tx_t3ops_nonce WHERE created_at < ?', [time() - 600]);
        $this->jobs()->executeStatement(
            "DELETE FROM tx_t3ops_run WHERE status IN ('failed', 'done', 'claimed', 'preview') AND updated_at < ?", [time() - 30 * 86400]);
    }

    public function limit(string $bucket, int $max): void
    {
        $db = $this->pool->getConnectionForTable('tx_t3ops_nonce');
        $slot = hash('sha256', $bucket . ':' . intdiv(time(), 60));
        $sql = 'UPDATE tx_t3ops_nonce SET uses_count = uses_count + 1 WHERE nonce = ? AND uses_count < ?';
        $updated = $db->executeStatement($sql, [$slot, $max]);
        if ($updated === 1) {
            return;
        }
        try {
            $db->insert('tx_t3ops_nonce', ['nonce' => $slot, 'created_at' => time(), 'uses_count' => 1]);
        } catch (UniqueConstraintViolationException) {
            // Another request may have just opened the window.
            if ($db->executeStatement($sql, [$slot, $max]) !== 1) {
                throw new \RuntimeException('rate_limited', 429);
            }
        }
    }
}
