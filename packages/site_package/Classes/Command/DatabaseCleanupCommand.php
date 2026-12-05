<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\ReferenceIndex;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Lowlevel\Service\CleanUpLocalProcessedFilesService;
use Webconsulting\SitePackage\DatabaseCleanup\CleanupPlanner;
use Webconsulting\SitePackage\DatabaseCleanup\CleanupReport;
use Webconsulting\SitePackage\DatabaseCleanup\DiffSourceEraser;
use Webconsulting\SitePackage\DatabaseCleanup\ProtectedTables;
use Webconsulting\SitePackage\DatabaseCleanup\QuietDataHandler;
use Webconsulting\SitePackage\DatabaseCleanup\SchemaRemovalPlan;
use Webconsulting\SitePackage\DatabaseCleanup\TableMetrics;

/**
 * Removes data the lab does not need, above all records marked deleted.
 *
 * Every reseed (ddev lab-update) soft-deletes its records and creates them
 * anew; nothing ever removed the old generations, so by December 2026 most
 * Powermail fields, pages and news in the database were dead. This command is
 * the repeatable answer: a dry run by default that says what each step would
 * remove, --execute to do it, --report to keep the result as Markdown.
 *
 * Steps, in this order (docs/plans/2026-12-04-installation-overhaul-concept.md,
 * section 4):
 *  a deleted     records with the TCA delete flag, through DataHandler as the
 *                core's cleanup:deletedrecords does it (inline children, file
 *                references, translations, versions and the reference index
 *                follow), then inline children whose parent is gone
 *  b orphans     records on pages that do not connect to the root
 *                (cleanup:orphanrecords), file references without file, MM
 *                rows without one of their two records, inline orphans again
 *  c workspaces  deleted workspaces with their versions; live ones are listed
 *  d schema      tables and columns no installed extension declares (the
 *                schema analyser's "remove" suggestions); the list is written
 *                to the report before anything is dropped
 *  e transient   old traces, stale locks, expired sessions and preview links,
 *                processed-file records without file, deleted redirects
 *  g diffsource  empties the translation diff source (l10n_diffsource,
 *                l18n_diffsource) by SQL; changes the database only in the
 *                Development context (decision 2b/8 of 2026-12-05), reports
 *                everywhere. Runs before f so that f rebuilds those tables.
 *  f rebuild     reference index, OPTIMIZE TABLE for every table that shrank
 *                or whose diff source was emptied
 *
 * --step selects steps, --skip leaves steps out (e.g. --skip=diffsource).
 *
 * ProtectedTables lists what no step may change. Nothing is ever deleted from
 * disk: only database rows, tables and columns.
 *
 * Deletions go through QuietDataHandler: the core's delete path without a
 * sys_history row and without a sys_log row per removed record (sys_history
 * must not be touched; both would only record the removal of records that
 * were deleted already). Success is checked by looking for the row afterwards.
 */
#[AsCommand(
    name: 'sitepackage:db:cleanup',
    description: 'Remove deleted records, orphans, dead workspaces, ownerless tables/columns and stale transient rows (dry run unless --execute).',
)]
final class DatabaseCleanupCommand extends Command
{
    /**
     * Step name => letter, in the order they run. "diffsource" came later
     * and got the next letter; it runs before "rebuild", which optimises the
     * tables it rewrote.
     */
    public const STEPS = [
        'deleted' => 'a',
        'orphans' => 'b',
        'workspaces' => 'c',
        'schema' => 'd',
        'transient' => 'e',
        'diffsource' => 'g',
        'rebuild' => 'f',
    ];

    private const ORPHAN_PASSES = 5;

    /** Rows per UPDATE of step diffsource. */
    private const DIFF_SOURCE_CHUNK = 500;

    private bool $execute = false;

    private ?CleanupReport $report = null;

    private ?SymfonyStyle $io = null;

    private ?CleanupPlanner $planner = null;

    private ?QuietDataHandler $dataHandler = null;

    private ?string $reportPath = null;

    /** @var array<string, array{rows: int, bytes: int}> */
    private array $start = [];

    /** @var array<string, int> rows a step plans to remove, per table (dry run and run) */
    private array $planned = [];

    /** @var array<string, int> */
    private array $todo = [];

    private int $problems = 0;

    private bool $orphanPassShown = false;

    private bool $quickReferenceIndex = false;

    /** @var list<string> tables that lost columns in step d: they need a rebuild too */
    private array $altered = [];

    /** @var list<string> tables whose diff source step g empties (dry run) or emptied: they need a rebuild too */
    private array $rewritten = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TableMetrics $metrics,
        private readonly ReferenceIndex $referenceIndex,
        private readonly SchemaMigrator $schemaMigrator,
        private readonly SqlReader $sqlReader,
        private readonly CleanUpLocalProcessedFilesService $processedFilesService,
        private readonly CacheManager $cacheManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setHelp(
                'Dry run by default. Steps: ' . implode(', ', array_map(
                    static fn(string $step, string $letter): string => $letter . ' ' . $step,
                    array_keys(self::STEPS),
                    self::STEPS,
                )) . '. Take a database backup (ddev snapshot) before --execute.'
            )
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Change the database. Without it, nothing is changed.')
            ->addOption('report', null, InputOption::VALUE_REQUIRED, 'Write the report as Markdown to this file.')
            ->addOption('quick-refindex', null, InputOption::VALUE_NONE, 'Step rebuild: delete stale reference-index rows by SQL instead of rebuilding the whole index (minutes instead of an hour on this lab).')
            ->addOption('step', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Run only these steps (name or letter, repeatable).')
            ->addOption('skip', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Leave these steps out (name or letter, repeatable), e.g. --skip=diffsource.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle($input, $output);
        $this->execute = (bool)$input->getOption('execute');
        $this->quickReferenceIndex = (bool)$input->getOption('quick-refindex');
        $steps = self::selectSteps($input->getOption('step'), $input->getOption('skip'));
        if ($steps === null) {
            $this->io->error('Unknown --step or --skip. Use: ' . implode(', ', array_keys(self::STEPS)) . ' (or the letters a-g).');
            return Command::INVALID;
        }
        $reportOption = $input->getOption('report');
        $this->reportPath = is_string($reportOption) && $reportOption !== '' ? $reportOption : null;

        $this->report = new CleanupReport($this->io);
        $this->planner = new CleanupPlanner($this->connectionPool);
        if ($this->execute) {
            Bootstrap::initializeBackendAuthentication();
        }

        $report = $this->report;
        $report->title('Database cleanup ' . ($this->execute ? '(execute)' : '(dry run)'));
        $this->start = $this->metrics->all();
        $report->text(sprintf(
            'Started %s. Steps: %s. Database before: %d tables, %d rows, %s MB.',
            date('Y-m-d H:i:s T'),
            implode(', ', array_map(static fn(string $step): string => self::STEPS[$step] . ' ' . $step, $steps)),
            count($this->start),
            array_sum(array_column($this->start, 'rows')),
            TableMetrics::megabytes(array_sum(array_column($this->start, 'bytes'))),
        ));

        foreach ($steps as $step) {
            $started = microtime(true);
            $this->todo[$step] = 0;
            match ($step) {
                'deleted' => $this->stepDeleted(),
                'orphans' => $this->stepOrphans(),
                'workspaces' => $this->stepWorkspaces(),
                'schema' => $this->stepSchema(),
                'transient' => $this->stepTransient(),
                'diffsource' => $this->stepDiffSource(),
                'rebuild' => $this->stepRebuild(),
                default => null,
            };
            $report->text(sprintf('_Step %s took %.1f s._', $step, microtime(true) - $started));
        }

        $this->summary();
        if ($this->reportPath !== null) {
            $report->write($this->reportPath);
            $this->io()->writeln('Report written to ' . $this->reportPath);
        }

        return $this->problems > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * The steps to run, in their order: those --step names (all when none),
     * without those --skip names. Null when a name is unknown.
     *
     * @return list<string>|null
     */
    public static function selectSteps(mixed $option, mixed $skip = null): ?array
    {
        $selected = self::stepNames($option);
        $skipped = self::stepNames($skip);
        if ($selected === null || $skipped === null) {
            return null;
        }
        if ($selected === []) {
            $selected = array_fill_keys(array_keys(self::STEPS), true);
        }

        return array_values(array_filter(
            array_keys(self::STEPS),
            static fn(string $step): bool => isset($selected[$step]) && !isset($skipped[$step]),
        ));
    }

    /**
     * Whether step diffsource may change the database in this context. Only
     * a Development context (the local lab, Development/DDEV) qualifies:
     * on production the owner wants a dry run and his explicit go first
     * (decision 8 of 2026-12-05), and Testing or Production/Staging are no
     * place to throw away editors' translation comparisons either.
     */
    public static function diffSourceMayChange(ApplicationContext $context): bool
    {
        return $context->isDevelopment();
    }

    /**
     * @return array<string, true>|null
     */
    private static function stepNames(mixed $option): ?array
    {
        $names = [];
        foreach (is_array($option) ? $option : [] as $value) {
            foreach (explode(',', is_scalar($value) ? (string)$value : '') as $name) {
                $name = strtolower(trim($name));
                $letter = array_search($name, self::STEPS, true);
                if (is_string($letter)) {
                    $name = $letter;
                }
                if (!isset(self::STEPS[$name])) {
                    return null;
                }
                $names[$name] = true;
            }
        }

        return $names;
    }

    // ---------------------------------------------------------------- a

    private function stepDeleted(): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $report->section('a) Records marked deleted');
        $plan = $planner->deletedRecords();

        $counts = array_map('count', $plan['records']);
        if ($plan['pages'] !== []) {
            $counts['pages'] = count($plan['pages']);
        }
        ksort($counts);
        $this->kept($plan['keptTables'], $plan['keptPages'], $plan['keptRecords']);
        $this->plannedTable('deleted', $counts, 'Pages go last, subpages first, each with every record on it. Inline children, file references and translations of a removed record follow it, so more rows than listed can go.');

        if ($this->execute && $counts !== []) {
            $this->measured(function () use ($plan): void {
                $this->deleteWithDataHandler($plan['records']);
                $this->deleteWithDataHandler(['pages' => $plan['pages']]);
            });
        }
        $this->orphanChildren('a');
    }

    // ---------------------------------------------------------------- b

    private function stepOrphans(): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $report->section('b) Orphans');

        $report->subsection('Translations whose original record is gone');
        $translations = $planner->translationsWithoutOriginal();
        $this->reported($translations['reported']);
        $this->plannedTable('orphans', array_map('count', $translations['records']));
        if ($this->execute && $translations['records'] !== []) {
            $this->measured(function () use ($translations): void {
                foreach ($translations['records'] as $table => $uids) {
                    $this->deleteUids($table, $uids);
                }
            });
        }

        $report->subsection('Records on pages that do not connect to the root (cleanup:orphanrecords)');
        $missing = $planner->recordsOnMissingPages();
        $counts = array_map('count', $missing['records']);
        if ($missing['pages'] !== []) {
            $counts['pages'] = count($missing['pages']);
        }
        ksort($counts);
        $this->reported($missing['reported']);
        $this->plannedTable('orphans', $counts);
        if ($this->execute && $counts !== []) {
            $this->measured(function () use ($missing): void {
                foreach ($missing['records'] as $table => $uids) {
                    $this->deleteUids($table, $uids);
                }
                $this->deleteUids('pages', $missing['pages']);
            });
        }

        $report->subsection('File references without file');
        $references = $planner->fileReferencesWithoutFile();
        $this->plannedTable('orphans', $references === [] ? [] : ['sys_file_reference' => count($references)]);
        if ($this->execute && $references !== []) {
            $this->measured(fn() => $this->deleteUids('sys_file_reference', $references));
        }

        $report->subsection('MM rows without one of their records');
        $mm = $planner->mmOrphans();
        if ($mm === []) {
            $report->text('Nothing to do.');
        } else {
            $report->table(
                ['MM table', 'Side', 'Points to', 'Rows'],
                array_map(static fn(array $plan): array => [$plan['table'], $plan['side'], $plan['target'], $plan['rows']], $mm),
            );
            foreach ($mm as $plan) {
                $this->planned[$plan['table']] = ($this->planned[$plan['table']] ?? 0) + $plan['rows'];
                $this->todo['orphans'] += $plan['rows'];
            }
            if ($this->execute) {
                $this->measured(function () use ($mm, $planner): void {
                    foreach ($mm as $plan) {
                        $planner->connection($plan['table'])->executeStatement(
                            'DELETE FROM ' . $planner->quote($plan['table'], $plan['table']) . ' WHERE ' . $plan['condition']
                        );
                    }
                });
            }
        }

        $this->orphanChildren('b');
        $report->text('cleanup:missingrelations is not run: it rewrites relation fields of live records (Powermail answers among them) instead of removing data. Step f reports what it would find.');
    }

    /**
     * Inline children and file references whose parent row is gone, until no
     * pass finds any (a removed child can orphan its own children).
     */
    private function orphanChildren(string $letter): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $report->subsection($letter . ') Inline children and file references whose parent is gone');
        if (!$this->execute && $this->orphanPassShown) {
            $report->text('Same as in step a: a dry run removes nothing in between.');
            return;
        }
        $this->orphanPassShown = true;
        for ($pass = 1; $pass <= self::ORPHAN_PASSES; $pass++) {
            $plan = $planner->orphanChildren();
            if ($pass === 1) {
                $this->reported($plan['reported']);
            }
            $counts = array_map('count', $plan['records']);
            if ($pass === 1 || $counts !== []) {
                if ($pass > 1) {
                    $report->text(sprintf('Pass %d:', $pass));
                }
                $this->plannedTable($letter === 'a' ? 'deleted' : 'orphans', $counts);
            }
            if (!$this->execute || $counts === []) {
                return;
            }
            $this->measured(fn() => $this->deleteWithDataHandler($plan['records']));
        }
    }

    // ---------------------------------------------------------------- c

    private function stepWorkspaces(): void
    {
        $report = $this->report();
        $plan = $this->planner()->workspaces();
        $report->section('c) Workspaces');

        $report->subsection('Kept');
        $report->table(
            ['Workspace', 'Title', 'Versions'],
            array_map(
                static fn(int $uid, array $workspace): array => [
                    $uid,
                    $workspace['title'],
                    $workspace['versions'] === [] ? 'none' : implode(', ', array_map(
                        static fn(string $table, int $rows): string => $table . ' ' . $rows,
                        array_keys($workspace['versions']),
                        $workspace['versions'],
                    )),
                ],
                array_keys($plan['kept']),
                $plan['kept'],
            ),
        );

        $report->subsection('Removed');
        $report->listing(array_map(
            static fn(int $uid, string $title): string => sprintf('workspace %d "%s" (deleted)', $uid, $title),
            array_keys($plan['deleted']),
            $plan['deleted'],
        ));
        $counts = array_map('count', $plan['versions']);
        if ($plan['deleted'] !== []) {
            $counts['sys_workspace'] = count($plan['deleted']);
        }
        ksort($counts);
        $this->plannedTable('workspaces', $counts, 'Versions listed here belong to deleted or non-existing workspaces and are discarded (cleanup:versions would move them to live instead).');
        if ($this->execute && $counts !== []) {
            $this->measured(function () use ($plan): void {
                $this->deleteWithDataHandler($plan['versions']);
                $this->deleteWithDataHandler(['sys_workspace' => array_keys($plan['deleted'])]);
            });
        }
    }

    // ---------------------------------------------------------------- d

    private function stepSchema(): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $report->section('d) Tables and columns no installed extension declares');
        $statements = $this->sqlReader->getCreateTableStatementArray($this->sqlReader->getTablesDefinitionString());
        $suggestions = $this->schemaMigrator->getUpdateSuggestions($statements, true);
        $plan = SchemaRemovalPlan::fromSuggestions($suggestions, $planner->declaredColumns());

        if ($plan->protectedHits !== []) {
            $report->error('The schema analyser suggests removing protected tables or columns. Step d stops; nothing is dropped:');
            $report->listing($plan->protectedHits);
            $this->problems++;
            return;
        }

        $report->subsection(sprintf('Tables to drop (%d)', count($plan->tables)));
        $report->table(
            ['Table', 'Rows', 'MB', 'Suggested as'],
            array_map(fn(array $table): array => [
                $table['table'],
                $this->start[$table['table']]['rows'] ?? 0,
                TableMetrics::megabytes($this->start[$table['table']]['bytes'] ?? 0),
                $table['origin'] === 'drop_table' ? 'renamed earlier, drop' : 'ownerless',
            ], array_values($plan->tables)),
        );
        $report->subsection(sprintf('Columns to drop (%d in %d tables) and indexes (%d)', $plan->columnCount(), count($plan->alterations), $plan->indexCount()));
        foreach ($plan->alterations as $table => $alteration) {
            $filled = $this->filledRows($table, $alteration['columns']);
            $report->text(sprintf('**%s** (%d rows):', $table, $this->start[$table]['rows'] ?? 0));
            $report->listing(array_merge(
                array_map(static fn(string $column): string => sprintf(
                    'column `%s`%s',
                    $column,
                    isset($filled[$column]) ? sprintf(' — %d row(s) with a value', $filled[$column]) : ''
                ), $alteration['columns']),
                array_map(static fn(string $index): string => sprintf('index `%s`', $index), $alteration['indexes']),
            ), 25);
        }
        if ($plan->keptColumns !== []) {
            $report->subsection('Kept: columns without SQL that TCA declares');
            $report->listing(array_map(
                static fn(string $table, array $columns): string => $table . ': ' . implode(', ', $columns),
                array_keys($plan->keptColumns),
                $plan->keptColumns,
            ));
        }
        if ($plan->unrecognised !== []) {
            $report->warning('Suggestions the cleanup does not understand are left alone:');
            $report->listing($plan->unrecognised);
        }
        $this->todo['schema'] += count($plan->tables) + $plan->columnCount() + $plan->indexCount();
        if ($plan->isEmpty()) {
            $report->text('Nothing to do.');
            return;
        }
        if (!$this->execute) {
            return;
        }
        // The complete list is on record before anything is dropped.
        if ($this->reportPath !== null) {
            $report->write($this->reportPath);
        }
        $this->measured(function () use ($plan, $planner): void {
            foreach ($plan->tables as $table) {
                $connection = $this->connectionPool->getConnectionByName($table['connection']);
                $connection->executeStatement('DROP TABLE ' . $connection->quoteIdentifier($table['table']));
            }
            foreach ($plan->alterations as $table => $alteration) {
                $connection = $this->connectionPool->getConnectionByName($alteration['connection']);
                $parts = array_merge(
                    array_map(static fn(string $index): string => 'DROP INDEX ' . $connection->quoteIdentifier($index), $alteration['indexes']),
                    array_map(static fn(string $column): string => 'DROP COLUMN ' . $connection->quoteIdentifier($column), $alteration['columns']),
                );
                $connection->executeStatement('ALTER TABLE ' . $connection->quoteIdentifier($table) . ' ' . implode(', ', $parts));
                // MariaDB drops columns in place (ALGORITHM=INSTANT) and
                // keeps their space until the table is rebuilt.
                $this->altered[] = $table;
            }
            $planner->reset();
            // TYPO3 keeps the column list of every table in the runtime cache
            // and in database_schema. The rest of this run (the reference
            // index reads pages through RootlineUtility) must not ask for the
            // columns that are gone.
            $this->cacheManager->getCache('runtime')->flush();
            $this->cacheManager->getCache('database_schema')->flush();
        });
    }

    /**
     * How many rows hold a value (not NULL, not empty, not 0) per column.
     *
     * @param list<string> $columns
     * @return array<string, int>
     */
    private function filledRows(string $table, array $columns): array
    {
        if ($columns === []) {
            return [];
        }
        $connection = $this->connectionPool->getConnectionForTable($table);
        $parts = [];
        foreach (array_values($columns) as $i => $column) {
            $quoted = $connection->quoteIdentifier($column);
            $parts[] = sprintf("SUM(CASE WHEN %s IS NULL OR CAST(%s AS CHAR) IN ('', '0', '0.00') THEN 0 ELSE 1 END) AS c%d", $quoted, $quoted, $i);
        }
        try {
            $row = $connection->executeQuery('SELECT ' . implode(', ', $parts) . ' FROM ' . $connection->quoteIdentifier($table))->fetchAssociative();
        } catch (\Throwable) {
            return [];
        }
        $filled = [];
        foreach (array_values($columns) as $i => $column) {
            $value = $row['c' . $i] ?? 0;
            if (is_numeric($value) && (int)$value > 0) {
                $filled[$column] = (int)$value;
            }
        }

        return $filled;
    }

    // ---------------------------------------------------------------- e

    private function stepTransient(): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $report->section('e) Logs and transient data');
        $missingProcessedFiles = [];
        foreach ($this->processedFilesService->getRecordsToClean(false) as $record) {
            $uid = $record['uid'] ?? 0;
            $missingProcessedFiles[] = is_numeric($uid) ? (int)$uid : 0;
        }
        $backend = $GLOBALS['TYPO3_CONF_VARS']['BE']['sessionTimeout'] ?? 28800;
        $frontendLifetime = $GLOBALS['TYPO3_CONF_VARS']['FE']['lifetime'] ?? 0;
        $frontendTimeout = $GLOBALS['TYPO3_CONF_VARS']['FE']['sessionTimeout'] ?? 6000;
        $plans = $planner->transient(
            time(),
            $missingProcessedFiles,
            is_numeric($backend) ? (int)$backend : 28800,
            max(86400, is_numeric($frontendLifetime) ? (int)$frontendLifetime : 0, is_numeric($frontendTimeout) ? (int)$frontendTimeout : 0),
        );
        $report->text('Kept on purpose: sys_log (empty), sys_history, tx_nrvault_audit_log, Powermail mails. tx_abilities_trace keeps its last 30 days.');
        if ($plans === []) {
            $report->text('Nothing to do.');
            return;
        }
        $report->table(
            ['What', 'Table', 'Rows'],
            array_map(static fn(array $plan): array => [$plan['label'], $plan['table'], $plan['rows']], $plans),
        );
        foreach ($plans as $plan) {
            $this->planned[$plan['table']] = ($this->planned[$plan['table']] ?? 0) + $plan['rows'];
            $this->todo['transient'] += $plan['rows'];
        }
        if ($this->execute) {
            $this->measured(function () use ($plans, $planner): void {
                foreach ($plans as $plan) {
                    $planner->connection($plan['table'])->executeStatement(
                        'DELETE FROM ' . $planner->quote($plan['table'], $plan['table']) . ' WHERE ' . $plan['condition']
                    );
                }
            });
        }
    }

    // ---------------------------------------------------------------- g

    /**
     * Empties the translation diff source by SQL, in chunks: no DataHandler,
     * no history, no tstamp change, nothing else in the row moves. Rows stay,
     * so the space comes back with OPTIMIZE TABLE in step f.
     */
    private function stepDiffSource(): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $report->section('g) Translation diff sources (transOrigDiffSourceField)');
        $plan = $planner->diffSources();
        $context = Environment::getContext();
        $mayChange = self::diffSourceMayChange($context);

        $report->text('The copy of the original record TYPO3 keeps in each translation to show what changed in the original since. Emptied to NULL (or \'\' where the column may not be NULL), as in a record without diff source; DataHandler fills it again on the next translation or save of a translation.');
        if ($plan['kept'] !== []) {
            $report->text('Kept (protected):');
            $report->listing(array_map(
                static fn(string $table, array $info): string => sprintf('%s: %d row(s) — %s', $table, $info['rows'], $info['reason']),
                array_keys($plan['kept']),
                $plan['kept'],
            ));
        }
        $versions = array_filter(array_map(static fn(array $info): int => $info['versions'], $plan['tables']));
        if ($versions !== []) {
            $report->text(sprintf('Kept: %d workspace version(s) with a diff source (versions belong to their workspace): %s.', array_sum($versions), implode(', ', array_map(
                static fn(string $table, int $rows): string => $table . ' ' . $rows,
                array_keys($versions),
                $versions,
            ))));
        }
        $tables = array_filter($plan['tables'], static fn(array $info): bool => $info['rows'] > 0);
        $rows = array_sum(array_column($tables, 'rows'));
        $this->todo['diffsource'] += $rows;
        if ($tables === []) {
            $report->text('Nothing to do.');
            return;
        }
        $verb = $this->execute && $mayChange ? 'Emptying' : 'Would empty';
        $report->table(
            ['Table', 'Field', 'Rows (start)', 'MB (start)', $verb . ': rows', 'MB in the field'],
            array_map(fn(string $table, array $info): array => [
                $table,
                $info['field'],
                $this->start[$table]['rows'] ?? 0,
                TableMetrics::megabytes($this->start[$table]['bytes'] ?? 0),
                $info['rows'],
                TableMetrics::megabytes($info['bytes']),
            ], array_keys($tables), $tables),
            ['Total', '', '', '', $rows, TableMetrics::megabytes(array_sum(array_column($tables, 'bytes')))],
        );
        $this->rewritten = array_keys($tables);
        if (!$this->execute) {
            return;
        }
        if (!$mayChange) {
            $this->rewritten = [];
            $report->warning(sprintf(
                'TYPO3 context %s: step diffsource changes the database only in a Development context (decision 8 of 2026-12-05: on production a dry run first, then the owner\'s go). Nothing was emptied.',
                (string)$context,
            ));
            return;
        }
        $emptied = (new DiffSourceEraser($planner, self::DIFF_SOURCE_CHUNK))->erase($tables);
        $left = 0;
        foreach ($tables as $table => $info) {
            $left += $planner->count($table, $info['condition']);
        }
        $report->text(sprintf(
            'Emptied the diff source of %d row(s) in %d table(s); %s MB of field content. The tables shrink with OPTIMIZE TABLE in step f.%s',
            array_sum($emptied),
            count(array_filter($emptied)),
            TableMetrics::megabytes(array_sum(array_column($tables, 'bytes'))),
            $left > 0 ? sprintf(' %d row(s) got a diff source meanwhile (someone translated during the run).', $left) : '',
        ));
    }

    // ---------------------------------------------------------------- f

    private function stepRebuild(): void
    {
        $report = $this->report();
        $report->section('f) Reference index and table optimisation');

        $planner = $this->planner();
        $all = $planner->staleReferenceIndexRows();
        // Rows of records that are gone are stale. Rows that point to a
        // missing record can belong to a live record whose field still names
        // that uid; the index keeps those, so they are information only.
        $stale = array_filter($all, static fn(string $side): bool => str_starts_with($side, 'from '), ARRAY_FILTER_USE_KEY);
        $dangling = array_diff_key($all, $stale);
        $staleRows = array_sum(array_column($stale, 'rows'));
        $report->text(sprintf(
            'Reference index: %d row(s) belong to a record that is missing or deleted%s',
            $staleRows,
            $stale === [] ? '.' : ':'
        ));
        $report->listing(array_map(static fn(string $side, array $info): string => $side . ': ' . $info['rows'], array_keys($stale), $stale), 20);
        if ($dangling !== []) {
            $report->text(sprintf('Information: %d row(s) point to a record that does not exist (fields of live records that name a missing uid; cleanup:missingrelations territory, information only):', array_sum(array_column($dangling, 'rows'))));
            $report->listing(array_map(static fn(string $side, array $info): string => $side . ': ' . $info['rows'], array_keys($dangling), $dangling), 10);
        }
        $this->todo['rebuild'] += $staleRows;
        if ($this->execute && $this->quickReferenceIndex) {
            $report->text('--quick-refindex: the stale rows above are deleted by SQL; no full rebuild.');
            if ($stale !== []) {
                $this->measured(function () use ($stale, $planner): void {
                    foreach ($stale as $info) {
                        $planner->connection('sys_refindex')->executeStatement(
                            'DELETE FROM ' . $planner->quote('sys_refindex', 'sys_refindex') . ' WHERE ' . $info['condition']
                        );
                    }
                });
            }
        } elseif ($this->execute) {
            // Always rebuilt on --execute: the steps before change relations
            // that the SQL view above cannot see.
            $report->text('Rebuilding the whole reference index (referenceindex:update); this walks every relation of every record.');
            $this->measured(function () use ($report): void {
                $report->text(sprintf('referenceindex:update finished with %d message(s).', count($this->referenceIndex->updateIndex(false))));
            });
        } else {
            $report->text('--execute rebuilds the whole index (referenceindex:update); a dry run only counts the stale rows above.');
        }

        $shrunk = [];
        if ($this->execute) {
            $now = $this->metrics->measure(array_keys($this->start));
            foreach ($this->start as $table => $before) {
                if (isset($now[$table]) && $now[$table]['rows'] < $before['rows']) {
                    $shrunk[] = $table;
                }
            }
        } else {
            $shrunk = array_keys(array_filter($this->planned, static fn(int $rows): bool => $rows > 0));
        }
        if ($this->execute) {
            $shrunk = array_merge($shrunk, $this->altered);
        }
        $shrunk = array_values(array_unique(array_merge($shrunk, $this->rewritten)));
        sort($shrunk);
        $shrunk = array_values(array_filter($shrunk, static fn(string $table): bool => !ProtectedTables::isNeverTouched($table)));
        $report->text(sprintf('OPTIMIZE TABLE for %d table(s) that lost rows or columns or whose diff source was emptied%s', count($shrunk), $shrunk === [] ? '.' : ':'));
        $report->listing($shrunk, 30);
        if ($this->execute && $shrunk !== []) {
            foreach ($shrunk as $table) {
                $connection = $this->connectionPool->getConnectionForTable($table);
                try {
                    $connection->executeQuery('OPTIMIZE TABLE ' . $connection->quoteIdentifier($table))->fetchAllAssociative();
                } catch (\Throwable $exception) {
                    $report->warning(sprintf('OPTIMIZE TABLE %s failed: %s', $table, $exception->getMessage()));
                }
            }
        }

        $this->missingRelations();
    }

    /**
     * What the core's cleanup:missingrelations would find, as information.
     */
    private function missingRelations(): void
    {
        $application = $this->getApplication();
        if ($application === null || !$application->has('cleanup:missingrelations')) {
            return;
        }
        $buffer = new BufferedOutput();
        $input = new ArrayInput(['--dry-run' => true]);
        $input->setInteractive(false);
        try {
            $application->find('cleanup:missingrelations')->run($input, $buffer);
        } catch (\Throwable $exception) {
            $this->report()->warning('cleanup:missingrelations --dry-run failed: ' . $exception->getMessage());
            return;
        }
        $text = preg_replace('/[\s!]+/', ' ', $buffer->fetch()) ?? '';
        if (preg_match('/Found (\d+) references to non-existing records and (\d+) references directly linked to offline versions/', $text, $match) === 1) {
            $this->report()->text(sprintf(
                'cleanup:missingrelations --dry-run (information only, not applied): %d references to non-existing records, %d to offline versions.',
                (int)$match[1],
                (int)$match[2],
            ));
        } else {
            $this->report()->text('cleanup:missingrelations --dry-run (information only): no references to non-existing records.');
        }
    }

    // ---------------------------------------------------------------- helpers

    /**
     * @param array<string, list<int>> $records
     */
    private function deleteWithDataHandler(array $records): void
    {
        $records = array_filter($records, static fn(array $uids): bool => $uids !== []);
        if ($records === []) {
            return;
        }
        $dataHandler = $this->dataHandler();
        $io = $this->io();
        $io->progressStart(array_sum(array_map('count', $records)));
        $planner = $this->planner();
        foreach ($records as $table => $uids) {
            // A workspace version (one flagged deleted in a workspace that still exists, or one of a
            // deleted workspace) cannot be deleted from live: it is discarded in its workspace.
            $versions = [];
            if ($planner->hasColumn($table, 't3ver_wsid')) {
                foreach (array_chunk($uids, 1000) as $chunk) {
                    $versions += array_flip($planner->uids(
                        $table,
                        $planner->quote($table, 'uid') . ' IN (' . implode(',', $chunk) . ') AND ' . $planner->quote($table, 't3ver_wsid') . ' <> 0'
                    ));
                }
            }
            foreach ($uids as $uid) {
                if (isset($versions[$uid])) {
                    $dataHandler->discardVersion($table, $uid);
                } else {
                    $dataHandler->deleteAction($table, $uid, true, true);
                }
                $io->progressAdvance();
            }
        }
        $io->progressFinish();
        foreach ($records as $table => $uids) {
            $left = [];
            foreach (array_chunk($uids, 1000) as $chunk) {
                $left = array_merge($left, $planner->uids($table, $planner->quote($table, 'uid') . ' IN (' . implode(',', $chunk) . ')'));
            }
            if ($left !== []) {
                $this->problems++;
                $this->report()->error(sprintf(
                    'DataHandler left %d of %d %s row(s) in place: %s',
                    count($left),
                    count($uids),
                    $table,
                    implode(', ', array_slice($left, 0, 20)) . (count($left) > 20 ? ', …' : ''),
                ));
            }
        }
    }

    /**
     * @param list<int> $uids
     */
    private function deleteUids(string $table, array $uids): void
    {
        $planner = $this->planner();
        foreach (array_chunk($uids, 1000) as $chunk) {
            $planner->connection($table)->executeStatement(
                'DELETE FROM ' . $planner->quote($table, $table) . ' WHERE ' . $planner->quote($table, 'uid') . ' IN (' . implode(',', $chunk) . ')'
            );
        }
    }

    private function dataHandler(): QuietDataHandler
    {
        if ($this->dataHandler === null) {
            $dataHandler = GeneralUtility::makeInstance(QuietDataHandler::class);
            $dataHandler->enableLogging = false;
            $dataHandler->start([], []);
            $this->dataHandler = $dataHandler;
        }

        return $this->dataHandler;
    }

    /**
     * Runs a change and prints rows and MB before and after for every table
     * it changed. MB only drop after OPTIMIZE TABLE (step f).
     */
    private function measured(callable $change): void
    {
        $before = $this->metrics->all();
        $change();
        $after = $this->metrics->all();
        $rows = [];
        $totals = [0, 0, 0, 0];
        foreach ($before as $table => $metric) {
            $now = $after[$table] ?? ['rows' => 0, 'bytes' => 0];
            if ($now === $metric && isset($after[$table])) {
                continue;
            }
            $rows[] = [
                $table . (isset($after[$table]) ? '' : ' (dropped)'),
                $metric['rows'],
                $now['rows'],
                TableMetrics::megabytes($metric['bytes']),
                TableMetrics::megabytes($now['bytes']),
            ];
            $totals = [$totals[0] + $metric['rows'], $totals[1] + $now['rows'], $totals[2] + $metric['bytes'], $totals[3] + $now['bytes']];
        }
        $this->report()->table(
            ['Table', 'Rows before', 'Rows after', 'MB before', 'MB after'],
            $rows,
            ['Total', $totals[0], $totals[1], TableMetrics::megabytes($totals[2]), TableMetrics::megabytes($totals[3])],
        );
    }

    /**
     * @param array<string, int> $counts
     */
    private function plannedTable(string $step, array $counts, string $note = ''): void
    {
        $report = $this->report();
        if ($counts === []) {
            $report->text('Nothing to do.');
            return;
        }
        $rows = [];
        $total = 0;
        foreach ($counts as $table => $count) {
            $rows[] = [
                $table,
                $this->start[$table]['rows'] ?? 0,
                TableMetrics::megabytes($this->start[$table]['bytes'] ?? 0),
                $count,
            ];
            $total += $count;
            $this->planned[$table] = ($this->planned[$table] ?? 0) + $count;
        }
        $this->todo[$step] = ($this->todo[$step] ?? 0) + $total;
        $report->table(['Table', 'Rows (start)', 'MB (start)', $this->execute ? 'Removing' : 'Would remove'], $rows, ['Total', '', '', $total]);
        if ($note !== '') {
            $report->text($note);
        }
    }

    /**
     * @param array<string, array{rows: int, reason: string}> $tables
     * @param array<int, string> $pages
     * @param array<string, string> $records
     */
    private function kept(array $tables, array $pages, array $records): void
    {
        $items = [];
        foreach ($tables as $table => $info) {
            $items[] = sprintf('%d deleted row(s) of %s stay: %s', $info['rows'], $table, $info['reason']);
        }
        foreach ($pages as $uid => $reason) {
            $items[] = sprintf('deleted page %d stays: %s', $uid, $reason);
        }
        foreach ($records as $record => $reason) {
            $items[] = sprintf('deleted record %s stays: %s', $record, $reason);
        }
        if ($items !== []) {
            $this->report()->text('Kept (protected):');
            $this->report()->listing($items);
        }
    }

    /**
     * @param array<string, array{rows: int, reason: string}> $reported
     */
    private function reported(array $reported): void
    {
        if ($reported === []) {
            return;
        }
        $this->report()->text('Found but not removed:');
        $this->report()->listing(array_map(
            static fn(string $table, array $info): string => sprintf('%s: %d row(s) — %s', $table, $info['rows'], $info['reason']),
            array_keys($reported),
            $reported,
        ));
    }

    private function summary(): void
    {
        $report = $this->report();
        $report->section('Result');
        $todo = array_sum($this->todo);
        if (!$this->execute) {
            $report->table(
                ['Step', 'Rows, tables, columns or index entries to handle'],
                array_map(static fn(string $step, int $count): array => [self::STEPS[$step] . ' ' . $step, $count], array_keys($this->todo), $this->todo),
            );
            $report->text($todo === 0 ? '**Nothing left to do.**' : sprintf('Dry run: %d item(s) to handle. Run with --execute after a database backup.', $todo));
            return;
        }
        $after = $this->metrics->all();
        $rows = [];
        foreach ($this->start as $table => $before) {
            $now = $after[$table] ?? null;
            if ($now !== null && $now['rows'] === $before['rows'] && abs($now['bytes'] - $before['bytes']) < 65536) {
                continue;
            }
            $rows[] = [
                $table . ($now === null ? ' (dropped)' : ''),
                $before['rows'],
                $now['rows'] ?? 0,
                TableMetrics::megabytes($before['bytes']),
                TableMetrics::megabytes($now['bytes'] ?? 0),
            ];
        }
        $report->table(
            ['Table', 'Rows before', 'Rows after', 'MB before', 'MB after'],
            $rows,
            [
                'All tables',
                array_sum(array_column($this->start, 'rows')),
                array_sum(array_column($after, 'rows')),
                TableMetrics::megabytes(array_sum(array_column($this->start, 'bytes'))),
                TableMetrics::megabytes(array_sum(array_column($after, 'bytes'))),
            ],
        );
        $report->text(sprintf(
            'Database after: %d tables, %d rows, %s MB.%s',
            count($after),
            array_sum(array_column($after, 'rows')),
            TableMetrics::megabytes(array_sum(array_column($after, 'bytes'))),
            $this->problems > 0 ? sprintf(' %d problem(s), see above.', $this->problems) : '',
        ));
    }

    private function report(): CleanupReport
    {
        return $this->report ?? throw new \LogicException('No report', 1764849602);
    }

    private function planner(): CleanupPlanner
    {
        return $this->planner ?? throw new \LogicException('No planner', 1764849603);
    }

    private function io(): SymfonyStyle
    {
        return $this->io ?? throw new \LogicException('No output', 1764849604);
    }
}
