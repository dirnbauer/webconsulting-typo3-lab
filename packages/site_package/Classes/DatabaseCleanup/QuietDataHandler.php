<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;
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
