<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;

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
     * workspace is entered for this one call, and the version is discarded.
     *
     * @return bool false when the row is no version or its workspace cannot be entered (it no longer exists)
     */
    public function discardVersion(string $table, int $uid): bool
    {
        $row = BackendUtility::getRecord($table, $uid, '*', '', false);
        $workspace = is_array($row) && is_numeric($row['t3ver_wsid'] ?? null) ? (int)$row['t3ver_wsid'] : 0;
        if (!is_array($row) || $workspace === 0) {
            return false;
        }
        $before = $this->BE_USER->workspace;
        if (!$this->BE_USER->setTemporaryWorkspace($workspace)) {
            return false;
        }
        try {
            $this->discard($table, null, $row);
        } finally {
            $this->BE_USER->setTemporaryWorkspace($before);
        }

        return true;
    }
}
