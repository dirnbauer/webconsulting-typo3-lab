<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup\Support;

use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * A DataHandler hook that runs while the cleanup discards a version inside
 * its workspace. It records the workspace the cleanup's own user object is in,
 * what the database holds for the command-line user, and the workspace a
 * second command-line process logging in at that moment gets. With $killAfter
 * it throws, as a killed process would stop in the middle.
 */
final class StoredWorkspaceProbe
{
    /** @var list<array{own: int, stored: int, second: int}> */
    public static array $seen = [];

    public static bool $kill = false;

    /**
     * @param array<mixed>|false $record
     */
    public function processCmdmap_discardAction(string $table, int $uid, mixed $record, bool &$recordWasDiscarded): void
    {
        $stored = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('be_users')
            ->select(['workspace_id'], 'be_users', ['username' => '_cli_'])->fetchOne();
        $own = (int)($GLOBALS['BE_USER']->workspace ?? -1);
        $previous = $GLOBALS['BE_USER'];
        try {
            // A second command-line process: a fresh user object, logged in as TYPO3 does it.
            $second = GeneralUtility::makeInstance(CommandLineUserAuthentication::class);
            $GLOBALS['BE_USER'] = $second;
            $second->authenticate();
            $secondWorkspace = (int)$second->workspace;
        } finally {
            $GLOBALS['BE_USER'] = $previous;
        }
        self::$seen[] = ['own' => $own, 'stored' => (int)$stored, 'second' => $secondWorkspace];
        if (self::$kill) {
            throw new \RuntimeException('Killed while discarding ' . $table . ':' . $uid, 1765000002);
        }
    }
}
