<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use TYPO3\CMS\Core\Cache\CacheManager;

/**
 * Step d "schema" against a real schema analyser: what no installed extension
 * declares is listed, dropped only with --execute and only when named; a
 * protected table stops the step; unknown indexes are listed, never dropped.
 */
final class SchemaTest extends CleanupTestCase
{
    /** @var list<string> */
    private array $created = [];

    protected function tearDown(): void
    {
        $connection = $this->connection();
        foreach (array_reverse($this->created) as $statement) {
            try {
                $connection->executeStatement($statement);
            } catch (\Throwable) {
                // Already gone (the test dropped it).
            }
        }
        parent::tearDown();
    }

    private function ddl(string $create, string $undo): void
    {
        $this->connection()->executeStatement($create);
        $this->created[] = $undo;
        $this->get(CacheManager::class)->getCache('database_schema')->flush();
        $this->get(CacheManager::class)->getCache('runtime')->flush();
    }

    private function ownerless(): void
    {
        $this->ddl('CREATE TABLE tx_gone_table (uid int unsigned NOT NULL AUTO_INCREMENT, pid int NOT NULL DEFAULT 0, title varchar(20) NOT NULL DEFAULT \'\', PRIMARY KEY (uid))', 'DROP TABLE IF EXISTS tx_gone_table');
        $this->connection()->insert('tx_gone_table', ['title' => 'data that goes']);
        $this->ddl('ALTER TABLE tt_content ADD tx_gone_column varchar(20) NOT NULL DEFAULT \'\'', 'ALTER TABLE tt_content DROP COLUMN IF EXISTS tx_gone_column');
        $this->ddl('CREATE INDEX tx_by_hand ON tt_content (header(10))', 'DROP INDEX IF EXISTS tx_by_hand ON tt_content');
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return $this->connection()->createSchemaManager()->listTableNames();
    }

    /**
     * @return list<string>
     */
    private function columns(string $table): array
    {
        return array_keys($this->connection()->createSchemaManager()->listTableColumns($table));
    }

    /**
     * @return list<string>
     */
    private function indexes(string $table): array
    {
        return array_map('strtolower', array_keys($this->connection()->createSchemaManager()->listTableIndexes($table)));
    }

    public function testTheSchemaStepRunsOnlyWhenNamed(): void
    {
        $this->ownerless();
        $result = $this->cleanup(['--execute' => true]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertStringContainsString('Step d schema is not part of this run', $result['output']);
        self::assertContains('tx_gone_table', $this->tables(), 'a plain --execute does not drop tables');
        self::assertContains('tx_gone_column', $this->columns('tt_content'));
    }

    public function testTheDryRunListsOwnerlessTablesColumnsAndIndexesAndDropsNothing(): void
    {
        $this->ownerless();
        $before = $this->databaseFingerprint();
        $result = $this->cleanup(['--step' => ['schema']]);
        self::assertSame(0, $result['status'], $result['output']);
        self::assertSame($before, $this->databaseFingerprint());

        self::assertMatchesRegularExpression('/Tables to drop \(1\).*tx_gone_table/s', $result['output']);
        self::assertStringContainsString('column `tx_gone_column`', $result['output']);
        self::assertMatchesRegularExpression('/never dropped.*tt_content: tx_by_hand/s', $result['output']);
        foreach (['tx_cleanupfixture_item', 'tx_cleanupfixture_own_mm', 'tx_cleanupfixture_links_mm', 'tx_powermail_domain_model_mail'] as $declared) {
            self::assertStringNotContainsString($declared, $result['output'], $declared . ' is declared by an installed extension');
        }
    }

    public function testExecuteDropsWhatNobodyDeclaresButNotTheUnknownIndex(): void
    {
        $this->ownerless();
        $result = $this->cleanup(['--execute' => true, '--step' => ['schema']]);
        self::assertSame(0, $result['status'], $result['output']);

        self::assertNotContains('tx_gone_table', $this->tables());
        self::assertNotContains('tx_gone_column', $this->columns('tt_content'));
        self::assertContains('tx_by_hand', $this->indexes('tt_content'), 'an index added by hand stays');
        self::assertContains('tx_cleanupfixture_item', $this->tables());
        self::assertContains('tx_cleanupfixture_own_mm', $this->tables());

        $again = $this->cleanup(['--step' => ['schema']]);
        self::assertMatchesRegularExpression('/Tables to drop \(0\)/', $again['output']);
        self::assertStringContainsString('Columns to drop (0 in 0 tables)', $again['output']);
    }

    public function testAProtectedTableInTheListStopsTheStep(): void
    {
        $this->ownerless();
        $this->ddl('ALTER TABLE sys_history ADD tx_gone_column varchar(20) NOT NULL DEFAULT \'\'', 'ALTER TABLE sys_history DROP COLUMN IF EXISTS tx_gone_column');
        $this->ddl('CREATE TABLE tx_nrvault_gone (uid int unsigned NOT NULL, PRIMARY KEY (uid))', 'DROP TABLE IF EXISTS tx_nrvault_gone');

        $result = $this->cleanup(['--execute' => true, '--step' => ['schema']]);
        self::assertSame(1, $result['status'], 'a protected hit is a problem');
        self::assertStringContainsString('suggests removing protected tables or columns', $result['output']);
        self::assertContains('tx_gone_column', $this->columns('sys_history'));
        self::assertContains('tx_nrvault_gone', $this->tables());
        self::assertContains('tx_gone_table', $this->tables(), 'nothing at all is dropped when the step stops');
    }
}
