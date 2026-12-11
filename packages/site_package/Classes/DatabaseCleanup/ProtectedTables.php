<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

/**
 * Tables the database cleanup must not change, and why.
 *
 * "never": no row is removed, no column or table dropped, not even a row a
 * cascade would take along. A step that would touch one stops and reports.
 * nr-vault's audit log is a hash chain (removing a link breaks the chain) and
 * its secret tables hold credentials; sys_history is the undo trail;
 * sys_registry holds upgrade-wizard state and vault anchors; sys_template is
 * the TypoScript of the sites.
 *
 * "deleted-only": rows already marked deleted may go (step deleted records),
 * live rows never: mails received by Powermail and their answers, backend
 * users and groups.
 */
final class ProtectedTables
{
    public const NEVER = 'never';
    public const DELETED_ONLY = 'deleted-only';

    /** @var array<string, string> table => reason */
    private const NEVER_TABLES = [
        'sys_history' => 'undo trail of every record',
        'sys_registry' => 'upgrade-wizard state, vault anchors, core registry',
        'sys_template' => 'TypoScript of the sites',
    ];

    /** @var array<string, string> prefix => reason */
    private const NEVER_PREFIXES = [
        'tx_nrvault_' => 'nr-vault: hash-chained audit log and secrets',
    ];

    /** @var array<string, string> table => reason */
    private const DELETED_ONLY_TABLES = [
        'tx_powermail_domain_model_mail' => 'mails received by Powermail',
        'tx_powermail_domain_model_answer' => 'answers of mails received by Powermail',
        'be_users' => 'backend users',
        'be_groups' => 'backend user groups',
    ];

    public static function policy(string $table): ?string
    {
        if (isset(self::NEVER_TABLES[$table])) {
            return self::NEVER;
        }
        foreach (array_keys(self::NEVER_PREFIXES) as $prefix) {
            if (str_starts_with($table, $prefix)) {
                return self::NEVER;
            }
        }
        if (isset(self::DELETED_ONLY_TABLES[$table])) {
            return self::DELETED_ONLY;
        }

        return null;
    }

    public static function isNeverTouched(string $table): bool
    {
        return self::policy($table) === self::NEVER;
    }

    public static function isProtected(string $table): bool
    {
        return self::policy($table) !== null;
    }

    public static function reason(string $table): string
    {
        if (isset(self::NEVER_TABLES[$table])) {
            return self::NEVER_TABLES[$table];
        }
        foreach (self::NEVER_PREFIXES as $prefix => $reason) {
            if (str_starts_with($table, $prefix)) {
                return $reason;
            }
        }

        return self::DELETED_ONLY_TABLES[$table] ?? '';
    }

    /**
     * Whether a table name, as it appears in the database, belongs to a
     * protected table: TYPO3 renames a table it no longer knows to
     * zzz_deleted_<name>, which is still that table.
     */
    public static function isProtectedPhysicalName(string $table): bool
    {
        return self::isProtected(self::stripRenamePrefix($table));
    }

    public static function stripRenamePrefix(string $name): string
    {
        return str_starts_with($name, SchemaRemovalPlan::RENAME_PREFIX)
            ? substr($name, strlen(SchemaRemovalPlan::RENAME_PREFIX))
            : $name;
    }
}
