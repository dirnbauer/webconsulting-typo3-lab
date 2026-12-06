<?php

/*
 * Anonymises the tt_address records of a TYPO3 database and removes the
 * copies of their real values from the rest of it, without TYPO3 itself:
 * the stand-alone twin of `vendor/bin/typo3 sitepackage:addresses:anonymise`
 * (packages/site_package), for production until its image ships the command.
 *
 * Usage, inside the production web container, from the TYPO3 root:
 *
 *     php anonymise-addresses.php --dry-run   # counts only, changes nothing
 *     php anonymise-addresses.php             # does it, then searches again
 *     vendor/bin/typo3 referenceindex:update  # afterwards: rebuilds the e-mail soft references
 *
 * Options:
 *     --dry-run           count, change nothing
 *     --autoload=<file>   Composer autoloader (default: ./vendor/autoload.php,
 *                         then ../../vendor/autoload.php next to this file)
 *
 * Database access comes from the environment the production web container
 * already has: TYPO3_DB_HOST, TYPO3_DB_PORT (default 3306), TYPO3_DB_USER,
 * TYPO3_DB_PASSWORD, TYPO3_DB_DATABASE. Driver mysqli, charset utf8mb4, as in
 * config/system/additional.coolify.php.
 *
 * The output holds counts, uids, table and column names only. No value of a
 * record is printed, logged or written to a file; the search terms live in
 * this process's memory and nowhere else. Writes are plain UPDATE/DELETE
 * statements in one transaction, so sys_history and sys_log receive nothing.
 *
 * Exit codes: 0 done (or dry run), 1 failed (rolled back), 2 refused or
 * copies remain in a table without a cleanup rule.
 *
 * The class below is a verbatim copy of
 * packages/site_package/Classes/AddressAnonymisation/AddressAnonymiser.php
 * (between BEGIN-ENGINE and END-ENGINE); a unit test fails when they differ.
 */

declare(strict_types=1);

namespace Webconsulting\AddressAnonymisationScript;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

if (!defined('ANONYMISE_ADDRESSES_LIBRARY_ONLY') && PHP_SAPI !== 'cli') {
    exit(1);
}

// BEGIN-ENGINE (Build/Scripts/anonymise-addresses.php carries this class
// verbatim; AddressAnonymiserScriptParityTest fails when the two differ.)

/**
 * Replaces the real values of tt_address records by fictional ones and
 * removes the copies of those values from the rest of the database.
 *
 * Nothing in here depends on TYPO3: it works on a plain Doctrine DBAL
 * connection, so production can run the very same code from
 * Build/Scripts/anonymise-addresses.php before the image that ships
 * sitepackage:addresses:anonymise is deployed.
 *
 * Rules that protect the data:
 * - No real value leaves this class. Reports hold counts, table and column
 *   names only. The values needed for the search ("needles") live in memory
 *   for one run and are never written anywhere.
 * - Writes are plain UPDATE/DELETE statements: no DataHandler, so neither
 *   sys_history nor sys_log receives the previous values.
 * - Every value is derived from the record's uid, so two databases with the
 *   same records end up with the same values, and a second run finds
 *   nothing left to change.
 *
 * Fictional values use only names that cannot belong to anyone:
 * - domains: example.com (RFC 2606 section 3) for e-mail, the reserved
 *   top-level domain .example (RFC 2606 section 2, RFC 6761 section 6.5)
 *   for web sites and social links;
 * - telephone numbers: Ofcom's ranges reserved for drama, which are never
 *   allocated to a subscriber: 020 7946 0000-0999 (London),
 *   0117 496 0000-0999 (Bristol), 07700 900000-900999 (mobile);
 * - names: "Sample Shop <uid>", "Sample Person <uid>", "Sample Company <uid>".
 */
final class AddressAnonymiser
{
    public const TABLE = 'tt_address';

    /** Columns the record keeps: they identify nobody and carry the record's structure. */
    public const KEPT_COLUMNS = [
        'uid', 'pid', 'tstamp', 'crdate', 'deleted', 'hidden', 'starttime', 'endtime', 'fe_group', 'sorting',
        'sys_language_uid', 'l10n_parent', 'l10n_state', 't3_origuid', 't3ver_oid', 't3ver_wsid', 't3ver_state',
        't3ver_stage', 'gender', 'categories',
    ];

    /** Columns whose value is replaced (when it is not empty). */
    public const REPLACED_COLUMNS = [
        'name', 'slug', 'first_name', 'middle_name', 'last_name', 'title', 'title_suffix', 'birthday', 'email',
        'phone', 'mobile', 'fax', 'www', 'address', 'building', 'room', 'company', 'position', 'city', 'zip',
        'region', 'country', 'description', 'latitude', 'longitude', 'l10n_diffsource',
        'twitter', 'facebook', 'instagram', 'tiktok', 'linkedin', 'linkedincompany', 'bluesky', 'whatsapp',
        'youtubechannel',
    ];

    /** Columns that must be empty in a record this class anonymises; it refuses to run otherwise. */
    public const UNHANDLED_COLUMNS = ['image'];

    private const SOCIAL_COLUMNS = [
        'twitter', 'facebook', 'instagram', 'tiktok', 'linkedin', 'linkedincompany', 'bluesky', 'whatsapp',
        'youtubechannel',
    ];

    /** Fictional birthday: 2000-01-01 00:00 UTC. */
    public const FICTIONAL_BIRTHDAY = 946684800;

    /** Shortest name, company or street that the search looks for elsewhere. */
    public const MIN_TEXT_NEEDLE = 8;

    /** Number of trailing digits that identify a telephone number in the search. */
    public const PHONE_DIGITS = 9;

    /** Digits in a row (1234567, 7654321) that make a telephone number a placeholder. */
    public const PLACEHOLDER_RUN = 7;

    // ------------------------------------------------------------------
    // Selection rule and generator
    // ------------------------------------------------------------------

    /**
     * The lab's own demo addresses, which stay as they are: at least one of
     * e-mail and web site is set, both are on reserved domains, and every
     * telephone number is a fictional one (NANP 555-01xx or an Ofcom drama
     * number). A record that this class has anonymised passes as well, as
     * long as it has an e-mail address or a web site. select() adds the
     * second half of the rule: a fictional record with a real record's name.
     *
     * @param array<string, mixed> $row
     */
    public static function isFictional(array $row): bool
    {
        $email = trim((string)($row['email'] ?? ''));
        $www = trim((string)($row['www'] ?? ''));
        if ($email === '' && $www === '') {
            return false;
        }
        if ($email !== '' && !self::isReservedHost(self::emailDomain($email))) {
            return false;
        }
        if ($www !== '' && !self::isReservedHost(self::urlHost($www))) {
            return false;
        }
        foreach (['phone', 'mobile', 'fax'] as $column) {
            $number = trim((string)($row[$column] ?? ''));
            if ($number !== '' && !self::isFictionalPhone($number)) {
                return false;
            }
        }
        return true;
    }

    public static function isReservedHost(string $host): bool
    {
        $host = rtrim(strtolower($host), '.');
        if ($host === '') {
            return false;
        }
        foreach (['example.com', 'example.org', 'example.net'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }
        $labels = explode('.', $host);
        return in_array(end($labels), ['example', 'test', 'invalid', 'localhost'], true);
    }

    public static function isFictionalPhone(string $number): bool
    {
        if (preg_match('/555\D{0,2}01\d{2}$/', trim($number)) === 1) {
            return true;
        }
        $digits = (string)preg_replace('/\D+/', '', $number);
        $digits = (string)preg_replace('/^(?:0044|44|0)/', '', $digits);
        return preg_match('/^(?:2079460\d{3}|1174960\d{3}|7700900\d{3})$/', $digits) === 1;
    }

    /**
     * The fictional value of every replaced column of this record. A column
     * that is empty stays empty; the result holds only columns to write.
     *
     * @param array<string, mixed> $row
     * @return array<string, string|int|null>
     */
    public static function fictionalValues(array $row): array
    {
        $uid = (int)$row['uid'];
        $person = !self::isEmpty($row['first_name'] ?? null) || !self::isEmpty($row['last_name'] ?? null);
        $kind = $person ? 'person' : 'shop';
        $label = $person ? 'Sample Person ' . $uid : 'Sample Shop ' . $uid;
        $three = sprintf('%03d', $uid % 1000);
        $values = [
            'name' => $label,
            'slug' => $kind === 'person' ? 'sample-person-' . $uid : 'sample-shop-' . $uid,
            'first_name' => 'Sample',
            'middle_name' => 'Q.',
            'last_name' => 'Person ' . $uid,
            'title' => 'Sample title',
            'title_suffix' => 'Sample suffix',
            'birthday' => self::FICTIONAL_BIRTHDAY,
            'email' => $kind . '-' . $uid . '@example.com',
            'phone' => '+44 20 7946 0' . $three,
            'mobile' => '+44 7700 900' . $three,
            'fax' => '+44 117 496 0' . $three,
            'www' => 'https://' . $kind . '-' . $uid . '.example',
            'address' => $uid . ' Sample Street',
            'building' => 'Sample Building',
            'room' => 'Sample Room',
            'company' => 'Sample Company ' . $uid,
            'position' => 'Sample position',
            'city' => 'Sample City',
            'zip' => '00000',
            'region' => 'Sample Region',
            'country' => 'Sample Country',
            'description' => 'Fictional record ' . $uid . '. The original text was removed.',
            // Gulf of Guinea, open sea.
            'latitude' => sprintf('%.8f', ($uid % 1000) / 1000),
            'longitude' => sprintf('%.8f', ($uid % 1000) / 1000),
            // Holds the previous values of a translation's parent: emptied.
            'l10n_diffsource' => '',
        ];
        foreach (self::SOCIAL_COLUMNS as $column) {
            $values[$column] = 'https://social.example/' . $column . '/sample-' . $uid;
        }
        $result = [];
        foreach (self::REPLACED_COLUMNS as $column) {
            if (!array_key_exists($column, $row) || self::isEmpty($row[$column])) {
                continue;
            }
            $result[$column] = $values[$column];
        }
        return $result;
    }

    /**
     * The columns of this record that still differ from their fictional value.
     *
     * @param array<string, mixed> $row
     * @return array<string, string|int|null>
     */
    public static function changes(array $row): array
    {
        $changes = [];
        foreach (self::fictionalValues($row) as $column => $value) {
            if (!self::sameValue($row[$column], $value)) {
                $changes[$column] = $value;
            }
        }
        return $changes;
    }

    public static function isEmpty(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_int($value) || is_float($value)) {
            return $value == 0;
        }
        $value = trim((string)$value);
        return $value === '' || (is_numeric($value) && (float)$value === 0.0);
    }

    private static function sameValue(mixed $current, mixed $fictional): bool
    {
        if (is_int($fictional)) {
            return (int)$current === $fictional;
        }
        if (is_numeric($fictional) && is_numeric($current)) {
            return (float)$current === (float)$fictional;
        }
        return (string)$current === (string)$fictional;
    }

    public static function emailDomain(string $email): string
    {
        $at = strrpos($email, '@');
        return $at === false ? '' : strtolower(trim(substr($email, $at + 1)));
    }

    public static function urlHost(string $url): string
    {
        $url = trim($url);
        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'http://' . $url;
        }
        return strtolower((string)parse_url($url, PHP_URL_HOST));
    }

    // ------------------------------------------------------------------
    // Needles: the real values the search looks for, in memory only
    // ------------------------------------------------------------------

    /**
     * @param list<array<string, mixed>> $rows records that are not fictional
     * @return array{hosts: array<string, true>, emails: array<string, true>, phones: array<string, true>, texts: array<string, string>}
     */
    public static function needles(array $rows): array
    {
        $needles = ['hosts' => [], 'emails' => [], 'phones' => [], 'texts' => []];
        foreach ($rows as $row) {
            $www = trim((string)($row['www'] ?? ''));
            if ($www !== '') {
                $host = self::stripWww(self::urlHost($www));
                if ($host !== '' && str_contains($host, '.') && !self::isReservedHost($host)) {
                    $needles['hosts'][$host] = true;
                }
            }
            $email = strtolower(trim((string)($row['email'] ?? '')));
            if ($email !== '' && str_contains($email, '@') && !self::isReservedHost(self::emailDomain($email))) {
                $needles['emails'][$email] = true;
            }
            foreach (['phone', 'mobile', 'fax', 'whatsapp'] as $column) {
                $number = trim((string)($row[$column] ?? ''));
                if ($number === '' || self::isFictionalPhone($number)) {
                    continue;
                }
                $digits = (string)preg_replace('/\D+/', '', $number);
                $tail = substr($digits, -self::PHONE_DIGITS);
                if (strlen($digits) >= self::PHONE_DIGITS && !self::isPlaceholderDigits($tail)) {
                    $needles['phones'][$tail] = true;
                }
            }
            $fictional = self::fictionalValues($row);
            foreach (['name', 'company', 'address', 'description'] as $column) {
                $text = self::lower(trim((string)($row[$column] ?? '')));
                if (mb_strlen($text) < self::MIN_TEXT_NEEDLE || $text === self::lower((string)($fictional[$column] ?? ''))) {
                    continue;
                }
                // description: only its first 60 characters, enough to recognise a copy.
                $text = $column === 'description' ? mb_substr($text, 0, 60) : $text;
                $needles['texts'][$text] = "\0";
            }
            $full = self::lower(trim(trim((string)($row['first_name'] ?? '')) . ' ' . trim((string)($row['last_name'] ?? ''))));
            if (mb_strlen($full) >= self::MIN_TEXT_NEEDLE && !str_starts_with($full, 'sample person')) {
                $needles['texts'][$full] = "\0";
            }
        }
        return $needles;
    }

    /**
     * Placeholders that also occur in templates and examples: one digit
     * repeated (000000000), or seven or more digits in a row, up or down
     * (123456789, and 555-123-4567 with its 1234567).
     */
    public static function isPlaceholderDigits(string $digits): bool
    {
        if (count(array_unique(str_split($digits))) === 1) {
            return true;
        }
        for ($start = 0; $start + self::PLACEHOLDER_RUN <= strlen($digits); $start++) {
            $run = substr($digits, $start, self::PLACEHOLDER_RUN);
            if (str_contains('0123456789012345', $run) || str_contains('9876543210987654', $run)) {
                return true;
            }
        }
        return false;
    }

    private static function stripWww(string $host): string
    {
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    public static function lower(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }

    /**
     * Which kinds of needle occur in this value.
     *
     * @param array{hosts: array<string, true>, emails: array<string, true>, phones: array<string, true>, texts: array<string, string>} $needles
     * @return array<string, int> kind => number of occurrences
     */
    public static function find(string $value, array $needles): array
    {
        if ($value === '') {
            return [];
        }
        $texts = [$value];
        // Compressed cache entries (gzcompress) and JSON with escaped slashes or unicode.
        if (strlen($value) > 2 && $value[0] === "\x78") {
            $inflated = @gzuncompress($value);
            if (is_string($inflated)) {
                $texts[] = $inflated;
            }
        }
        $found = [];
        foreach ($texts as $text) {
            if (str_contains($text, '\\')) {
                // JSON: search the decoded strings (escaped slashes and unicode resolved).
                $start = ltrim($text)[0] ?? '';
                $decoded = ($start === '{' || $start === '[') ? json_decode($text, true) : null;
                $text = is_array($decoded)
                    ? implode("\n", array_merge(self::leaves($decoded), self::keys($decoded)))
                    : str_replace('\\/', '/', $text);
            }
            $lower = self::lower($text);
            if ($needles['emails'] !== [] && str_contains($lower, '@')
                && preg_match_all('/[a-z0-9._%+\-]+@[a-z0-9.\-]+[a-z0-9]/', $lower, $m) > 0) {
                foreach ($m[0] as $token) {
                    if (isset($needles['emails'][$token])) {
                        $found['emails'] = ($found['emails'] ?? 0) + 1;
                    }
                }
            }
            if ($needles['hosts'] !== [] && preg_match_all('/[\p{L}\p{N}](?:[\p{L}\p{N}\-]*[\p{L}\p{N}])?(?:\.[\p{L}\p{N}](?:[\p{L}\p{N}\-]*[\p{L}\p{N}])?)+/u', $lower, $m) > 0) {
                foreach ($m[0] as $token) {
                    if (self::hostMatches($token, $needles['hosts'])) {
                        $found['hosts'] = ($found['hosts'] ?? 0) + 1;
                    }
                }
            } elseif ($needles['hosts'] !== [] && preg_match_all('/[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?)+/', $lower, $m) > 0) {
                foreach ($m[0] as $token) {
                    if (self::hostMatches($token, $needles['hosts'])) {
                        $found['hosts'] = ($found['hosts'] ?? 0) + 1;
                    }
                }
            }
            if ($needles['phones'] !== [] && preg_match_all('/\+?\d[\d \/().\-]{6,}\d/', $lower, $m) > 0) {
                foreach ($m[0] as $token) {
                    $digits = (string)preg_replace('/\D+/', '', $token);
                    if (strlen($digits) >= self::PHONE_DIGITS && strlen($digits) <= 15
                        && isset($needles['phones'][substr($digits, -self::PHONE_DIGITS)])) {
                        $found['phones'] = ($found['phones'] ?? 0) + 1;
                    }
                }
            }
            if ($needles['texts'] !== []) {
                $hits = substr_count(strtr($lower, $needles['texts']), "\0") - substr_count($lower, "\0");
                if ($hits > 0) {
                    $found['texts'] = ($found['texts'] ?? 0) + $hits;
                }
            }
        }
        return $found;
    }

    /** @param array<string, true> $hosts */
    private static function hostMatches(string $token, array $hosts): bool
    {
        $labels = explode('.', self::stripWww($token));
        while (count($labels) >= 2) {
            if (isset($hosts[implode('.', $labels)])) {
                return true;
            }
            array_shift($labels);
        }
        return false;
    }

    /**
     * @param array<mixed> $data
     * @return list<string>
     */
    private static function leaves(array $data): array
    {
        $leaves = [];
        array_walk_recursive($data, static function (mixed $leaf) use (&$leaves): void {
            if (is_string($leaf)) {
                $leaves[] = $leaf;
            }
        });
        return $leaves;
    }

    /**
     * @param array<mixed> $data
     * @return list<string>
     */
    private static function keys(array $data): array
    {
        $keys = [];
        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $keys[] = $key;
            }
            if (is_array($value)) {
                array_push($keys, ...self::keys($value));
            }
        }
        return $keys;
    }

    // ------------------------------------------------------------------
    // What happens to a copy, by table
    // ------------------------------------------------------------------

    /**
     * Tables whose rows are deleted when they hold a real value: indexes that
     * are rebuilt from the records, and logs and traces that only record
     * what happened.
     */
    public const DELETE_ROW_TABLES = [
        'sys_refindex', 'sys_log', 'sys_history', 'sys_http_report', 'sys_lockedrecords', 'sys_preview',
        'tx_abilities_trace', 'tx_agentnexus_traffic', 'tx_agentnexus_llm_usage',
        'tx_nrllm_agentrun_event', 'tx_nrllm_telemetry', 'tx_nrllm_tool_audit', 'tx_nrllm_governance_event',
        'tx_nrllm_ai_session_message', 'tx_nrllm_call_outcome', 'tx_nrllm_service_usage', 'tx_nrvault_audit_log',
        'tx_solr_indexqueue_item', 'tx_solr_eventqueue_item', 'tx_solr_statistics', 'tx_solr_last_searches',
        'tx_staticfilecache_queue',
    ];

    /** AI chat: a conversation that holds a real value goes as a whole, with its messages and open points. */
    public const CONVERSATION_TABLE = 'tx_nrmcpagent_conversation';
    public const CONVERSATION_CHILD_TABLES = ['tx_nrmcpagent_message' => 'conversation', 'tx_nrmcpagent_open_point' => 'conversation'];

    /** Cache tables (cache_*, cf_*): one that holds a real value is emptied, with its tag table. */
    public static function isCacheTable(string $table): bool
    {
        return str_starts_with($table, 'cache_') || str_starts_with($table, 'cf_');
    }

    public static function policy(string $table): string
    {
        return match (true) {
            $table === self::TABLE => 'anonymise',
            in_array($table, self::DELETE_ROW_TABLES, true) => 'delete rows',
            $table === self::CONVERSATION_TABLE, isset(self::CONVERSATION_CHILD_TABLES[$table]) => 'delete conversation',
            self::isCacheTable($table) => 'empty cache',
            default => 'none',
        };
    }

    // ------------------------------------------------------------------
    // Database work
    // ------------------------------------------------------------------

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * The whole job: plan, search, anonymise, clean up the copies, search again.
     * The report holds counts, uids, table and column names only.
     *
     * @param ?callable(string): void $progress
     * @return array<string, mixed>
     */
    public function run(bool $dryRun, ?callable $progress = null): array
    {
        $progress ??= static function (string $message): void {};
        $report = ['dry_run' => $dryRun, 'plan' => $this->plan()];
        if ($report['plan']['refused'] !== []) {
            $report['status'] = 'refused: selected records hold values in columns this tool does not handle';
            return $report;
        }
        $needles = self::needles($this->selectedRecords());
        $report['needles'] = array_map('count', $needles);
        if (array_sum($report['needles']) === 0) {
            $report['status'] = 'nothing real left: no selected record holds a value to search for';
            return $report;
        }
        $progress('searching the database (before)');
        $before = $this->search($needles, true);
        $report['before'] = self::summary($before);
        $actions = $this->cleanupPlan($before);
        $report['actions'] = array_map(static fn(array $action): array => array_diff_key($action, ['keys' => 1, 'uids' => 1]), $actions);
        if ($dryRun) {
            $report['status'] = 'dry run: nothing changed';
            return $report;
        }
        $progress('anonymising ' . self::TABLE);
        $this->connection->beginTransaction();
        try {
            $report['anonymised'] = $this->anonymise();
            $this->cleanup($actions);
            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }
        $progress('searching the database (after)');
        $after = self::summary($this->search($needles));
        $report['after'] = $after;
        $report['status'] = $after === [] ? 'done: the search finds nothing' : 'copies remain (see after)';
        unset($needles);
        return $report;
    }

    /**
     * The report as text: counts, uids, table and column names, never a value.
     *
     * @param array<string, mixed> $report
     * @return list<string>
     */
    public static function format(array $report): array
    {
        $plan = $report['plan'];
        $lines = [
            ($report['dry_run'] ? '[dry run] ' : '') . self::TABLE . ': ' . $plan['records'] . ' records, '
                . $plan['fictional'] . ' fictional (kept), ' . $plan['selected'] . ' selected, '
                . $plan['changed'] . ' ' . ($report['dry_run'] ? 'to change' : 'changed'),
        ];
        foreach ($plan['fields'] as $column => $count) {
            $lines[] = sprintf('  field %-18s %6d', $column, $count);
        }
        foreach ($plan['refused'] as $column => $count) {
            $lines[] = sprintf('  REFUSED: column %s is set in %d selected records', $column, $count);
        }
        if (isset($report['needles'])) {
            $parts = [];
            foreach ($report['needles'] as $kind => $count) {
                $parts[] = $kind . ' ' . $count;
            }
            $lines[] = 'search terms in memory: ' . implode(', ', $parts);
        }
        foreach (['before' => 'found before', 'after' => 'found after'] as $key => $title) {
            if (!isset($report[$key])) {
                continue;
            }
            $lines[] = $title . ($report[$key] === [] ? ': nothing' : ':');
            foreach ($report[$key] as $table => $columns) {
                foreach ($columns as $column => $entry) {
                    $kinds = [];
                    foreach ($entry['kinds'] as $kind => $count) {
                        $kinds[] = $kind . ' ' . $count;
                    }
                    $lines[] = sprintf('  %-32s %-16s %6d cells (%s) -> %s', $table, $column, $entry['cells'], implode(', ', $kinds), self::policy($table));
                }
            }
        }
        foreach ($report['actions'] ?? [] as $table => $action) {
            $rows = is_array($action['rows']) ? json_encode($action['rows']) : (string)$action['rows'];
            $lines[] = sprintf('  action %-32s %-20s rows %s', $table, $action['policy'], $rows)
                . (isset($action['conversation_uids']) ? ' (conversation uids ' . implode(',', $action['conversation_uids']) . ')' : '');
        }
        if (isset($report['anonymised'])) {
            $lines[] = 'records written: ' . count($report['anonymised']);
        }
        $lines[] = 'status: ' . $report['status'];
        return $lines;
    }

    /**
     * A checksum over every replaced column of all tt_address records, to show
     * that two databases (or two tools) ended in the same state.
     */
    public function checksum(string $table = self::TABLE): string
    {
        $columns = array_values(array_intersect(self::REPLACED_COLUMNS, array_keys($this->columns($table))));
        $hash = hash_init('sha256');
        foreach ($this->connection->fetchAllAssociative(
            'SELECT uid, ' . implode(', ', $columns) . ' FROM ' . $this->connection->quoteIdentifier($table) . ' ORDER BY uid',
        ) as $row) {
            hash_update($hash, json_encode(array_values($row)) . "\n");
        }
        return hash_final($hash);
    }

    /**
     * @param array<string, array<string, array{cells: int, kinds: array<string, int>, keys: list<array<string, mixed>>}>> $found
     * @return array<string, array<string, array{cells: int, kinds: array<string, int>}>>
     */
    public static function summary(array $found): array
    {
        $summary = [];
        foreach ($found as $table => $columns) {
            foreach ($columns as $column => $entry) {
                $summary[$table][$column] = ['cells' => $entry['cells'], 'kinds' => $entry['kinds']];
            }
        }
        return $summary;
    }

    /**
     * @param array<string, array<string, array{cells: int, kinds: array<string, int>, keys: list<array<string, mixed>>}>> $found
     * @return array<string, array<string, mixed>> table => action
     */
    private function cleanupPlan(array $found): array
    {
        $actions = [];
        $conversations = [];
        foreach ($found as $table => $columns) {
            $policy = self::policy($table);
            $keys = [];
            foreach ($columns as $entry) {
                foreach ($entry['keys'] as $key) {
                    $keys[json_encode($key)] = $key;
                }
            }
            $keys = array_values($keys);
            if ($policy === 'delete conversation') {
                $column = $table === self::CONVERSATION_TABLE ? 'uid' : self::CONVERSATION_CHILD_TABLES[$table];
                $uids = array_column($keys, 'uid');
                if ($column !== 'uid' && $uids !== []) {
                    $uids = $this->connection->fetchFirstColumn(
                        'SELECT DISTINCT ' . $column . ' FROM ' . $table . ' WHERE uid IN (' . implode(',', array_map('intval', $uids)) . ')',
                    );
                }
                foreach ($uids as $uid) {
                    $conversations[(int)$uid] = true;
                }
                continue;
            }
            $actions[$table] = ['policy' => $policy, 'rows' => count($keys), 'keys' => $keys];
        }
        if ($conversations !== []) {
            $uids = array_keys($conversations);
            sort($uids);
            $in = implode(',', $uids);
            $rows = ['conversations' => (int)$this->connection->fetchOne('SELECT COUNT(*) FROM ' . self::CONVERSATION_TABLE . ' WHERE uid IN (' . $in . ')')];
            foreach (self::CONVERSATION_CHILD_TABLES as $child => $column) {
                $rows[$child] = (int)$this->connection->fetchOne('SELECT COUNT(*) FROM ' . $child . ' WHERE ' . $column . ' IN (' . $in . ')');
            }
            $actions[self::CONVERSATION_TABLE] = ['policy' => 'delete conversation', 'conversation_uids' => $uids, 'rows' => $rows, 'uids' => $uids];
        }
        foreach ($actions as $table => $action) {
            if ($action['policy'] === 'empty cache') {
                $actions[$table]['rows'] = (int)$this->connection->fetchOne('SELECT COUNT(*) FROM ' . $this->connection->quoteIdentifier($table));
            }
        }
        ksort($actions);
        return $actions;
    }

    /** @param array<string, array<string, mixed>> $actions */
    private function cleanup(array $actions): void
    {
        $tables = $this->tables();
        foreach ($actions as $table => $action) {
            switch ($action['policy']) {
                case 'delete rows':
                    $this->deleteRows($table, $action['keys']);
                    break;
                case 'empty cache':
                    $this->connection->executeStatement('DELETE FROM ' . $this->connection->quoteIdentifier($table));
                    if (in_array($table . '_tags', $tables, true)) {
                        $this->connection->executeStatement('DELETE FROM ' . $this->connection->quoteIdentifier($table . '_tags'));
                    }
                    break;
                case 'delete conversation':
                    $in = implode(',', array_map('intval', $action['uids']));
                    foreach (self::CONVERSATION_CHILD_TABLES as $child => $column) {
                        $this->connection->executeStatement('DELETE FROM ' . $child . ' WHERE ' . $column . ' IN (' . $in . ')');
                    }
                    $this->connection->executeStatement('DELETE FROM ' . self::CONVERSATION_TABLE . ' WHERE uid IN (' . $in . ')');
                    break;
                default:
                    // 'anonymise' is done by anonymise(); 'none' is left for a person to decide.
            }
        }
    }

    /** @return list<array<string, mixed>> every tt_address row, deleted rows and workspace versions included */
    public function allRecords(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM ' . self::TABLE . ' ORDER BY uid');
    }

    /**
     * @return array{records: int, fictional: int, selected: int, changed: int, fields: array<string, int>, refused: array<string, int>}
     */
    public function plan(): array
    {
        $plan = ['records' => 0, 'fictional' => 0, 'selected' => 0, 'changed' => 0, 'fields' => [], 'refused' => []];
        $columns = $this->columns(self::TABLE);
        $known = array_merge(self::KEPT_COLUMNS, self::REPLACED_COLUMNS, self::UNHANDLED_COLUMNS);
        $all = $this->allRecords();
        $selected = self::select($all);
        $plan['records'] = count($all);
        $plan['fictional'] = count($all) - count($selected);
        foreach ($selected as $row) {
            $plan['selected']++;
            foreach ($columns as $column => $type) {
                $unknown = !in_array($column, $known, true) && self::isTextType($type);
                if (($unknown || in_array($column, self::UNHANDLED_COLUMNS, true)) && !self::isEmpty($row[$column])) {
                    $plan['refused'][$column] = ($plan['refused'][$column] ?? 0) + 1;
                }
            }
            $changes = self::changes($row);
            if ($changes !== []) {
                $plan['changed']++;
                foreach (array_keys($changes) as $column) {
                    $plan['fields'][$column] = ($plan['fields'][$column] ?? 0) + 1;
                }
            }
        }
        ksort($plan['fields']);
        return $plan;
    }

    /** @return list<array<string, mixed>> */
    public function selectedRecords(): array
    {
        return self::select($this->allRecords());
    }

    /**
     * The selection rule: every record that is not fictional (isFictional()),
     * and also every fictional one that carries the name of such a record
     * (demo records once made from real people keep their names).
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public static function select(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            if (!self::isFictional($row)) {
                foreach (self::personNames($row) as $name) {
                    $names[$name] = true;
                }
            }
        }
        return array_values(array_filter($rows, static function (array $row) use ($names): bool {
            if (!self::isFictional($row)) {
                return true;
            }
            foreach (self::personNames($row) as $name) {
                if (isset($names[$name])) {
                    return true;
                }
            }
            return false;
        }));
    }

    /**
     * The name of a record as the rule compares it: lower case, single spaces.
     *
     * @param array<string, mixed> $row
     * @return list<string>
     */
    private static function personNames(array $row): array
    {
        $names = [];
        foreach ([(string)($row['name'] ?? ''), trim((string)($row['first_name'] ?? '')) . ' ' . trim((string)($row['last_name'] ?? ''))] as $name) {
            $name = self::lower(trim((string)preg_replace('/\s+/u', ' ', $name)));
            if ($name !== '' && !str_starts_with($name, 'sample ')) {
                $names[] = $name;
            }
        }
        return array_values(array_unique($names));
    }

    /** @return list<int> uids of the records that were written */
    public function anonymise(): array
    {
        $written = [];
        foreach ($this->selectedRecords() as $row) {
            $changes = self::changes($row);
            if ($changes === []) {
                continue;
            }
            $this->connection->update(self::TABLE, $changes, ['uid' => (int)$row['uid']]);
            $written[] = (int)$row['uid'];
        }
        return $written;
    }

    /**
     * Counts, per table and column, the cells that contain one of the needles.
     *
     * @param array{hosts: array<string, true>, emails: array<string, true>, phones: array<string, true>, texts: array<string, string>} $needles
     * @param bool $collectKeys keep the primary keys of the rows found (for cleanup)
     * @return array<string, array<string, array{cells: int, kinds: array<string, int>, keys: list<array<string, mixed>>}>>
     */
    public function search(array $needles, bool $collectKeys = false): array
    {
        $result = [];
        foreach ($this->tables() as $table) {
            $columns = array_keys(array_filter($this->columns($table), self::isTextType(...)));
            if ($columns === []) {
                continue;
            }
            $key = $this->primaryKey($table);
            foreach ($this->rows($table, $columns, $key) as $row) {
                foreach ($columns as $column) {
                    $value = $row[$column];
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $kinds = self::find((string)$value, $needles);
                    if ($kinds === []) {
                        continue;
                    }
                    $entry = $result[$table][$column] ?? ['cells' => 0, 'kinds' => [], 'keys' => []];
                    $entry['cells']++;
                    foreach ($kinds as $kind => $count) {
                        $entry['kinds'][$kind] = ($entry['kinds'][$kind] ?? 0) + $count;
                    }
                    if ($collectKeys) {
                        $entry['keys'][] = array_intersect_key($row, array_flip($key));
                    }
                    $result[$table][$column] = $entry;
                }
            }
        }
        ksort($result);
        return $result;
    }

    /** @return list<string> */
    public function tables(): array
    {
        return array_map('strval', $this->connection->fetchFirstColumn(
            'SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = ? ORDER BY table_name',
            ['BASE TABLE'],
        ));
    }

    /** @return array<string, string> column => data type */
    public function columns(string $table): array
    {
        $columns = [];
        foreach ($this->connection->fetchAllAssociative(
            'SELECT column_name AS name, data_type AS type FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? ORDER BY ordinal_position',
            [$table],
        ) as $column) {
            $columns[(string)$column['name']] = strtolower((string)$column['type']);
        }
        return $columns;
    }

    public static function isTextType(string $type): bool
    {
        return in_array($type, [
            'char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'json',
            'binary', 'varbinary', 'tinyblob', 'blob', 'mediumblob', 'longblob',
        ], true);
    }

    /** @return list<string> */
    public function primaryKey(string $table): array
    {
        return array_map('strval', $this->connection->fetchFirstColumn(
            "SELECT column_name FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = 'PRIMARY' ORDER BY ordinal_position",
            [$table],
        ));
    }

    /**
     * @param list<string> $columns
     * @param list<string> $key
     * @return iterable<array<string, mixed>>
     */
    private function rows(string $table, array $columns, array $key): iterable
    {
        $q = fn(string $identifier): string => $this->connection->quoteIdentifier($identifier);
        $select = implode(', ', array_map($q, array_values(array_unique(array_merge($key, $columns)))));
        $chunk = 500;
        if (count($key) === 1) {
            $last = null;
            while (true) {
                $sql = 'SELECT ' . $select . ' FROM ' . $q($table)
                    . ($last === null ? '' : ' WHERE ' . $q($key[0]) . ' > ?')
                    . ' ORDER BY ' . $q($key[0]) . ' LIMIT ' . $chunk;
                $rows = $this->connection->fetchAllAssociative($sql, $last === null ? [] : [$last]);
                foreach ($rows as $row) {
                    yield $row;
                }
                if (count($rows) < $chunk) {
                    return;
                }
                $last = $rows[count($rows) - 1][$key[0]];
            }
        }
        $order = $key === [] ? '' : ' ORDER BY ' . implode(', ', array_map($q, $key));
        for ($offset = 0; ; $offset += $chunk) {
            $rows = $this->connection->fetchAllAssociative('SELECT ' . $select . ' FROM ' . $q($table) . $order . ' LIMIT ' . $chunk . ' OFFSET ' . $offset);
            foreach ($rows as $row) {
                yield $row;
            }
            if (count($rows) < $chunk) {
                return;
            }
        }
    }

    /**
     * Deletes rows by primary key.
     *
     * @param list<array<string, mixed>> $keys
     */
    public function deleteRows(string $table, array $keys): int
    {
        $deleted = 0;
        foreach ($keys as $key) {
            if ($key === []) {
                continue;
            }
            $deleted += (int)$this->connection->delete($table, $key);
        }
        return $deleted;
    }
}
// END-ENGINE

/** @param list<string> $argv */
function main(array $argv): int
{
    $dryRun = in_array('--dry-run', $argv, true);
    $autoload = null;
    foreach ($argv as $argument) {
        if (str_starts_with($argument, '--autoload=')) {
            $autoload = substr($argument, strlen('--autoload='));
        }
    }
    foreach ($autoload !== null ? [$autoload] : [getcwd() . '/vendor/autoload.php', __DIR__ . '/../../vendor/autoload.php'] as $file) {
        if (is_file($file)) {
            require_once $file;
            break;
        }
    }
    if (!class_exists(DriverManager::class)) {
        fwrite(STDERR, "Doctrine DBAL not found: run from the TYPO3 root or pass --autoload=<vendor/autoload.php>.\n");
        return 1;
    }
    foreach (['TYPO3_DB_HOST', 'TYPO3_DB_USER', 'TYPO3_DB_DATABASE'] as $name) {
        if ((string)getenv($name) === '') {
            fwrite(STDERR, $name . " is not set.\n");
            return 1;
        }
    }
    try {
        $connection = DriverManager::getConnection([
            'driver' => 'mysqli',
            'host' => (string)getenv('TYPO3_DB_HOST'),
            'port' => (int)(getenv('TYPO3_DB_PORT') ?: 3306),
            'user' => (string)getenv('TYPO3_DB_USER'),
            'password' => (string)getenv('TYPO3_DB_PASSWORD'),
            'dbname' => (string)getenv('TYPO3_DB_DATABASE'),
            'charset' => 'utf8mb4',
        ]);
        $anonymiser = new AddressAnonymiser($connection);
        $report = $anonymiser->run($dryRun, static function (string $message): void {
            fwrite(STDOUT, '# ' . $message . "\n");
        });
    } catch (\Throwable $exception) {
        // The message of a database error can quote a value: class and code only.
        fwrite(STDERR, 'Failed: ' . $exception::class . ' (code ' . $exception->getCode() . "). Nothing was committed.\n");
        return 1;
    }
    foreach (AddressAnonymiser::format($report) as $line) {
        fwrite(STDOUT, $line . "\n");
    }
    if (!$dryRun && isset($report['anonymised']) && $report['anonymised'] !== []) {
        fwrite(STDOUT, "next: vendor/bin/typo3 referenceindex:update (rebuilds the soft references of the changed records)\n");
    }
    fwrite(STDOUT, 'checksum of the replaced columns: ' . $anonymiser->checksum() . "\n");
    $status = (string)$report['status'];
    return str_starts_with($status, 'refused') || str_starts_with($status, 'copies remain') ? 2 : 0;
}

if (!defined('ANONYMISE_ADDRESSES_LIBRARY_ONLY')) {
    exit(main($argv));
}
