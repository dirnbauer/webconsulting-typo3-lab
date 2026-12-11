<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\DataHandling\History\RecordHistoryStore;

/**
 * A reseed of the lab writes no sys_history.
 *
 * The seeders `ddev lab-update` runs (Desiderio's styleguide seed, the Jev
 * examples, the films, the translations, …) create and change thousands of
 * records through DataHandler as the CLI user _cli_. DataHandler records each
 * of them in sys_history: the reseed of 2026-12-04 wrote 28,043 rows (127 MB)
 * that nobody will ever undo; the next reseed soft-deletes those records
 * anyway. Decision 2a of 2026-12-05: a reseed writes no history.
 *
 * One switch in the lab instead of a change in every seeder (two of them live
 * in released extensions): DataHandler and the workspaces hook get their
 * history store through GeneralUtility::makeInstance(RecordHistoryStore::class,
 * …), so an XCLASS registration replaces it with NullRecordHistoryStore for
 * the whole process. The switch is the environment variable
 * SITEPACKAGE_RESEED_WITHOUT_HISTORY=1, which `ddev lab-update` sets on its
 * seeder commands only, and it is honoured on the command line only: a web
 * request (backend editor, Visual Editor, Powermail Studio, MCP) never sees it, and
 * every command run without it writes history as before.
 *
 * Not covered, on purpose: Extbase's ExtbaseHistoryTracker builds its store
 * with `new`; no seeder of the lab persists through Extbase repositories.
 */
final class ReseedHistorySwitch
{
    public const ENVIRONMENT_VARIABLE = 'SITEPACKAGE_RESEED_WITHOUT_HISTORY';

    /** What a command-line run prints on stderr while the switch is on (review finding 9). */
    public const NOTICE = 'sys_history is not written in this run: SITEPACKAGE_RESEED_WITHOUT_HISTORY=1';

    /**
     * What ext_localconf.php calls on every boot: reads the variable and the
     * process type, registers the replacement when both say so, and then
     * prints one line on stderr, so nobody switches history off unnoticed
     * (an exported variable in a shell, a Coolify setting, a worker started
     * from such a shell). Web requests never get here with true.
     *
     * @param array<mixed> $configuration $GLOBALS['TYPO3_CONF_VARS']
     * @param resource|null $stderr defaults to STDERR
     * @param bool|null $isCli defaults to Environment::isCli()
     */
    public static function applyFromEnvironment(array &$configuration, mixed $stderr = null, ?bool $isCli = null): bool
    {
        if (!self::apply($configuration, getenv(self::ENVIRONMENT_VARIABLE), $isCli ?? Environment::isCli())) {
            return false;
        }
        $stream = $stderr ?? (defined('STDERR') ? STDERR : null);
        if (is_resource($stream)) {
            fwrite($stream, self::NOTICE . PHP_EOL);
        }

        return true;
    }

    public static function isRequested(string|false $value, bool $isCli): bool
    {
        return $isCli && $value === '1';
    }

    /**
     * Registers the replacement in the given TYPO3_CONF_VARS when the switch is
     * set; returns whether it did.
     *
     * @param array<mixed> $configuration $GLOBALS['TYPO3_CONF_VARS']
     */
    public static function apply(array &$configuration, string|false $value, bool $isCli): bool
    {
        if (!self::isRequested($value, $isCli)) {
            return false;
        }
        if (!isset($configuration['SYS']) || !is_array($configuration['SYS'])) {
            $configuration['SYS'] = [];
        }
        if (!isset($configuration['SYS']['Objects']) || !is_array($configuration['SYS']['Objects'])) {
            $configuration['SYS']['Objects'] = [];
        }
        $configuration['SYS']['Objects'][RecordHistoryStore::class] = ['className' => NullRecordHistoryStore::class];

        return true;
    }
}
