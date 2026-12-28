<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\{DeletedRestriction, WorkspaceRestriction};
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Registry as SystemRegistry;

final readonly class Metrics
{
    public function __construct(private ConnectionPool $pool, private SystemRegistry $system, private Store $store) {}

    private const INTERVAL = 300;

    /** Counting every table is costly on a large site, so the numbers are up to five minutes old. */
    public function collect(): void
    {
        if (($this->store->snapshot('@metrics')['time'] ?? 0) > time() - self::INTERVAL) {
            return;
        }
        $text = self::sample('typo3_version_info', 1, [
            'version' => (new Typo3Version())->getVersion(), 'application_context' => (string)Environment::getContext(),
        ]);
        $text .= self::sample('typo3_pages_total', $this->count('pages', true));
        $text .= self::sample('typo3_pages_visible', $this->count('pages', false));
        $text .= self::sample('typo3_content_elements_total', $this->count('tt_content', true));
        $text .= self::sample('typo3_content_elements_current', $this->count('tt_content', false));
        $qb = $this->pool->getQueryBuilderForTable('tt_content');
        $qb->getRestrictions()->removeAll()->add(new DeletedRestriction());
        foreach ($qb->select('CType')->addSelectLiteral('COUNT(*) AS amount')->from('tt_content')->groupBy('CType')->executeQuery()->iterateAssociative() as $row) {
            $text .= self::sample('typo3_records_by_ctype', (int)$row['amount'], ['ctype' => $row['CType']]);
        }
        $db = $this->pool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $schema = $db->getSchemaInformation();
        foreach ($schema->listTableNames() as $table) {
            $identifier = $db->quoteIdentifier($table);
            $deleted = in_array('deleted', $schema->listTableColumnNames($table), true);
            $columns = $deleted ? ', COUNT(CASE WHEN deleted = 1 THEN 1 END)' : '';
            $row = $db->executeQuery('SELECT COUNT(*)' . $columns . ' FROM ' . $identifier)->fetchNumeric();
            $text .= self::sample('typo3_database_rows', (int)$row[0], ['table' => $table]);
            if ($deleted) {
                $text .= self::sample('typo3_database_rows_deleted', (int)$row[1], ['table' => $table]);
            }
        }
        $last = $this->system->get('tx_scheduler', 'lastRun', []);
        $text .= self::sample('typo3_scheduler_last_run_start', (int)($last['start'] ?? 0));
        $text .= self::sample('typo3_scheduler_last_run_end', (int)($last['end'] ?? 0));
        $text .= self::sample('typo3_scheduler_last_run_type', (int)(($last['type'] ?? '') === 'manual'));
        $this->store->write('@metrics', ['time' => time(), 'text' => $text]);
    }

    private function count(string $table, bool $all): int
    {
        $qb = $this->pool->getQueryBuilderForTable($table);
        if ($all) {
            $qb->getRestrictions()->removeAll();
        }
        $qb->getRestrictions()->add(new WorkspaceRestriction(0));
        $qb->count('*')->from($table);
        if ($table === 'pages') {
            $qb->where($qb->expr()->eq('sys_language_uid', 0), $qb->expr()->notIn('doktype', [3, 4, 199, 254]));
        }
        return (int)$qb->executeQuery()->fetchOne();
    }

    public function render(): string
    {
        $snapshot = $this->store->snapshot('@metrics');
        if (($snapshot['time'] ?? 0) < time() - 3 * self::INTERVAL) {
            throw new \RuntimeException('No fresh metrics.');
        }
        $text = $snapshot['text'];
        $text .= self::sample('php_memory_usage_bytes', memory_get_usage());
        $text .= self::sample('php_memory_peak_usage_bytes', memory_get_peak_usage());
        $status = function_exists('opcache_get_status') ? opcache_get_status(false) : false;
        if (isset($status['memory_usage']['used_memory'])) {
            $text .= self::sample('php_opcache_memory_used_bytes', $status['memory_usage']['used_memory']);
        }
        return $text;
    }

    private static function sample(string $name, int $value, array $labels = []): string
    {
        $pairs = [];
        foreach ($labels as $key => $label) {
            $pairs[] = $key . '="' . strtr((string)$label, ["\\" => "\\\\", '"' => '\\"', "\n" => '\n']) . '"';
        }
        return $name . ($pairs ? '{' . implode(',', $pairs) . '}' : '') . ' ' . $value . "\n";
    }
}
