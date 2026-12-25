<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * DataHandler for the database cleanup: the same delete and discard paths as
 * the core's cleanup:deletedrecords (inline children, file references,
 * translations, workspace versions and the reference index follow), without
 * a sys_history row per removed record. The caller also switches off
 * sys_log (enableLogging = false) and checks the result itself.
 */
#[Autoconfigure(public: true, shared: false)]
class QuietDataHandler extends DataHandler
{
    /**
     * Leave out inline and file fields that no child row points to before the
     * core walks a record's fields (deleteRecord_procFields()). Off only to
     * compare with the core's own walk.
     */
    public bool $skipChildlessRelationFields = true;

    /**
     * "child|pointer field|table field|parent table" => parent uids that have
     * at least one child row (deleted or not, in any workspace).
     *
     * @var array<string, array<int, true>|null>
     */
    private array $parentsWithChildren = [];

    /**
     * The core deletes a record's inline children and file references by
     * walking every field of the row and starting a RelationHandler for each
     * inline or file field: two queries per field, whether the record has
     * children there or not. tt_content on production has 373 such fields
     * (348 inline, 25 file, mostly Content Blocks types), so a single element
     * cost some 750 queries and 0.12 s (rehearsal on production's data,
     * finding 4: 3 h 40 min for 103,577 elements).
     *
     * A field whose child table has no row pointing to this record cannot
     * delete anything there, so it is left out of the row the core walks.
     * Whether a child exists is read once per child table and parent table
     * (with every row, deleted ones and versions included); the field's
     * configuration is resolved as the core resolves it (columnsOverrides of
     * the record's type). Everything else (reference fields, MM rows, FlexForm
     * fields, inline fields without a pointer field) is left to the core as is.
     *
     * @param array<string, mixed> $recordToDelete
     */
    protected function deleteRecord_procFields(string $table, array $recordToDelete, bool $forceHardDelete = false, bool $noRecordCheck = false): void
    {
        if ($this->skipChildlessRelationFields) {
            $recordToDelete = $this->withoutChildlessRelationFields($table, $recordToDelete);
        }
        parent::deleteRecord_procFields($table, $recordToDelete, $forceHardDelete, $noRecordCheck);
    }

    /**
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    public function withoutChildlessRelationFields(string $table, array $record): array
    {
        $uid = (int)($record['uid'] ?? 0);
        $schemaFactory = GeneralUtility::makeInstance(TcaSchemaFactory::class);
        if ($uid <= 0 || !$schemaFactory->has($table)) {
            return $record;
        }
        $schema = $schemaFactory->get($table);
        $type = BackendUtility::getTCAtypeValue($table, $record, true);
        $typeSchema = $type !== null && $schema->hasSubSchema($type) ? $schema->getSubSchema($type) : null;
        foreach ($record as $field => $value) {
            $field = (string)$field;
            $fieldType = $typeSchema !== null && $typeSchema->hasField($field) ? $typeSchema->getField($field)
                : ($schema->hasField($field) ? $schema->getField($field) : null);
            $config = $fieldType?->getConfiguration() ?? [];
            if (!in_array($config['type'] ?? '', ['inline', 'file'], true) || !empty($config['MM'])) {
                continue;
            }
            $child = is_string($config['foreign_table'] ?? null) ? $config['foreign_table'] : '';
            $pointer = is_string($config['foreign_field'] ?? null) ? $config['foreign_field'] : '';
            if ($child === '' || $pointer === '') {
                // Children named in the field itself ("list"): nothing to look up when it is empty.
                if ($child !== '' && $pointer === '' && ($value === null || $value === '' || $value === '0' || $value === 0)) {
                    unset($record[$field]);
                }
                continue;
            }
            $tableField = is_string($config['foreign_table_field'] ?? null) ? $config['foreign_table_field'] : '';
            $key = $child . '|' . $pointer . '|' . $tableField . '|' . $table;
            if (!array_key_exists($key, $this->parentsWithChildren)) {
                $this->parentsWithChildren[$key] = $this->parentsHavingChildren($child, $pointer, $tableField, $table);
            }
            // null: the child table could not be read; the core decides, as before.
            if ($this->parentsWithChildren[$key] !== null && !isset($this->parentsWithChildren[$key][$uid])) {
                unset($record[$field]);
            }
        }

        return $record;
    }

    /**
     * @return array<int, true>|null null when the child table cannot be read
     */
    private function parentsHavingChildren(string $child, string $pointer, string $tableField, string $parentTable): ?array
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable($child);
        $sql = 'SELECT DISTINCT ' . $connection->quoteIdentifier($pointer) . ' FROM ' . $connection->quoteIdentifier($child);
        $parameters = [];
        if ($tableField !== '') {
            // Rows whose table field is empty may belong to any parent table.
            $sql .= ' WHERE ' . $connection->quoteIdentifier($tableField) . ' IN (?, \'\')';
            $parameters[] = $parentTable;
        }
        try {
            $uids = $connection->executeQuery($sql, $parameters)->fetchFirstColumn();
        } catch (\Throwable) {
            return null;
        }
        $set = [];
        foreach ($uids as $uid) {
            if (is_numeric($uid) && (int)$uid > 0) {
                $set[(int)$uid] = true;
            }
        }

        return $set;
    }

    protected function getRecordHistoryStore(): RecordHistoryStore
    {
        return new NullRecordHistoryStore();
    }

    /**
     * Throw away one workspace version, from wherever the cleanup runs and
     * whether or not the version is flagged deleted.
     *
     * The core discards a version only from inside its own workspace: from
     * live, deleteAction() hands the row to discard(), which returns at once.
     * A delete from inside the workspace is no way out either, because there
     * the core deletes the live record the version stands for. So the
     * user object is put into the version's workspace for this one call (in
     * memory, nothing is saved), and the version is discarded with its
     * relations, translations and reference-index rows.
     *
     * A workspace that is deleted or no longer exists cannot be entered with
     * setTemporaryWorkspace() (it reads sys_workspace with the deleted
     * restriction). For those the workspace id is set directly, with the
     * deleted row or a stand-in as the workspace record; the cleanup runs as
     * an admin, so no workspace permission applies (review finding 2).
     *
     * @return bool whether the row is gone afterwards
     */
    public function discardVersion(string $table, int $uid): bool
    {
        $row = BackendUtility::getRecord($table, $uid, '*', '', false);
        $workspace = is_array($row) && is_numeric($row['t3ver_wsid'] ?? null) ? (int)$row['t3ver_wsid'] : 0;
        if (!is_array($row) || $workspace === 0 || !$this->BE_USER->isAdmin()) {
            return !is_array($row);
        }
        $before = $this->BE_USER->workspace;
        $beforeRecord = $this->BE_USER->workspaceRec;
        if (!$this->BE_USER->setTemporaryWorkspace($workspace)) {
            $this->BE_USER->workspace = $workspace;
            $this->BE_USER->workspaceRec = $this->workspaceRow($workspace) + ['uid' => $workspace, '_ACCESS' => 'admin'];
        }
        try {
            $this->discard($table, null, $row);
        } finally {
            $this->BE_USER->workspace = $before;
            $this->BE_USER->workspaceRec = $beforeRecord;
        }

        return BackendUtility::getRecord($table, $uid, 'uid', '', false) === null;
    }

    /**
     * DataHandler collects reference-index changes and applies them at the
     * end of process_datamap()/process_cmdmap(). The cleanup calls
     * deleteAction() and discard() directly, so it applies them itself.
     */
    public function updateReferenceIndex(): void
    {
        $this->referenceIndexUpdater->update();
    }

    /**
     * @return array<string, mixed>
     */
    private function workspaceRow(int $workspace): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('sys_workspace');
        $queryBuilder->getRestrictions()->removeAll();
        $row = $queryBuilder->select('*')->from('sys_workspace')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($workspace, Connection::PARAM_INT)))
            ->executeQuery()->fetchAssociative();

        return is_array($row) ? $row : ['title' => 'workspace ' . $workspace . ' (missing)'];
    }
}
