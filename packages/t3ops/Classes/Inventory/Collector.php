<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Inventory;

use Doctrine\DBAL\Platforms\{AbstractMySQLPlatform, PostgreSQLPlatform, SQLitePlatform};
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Information\Typo3Version;
use Webconsulting\T3ops\Pairing;

final readonly class Collector
{
    public function __construct(private ConnectionPool $pool, private InstalledVersionsProvider $extensions, private HardeningProvider $hardening, private Pairing $pairing) {}

    public function collect(): array
    {
        $report = [
            'schema' => 1, 'complete' => true, 'reportedAt' => gmdate('Y-m-d\TH:i:s\Z'),
            'core' => ['version' => (new Typo3Version())->getVersion(), 'source' => 'runtime-core'],
            'php' => ['version' => PHP_VERSION], 'composerMode' => Environment::isComposerMode(),
            'hardening' => $this->hardening->collect((string)parse_url($this->pairing->backendUrl(), PHP_URL_HOST)),
        ];
        if (isset($report['hardening']['error']) || !isset($report['hardening']['users'])) {
            $report['complete'] = false;
        }
        foreach (['database', 'disk', 'extensions'] as $part) {
            try {
                $report[$part] = $part === 'extensions' ? $this->extensions->collect($report['complete']) : $this->$part();
            } catch (\Throwable) {
                $report[$part] = null;
                $report['complete'] = false;
            }
        }
        return $report;
    }

    public static function disk(): array
    {
        $freeBytes = disk_free_space(Environment::getProjectPath());
        $totalBytes = disk_total_space(Environment::getProjectPath());
        if ($freeBytes === false || !$totalBytes) {
            throw new \RuntimeException();
        }
        return ['freeBytes' => (int)$freeBytes, 'totalBytes' => (int)$totalBytes];
    }

    private function database(): array
    {
        $db = $this->pool->getConnectionByName(ConnectionPool::DEFAULT_CONNECTION_NAME);
        $driver = $db->getDatabasePlatform();
        $raw = $db->getServerVersion();
        [$platform, $size] = match (true) {
            $driver instanceof AbstractMySQLPlatform => [stripos($raw, 'mariadb') !== false ? 'mariadb' : 'mysql',
                $db->fetchOne('SELECT SUM(data_length + index_length) FROM information_schema.TABLES WHERE table_schema = DATABASE()')],
            $driver instanceof PostgreSQLPlatform => ['postgresql', $db->fetchOne('SELECT pg_database_size(current_database())')],
            $driver instanceof SQLitePlatform => ['sqlite', $db->fetchOne('PRAGMA page_count') * $db->fetchOne('PRAGMA page_size')],
        };
        if (!is_numeric($size) || !preg_match('/^(?:5\.5\.5-)?(\d+\.\d+(?:\.\d+)?)/', $raw, $matches)) {
            throw new \RuntimeException();
        }
        return ['platform' => $platform, 'version' => $matches[1], 'sizeBytes' => (int)$size];
    }
}
