<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\RelationHandler;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Schema\Capability\SystemInternalFieldCapability;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Applies a content payload to the live workspace.
 *
 * A payload (see sitepackage:content:export) lists records with what they
 * are expected to hold now (`expect`) and what they should hold (`set`).
 * A record whose current values differ from `expect` is skipped and reported,
 * so a payload never overwrites an edit made after it was exported. Only
 * fields that actually differ are written, so a second run changes nothing.
 *
 * Record actions: `update` (default), `hide`, `delete` (soft delete through
 * DataHandler) and `create` (with `key`, `pid` and optional `match`, which
 * finds an existing row to update instead of creating a second one). A `uid`
 * on a `create` record is the uid the new row gets, if it is still free: for
 * pages that a site configuration names by uid on every installation.
 * `"_position": n` in a `match` picks the n-th matching row in stored order
 * (the table's sortby field, then uid) instead of naming a field value: the
 * way to find collection items whose own values repeat (two "–" cells of a
 * table row). Never match on `sorting` itself: DataHandler renumbers the
 * sorting of a collection's items when it localizes or links them, so a
 * value from the first run is gone after a translate run.
 * A later record refers to a created one as `@<key>` in its `pid`, `match`
 * or `set` values (comma lists too): the uid when the row exists already,
 * its NEW placeholder in the run that creates it. So a post and its content
 * elements can live in one payload and a second run still changes nothing.
 * Relations to a created record (a post's new tags) are written in a second
 * DataHandler pass, once that record has its uid. A Content Blocks
 * Collection works the same way: the parent sets its collection field to
 * the `@<key>` list of its items, which links them in that order, and is
 * compared by the related uids, not by the count the row stores.
 * `files: {field: [{source, folder, alternative, title, description}]}`
 * replaces the file references of a field; images are imported into
 * `folder` by file name.
 *
 * Everything goes through DataHandler in workspace 0, so history, the
 * reference index, cache tags and the Solr record monitor all see the change.
 *
 *     ddev exec vendor/bin/typo3 sitepackage:content:apply \
 *       EXT:site_package/Resources/Private/Data/Content/camino/camino.payload.json --dry-run
 */
#[AsCommand(
    name: 'sitepackage:content:apply',
    description: 'Apply a content payload (expect/set per record) to the live workspace through DataHandler.',
)]
final class ContentApplyCommand extends Command
{
    /**
     * Columns a payload may set although they are not text: visibility (in
     * menus, external crawlers and site search for form confirmations)
     * and, for fixing mislabelled records, the language.
     */
    private const EXTRA_COLUMNS = ['hidden', 'sys_language_uid', 'slug', 'nav_hide', 'no_index', 'no_search', 'CType', 'colPos', 'sorting', 'pid'];

    /**
     * uid (existing row) or NEW placeholder (created in this run) per `key`
     * of a `create` record, for the `@<key>` references of later records.
     *
     * @var array<string, int|string>
     */
    private array $keys = [];

    /**
     * Files of records created in this run. DataHandler does not map a NEW
     * placeholder into sys_file_reference.uid_foreign (a passthrough
     * column), so these references are written in a second pass, once the
     * records have their uids.
     *
     * @var list<array{record: array<mixed>, table: string, key: string, language: int}>
     */
    private array $deferredFiles = [];

    /**
     * Values that refer to a record created in this run, other than `pid`.
     * DataHandler processes pages before every other table, so a post's
     * categories or tags pointing at a category or tag created in the same
     * run were dropped: no MM row, a count of 0. They are written in a
     * second pass, once every record has its uid.
     *
     * @var list<array{table: string, id: int|string, field: string, value: string}>
     */
    private array $deferredRelations = [];

    /**
     * "table:uid" of created records that name their own uid.
     *
     * @var array<string, bool>
     */
    private array $fixedUids = [];

    /** @var array<string, int> */
    private array $counts = ['updated' => 0, 'created' => 0, 'hidden' => 0, 'deleted' => 0, 'unchanged' => 0, 'skipped' => 0, 'files' => 0];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TcaSchemaFactory $tcaSchemaFactory,
        private readonly StorageRepository $storageRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('payload', InputArgument::REQUIRED, 'Payload path (EXT:… or relative to the project)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change, write nothing')
            ->addOption('only', null, InputOption::VALUE_REQUIRED, 'Only these records, e.g. tt_content:12,pages:4')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Write even where current values differ from expect')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow running in the Production context')
            ->addOption('keys-file', null, InputOption::VALUE_REQUIRED, 'After a real run, write the uid of every `key` of a create record to this JSON file (for a command that wraps this one)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Refusing to write content in the Production context. Pass --allow-production if you mean it.');
            return Command::FAILURE;
        }

        // Seeders call the same command twice in one process (create, then link).
        // Deferred work and NEW ids belong to a single DataHandler pass.
        $this->keys = $this->deferredFiles = $this->deferredRelations = $this->fixedUids = [];
        $this->counts = array_fill_keys(array_keys($this->counts), 0);
        $argument = $input->getArgument('payload');
        $path = GeneralUtility::getFileAbsFileName(is_string($argument) ? $argument : '');
        $payload = $path !== '' && is_file($path) ? json_decode((string)file_get_contents($path), true) : null;
        if (!is_array($payload) || !is_array($payload['records'] ?? null)) {
            $io->error('No readable payload with a "records" list.');
            return Command::FAILURE;
        }
        $dryRun = (bool)$input->getOption('dry-run');
        $force = (bool)$input->getOption('force');
        $onlyOption = $input->getOption('only');
        $only = is_string($onlyOption) && $onlyOption !== '' ? array_map('trim', explode(',', $onlyOption)) : [];

        Bootstrap::initializeBackendAuthentication();
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof CommandLineUserAuthentication) {
            $io->error('No CLI backend user available.');
            return Command::FAILURE;
        }
        // Explicitly live; DataHandler would otherwise inherit the CLI user's workspace.
        // In this process only: setWorkspace() would also store it on the shared command-line user, which every other command-line process starts in.
        $backendUser->setTemporaryWorkspace(0);

        $dataMap = [];
        $commandMap = [];
        foreach ($payload['records'] as $index => $record) {
            if (!is_array($record)) {
                continue;
            }
            $table = $this->text($record['table'] ?? '');
            $uid = (int)$this->scalar($record['uid'] ?? 0);
            if ($only !== [] && !in_array($table . ':' . $uid, $only, true)) {
                continue;
            }
            if ($table === '' || !$this->tcaSchemaFactory->has($table)) {
                $io->warning(sprintf('Record %s: unknown table "%s".', (string)$index, $table));
                $this->counts['skipped']++;
                continue;
            }
            $this->planRecord($record, $table, $uid, $force, $dataMap, $commandMap, $io, $dryRun);
        }

        if ($dryRun) {
            $io->success(sprintf('Dry run: %s.', $this->summary()));
            return Command::SUCCESS;
        }
        /** @var array<array-key, mixed> $created NEW placeholder => uid of the records created below */
        $created = [];
        if ($dataMap !== [] || $commandMap !== []) {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->suggestedInsertUids = $this->fixedUids;
            $dataHandler->start($dataMap, $commandMap);
            $dataHandler->process_datamap();
            $dataHandler->process_cmdmap();
            if ($dataHandler->errorLog !== []) {
                foreach ($dataHandler->errorLog as $error) {
                    $io->error($error);
                }
                return Command::FAILURE;
            }

            $created = $dataHandler->substNEWwithIDs;
            // Second pass: relations to the records created above.
            $relationDataMap = [];
            foreach ($this->deferredRelations as $deferred) {
                $id = is_string($deferred['id']) ? (int)($dataHandler->substNEWwithIDs[$deferred['id']] ?? 0) : $deferred['id'];
                if ($id <= 0) {
                    $io->warning(sprintf('%s %s was not created; its %s were skipped.', $deferred['table'], (string)$deferred['id'], $deferred['field']));
                    continue;
                }
                $relationDataMap[$deferred['table']][$id][$deferred['field']] = self::substituteNewIds($deferred['value'], $dataHandler->substNEWwithIDs);
            }
            if ($relationDataMap !== []) {
                $relationHandler = GeneralUtility::makeInstance(DataHandler::class);
                $relationHandler->start($relationDataMap, []);
                $relationHandler->process_datamap();
                if ($relationHandler->errorLog !== []) {
                    foreach ($relationHandler->errorLog as $error) {
                        $io->error($error);
                    }
                    return Command::FAILURE;
                }
            }

            // Third pass: the files of the records created above.
            $fileDataMap = [];
            $fileCommandMap = [];
            // Counted when the record was planned; the second pass must not count them again.
            $plannedFiles = $this->counts['files'];
            foreach ($this->deferredFiles as $deferred) {
                $createdUid = (int)($dataHandler->substNEWwithIDs[$deferred['key']] ?? 0);
                $createdRow = $createdUid > 0 ? $this->currentRow($deferred['table'], $createdUid) : null;
                if ($createdRow === null) {
                    $io->warning(sprintf('%s %s was not created; its files were skipped.', $deferred['table'], $deferred['key']));
                    continue;
                }
                $this->planFiles($deferred['record'], $deferred['table'], $createdUid, (int)$this->scalar($createdRow['pid'] ?? 0), $deferred['language'], $fileDataMap, $fileCommandMap, $io, false);
            }
            $this->counts['files'] = $plannedFiles;
            if ($fileDataMap !== []) {
                $fileHandler = GeneralUtility::makeInstance(DataHandler::class);
                $fileHandler->start($fileDataMap, $fileCommandMap);
                $fileHandler->process_datamap();
                $fileHandler->process_cmdmap();
                if ($fileHandler->errorLog !== []) {
                    foreach ($fileHandler->errorLog as $error) {
                        $io->error($error);
                    }
                    return Command::FAILURE;
                }
            }
        }
        $keysFile = $input->getOption('keys-file');
        if (is_string($keysFile) && $keysFile !== '') {
            file_put_contents($keysFile, json_encode(self::resolvedKeys($this->keys, $created), JSON_THROW_ON_ERROR));
        }
        $io->success(sprintf('%s. Flush caches next.', ucfirst($this->summary())));

        return Command::SUCCESS;
    }

    /**
     * The uid behind every create record's `key`: the matched row, or the row
     * DataHandler created for its NEW placeholder. A key whose record was not
     * created (an error) is left out.
     *
     * @param array<string, int|string> $keys
     * @param array<array-key, mixed> $substNEWwithIDs
     * @return array<string, int>
     */
    public static function resolvedKeys(array $keys, array $substNEWwithIDs): array
    {
        $resolved = [];
        foreach ($keys as $key => $target) {
            if (is_int($target)) {
                $resolved[$key] = $target;
                continue;
            }
            $uid = $substNEWwithIDs[$target] ?? null;
            if (is_int($uid) || (is_string($uid) && ctype_digit($uid))) {
                $resolved[$key] = (int)$uid;
            }
        }

        return $resolved;
    }

    /**
     * @param array<mixed> $record
     * @param array<string, array<int|string, array<string, mixed>>> $dataMap
     * @param array<string, array<int, array<string, mixed>>> $commandMap
     */
    private function planRecord(array $record, string $table, int $uid, bool $force, array &$dataMap, array &$commandMap, SymfonyStyle $io, bool $dryRun): void
    {
        $action = $this->text($record['action'] ?? 'update');
        $record['pid'] = $this->resolveReference($record['pid'] ?? 0, $io);
        $set = array_map(fn (mixed $value): mixed => $this->resolveReference($value, $io), $this->fields($record['set'] ?? null));

        if ($action === 'create') {
            $recordKey = $this->text($record['key'] ?? '');
            $match = array_map(fn (mixed $value): mixed => $this->resolveReference($value, $io), $this->fields($record['match'] ?? null));
            // A match on a row created in this very run (its parent is still
            // a NEW placeholder) cannot find anything yet.
            $matchable = array_filter($match, fn (mixed $value): bool => is_string($value) && preg_match('/^-?NEW/', $value) === 1) === [];
            $matched = $matchable ? $this->findMatch($table, $match) : null;
            if ($matched === null) {
                $key = str_starts_with($recordKey, 'NEW') ? $recordKey : 'NEW_' . substr(md5(serialize($record)), 0, 10);
                $pid = $record['pid'];
                $dataMap[$table][$key] = $this->deferNewReferences($table, $key, $this->validFields($table, $set, $io))
                    + ['pid' => is_string($pid) ? $pid : (int)$this->scalar($pid)];
                if ($uid > 0 && $this->isUidFree($table, $uid)) {
                    $dataMap[$table][$key]['uid'] = $uid;
                    $this->fixedUids[$table . ':' . $uid] = true;
                } elseif ($uid > 0) {
                    $io->warning(sprintf('%s:%d is taken; the new record gets another uid.', $table, $uid));
                }
                $language = (int)$this->scalar($set['sys_language_uid'] ?? 0);
                if ($this->fields($record['files'] ?? null) !== []) {
                    $this->deferredFiles[] = ['record' => $record, 'table' => $table, 'key' => $key, 'language' => $language];
                    foreach ($this->fields($record['files']) as $field => $files) {
                        $this->counts['files'] += is_array($files) ? count($files) : 0;
                        $io->writeln(sprintf('  %s:%s.%s: 0 file(s) → %d after creation', $table, $key, $field, is_array($files) ? count($files) : 0));
                    }
                }
                if ($recordKey !== '') {
                    $this->keys[$recordKey] = $key;
                }
                $this->counts['created']++;
                $io->writeln(sprintf('  create %s %s', $table, $key));
                return;
            }
            if ($recordKey !== '') {
                $this->keys[$recordKey] = $matched;
            }
            $uid = $matched;
        }

        $current = $uid > 0 ? $this->currentRow($table, $uid) : null;
        if ($current === null) {
            if ($action === 'delete' && $this->isDeleted($table, $uid)) {
                $this->counts['unchanged']++;
                return;
            }
            $io->warning(sprintf('%s:%d does not exist (or is deleted / not live); skipped.', $table, $uid));
            $this->counts['skipped']++;
            return;
        }

        // A row that already holds the new values was applied before: its
        // expect values are gone, which is not a conflict. The file check
        // below still runs.
        if (!$force && !$this->alreadyApplied($action, $set, $current)) {
            foreach ($this->fields($record['expect'] ?? null) as $field => $expected) {
                if (!array_key_exists($field, $current) || $this->normalise($current[$field]) !== $this->normalise($expected)) {
                    $io->warning(sprintf('%s:%d.%s changed since export; skipped (use --force to overwrite).', $table, $uid, $field));
                    $this->counts['skipped']++;
                    return;
                }
            }
        }

        if ($action === 'delete') {
            $commandMap[$table][$uid]['delete'] = 1;
            $this->counts['deleted']++;
            $io->writeln(sprintf('  delete %s:%d', $table, $uid));
            return;
        }
        if ($action === 'hide') {
            $set['hidden'] = 1;
        }

        $changes = [];
        foreach ($this->validFields($table, $set, $io) as $field => $value) {
            // An MM relation (categories, tags, authors) and an inline
            // collection (a Content Blocks Collection) keep only a count in
            // the row; compare the related uids instead.
            $currentValue = $this->isRelationListField($table, $field) ? $this->relationValue($table, $uid, $field) : ($current[$field] ?? null);
            if ($this->normalise($currentValue) !== $this->normalise($value)) {
                $changes[$field] = $value;
            }
        }
        $filesChanged = $this->planFiles($record, $table, $uid, (int)$this->scalar($current['pid'] ?? 0), (int)$this->scalar($current['sys_language_uid'] ?? 0), $dataMap, $commandMap, $io, $dryRun);

        if ($changes === [] && !$filesChanged) {
            $this->counts['unchanged']++;
            return;
        }
        if ($changes !== []) {
            $immediate = $this->deferNewReferences($table, $uid, $changes);
            if ($immediate !== []) {
                $dataMap[$table][$uid] = ($dataMap[$table][$uid] ?? []) + $immediate;
            }
            foreach ($changes as $field => $value) {
                $io->writeln(sprintf('  %s:%d.%s: "%s" → "%s"', $table, $uid, $field, $this->excerpt($current[$field] ?? ''), $this->excerpt($value)));
            }
        }
        $action === 'hide' ? $this->counts['hidden']++ : $this->counts['updated']++;
    }

    /**
     * Replaces the file references of each listed field when the files or
     * their alt texts differ from what is attached now.
     *
     * @param array<mixed> $record
     * @param array<string, array<int|string, array<string, mixed>>> $dataMap
     * @param array<string, array<int, array<string, mixed>>> $commandMap
     */
    private function planFiles(array $record, string $table, int|string $uid, int $pid, int $language, array &$dataMap, array &$commandMap, SymfonyStyle $io, bool $dryRun): bool
    {
        $changed = false;
        foreach ($this->fields($record['files'] ?? null) as $field => $files) {
            if (!is_array($files)) {
                continue;
            }
            $wanted = [];
            foreach ($files as $file) {
                if (!is_array($file)) {
                    continue;
                }
                $source = $this->text($file['source'] ?? '');
                $folder = $this->text($file['folder'] ?? '1:/content-images/');
                $wanted[] = [
                    'source' => $source,
                    'folder' => $folder,
                    'name' => basename($source),
                    'alternative' => $this->text($file['alternative'] ?? ''),
                    'title' => $this->text($file['title'] ?? ''),
                    'description' => $this->text($file['description'] ?? ''),
                ];
            }
            $existing = is_int($uid) ? $this->references($table, $uid, $field) : [];
            $same = count($existing) === count($wanted);
            foreach ($wanted as $position => $file) {
                $ref = $existing[$position] ?? null;
                if ($ref === null || $ref['name'] !== $file['name'] || $ref['alternative'] !== $file['alternative'] || $ref['title'] !== $file['title'] || $ref['description'] !== $file['description']) {
                    $same = false;
                }
                // The same name with other contents (an edited diagram without a
                // hashed name) is a change too: the import replaces the contents.
                if ($ref !== null && !$this->storedFileMatches($file['source'], $file['folder'])) {
                    $same = false;
                }
            }
            if ($same) {
                continue;
            }
            $changed = true;
            $this->counts['files'] += count($wanted);
            $io->writeln(sprintf('  %s:%s.%s: %d file(s) → %s', $table, (string)$uid, $field, count($existing), implode(', ', array_column($wanted, 'name'))));
            if ($dryRun) {
                continue;
            }

            $newKeys = [];
            foreach ($wanted as $position => $file) {
                $fileUid = $this->importFile($file['source'], $file['folder']);
                $key = sprintf('NEW_ref_%s_%s_%d', $table, is_int($uid) ? (string)$uid : $uid, $position);
                // DataHandler does not fill the parent side of a new file
                // reference from the parent's field value: without these
                // three columns the reference is stored, but belongs to nothing.
                $dataMap['sys_file_reference'][$key] = [
                    'uid_local' => $fileUid,
                    'uid_foreign' => $uid,
                    'tablenames' => $table,
                    'fieldname' => $field,
                    'pid' => $pid,
                    // A reference on a translated record is in that record's language.
                    'sys_language_uid' => $language,
                    'alternative' => $file['alternative'],
                    'title' => $file['title'],
                    'description' => $file['description'],
                ];
                $newKeys[] = $key;
            }
            $dataMap[$table][$uid][$field] = implode(',', $newKeys);
            // Old references are deleted explicitly: they are found by
            // uid_foreign, so leaving them would keep them attached.
            foreach ($existing as $ref) {
                $commandMap['sys_file_reference'][$ref['uid']]['delete'] = 1;
            }
        }

        return $changed;
    }

    private function importFile(string $source, string $folderIdentifier): int
    {
        $absolute = GeneralUtility::getFileAbsFileName($source);
        if ($absolute === '' || !is_file($absolute)) {
            throw new \RuntimeException(sprintf('Image source not found: %s', $source), 1790000101);
        }
        [$storageUid, $folderPath] = array_pad(explode(':', $folderIdentifier, 2), 2, '/');
        $storage = $this->storageRepository->findByUid((int)$storageUid);
        if ($storage === null) {
            throw new \RuntimeException(sprintf('No file storage %s', $storageUid), 1790000103);
        }
        $folderPath = '/' . trim($folderPath, '/') . '/';
        if (!$storage->hasFolder($folderPath)) {
            $parent = $storage->getRootLevelFolder(false);
            foreach (array_filter(explode('/', $folderPath)) as $segment) {
                $parent = $parent->hasFolder($segment) ? $parent->getSubfolder($segment) : $parent->createFolder($segment);
            }
        }
        $folder = $storage->getFolder($folderPath);
        $name = basename($absolute);
        // An existing file with the same name is the same image; when its
        // contents differ from the source (a diagram edited under its name),
        // the contents are replaced in place, so every reference keeps it.
        $file = $folder->hasFile($name) ? $storage->getFileInFolder($name, $folder) : null;
        if ($file === null) {
            $file = $storage->addFile($absolute, $folder, $name, DuplicationBehavior::CANCEL, false);
        } elseif ($file->getSha1() !== sha1_file($absolute)) {
            $file->setContents((string)file_get_contents($absolute));
        }

        return $file->getUid();
    }

    /** Whether the file of that name in the folder has the source's contents (true when there is none yet). */
    private function storedFileMatches(string $source, string $folderIdentifier): bool
    {
        $absolute = GeneralUtility::getFileAbsFileName($source);
        [$storageUid, $folderPath] = array_pad(explode(':', $folderIdentifier, 2), 2, '/');
        $storage = $this->storageRepository->findByUid((int)$storageUid);
        $folderPath = '/' . trim($folderPath, '/') . '/';
        if ($absolute === '' || !is_file($absolute) || $storage === null || !$storage->hasFolder($folderPath)) {
            return true;
        }
        $folder = $storage->getFolder($folderPath);
        $name = basename($absolute);
        if (!$folder->hasFile($name)) {
            return true;
        }
        $file = $storage->getFileInFolder($name, $folder);

        return $file === null || $file->getSha1() === sha1_file($absolute);
    }

    /**
     * @return list<array{uid: int, name: string, alternative: string, title: string, description: string}>
     */
    private function references(string $table, int $uid, string $field): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('sys_file_reference');
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder
            ->select('r.uid', 'r.alternative', 'r.title', 'r.description', 'f.name')
            ->from('sys_file_reference', 'r')
            ->leftJoin('r', 'sys_file', 'f', 'f.uid = r.uid_local')
            ->where(
                $queryBuilder->expr()->eq('r.tablenames', $queryBuilder->createNamedParameter($table)),
                $queryBuilder->expr()->eq('r.uid_foreign', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('r.fieldname', $queryBuilder->createNamedParameter($field)),
                $queryBuilder->expr()->eq('r.deleted', 0),
                $queryBuilder->expr()->eq('r.t3ver_wsid', 0),
            )
            ->orderBy('r.sorting_foreign')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_map(fn (array $row): array => [
            'uid' => (int)$this->scalar($row['uid'] ?? 0),
            'name' => $this->text($row['name'] ?? ''),
            'alternative' => $this->text($row['alternative'] ?? ''),
            'title' => $this->text($row['title'] ?? ''),
            'description' => $this->text($row['description'] ?? ''),
        ], array_values($rows));
    }

    /**
     * An MM field, or an inline field whose children point at their parent
     * (`foreign_field`). Setting either to a uid list relates those records;
     * the row itself only stores how many there are.
     */
    private function isRelationListField(string $table, string $field): bool
    {
        $schema = $this->tcaSchemaFactory->get($table);
        if (!$schema->hasField($field)) {
            return false;
        }
        $config = $schema->getField($field)->getConfiguration();

        return is_string($config['MM'] ?? null)
            || (($config['type'] ?? '') === 'inline' && is_string($config['foreign_field'] ?? null));
    }

    /**
     * The uids an MM or inline field relates to, in their stored order, as a
     * comma list.
     */
    private function relationValue(string $table, int $uid, string $field): string
    {
        $config = $this->tcaSchemaFactory->get($table)->getField($field)->getConfiguration();
        $relationHandler = GeneralUtility::makeInstance(RelationHandler::class);
        $foreignTable = $this->text($config['foreign_table'] ?? ($config['allowed'] ?? ''));
        $relationHandler->start('', $foreignTable, $this->text($config['MM'] ?? ''), $uid, $table, $config);

        return implode(',', array_map(fn (mixed $value): string => $this->text($value), $relationHandler->getValueArray()));
    }

    /**
     * Replaces `@<key>` (alone or in a comma list, optionally as `-@<key>`)
     * with the uid or NEW placeholder of an earlier `create` record. Only a
     * value that is nothing but such a list is touched, so text that
     * happens to contain an @ (an email address, a handle) stays as it is.
     */
    private function resolveReference(mixed $value, SymfonyStyle $io): mixed
    {
        if (!is_string($value) || !str_contains($value, '@')
            || preg_match('/^\s*-?@?[\w-]+(?:\s*,\s*-?@?[\w-]+)*\s*$/', $value) !== 1) {
            return $value;
        }
        $parts = array_map('trim', explode(',', $value));
        $resolved = [];
        foreach ($parts as $part) {
            $sign = str_starts_with($part, '-@') ? '-' : '';
            $name = ltrim($part, '-');
            if (!str_starts_with($name, '@')) {
                $resolved[] = $part;
                continue;
            }
            $target = $this->keys[substr($name, 1)] ?? null;
            if ($target === null) {
                $io->warning(sprintf('Unknown reference %s (no earlier create record with that key).', $name));
                $resolved[] = $part;
                continue;
            }
            $resolved[] = $sign . $target;
        }
        if (count($resolved) === 1 && is_numeric($resolved[0])) {
            return (int)$resolved[0];
        }

        return implode(',', $resolved);
    }

    /**
     * Takes the fields that refer to a record created in this run out of
     * $fields and keeps them for the second pass. `pid` stays: DataHandler
     * resolves a NEW parent itself.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function deferNewReferences(string $table, int|string $id, array $fields): array
    {
        $placeholders = array_values(array_filter($this->keys, is_string(...)));
        [$immediate, $deferred] = self::splitNewReferences($fields, $placeholders);
        foreach ($deferred as $field => $value) {
            $this->deferredRelations[] = ['table' => $table, 'id' => $id, 'field' => $field, 'value' => $value];
        }

        return $immediate;
    }

    /**
     * Splits fields into those DataHandler can write now and those whose
     * value names a placeholder of a record created in this run (alone or in
     * a comma list, optionally with a leading minus). Only the placeholders
     * `@<key>` references resolved to count, so text that happens to contain
     * "NEW" is never held back.
     *
     * @param array<string, mixed> $fields
     * @param list<string> $placeholders
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    public static function splitNewReferences(array $fields, array $placeholders): array
    {
        $immediate = [];
        $deferred = [];
        foreach ($fields as $field => $value) {
            $refersToNewRecord = $field !== 'pid' && is_string($value) && $placeholders !== [] && array_intersect(
                array_map(static fn (string $part): string => ltrim(trim($part), '-'), explode(',', $value)),
                $placeholders
            ) !== [];
            if ($refersToNewRecord) {
                $deferred[$field] = $value;
            } else {
                $immediate[$field] = $value;
            }
        }

        return [$immediate, $deferred];
    }

    /**
     * Replaces the NEW placeholders in a comma list with the uids DataHandler
     * gave the records, keeping a leading minus.
     *
     * @param array<array-key, mixed> $substNEWwithIDs
     */
    public static function substituteNewIds(string $value, array $substNEWwithIDs): string
    {
        $parts = [];
        foreach (explode(',', $value) as $part) {
            $part = trim($part);
            $sign = str_starts_with($part, '-') ? '-' : '';
            $name = ltrim($part, '-');
            $uid = $substNEWwithIDs[$name] ?? null;
            $parts[] = is_int($uid) || (is_string($uid) && ctype_digit($uid)) ? $sign . $uid : $part;
        }

        return implode(',', $parts);
    }

    /**
     * @param array<string, mixed> $match
     */
    private function findMatch(string $table, array $match): ?int
    {
        if ($match === []) {
            return null;
        }
        $position = self::matchPosition($match);
        unset($match['_position']);
        $schema = $this->tcaSchemaFactory->get($table);
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('uid')->from($table)->where($queryBuilder->expr()->eq('deleted', 0));
        if ($schema->isWorkspaceAware()) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('t3ver_wsid', 0));
        }
        if ($position !== null) {
            $sortBy = $schema->hasCapability(TcaSchemaCapability::SortByField) ? $schema->getCapability(TcaSchemaCapability::SortByField) : null;
            if ($sortBy instanceof SystemInternalFieldCapability) {
                $queryBuilder->orderBy($sortBy->getFieldName());
            }
            $queryBuilder->addOrderBy('uid')->setFirstResult($position - 1);
        }
        foreach ($match as $field => $value) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq($field, $queryBuilder->createNamedParameter(
                is_int($value) ? $value : $this->text($value),
                is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR
            )));
        }
        $uid = $queryBuilder->setMaxResults(1)->executeQuery()->fetchOne();

        return $uid === false ? null : (int)$this->scalar($uid);
    }

    /**
     * The 1-based `_position` of a match, null when the match names none.
     *
     * @param array<string, mixed> $match
     */
    public static function matchPosition(array $match): ?int
    {
        if (!array_key_exists('_position', $match)) {
            return null;
        }
        $position = $match['_position'];
        if (!is_int($position) || $position < 1) {
            throw new \InvalidArgumentException('A match "_position" must be an integer from 1.', 1794000301);
        }

        return $position;
    }

    /**
     * @param array<string, mixed> $set
     * @param array<string, mixed> $current
     */
    private function alreadyApplied(string $action, array $set, array $current): bool
    {
        if ($action === 'hide') {
            $set['hidden'] = 1;
        }
        if ($action === 'delete' || $set === []) {
            return false;
        }
        foreach ($set as $field => $value) {
            if (!array_key_exists($field, $current) || $this->normalise($current[$field]) !== $this->normalise($value)) {
                return false;
            }
        }

        return true;
    }

    private function isUidFree(string $table, int $uid): bool
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->count('uid')->from($table)->where(
            $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
        );

        return (int)$this->scalar($queryBuilder->executeQuery()->fetchOne()) === 0;
    }

    private function isDeleted(string $table, int $uid): bool
    {
        if ($uid <= 0) {
            return false;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->count('uid')->from($table)->where(
            $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
            $queryBuilder->expr()->eq('deleted', 1),
        );

        $count = $queryBuilder->executeQuery()->fetchOne();

        return is_numeric($count) && (int)$count > 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentRow(string $table, int $uid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $queryBuilder->select('*')->from($table)->where(
            $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
            $queryBuilder->expr()->eq('deleted', 0),
        );
        if ($this->tcaSchemaFactory->get($table)->isWorkspaceAware()) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('t3ver_wsid', 0));
        }
        $row = $queryBuilder->executeQuery()->fetchAssociative();

        return is_array($row) ? $row : null;
    }

    /**
     * Only columns the table's TCA knows (plus a few structural ones) may be set.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function validFields(string $table, array $fields, SymfonyStyle $io): array
    {
        $schema = $this->tcaSchemaFactory->get($table);
        $valid = [];
        foreach ($fields as $field => $value) {
            if ($schema->hasField($field) || in_array($field, self::EXTRA_COLUMNS, true)) {
                $valid[$field] = $value;
            } else {
                $io->warning(sprintf('%s has no field "%s"; ignored.', $table, $field));
            }
        }

        return $valid;
    }

    private function normalise(mixed $value): string
    {
        $text = is_scalar($value) ? (string)$value : '';

        // The RTE transformation rewrites whitespace between tags and lines,
        // so a stored text can differ from its payload only in whitespace.
        return trim((string)preg_replace(['/>\s+</u', '/\s+/u'], ['><', ' '], $text));
    }

    private function excerpt(mixed $value): string
    {
        return mb_strimwidth(str_replace("\n", ' ', $this->normalise($value)), 0, 70, '…');
    }

    private function summary(): string
    {
        return implode(', ', array_map(static fn (string $key, int $count): string => $count . ' ' . $key, array_keys($this->counts), $this->counts));
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $fields = [];
        foreach ($value as $key => $item) {
            $fields[(string)$key] = $item;
        }

        return $fields;
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }

    private function scalar(mixed $value): int|float|string|bool
    {
        return is_scalar($value) ? $value : 0;
    }
}
