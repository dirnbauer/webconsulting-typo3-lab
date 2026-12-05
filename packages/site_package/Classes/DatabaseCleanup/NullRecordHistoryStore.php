<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;
use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;

/**
 * A history store that writes nothing. The cleanup removes records that are
 * already deleted; a "deleted" entry in sys_history for each of them would
 * add one row per removed row to a table the cleanup must leave alone, and
 * nobody can undo a hard delete from it anyway.
 */
final class NullRecordHistoryStore extends RecordHistoryStore
{
    /**
     * @param array<mixed> $payload
     */
    public function addRecord(string $table, int $uid, array $payload, ?CorrelationId $correlationId = null): string
    {
        return '';
    }

    /**
     * @param array<mixed> $payload
     */
    public function modifyRecord(string $table, int $uid, array $payload, ?CorrelationId $correlationId = null): string
    {
        return '';
    }

    public function deleteRecord(string $table, int $uid, ?CorrelationId $correlationId = null): string
    {
        return '';
    }

    public function undeleteRecord(string $table, int $uid, ?CorrelationId $correlationId = null): string
    {
        return '';
    }

    /**
     * @param array<mixed> $payload
     */
    public function moveRecord(string $table, int $uid, array $payload, ?CorrelationId $correlationId = null): string
    {
        return '';
    }

    /**
     * @param array<mixed> $payload
     */
    public function changeStageForRecord(string $table, int $uid, array $payload, ?CorrelationId $correlationId = null): string
    {
        return '';
    }

    /**
     * @param array<mixed> $payload
     */
    public function publishRecord(string $table, int $uid, int $versionedId, array $payload, ?CorrelationId $correlationId = null): string
    {
        return '';
    }
}
