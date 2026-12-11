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
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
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
 *  b orphans     translations without original, records whose page does
 *                not exist, file references without file, MM rows without
 *                one of their two records, inline orphans again; records on
 *                pages that exist but do not reach a root are only listed
 *  c workspaces  versions of deleted and missing workspaces are discarded,
 *                then the workspace rows; live workspaces are listed
 *  d schema      only when named (--step=schema): tables and columns no
 *                installed extension declares (the schema analyser's
 *                "remove" suggestions); unknown indexes are listed, never
 *                dropped; the list is written to the report before anything
 *                is dropped
 *  e transient   old traces, stale locks, expired sessions and preview links,
 *                processed-file records without file, deleted redirects
 *  g diffsource  empties the translation diff source (l10n_diffsource,
 *                l18n_diffsource) by SQL; changes the database only in the
 *                Development context (decision 2b/8 of 2026-12-05), reports
 *                everywhere. Runs before h so that h rebuilds those tables.
 *  f rebuild     the reference index
 *  h reclaim     gives the space back: rebuilds (ALTER TABLE … FORCE) every
 *                table this run shrank, lost columns in or rewrote, and every
 *                table with at least 10 MB and a quarter of its size free
 *                (what earlier runs freed, e.g. one step per call); says per
 *                table what it locks and for how long it is expected to take
 *
 * --step selects steps, --skip leaves steps out (e.g. --skip=diffsource).
 * Without --step every step except d schema runs.
 *
 * Outside a Development context --execute needs the steps named (--step) and
 * --backup-confirmed (review finding 3; decision 8 of 2026-12-05).
 *
 * What stays although it is flagged deleted or would be taken along: see
 * CleanupPlanner::deletedRecords() (rows a staying row refers to, pages with
 * protected rows, live pages or kept records below them).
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
     * and got the next letter; "reclaim" (h) came last and runs last: it
     * rebuilds the tables the steps before shrank or rewrote.
     */
    public const STEPS = [
        'deleted' => 'a',
        'orphans' => 'b',
        'workspaces' => 'c',
        'schema' => 'd',
        'transient' => 'e',
        'diffsource' => 'g',
        'rebuild' => 'f',
        'reclaim' => 'h',
    ];

    /** Step h: a table is rebuilt for its free space alone from this much on, and only if it is this share of its size. */
    private const RECLAIM_MIN_FREE_BYTES = 10485760;

    private const RECLAIM_MIN_FREE_SHARE = 0.25;

    /**
     * Step h's estimate: MB of data and indexes rebuilt per second. Measured on
     * the rehearsal with production's data (2026-12-06, MariaDB 11.8.9 with
     * production's 384 MB buffer pool): tt_content, 267 MB after the cleanup,
     * in 1.6 s; 58 tables in 4 s. Production's disk may be slower.
     */
    private const RECLAIM_MB_PER_SECOND = 150.0;

    /** Steps that run only when named with --step. */
    public const OPT_IN = ['schema'];

    private const ORPHAN_PASSES = 5;

    /**
     * Records per reference-index update while DataHandler deletes: the index
     * changes DataHandler collects are applied after every batch, so a run that
     * is killed leaves at most one batch of index rows stale (rehearsal
     * finding 5: applied once at the end of the step, a killed step a left the
     * index of 65,031 removed rows behind). The same work as one update at the
     * end, split.
     */
    public const REFERENCE_INDEX_BATCH = 500;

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

    /**
     * Rows an earlier step of this run removes (dry run: plans to remove), so
     * that a later step of a dry run is planned on the state after it.
     *
     * @var array<string, array<int, true>>
     */
    private array $counted = [];

    /** @var array<string, string> table => why its number is a lower bound */
    private array $lowerBound = [];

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
                'Dry run by default. Steps in run order: ' . implode(', ', array_map(
                    static fn(string $step, string $letter): string => $letter . ' ' . $step,
                    array_keys(self::STEPS),
                    self::STEPS,
                )) . '. Without --step all of them run except d schema, which runs only when named (--step=schema).' . PHP_EOL
                . 'The dry run lists per table what --execute removes, including what goes along (translations, inline children, file references, MM rows, records on removed pages); later steps are planned on the state after the earlier ones.' . PHP_EOL
                . 'In a Development context (the DDEV lab) --execute needs nothing more; ddev lab-db-cleanup takes a snapshot first. '
                . 'In any other context (production) --execute is refused unless the steps are named with --step and --backup-confirmed states that a fresh database dump exists.'
            )
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Change the database. Without it, nothing is changed.')
            ->addOption('report', null, InputOption::VALUE_REQUIRED, 'Write the report as Markdown to this file.')
            ->addOption('quick-refindex', null, InputOption::VALUE_NONE, 'Step rebuild: delete stale reference-index rows by SQL instead of rebuilding the whole index (minutes instead of an hour on this lab).')
            ->addOption('step', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Run only these steps (name or letter, repeatable).')
            ->addOption('skip', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Leave these steps out (name or letter, repeatable), e.g. --skip=diffsource.')
            ->addOption('backup-confirmed', null, InputOption::VALUE_NONE, 'Outside a Development context: confirms that a fresh database dump exists. Needed there for --execute, together with --step.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // The command is a shared service: a second run in the same process
        // (scheduler, tests) must not inherit the counters of the first.
        $this->start = [];
        $this->planned = [];
        $this->todo = [];
        $this->problems = 0;
        $this->orphanPassShown = false;
        $this->altered = [];
        $this->rewritten = [];
        $this->counted = [];
        $this->lowerBound = [];
        $this->dataHandler = null;
        $this->io = new SymfonyStyle($input, $output);
        $this->execute = (bool)$input->getOption('execute');
        $this->quickReferenceIndex = (bool)$input->getOption('quick-refindex');
        $steps = self::selectSteps($input->getOption('step'), $input->getOption('skip'));
        if ($steps === null) {
            $this->io->error('Unknown --step or --skip. Use: ' . implode(', ', array_keys(self::STEPS)) . ' (or the letters a-h).');
            return Command::INVALID;
        }
        $refusal = self::executeRefusal(
            $this->execute,
            Environment::getContext(),
            is_array($input->getOption('step')) && $input->getOption('step') !== [],
            (bool)$input->getOption('backup-confirmed'),
        );
        if ($refusal !== null) {
            $this->io->error($refusal);
            return Command::INVALID;
        }
        $reportOption = $input->getOption('report');
        $this->reportPath = is_string($reportOption) && $reportOption !== '' ? $reportOption : null;

        $this->report = new CleanupReport($this->io);
        $this->planner = new CleanupPlanner($this->connectionPool);
        $storedWorkspace = $this->storedCliWorkspace();
        if ($this->execute) {
            Bootstrap::initializeBackendAuthentication();
            $this->workInLive();
        }

        $report = $this->report;
        $report->title('Database cleanup ' . ($this->execute ? '(execute)' : '(dry run)'));
        $this->start = $this->metrics->all();
        $report->text(sprintf(
            'Started %s in context %s. Steps: %s. Database before: %d tables, %d rows, %s MB.',
            date('Y-m-d H:i:s T'),
            (string)Environment::getContext(),
            implode(', ', array_map(static fn(string $step): string => self::STEPS[$step] . ' ' . $step, $steps)),
            count($this->start),
            array_sum(array_column($this->start, 'rows')),
            TableMetrics::megabytes(array_sum(array_column($this->start, 'bytes'))),
        ));
        if (!in_array('schema', $steps, true)) {
            $report->text('Step d schema is not part of this run (it runs only when named: --step=schema).');
        }
        if ($storedWorkspace !== 0) {
            $report->warning(sprintf(
                'The command-line user (_cli_) is stored in workspace %d (be_users.workspace_id), left there by another process. '
                . 'This run works in live regardless and does not change the user; but every other command-line process started now writes drafts into workspace %d. '
                . 'Find the process that switched it; reset it once nothing else runs: UPDATE be_users SET workspace_id = 0 WHERE username = \'_cli_\'.',
                $storedWorkspace,
                $storedWorkspace,
            ));
        }

        $current = null;
        try {
            foreach ($steps as $step) {
                $current = $step;
                $started = microtime(true);
                memory_reset_peak_usage();
                $this->todo[$step] = 0;
                match ($step) {
                    'deleted' => $this->stepDeleted(),
                    'orphans' => $this->stepOrphans(),
                    'workspaces' => $this->stepWorkspaces(),
                    'schema' => $this->stepSchema(),
                    'transient' => $this->stepTransient(),
                    'diffsource' => $this->stepDiffSource(),
                    'rebuild' => $this->stepRebuild(),
                    'reclaim' => $this->stepReclaim(),
                    default => null,
                };
                $report->text(sprintf('_Step %s took %.1f s, peak memory %s MB._', $step, microtime(true) - $started, TableMetrics::megabytes(memory_get_peak_usage(true))));
                $this->writeReport();
            }
            $current = null;
            $this->summary();
        } catch (\Throwable $exception) {
            $this->problems++;
            $report->error(sprintf(
                'Step %s stopped with an exception: %s (%s:%d). The steps before it are complete; run the command again to finish.',
                $current ?? 'summary',
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
            ));
            throw $exception;
        } finally {
            if ($this->writeReport()) {
                $this->io()->writeln('Report written to ' . $this->reportPath);
            }
        }

        return $this->problems > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * The workspace the shared command-line user is stored in (be_users.workspace_id
     * of _cli_), read without touching it: what every command-line process
     * that logs in now starts in.
     */
    private function storedCliWorkspace(): int
    {
        try {
            $value = $this->connectionPool->getConnectionForTable('be_users')
                ->select(['workspace_id'], 'be_users', ['username' => '_cli_', 'deleted' => 0])->fetchOne();
        } catch (\Throwable) {
            return 0;
        }

        return is_numeric($value) ? (int)$value : 0;
    }

    /**
     * The cleanup works in live, in this process only. TYPO3's login puts the
     * command-line user into the workspace its record names (workspaceInit()
     * -> setWorkspace(), which also writes the record when it changes it);
     * when another process left _cli_ in a workspace, DataHandler would turn
     * every removal into nothing (lab, 2026-12-06 05:41: 12,517 rows "left in
     * place"). setTemporaryWorkspace() changes only this process's user
     * object; nothing about the shared user is written, so neither a crash nor
     * a kill can leave it anywhere. Versions are discarded in their own
     * workspace the same way (QuietDataHandler::discardVersion()).
     */
    private function workInLive(): void
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if ($backendUser instanceof BackendUserAuthentication && (int)$backendUser->workspace !== 0 && !$backendUser->setTemporaryWorkspace(0)) {
            throw new \RuntimeException('The command-line user cannot work in live; nothing was changed.', 1765000001);
        }
    }

    /**
     * Why --execute may not run here, or null when it may (review finding 3,
     * decision 8 of 2026-12-05): in a Development context (the DDEV lab,
     * whose wrapper takes a snapshot) always; anywhere else only with the
     * steps named and a backup confirmed.
     */
    public static function executeRefusal(bool $execute, ApplicationContext $context, bool $stepsNamed, bool $backupConfirmed): ?string
    {
        if (!$execute || $context->isDevelopment() || ($stepsNamed && $backupConfirmed)) {
            return null;
        }

        return sprintf(
            '--execute refused in context %s. Outside Development the cleanup changes the database only when you name the steps and confirm a backup: '
            . '1) dump the database, 2) run the dry run and read its report, 3) run again with --execute --step=<name> (repeatable) --backup-confirmed. '
            . 'Nothing was changed.',
            (string)$context,
        );
    }

    private function writeReport(): bool
    {
        if ($this->reportPath === null || $this->report === null) {
            return false;
        }
        $this->report->write($this->reportPath);

        return true;
    }

    /**
     * The steps to run, in their order: those --step names (when none: all
     * except the opt-in step schema), without those --skip names. Null when a
     * name is unknown.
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
            $selected = array_fill_keys(array_diff(array_keys(self::STEPS), self::OPT_IN), true);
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

        $flagged = array_map('count', $plan['records']);
        if ($plan['pages'] !== []) {
            $flagged['pages'] = count($plan['pages']);
        }
        $this->kept($plan['keptTables'], $plan['keptPages'], $plan['keptRecords']);
        $this->keptByReference($plan['keptByReference']);
        if ($plan['leftToOrphans'] !== []) {
            $report->text('Left to step b (flagged deleted, but translations whose original no longer exists; DataHandler does not delete those, step b removes them by SQL): '
                . implode(', ', array_map(static fn(string $table, int $count): string => $table . ' ' . $count, array_keys($plan['leftToOrphans']), $plan['leftToOrphans'])) . '.');
        }

        // What goes in total: the flagged rows and everything DataHandler
        // (and the passes after it) takes along.
        $total = array_map('count', $plan['cascade']['rows']);
        $rows = [];
        $sum = [0, 0, 0];
        foreach ($total as $table => $count) {
            $own = $flagged[$table] ?? 0;
            $rows[] = [$table, $this->start[$table]['rows'] ?? 0, TableMetrics::megabytes($this->start[$table]['bytes'] ?? 0), $own, $count - $own, $count];
            $sum = [$sum[0] + $own, $sum[1] + $count - $own, $sum[2] + $count];
        }
        foreach ($plan['cascade']['mm'] as $table => $count) {
            $rows[] = [$table . ' (MM rows)', $this->start[$table]['rows'] ?? 0, TableMetrics::megabytes($this->start[$table]['bytes'] ?? 0), 0, $count, $count];
            $sum = [$sum[0], $sum[1] + $count, $sum[2] + $count];
        }
        if ($rows === []) {
            $report->text('Nothing to do.');
        } else {
            $report->table(
                ['Table', 'Rows (start)', 'MB (start)', 'Flagged deleted', 'Going along', $this->execute ? 'Removing' : 'Would remove'],
                $rows,
                ['Total', '', '', $sum[0], $sum[1], $sum[2]],
            );
            $report->text('"Going along": rows on removed pages and their subpages, inline children and file references, translations (DataHandler marks them deleted, step b removes them in the same run) and versions of the flagged rows, and the MM rows of all of them. Pages go last, subpages first.');
            $this->countPlanned('deleted', $plan['cascade']['rows'], $plan['cascade']['mm']);
            $live = $this->liveRowsGoingAlong($plan['cascade']['rows'], $plan['records']);
            if ($live !== []) {
                $report->text('Of these, live (not flagged) rows that go because their page, parent or original goes: ' . implode(', ', array_map(
                    static fn(string $table, int $count): string => $table . ' ' . $count,
                    array_keys($live),
                    $live,
                )) . '.');
            }
        }

        if ($this->execute && ($plan['records'] !== [] || $plan['pages'] !== [])) {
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
        if (!$this->execute && $this->counted !== []) {
            $report->text('Planned on the state after the steps above: rows they remove (or take along) are counted there, not again here.');
        }

        $report->subsection('Translations whose original record is gone');
        $translations = $planner->translationsWithoutOriginal();
        $this->reported($translations['reported']);
        $records = $this->protect($this->execute ? $translations['records'] : $this->notCounted($translations['records']));
        $this->plannedTable('orphans', array_map('count', $records));
        $this->countRows($records);
        if ($this->execute && $records !== []) {
            $this->measured(function () use ($records): void {
                foreach ($records as $table => $uids) {
                    $this->deleteUids($table, $uids);
                }
            });
        }

        $report->subsection('Records whose page does not exist');
        $missing = $planner->recordsOnMissingPages();
        $this->reported($missing['reported']);
        if ($missing['disconnected'] !== []) {
            $report->text('Live pages and records on pages that exist but do not reach a root stay; a person decides about them. First uids: ' . implode('; ', array_map(
                static fn(string $table, array $uids): string => $table . ' ' . implode(', ', array_slice($uids, 0, 10)) . (count($uids) > 10 ? ', …' : ''),
                array_keys($missing['disconnected']),
                $missing['disconnected'],
            )) . '.');
        }
        $records = $this->protect($this->execute ? $missing['records'] : $this->notCounted($missing['records']));
        $this->plannedTable('orphans', array_map('count', $records));
        $this->countRows($records);
        if ($this->execute && $records !== []) {
            $this->measured(function () use ($records): void {
                foreach ($records as $table => $uids) {
                    $this->deleteUids($table, $uids);
                }
            });
        }

        $report->subsection('File references without file');
        $references = ['sys_file_reference' => $planner->fileReferencesWithoutFile()];
        $references = $this->protect($this->execute ? array_filter($references) : $this->notCounted($references));
        $this->plannedTable('orphans', array_map('count', $references));
        $this->countRows($references);
        if ($this->execute && $references !== []) {
            $this->measured(fn() => $this->deleteUids('sys_file_reference', $references['sys_file_reference']));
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
            $byTable = [];
            foreach ($mm as $plan) {
                // A row can lack both of its records; the DELETEs run one after the other.
                $byTable[$plan['table']][] = $plan['condition'];
            }
            foreach ($byTable as $table => $conditions) {
                $rows = $planner->count($table, '(' . implode(') OR (', $conditions) . ')');
                $this->planned[$table] = ($this->planned[$table] ?? 0) + $rows;
                $this->todo['orphans'] += $rows;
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
            $report->text('Same as in step a: a dry run removes nothing in between, and the children of rows removed above are counted there.');
            return;
        }
        $this->orphanPassShown = true;
        for ($pass = 1; $pass <= self::ORPHAN_PASSES; $pass++) {
            $plan = $planner->orphanChildren();
            if ($pass === 1) {
                $this->reported($plan['reported']);
            }
            $records = $this->protect($this->execute ? $plan['records'] : $this->notCounted($plan['records']));
            $counts = array_map('count', $records);
            if ($pass === 1 || $counts !== []) {
                if ($pass > 1) {
                    $report->text(sprintf('Pass %d:', $pass));
                }
                $this->plannedTable($letter === 'a' ? 'deleted' : 'orphans', $counts);
            }
            if (!$this->execute) {
                $this->countRows($records);
                if ($records !== []) {
                    // What DataHandler takes along with them, counted the way
                    // step a counts it (rehearsal finding 6: this used to be a
                    // lower bound, and was not even that).
                    $closure = $planner->cascade($records, []);
                    $along = $this->notCounted($closure['rows']);
                    if ($along !== [] || $closure['mm'] !== []) {
                        $report->text('Going along with them (their own inline children and file references, translations, versions, MM rows): '
                            . implode(', ', array_merge(
                                array_map(static fn(string $table, array $uids): string => $table . ' ' . count($uids), array_keys($along), $along),
                                array_map(static fn(string $table, int $count): string => $table . ' (MM rows) ' . $count, array_keys($closure['mm']), $closure['mm']),
                            )) . '.');
                        $this->countPlanned($letter === 'a' ? 'deleted' : 'orphans', $along, $closure['mm']);
                    }
                }
                return;
            }
            if ($counts === []) {
                return;
            }
            $this->measured(fn() => $this->deleteWithDataHandler($records));
        }
    }

    // ---------------------------------------------------------------- c

    private function stepWorkspaces(): void
    {
        $report = $this->report();
        $planner = $this->planner();
        $plan = $planner->workspaces();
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
        $versions = $this->execute ? $plan['versions'] : $this->notCounted($plan['versions']);
        $counts = array_map('count', $versions);
        if ($plan['deleted'] !== []) {
            $counts['sys_workspace'] = count($plan['deleted']);
        }
        ksort($counts);
        $this->plannedTable('workspaces', $counts, 'Versions listed here belong to deleted or non-existing workspaces and are discarded with their translations and relations (cleanup:versions would move them to live instead). A workspace row goes only when none of its versions is left.');
        $this->countRows($versions);
        if (!$this->execute || $counts === []) {
            return;
        }
        $this->measured(function () use ($plan, $planner): void {
            $this->deleteWithDataHandler($plan['versions']);
            $left = $planner->workspaces()['versions'];
            $gone = [];
            foreach (array_keys($plan['deleted']) as $workspace) {
                $remaining = 0;
                foreach (array_keys($left) as $table) {
                    $remaining += $planner->count($table, $planner->quote($table, 't3ver_wsid') . ' = ' . $workspace);
                }
                if ($remaining === 0) {
                    $gone[] = $workspace;
                } else {
                    $this->problems++;
                    $this->report()->error(sprintf('Workspace %d keeps its row: %d of its version(s) could not be discarded.', $workspace, $remaining));
                }
            }
            if ($gone !== []) {
                $this->deleteWithDataHandler(['sys_workspace' => $gone]);
            }
        });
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
        $report->subsection(sprintf('Columns to drop (%d in %d tables)', $plan->columnCount(), count($plan->alterations)));
        foreach ($plan->alterations as $table => $alteration) {
            $filled = $this->filledRows($table, $alteration['columns']);
            $report->text(sprintf('**%s** (%d rows):', $table, $this->start[$table]['rows'] ?? 0));
            $report->listing(array_map(static fn(string $column): string => sprintf(
                'column `%s`%s',
                $column,
                isset($filled[$column]) ? sprintf(' — %d row(s) with a value', $filled[$column]) : ''
            ), $alteration['columns']), 25);
        }
        if ($plan->unknownIndexes !== []) {
            $report->subsection(sprintf('Indexes no installed extension declares (%d): listed, never dropped', $plan->indexCount()));
            $report->text('They may have been added by hand (for performance). Drop one only on purpose, by hand.');
            $report->listing(array_map(
                static fn(string $table, array $indexes): string => $table . ': ' . implode(', ', $indexes),
                array_keys($plan->unknownIndexes),
                $plan->unknownIndexes,
            ));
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
        $this->todo['schema'] += count($plan->tables) + $plan->columnCount();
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
                $parts = array_map(static fn(string $column): string => 'DROP COLUMN ' . $connection->quoteIdentifier($column), $alteration['columns']);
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
        $report->text('Kept on purpose: sys_log, sys_history, tx_nrvault_audit_log, Powermail mails. tx_abilities_trace keeps its last 30 days.');
        if (!$this->execute) {
            // Planned on the state after the steps above, and a row two
            // conditions match (a processed file without original and
            // without file) counted once.
            foreach ($plans as $i => $plan) {
                if (!$planner->hasColumn($plan['table'], 'uid')) {
                    continue;
                }
                $uids = array_values(array_filter(
                    $planner->uids($plan['table'], $plan['condition']),
                    fn(int $uid): bool => !isset($this->counted[$plan['table']][$uid]),
                ));
                $plans[$i]['rows'] = count($uids);
                $this->countRows([$plan['table'] => $uids]);
            }
            $plans = array_values(array_filter($plans, static fn(array $plan): bool => $plan['rows'] > 0));
        }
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
     * so the space comes back with the table rebuild of step h.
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
            'Emptied the diff source of %d row(s) in %d table(s); %s MB of field content. The tables shrink with the rebuild of step h (reclaim).%s',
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
        if ($staleRows > 0 || array_filter($this->planned) !== []) {
            $this->planned['sys_refindex'] = ($this->planned['sys_refindex'] ?? 0) + $staleRows;
            $this->lowerBound['sys_refindex'] = 'the index rows of the records removed above go as well; a full rebuild also adds rows that are missing';
        }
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

        $this->missingRelations();
    }

    // ---------------------------------------------------------------- h

    /**
     * Gives back the space the removals left inside the tables' files: InnoDB
     * keeps freed pages until the table is rebuilt (rehearsal on production's
     * data: 2.0 GB stayed allocated when every step ran in its own call).
     *
     * Which tables: those this run shrank, lost columns in (d) or rewrote (g),
     * from the run's own counts (a dry run: from what it plans); and those
     * with at least 10 MB and a quarter of their size free, which is what an
     * earlier call freed when the steps run one per call. Protected "never"
     * tables are not rebuilt.
     *
     * How: ALTER TABLE … FORCE, ALGORITHM=INPLACE, LOCK=NONE: reads and writes
     * go on while the table is copied; at the start and at the end the
     * rebuild takes a short exclusive metadata lock, which waits for running
     * transactions on that table, and queries on it queue behind it meanwhile.
     * A table with a FULLTEXT or SPATIAL index can only be rebuilt with
     * LOCK=SHARED: reads go on, writes wait for the whole rebuild.
     */
    private function stepReclaim(): void
    {
        $report = $this->report();
        $report->section('h) Reclaim space (table rebuild)');
        $own = [];
        if ($this->execute) {
            $now = $this->metrics->measure(array_keys($this->start));
            foreach ($this->start as $table => $before) {
                if (isset($now[$table]) && $now[$table]['rows'] < $before['rows']) {
                    $own[$table] = 'this run removed ' . ($before['rows'] - $now[$table]['rows']) . ' row(s)';
                }
            }
        } else {
            foreach ($this->planned as $table => $rows) {
                if ($rows > 0) {
                    $own[$table] = 'this run removes ' . (isset($this->lowerBound[$table]) ? 'at least ' : '') . $rows . ' row(s)';
                }
            }
        }
        foreach (array_merge($this->altered, $this->rewritten) as $table) {
            $own[$table] = isset($own[$table]) ? $own[$table] . ', rewritten' : 'columns dropped or diff source emptied';
        }
        $sizes = $this->metrics->all();
        $free = $this->metrics->freeBytes();
        $candidates = $own;
        foreach ($free as $table => $bytes) {
            $size = $sizes[$table]['bytes'] ?? 0;
            if (!isset($candidates[$table]) && $bytes >= self::RECLAIM_MIN_FREE_BYTES && $bytes >= self::RECLAIM_MIN_FREE_SHARE * max(1, $size)) {
                $candidates[$table] = TableMetrics::megabytes($bytes) . ' MB free (freed earlier)';
            }
        }
        $candidates = array_filter(
            $candidates,
            static fn(string $why, string $table): bool => isset($sizes[$table]) && !ProtectedTables::isNeverTouched($table),
            ARRAY_FILTER_USE_BOTH,
        );
        ksort($candidates);
        if ($candidates === []) {
            $report->text('Nothing to do.');
            return;
        }
        $shared = $this->metrics->tablesWithoutOnlineRebuild();
        $report->text('Each table is rebuilt with ALTER TABLE … FORCE, ALGORITHM=INPLACE. LOCK=NONE: reads and writes go on; a short exclusive metadata lock at the start and the end waits for running transactions on that table, and queries on it wait behind it meanwhile. LOCK=SHARED (tables with a FULLTEXT or SPATIAL index): reads go on, writes wait for the whole rebuild. '
            . sprintf('Expected time from the rehearsal on production\'s data: %.0f MB per second (tt_content, 267 MB: 1.6 s).', self::RECLAIM_MB_PER_SECOND));
        $rows = [];
        $total = 0.0;
        foreach ($candidates as $table => $why) {
            $bytes = $sizes[$table]['bytes'];
            if (!$this->execute && ($this->start[$table]['rows'] ?? 0) > 0 && isset($this->planned[$table])) {
                // What stays after the planned removal.
                $bytes = (int)($bytes * max(0, $this->start[$table]['rows'] - $this->planned[$table]) / $this->start[$table]['rows']);
            }
            $estimate = max(0.1, $bytes / 1048576 / self::RECLAIM_MB_PER_SECOND);
            $total += $estimate;
            $lock = isset($shared[$table]) ? 'SHARED' : 'NONE';
            $row = [$table, $why, TableMetrics::megabytes($sizes[$table]['bytes']), TableMetrics::megabytes($free[$table] ?? 0), $lock === 'NONE' ? 'NONE (reads and writes go on)' : 'SHARED (writes wait)', sprintf('%.1f', $estimate)];
            if ($this->execute) {
                $connection = $this->connectionPool->getConnectionForTable($table);
                $started = microtime(true);
                try {
                    $connection->executeStatement('ALTER TABLE ' . $connection->quoteIdentifier($table) . ' FORCE, ALGORITHM=INPLACE, LOCK=' . $lock);
                    $row[] = sprintf('%.1f', microtime(true) - $started);
                } catch (\Throwable $exception) {
                    $this->problems++;
                    $row[] = 'failed';
                    $report->error(sprintf('Rebuilding %s failed: %s. Nothing was removed by this; the space stays allocated.', $table, $exception->getMessage()));
                }
            }
            $rows[] = $row;
        }
        $this->todo['reclaim'] += count($candidates);
        $report->table(
            array_merge(['Table', 'Why', 'MB (data and indexes)', 'MB free', 'Lock while rebuilding', 'Expected s'], $this->execute ? ['Took s'] : []),
            $rows,
        );
        $report->text(sprintf('%d table(s), expected %.0f s in total; one table at a time.', count($candidates), $total));
        if ($this->execute) {
            $after = $this->metrics->freeBytes();
            $report->text(sprintf(
                'Free space in these tables: %s MB before, %s MB after.',
                TableMetrics::megabytes(array_sum(array_intersect_key($free, $candidates))),
                TableMetrics::megabytes(array_sum(array_intersect_key($after, $candidates))),
            ));
        }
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
        $done = 0;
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
                    if (!$dataHandler->discardVersion($table, $uid)) {
                        $this->report()->warning(sprintf('Version %s:%d could not be discarded.', $table, $uid));
                    }
                } else {
                    $dataHandler->deleteAction($table, $uid, true, true);
                }
                $io->progressAdvance();
                if (++$done % self::REFERENCE_INDEX_BATCH === 0) {
                    $dataHandler->updateReferenceIndex();
                }
            }
        }
        $io->progressFinish();
        $dataHandler->updateReferenceIndex();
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
     * it changed. MB only drop after the table rebuild of step h.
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
     * Dry run: remembers the rows a step plans to remove, so that later steps
     * are planned on the state after it.
     *
     * @param array<string, list<int>> $rows
     */
    private function countRows(array $rows): void
    {
        if ($this->execute) {
            return;
        }
        foreach ($rows as $table => $uids) {
            foreach ($uids as $uid) {
                $this->counted[$table][$uid] = true;
            }
        }
    }

    /**
     * @param array<string, list<int>> $rows
     * @param array<string, int> $mm MM rows per MM table
     */
    private function countPlanned(string $step, array $rows, array $mm): void
    {
        foreach ($rows as $table => $uids) {
            $this->planned[$table] = ($this->planned[$table] ?? 0) + count($uids);
            $this->todo[$step] = ($this->todo[$step] ?? 0) + count($uids);
        }
        foreach ($mm as $table => $count) {
            $this->planned[$table] = ($this->planned[$table] ?? 0) + $count;
            $this->todo[$step] = ($this->todo[$step] ?? 0) + $count;
        }
        $this->countRows($rows);
    }

    /**
     * Without the rows an earlier step of this dry run already removes.
     *
     * @param array<string, list<int>> $records
     * @return array<string, list<int>>
     */
    private function notCounted(array $records): array
    {
        $result = [];
        foreach ($records as $table => $uids) {
            $left = array_values(array_filter($uids, fn(int $uid): bool => !isset($this->counted[$table][$uid])));
            if ($left !== []) {
                $result[$table] = $left;
            }
        }

        return $result;
    }

    /**
     * Without the rows a row that stays refers to (and their ancestors),
     * which are listed as kept.
     *
     * @param array<string, list<int>> $records
     * @return array<string, list<int>>
     */
    private function protect(array $records): array
    {
        if ($records === []) {
            return [];
        }
        $result = $this->planner()->withoutReferenced($records);
        $this->keptByReference($result['kept']);

        return $result['records'];
    }

    /**
     * Rows in $cascade that are not flagged deleted (live rows that go along).
     *
     * @param array<string, list<int>> $cascade
     * @param array<string, list<int>> $flagged
     * @return array<string, int>
     */
    private function liveRowsGoingAlong(array $cascade, array $flagged): array
    {
        $planner = $this->planner();
        $deletedFields = $planner->softDeleteTables();
        $live = [];
        foreach ($cascade as $table => $uids) {
            $field = $deletedFields[$table] ?? null;
            if ($field === null) {
                continue;
            }
            $count = 0;
            foreach (array_chunk($uids, 5000) as $chunk) {
                $count += $planner->count($table, $planner->quote($table, 'uid') . ' IN (' . implode(',', $chunk) . ') AND ' . $planner->quote($table, $field) . ' = 0');
            }
            if ($count > 0) {
                $live[$table] = $count;
            }
        }

        return $live;
    }

    /**
     * @param array<string, array{uids: list<int>, reasons: array<string, int>}> $kept
     */
    private function keptByReference(array $kept): void
    {
        if ($kept === []) {
            return;
        }
        $this->report()->text('Kept because a row that stays refers to them (with their inline parents, originals and live records):');
        $this->report()->table(
            ['Table', 'Rows kept', 'Referred to by (rows)', 'First uids'],
            array_map(static fn(string $table, array $info): array => [
                $table,
                count($info['uids']),
                implode(', ', array_map(static fn(string $referrer, int $rows): string => $referrer . ' ' . $rows, array_keys($info['reasons']), $info['reasons'])),
                implode(', ', array_slice($info['uids'], 0, 10)) . (count($info['uids']) > 10 ? ', …' : ''),
            ], array_keys($kept), $kept),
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
            $perTable = array_filter($this->planned, fn(int $rows, string $table): bool => $rows > 0 || isset($this->lowerBound[$table]), ARRAY_FILTER_USE_BOTH);
            ksort($perTable);
            if ($perTable !== []) {
                $report->subsection('Per table: rows --execute removes');
                $report->table(
                    ['Table', 'Rows (start)', 'Rows removed', 'Note'],
                    array_map(fn(string $table, int $rows): array => [
                        $table,
                        $this->start[$table]['rows'] ?? 0,
                        isset($this->lowerBound[$table]) ? 'at least ' . $rows : (string)$rows,
                        isset($this->lowerBound[$table]) ? 'lower bound: ' . $this->lowerBound[$table] : '',
                    ], array_keys($perTable), $perTable),
                    ['Total', '', (string)array_sum($perTable), ''],
                );
            }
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
