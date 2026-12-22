<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ReferenceIndex;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Lowlevel\Command\MissingRelationsCommand;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Webconsulting\SitePackage\Command\DatabaseCleanupCommand;
use Webconsulting\SitePackage\DatabaseCleanup\CleanupPlanner;

/**
 * A TYPO3 instance of the testing framework on its own MariaDB database
 * (<typo3DatabaseName>_ft<hash>), with the core tables, workspaces,
 * redirects, lowlevel, Powermail (its mails and answers are protected) and the
 * fixture extension, which registers the cleanup's classes and adds an inline
 * child table and an MM relation of the shapes the lab has.
 *
 * Each test writes its own small database with insert() and runs the real
 * command (cleanup()) or the real planner (planner()) against it.
 */
abstract class CleanupTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['extbase', 'fluid', 'frontend', 'filelist', 'workspaces', 'redirects', 'lowlevel'];

    protected array $testExtensionsToLoad = [
        'in2code/powermail',
        __DIR__ . '/../Fixtures/Extensions/cleanup_fixture',
    ];

    protected array $configurationToUseInTestInstance = [
        'SYS' => ['encryptionKey' => 'site-package-cleanup-functional-tests-0123456789abcdef0123456789abcdef'],
    ];

    /**
     * Rows every test starts with (the framework truncates all tables between
     * tests). The command-line user exists on every installation that has run
     * a command; without it the first --execute would create it.
     */
    protected const STANDARD_ROWS = [
        'be_users' => [
            ['uid' => 1, 'pid' => 0, 'username' => 'admin', 'password' => 'x', 'admin' => 1],
            ['uid' => 9, 'pid' => 0, 'username' => '_cli_', 'password' => 'x', 'admin' => 1],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (static::STANDARD_ROWS as $table => $rows) {
            foreach ($rows as $row) {
                $this->insert($table, $row);
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     */
    protected function insert(string $table, array $row): void
    {
        $this->connection($table)->insert($table, $row);
    }

    protected function connection(string $table = 'pages'): Connection
    {
        return $this->getConnectionPool()->getConnectionForTable($table);
    }

    /**
     * @return list<int>
     */
    protected function uids(string $table, string $where = '1 = 1'): array
    {
        $connection = $this->connection($table);

        return array_map('intval', $connection->executeQuery(
            'SELECT uid FROM ' . $connection->quoteIdentifier($table) . ' WHERE ' . $where . ' ORDER BY uid'
        )->fetchFirstColumn());
    }

    protected function countRows(string $table, string $where = '1 = 1'): int
    {
        $connection = $this->connection($table);

        return (int)$connection->executeQuery('SELECT COUNT(*) FROM ' . $connection->quoteIdentifier($table) . ' WHERE ' . $where)->fetchOne();
    }

    protected function planner(): CleanupPlanner
    {
        return new CleanupPlanner($this->getConnectionPool());
    }

    /**
     * Runs sitepackage:db:cleanup as the console would, with
     * cleanup:missingrelations beside it (step f calls it in dry-run mode).
     *
     * The context is Development unless given: that is the lab's, and the
     * only one in which --execute needs no --backup-confirmed.
     *
     * @param array<string, mixed> $options e.g. ['--execute' => true, '--step' => ['deleted']]
     * @return array{status: int, output: string}
     */
    protected function cleanup(array $options = [], string $context = 'Development'): array
    {
        return $this->inContext($context, fn(): array => $this->runCleanup($options));
    }

    /**
     * @param array<string, mixed> $options
     * @return array{status: int, output: string}
     */
    private function runCleanup(array $options): array
    {
        // As TYPO3's CommandApplication does before every command: the CLI
        // user object, not logged in yet (the cleanup logs in on --execute).
        Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($GLOBALS['BE_USER']);
        $application = new Application();
        $application->setAutoExit(false);
        $command = $this->get(DatabaseCleanupCommand::class);
        $application->add($command);
        try {
            $application->add($this->get(MissingRelationsCommand::class));
        } catch (\Throwable) {
            // Not available: step f then skips its information line.
        }
        $tester = new CommandTester($application->find('sitepackage:db:cleanup'));
        $status = $tester->execute($options, ['interactive' => false, 'decorated' => false]);

        // Console blocks wrap long lines; the tests read the text, not the layout.
        return ['status' => $status, 'output' => (string)preg_replace('/\s+/', ' ', $tester->getDisplay())];
    }

    /**
     * Rows, schema and content of every table, for "the dry run changes nothing at all".
     *
     * @return array<string, string> table => "create statement|rows|checksum"
     */
    protected function databaseFingerprint(): array
    {
        $connection = $this->connection();
        $tables = $connection->createSchemaManager()->listTableNames();
        sort($tables);
        $fingerprint = [];
        foreach ($tables as $table) {
            $quoted = $connection->quoteIdentifier($table);
            $create = $connection->executeQuery('SHOW CREATE TABLE ' . $quoted)->fetchAssociative();
            // AUTO_INCREMENT moves with inserts only; keep it in.
            $checksum = $connection->executeQuery('CHECKSUM TABLE ' . $quoted . ' EXTENDED')->fetchAssociative();
            if ($table === 'be_users') {
                // An --execute logs in as _cli_, and TYPO3 stamps that login
                // into the user's own row; nothing else of the table may move.
                $rows = $connection->executeQuery('SELECT * FROM be_users ORDER BY uid')->fetchAllAssociative();
                foreach ($rows as &$row) {
                    if ($row['username'] === '_cli_') {
                        unset($row['lastlogin'], $row['uc'], $row['user_settings'], $row['tstamp']);
                    }
                }
                unset($row);
                $checksum = ['Checksum' => md5((string)json_encode($rows))];
            }
            $fingerprint[$table] = sprintf(
                '%s|%d|%s',
                md5((string)($create['Create Table'] ?? '')),
                $this->countRows($table),
                (string)($checksum['Checksum'] ?? ''),
            );
        }

        return $fingerprint;
    }

    /**
     * Runs $callback with Environment::getContext() set to $context, then
     * restores the testing context.
     */
    protected function inContext(string $context, callable $callback): mixed
    {
        $previous = Environment::getContext();
        $this->initializeEnvironment(new ApplicationContext($context));
        try {
            return $callback();
        } finally {
            $this->initializeEnvironment($previous);
        }
    }

    private function initializeEnvironment(ApplicationContext $context): void
    {
        Environment::initialize(
            $context,
            Environment::isCli(),
            Environment::isComposerMode(),
            Environment::getProjectPath(),
            Environment::getPublicPath(),
            Environment::getVarPath(),
            Environment::getConfigPath(),
            Environment::getCurrentScript(),
            Environment::isWindows() ? 'WINDOWS' : 'UNIX',
        );
    }

    /**
     * @return array<string, int>
     */
    protected function rowCounts(): array
    {
        $counts = [];
        foreach ($this->connection()->createSchemaManager()->listTableNames() as $table) {
            $counts[$table] = $this->countRows($table);
        }

        return $counts;
    }

    /**
     * Review finding 4: the dry run's "Per table" (rows --execute removes)
     * equals what the run then removes, table by table; where the dry run
     * says "at least", it is a lower bound. Runs every default step, or $steps.
     *
     * @param list<string> $steps
     */
    protected function assertDryRunTotalsMatchExecute(array $steps = []): void
    {
        $report = Environment::getVarPath() . '/db-cleanup/totals-' . md5(static::class . $this->name()) . '.md';
        @unlink($report);
        // An installation whose reference index is current, as production's is.
        $this->get(ReferenceIndex::class)->updateIndex(false);
        $options = $steps === [] ? [] : ['--step' => $steps];
        $dry = $this->cleanup($options + ['--report' => $report]);
        self::assertSame(0, $dry['status'], $dry['output']);
        $markdown = (string)file_get_contents($report);
        $planned = [];
        $lowerBound = [];
        $section = strpos($markdown, '### Per table');
        foreach (explode("\n", $section === false ? '' : substr($markdown, $section)) as $line) {
            if (preg_match('/^\| ([a-z0-9_]+) \| \d+ \| (at least )?(\d+) \|/', $line, $match) === 1) {
                if ($match[2] !== '') {
                    $lowerBound[$match[1]] = (int)$match[3];
                } else {
                    $planned[$match[1]] = (int)$match[3];
                }
            }
        }

        $before = $this->rowCounts();
        $run = $this->cleanup($options + ['--execute' => true]);
        self::assertSame(0, $run['status'], $run['output']);
        $removed = [];
        $added = [];
        foreach ($this->rowCounts() as $table => $rows) {
            $difference = ($before[$table] ?? 0) - $rows;
            if ($difference > 0) {
                $removed[$table] = $difference;
            } elseif ($difference < 0) {
                $added[$table] = -$difference;
            }
        }
        // The only rows a run adds: TYPO3's referenceindex:update stamps its run into sys_registry
        // (core:sys_refindex_lastUpdate) and adds index rows that were missing.
        self::assertSame([], array_diff_key($added, ['sys_registry' => true, 'sys_refindex' => true]), 'nothing else gains rows');
        self::assertLessThanOrEqual(1, $added['sys_registry'] ?? 0);
        foreach ($lowerBound as $table => $rows) {
            self::assertGreaterThanOrEqual($rows, $removed[$table] ?? 0, $table . ': the dry run gave a lower bound');
            unset($removed[$table]);
        }
        ksort($planned);
        ksort($removed);
        self::assertSame($planned, $removed, 'per table, the dry run said what --execute removed');
    }

    protected function historyAndLogRows(): int
    {
        return $this->countRows('sys_history') + $this->countRows('sys_log');
    }

    /**
     * Reference-index rows whose record (either end) does not exist or whose
     * own record is marked deleted: what a consistent index never has.
     * Independent of the planner's SQL.
     *
     * @return list<string>
     */
    protected function staleIndexRows(): array
    {
        $stale = [];
        $connection = $this->connection('sys_refindex');
        $rows = $connection->executeQuery('SELECT tablename, recuid, ref_table, ref_uid, field FROM sys_refindex')->fetchAllAssociative();
        foreach ($rows as $row) {
            foreach ([['tablename', 'recuid', true], ['ref_table', 'ref_uid', false]] as [$tableColumn, $uidColumn, $own]) {
                $table = (string)$row[$tableColumn];
                if ($table === '' || str_starts_with($table, '_')) {
                    continue;
                }
                $deleted = $own && isset($GLOBALS['TCA'][$table]['ctrl']['delete']) ? ' AND ' . $GLOBALS['TCA'][$table]['ctrl']['delete'] . ' = 0' : '';
                if ($this->countRows($table, 'uid = ' . (int)$row[$uidColumn] . $deleted) === 0) {
                    $stale[] = sprintf('%s:%d.%s -> %s:%d', $row['tablename'], $row['recuid'], $row['field'], $row['ref_table'], $row['ref_uid']);
                }
            }
        }

        return $stale;
    }
}
