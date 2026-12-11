<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Core\Environment;

/**
 * Step e "transient": each kind of row by age, one minute inside and one
 * minute outside each limit (the command reads the clock itself, so the
 * exact second is not testable without a seam; a minute is far from any
 * test's run time). sys_log and sys_history of any age stay.
 */
final class TransientTest extends CleanupTestCase
{
    private const MARGIN = 60;

    private int $now = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->now = time();
        $this->connection()->executeStatement(
            'CREATE TABLE IF NOT EXISTS tx_abilities_trace (uid int unsigned NOT NULL AUTO_INCREMENT, pid int NOT NULL DEFAULT 0, crdate int NOT NULL DEFAULT 0, PRIMARY KEY (uid))'
        );
        $this->connection()->executeStatement('TRUNCATE tx_abilities_trace');
        $backend = (int)($GLOBALS['TYPO3_CONF_VARS']['BE']['sessionTimeout'] ?? 28800);
        $frontend = max(86400, (int)($GLOBALS['TYPO3_CONF_VARS']['FE']['lifetime'] ?? 0), (int)($GLOBALS['TYPO3_CONF_VARS']['FE']['sessionTimeout'] ?? 6000));
        $limits = [
            ['tx_abilities_trace', 'crdate', 30 * 86400],
            ['sys_lockedrecords', 'tstamp', 7200],
        ];
        $uid = 1;
        foreach ($limits as [$table, $column, $age]) {
            $this->insert($table, ['uid' => $uid++, $column => $this->now - $age - self::MARGIN]);
            $this->insert($table, ['uid' => $uid++, $column => $this->now - $age + self::MARGIN]);
        }
        $this->insert('be_sessions', ['ses_id' => 'old', 'ses_tstamp' => $this->now - $backend - self::MARGIN, 'ses_userid' => 1]);
        $this->insert('be_sessions', ['ses_id' => 'new', 'ses_tstamp' => $this->now - $backend + self::MARGIN, 'ses_userid' => 1]);
        $this->insert('fe_sessions', ['ses_id' => 'old', 'ses_tstamp' => $this->now - $frontend - self::MARGIN]);
        $this->insert('fe_sessions', ['ses_id' => 'new', 'ses_tstamp' => $this->now - $frontend + self::MARGIN]);
        $this->insert('sys_preview', ['keyword' => 'expired', 'endtime' => $this->now - self::MARGIN, 'tstamp' => $this->now - 86400]);
        $this->insert('sys_preview', ['keyword' => 'valid', 'endtime' => $this->now + self::MARGIN, 'tstamp' => $this->now - 86400]);
        $this->insert('sys_redirect', ['uid' => 1, 'pid' => 0, 'source_host' => '*', 'source_path' => '/gone', 'target' => '/', 'deleted' => 1]);
        $this->insert('sys_redirect', ['uid' => 2, 'pid' => 0, 'source_host' => '*', 'source_path' => '/live', 'target' => '/']);

        $publicPath = Environment::getPublicPath();
        @mkdir($publicPath . '/fileadmin/_processed_/a', 0775, true);
        file_put_contents($publicPath . '/fileadmin/_processed_/a/csm_present.jpg', 'x');
        @unlink($publicPath . '/fileadmin/_processed_/a/csm_missing.jpg');
        $this->insert('sys_file_storage', [
            'uid' => 1, 'pid' => 0, 'name' => 'fileadmin', 'driver' => 'Local', 'is_online' => 1, 'is_browsable' => 1, 'is_writable' => 1,
            'processingfolder' => '_processed_',
            'configuration' => '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data><sheet index="sDEF"><language index="lDEF">'
                . '<field index="basePath"><value index="vDEF">fileadmin/</value></field><field index="pathType"><value index="vDEF">relative</value></field>'
                . '<field index="caseSensitive"><value index="vDEF">1</value></field></language></sheet></data></T3FlexForms>',
        ]);
        $this->insert('sys_file', ['uid' => 1, 'pid' => 0, 'storage' => 1, 'identifier' => '/a.jpg', 'name' => 'a.jpg']);
        $processed = fn(int $uid, int $original, string $identifier) => $this->insert('sys_file_processedfile', [
            'uid' => $uid, 'storage' => 1, 'original' => $original, 'identifier' => $identifier, 'name' => basename($identifier),
            'task_type' => 'Image.CropScaleMask', 'configurationsha1' => sha1((string)$uid), 'originalfilesha1' => sha1('a'), 'checksum' => 'x',
        ]);
        $processed(1, 1, '/_processed_/a/csm_present.jpg');
        $processed(2, 1, '/_processed_/a/csm_missing.jpg');
        $processed(3, 999, '/_processed_/a/csm_present.jpg');

        $this->insert('sys_log', ['uid' => 1, 'tstamp' => $this->now - 10 * 365 * 86400, 'userid' => 3, 'details' => 'ten years ago']);
        $this->insert('sys_history', ['uid' => 1, 'tstamp' => $this->now - 10 * 365 * 86400, 'usertype' => 'BE', 'userid' => 3, 'tablename' => 'pages', 'recuid' => 1, 'history_data' => '{}']);
    }

    protected function tearDown(): void
    {
        $this->connection()->executeStatement('DROP TABLE IF EXISTS tx_abilities_trace');
        parent::tearDown();
    }

    public function testEachKindGoesOutsideItsLimitAndStaysInside(): void
    {
        $result = $this->cleanup(['--step' => ['transient']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame(2, $this->countRows('tx_abilities_trace'), 'the dry run removes nothing');

        $result = $this->cleanup(['--execute' => true, '--step' => ['transient']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertSame([2], $this->uids('tx_abilities_trace'), 'traces: older than 30 days go');
        self::assertSame([4], $this->uids('sys_lockedrecords'), 'locks: older than two hours go');
        self::assertSame(['new'], $this->connection()->executeQuery('SELECT ses_id FROM be_sessions')->fetchFirstColumn(), 'expired backend sessions go');
        self::assertSame(['new'], $this->connection()->executeQuery('SELECT ses_id FROM fe_sessions')->fetchFirstColumn(), 'expired frontend sessions go');
        self::assertSame(['valid'], $this->connection()->executeQuery('SELECT keyword FROM sys_preview')->fetchFirstColumn(), 'expired preview links go');
        self::assertSame([2], $this->uids('sys_redirect'), 'redirects already marked deleted go');
        self::assertSame([1], $this->uids('sys_file_processedfile'), 'processed files without original (3) or without file on disk (2) go');
        self::assertSame([1], $this->uids('sys_log'), 'sys_log of any age stays');
        self::assertSame([1], $this->uids('sys_history'), 'sys_history of any age stays');
        self::assertFileExists(Environment::getPublicPath() . '/fileadmin/_processed_/a/csm_present.jpg', 'no file is deleted');
    }
}
