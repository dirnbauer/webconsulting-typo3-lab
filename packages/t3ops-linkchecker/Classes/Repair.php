<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class Repair
{
    public function __construct(private readonly Store $store, private readonly Access $access, private readonly ConnectionPool $pool) {}
    public function preview(string $checkId, array $ids, string $replacement): array
    {
        $this->access->authenticate();
        $check = $this->store->get($checkId);
        InstallationIdentity::assertJob($check);
        if (!$check || $check['kind'] !== 'check' || $check['status'] !== 'complete' || !($check['result']['snapshot']['complete'] ?? false)) throw new \RuntimeException('The complete check is no longer available.', 409);
        if (!$ids || count($ids) > 200 || count(array_unique($ids)) !== count($ids)) throw new \RuntimeException('Choose one to 200 distinct findings.', 422);
        $findings = array_values(array_filter($check['result']['snapshot']['findings'], static fn($row) => in_array($row['id'], $ids, true)));
        if (count($findings) !== count($ids)) throw new \RuntimeException('The selection changed.', 409);
        $groups = array_unique(array_map(static fn($row) => json_encode([$row['site'], $row['language'], $row['type'], $row['target'], $row['handler'], $row['detailPageId'] ?? ($row['type'] === 'record' ? $row['source']['pageId'] : null)]), $findings));
        if (count($groups) !== 1) throw new \RuntimeException('Select one destination and routing context.', 422);
        $rows = [];
        foreach ($findings as $finding) {
            if (!$finding['replaceable']) throw new \RuntimeException('Edit this field in TYPO3.', 422);
            $source = $finding['source'];
            $record = $this->access->record($source['table'], $source['uid'], $source['field'], true);
            $current = (string)$record[$source['field']];
            if (!hash_equals($source['fingerprint'], hash('sha256', $current))) throw new \RuntimeException('Content changed since the check.', 409);
            $this->validateDestination($replacement, $finding);
            $changed = LinkField::replace($current, $this->access->richText($source['table'], $source['field'], $record), $finding['target'], $replacement);
            $rows[] = ['id' => $finding['id'], 'source' => $source['label'], 'before' => $finding['target'], 'after' => $replacement, 'occurrences' => $changed['occurrences']];
        }
        $token = bin2hex(random_bytes(32)); $expires = time() + 900;
        $result = ['token' => $token, 'expiresAt' => gmdate('c', $expires), 'rows' => $rows];
        $this->store->put($token, 'preview', ['checkId' => $checkId, 'findings' => $findings, 'replacement' => $replacement, 'expires' => $expires], 'preview', $result);
        return $result;
    }

    public function queue(string $requestId, string $token, string $actor): array
    {
        $payload = InstallationIdentity::stamp(['token' => $token, 'actor' => $actor]);
        if ($existing = $this->store->get($requestId)) {
            if ($existing['kind'] !== 'repair' || $existing['payload'] !== $payload) throw new \RuntimeException('Different operation for this request.', 409);
            return $existing;
        }
        $preview = $this->store->get($token);
        InstallationIdentity::assertJob($preview);
        if (!$preview || $preview['kind'] !== 'preview' || $preview['status'] !== 'preview' || $preview['payload']['expires'] < time()) throw new \RuntimeException('The preview expired or was already used.', 409);
        $connection = $this->pool->getConnectionForTable('tx_t3opslinks_job');
        return $connection->transactional(function () use ($connection, $token, $requestId, $payload) {
            if ($connection->update('tx_t3opslinks_job', ['status' => 'claimed'], ['id' => $token, 'status' => 'preview']) !== 1) throw new \RuntimeException('The preview was already used.', 409);
            return $this->store->put($requestId, 'repair', $payload);
        });
    }

    public function execute(array $job): array
    {
        InstallationIdentity::assertJob($job);
        $this->access->authenticate();
        $preview = $this->store->get($job['payload']['token']);
        InstallationIdentity::assertJob($preview);
        if (!$preview || $preview['payload']['expires'] < (int)$job['created_at']) throw new \RuntimeException('The submitted preview was invalid.');
        $result = ['requestId' => $job['id'], 'results' => []];
        foreach ($preview['payload']['findings'] as $finding) {
            $source = $finding['source'];
            try {
                $connection = $this->pool->getConnectionForTable($source['table']);
                // DataHandler history and references must participate in the same
                // transaction as the locked field. Split connections need native editing.
                foreach (['sys_history', 'sys_refindex', 'sys_log'] as $table) if ($this->pool->getConnectionForTable($table) !== $connection) throw new \RuntimeException('This database layout requires editing in TYPO3.');
                $platform = $connection->getDatabasePlatform();
                if (!$platform instanceof \Doctrine\DBAL\Platforms\AbstractMySQLPlatform && !$platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform) throw new \RuntimeException('Batch repair requires a database with supported record locks. Edit in TYPO3.');
                $connection->transactional(function () use ($connection, $source, $finding, $preview): void {
                    $connection->executeQuery('SELECT uid FROM ' . $connection->quoteIdentifier($source['table']) . ' WHERE uid = ? FOR UPDATE', [$source['uid']])->fetchOne();
                    $record = $this->access->record($source['table'], $source['uid'], $source['field'], true);
                    $current = (string)$record[$source['field']];
                    if (!hash_equals($source['fingerprint'], hash('sha256', $current))) throw new \RuntimeException('Content changed after the preview. It was left unchanged.', 409);
                    $this->validateDestination($preview['payload']['replacement'], $finding);
                    $changed = LinkField::replace($current, $this->access->richText($source['table'], $source['field'], $record), $finding['target'], $preview['payload']['replacement']);
                    $handler = GeneralUtility::makeInstance(DataHandler::class);
                    // The reviewed value is already in TYPO3's database format.
                    // Re-running the RTE import transform would also rewrite
                    // unrelated links and markup in the same field.
                    $handler->dontProcessTransformations = true;
                    $handler->start([$source['table'] => [$source['uid'] => [$source['field'] => $changed['value']]]], [], $GLOBALS['BE_USER']);
                    $handler->process_datamap();
                    if ($handler->errorLog || $handler->autoVersionIdMap) throw new \RuntimeException('TYPO3 refused or versioned the change. Edit this record in TYPO3.');
                    $saved = $connection->select([$source['field']], $source['table'], ['uid' => $source['uid']])->fetchOne();
                    if ($saved !== $changed['value']) throw new \RuntimeException('TYPO3 transformed the field unexpectedly. This record was left unchanged.');
                });
                $result['results'][] = ['id' => $finding['id'], 'status' => 'changed', 'message' => $source['label'] . ': destination replaced; awaiting a fresh link check.'];
            } catch (\Throwable $error) {
                $result['results'][] = ['id' => $finding['id'], 'status' => $error->getCode() === 409 ? 'conflict' : 'failed', 'message' => $source['label'] . ': ' . ($error instanceof \RuntimeException ? $error->getMessage() : 'TYPO3 could not save this record. Inspect its history before retrying.')];
            }
            // A crash keeps every already committed per-record receipt. Never
            // automatically replay an indeterminate write on the next worker tick.
            $this->store->save($job['id'], 'running', $result);
        }
        $this->store->save($preview['id'], 'complete', $preview['result']);
        return $result;
    }

    private function validateDestination(string $destination, array $finding): void
    {
        if ($destination === $finding['target'] || strlen($destination) > 4000) throw new \RuntimeException('Choose a different destination.', 422);
        $type = LinkField::classify($destination);
        if ($type === 'external') {
            $url = parse_url($destination);
            if (!$url || !filter_var($destination, FILTER_VALIDATE_URL) || isset($url['user']) || isset($url['pass'])) throw new \RuntimeException('Use a complete website address without credentials.', 422);
        } elseif ($type === 'email') {
            if (!filter_var(explode('?', preg_replace('/^mailto:/i', '', $destination))[0], FILTER_VALIDATE_EMAIL)) throw new \RuntimeException('Invalid email address.', 422);
        } elseif ($type === 'telephone') {
            if (!preg_match('/^tel:\+?[0-9().-]{3,}(?:;ext=\d+)?$/i', $destination)) throw new \RuntimeException('Invalid telephone link.', 422);
        } elseif (in_array($type, ['page', 'file', 'record'], true)) {
            parse_str(parse_url($destination, PHP_URL_QUERY) ?? '', $query);
            if (!ctype_digit((string)($query['uid'] ?? '')) || (int)$query['uid'] < 1) throw new \RuntimeException('Choose a TYPO3 destination from the search.', 422);
            if ($type === 'file') {
                $file = GeneralUtility::makeInstance(ResourceFactory::class)->getFileObject((int)$query['uid']);
                if (!$file->checkActionPermission('read')) throw new \RuntimeException('The file is not readable.', 403);
            } else {
                $table = 'pages';
                if ($type === 'record') {
                    if ($finding['type'] !== 'record' || ($query['identifier'] ?? '') !== $finding['handler']) throw new \RuntimeException('Keep the selected record-link configuration.', 422);
                    $table = BackendUtility::getPagesTSconfig($finding['source']['pageId'])['TCEMAIN.']['linkHandler.'][$finding['handler'] . '.']['configuration.']['table'] ?? '';
                }
                $label = $GLOBALS['TCA'][$table]['ctrl']['label'] ?? '';
                $row = $this->access->record($table, (int)$query['uid'], $label);
                $hidden = $GLOBALS['TCA'][$table]['ctrl']['enablecolumns']['disabled'] ?? '';
                if ($hidden && !empty($row[$hidden])) throw new \RuntimeException('The replacement record is hidden.', 422);
            }
        } else throw new \RuntimeException('Use a supported destination.', 422);
        if ($finding['type'] === 'record' && $type !== 'record') throw new \RuntimeException('Change record-link types in TYPO3.', 422);
    }

    public function targets(string $checkId, string $findingId, string $search): array
    {
        $this->access->authenticate();
        $check = $this->store->get($checkId);
        InstallationIdentity::assertJob($check);
        $rows = array_values(array_filter($check['result']['snapshot']['findings'] ?? [], static fn($row) => $row['id'] === $findingId));
        $finding = $rows[0] ?? null; if (!$finding) throw new \RuntimeException('Refresh the findings first.', 409);
        $table = match ($finding['type']) {
            'page' => 'pages', 'file' => 'sys_file',
            'record' => BackendUtility::getPagesTSconfig($finding['source']['pageId'])['TCEMAIN.']['linkHandler.'][$finding['handler'] . '.']['configuration.']['table'] ?? '',
            default => '',
        };
        $label = $table === 'sys_file' ? 'name' : ($GLOBALS['TCA'][$table]['ctrl']['label'] ?? '');
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $label)) return [];
        $qb = $this->pool->getQueryBuilderForTable($table);
        $records = $qb->select('uid', $label)->from($table)->where($qb->expr()->like($label, $qb->createNamedParameter('%' . $qb->escapeLikeWildcards($search) . '%')))->orderBy($label)->setMaxResults(100)->executeQuery()->fetchAllAssociative();
        $targets = [];
        foreach ($records as $record) {
            $target = 't3://' . $finding['type'] . '?' . http_build_query(($finding['type'] === 'record' ? ['identifier' => $finding['handler']] : []) + ['uid' => (int)$record['uid']]);
            try { $this->validateDestination($target, $finding); } catch (\Throwable) { continue; }
            $targets[] = ['value' => $target, 'label' => (string)$record[$label] . ' · #' . $record['uid']];
            if (count($targets) === 20) break;
        }
        return $targets;
    }
}
