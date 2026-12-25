<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Features\Downloads\SampleFiles;

/**
 * The downloads of the Desiderio site, after
 * `sitepackage:seed-developer-tools --feature=downloads` created the pages:
 *
 * - a file storage of EXT:secure_downloads in var/member-downloads. The folder
 *   is outside the document root, so no address of the web server leads to it.
 * - the sample files with titles in every language,
 * - one file collection per folder, and the lists that show them,
 * - the group "Project team", the only one that sees the team list,
 * - a cache lifetime of one day for the member page, which limits its links.
 *
 * Pages, elements and groups are found by slug, marker and title: their uids
 * differ between installations. A second run changes nothing. The command
 * deletes nothing.
 */
#[AsCommand(name: 'sitepackage:seed-downloads', description: 'Create the protected file storage, the sample files and the lists of /desiderio/extensions/downloads.')]
final class SeedDownloadsCommand extends Command
{
    private const string RECORDS_SLUG = '/desiderio/extensions/downloads/records';
    private const string MEMBERS_SLUG = '/desiderio/extensions/downloads/members';
    /** One day, in seconds. */
    private const string CACHE_LIFETIME = '86400';
    private const string USER_FOLDER_SLUG = '/website-users';
    private const string GROUP = 'Project team';
    private const string STORAGE = 'Member downloads (protected)';
    private const string STORAGE_DIRECTORY = 'member-downloads';
    /** Folder of the sample files => content element and file collection title. */
    private const array LISTS = [
        'public' => ['downloadspublic:files', 'Downloads for everybody'],
        'checklists' => ['downloadspublic:checklists', 'Editorial checklists'],
        'templates' => ['downloadspublic:templates', 'Planning templates'],
        'members' => ['downloadsmembers:members', 'Downloads for members'],
        'workshops' => ['downloadsmembers:workshops', 'Workshops for members'],
        'meetings' => ['downloadsmembers:meetings', 'Meeting templates for members'],
        'team' => ['downloadsmembers:team', 'Downloads for the project team'],
    ];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly StorageRepository $storages,
        private readonly SiteFinder $sites,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be created; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $records = $this->uid('pages', ['slug' => self::RECORDS_SLUG, 'sys_language_uid' => 0]);
        $users = $this->uid('pages', ['slug' => self::USER_FOLDER_SLUG, 'sys_language_uid' => 0]);
        if ($records === null) {
            $io->error('Run sitepackage:seed-developer-tools --feature=downloads first: it creates the pages.');
            return Command::FAILURE;
        }
        if ($users === null) {
            $io->error('Run desiderio:login:seed-pages first: it creates the folder "Website users".');
            return Command::FAILURE;
        }
        $storageUid = $this->uid('sys_file_storage', ['name' => self::STORAGE, 'driver' => 'sdl']);
        $group = $this->uid('fe_groups', ['pid' => $users, 'title' => self::GROUP]);
        if ($input->getOption('dry-run') === true) {
            $io->listing([
                sprintf('File storage "%s": %s', self::STORAGE, $storageUid === null ? 'would be created' : 'exists'),
                sprintf('User group "%s": %s', self::GROUP, $group === null ? 'would be created' : 'exists'),
                sprintf('%d sample files would be checked.', count(SampleFiles::all())),
            ]);
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        GeneralUtility::mkdir_deep(Environment::getVarPath() . '/' . self::STORAGE_DIRECTORY);
        $storageUid ??= $this->createStorage();
        $group ??= $this->create('fe_groups', ['pid' => $users, 'title' => self::GROUP, 'description' => 'sitepackage:seed-downloads']);
        // TYPO3 reads the storages once and remembers them, so this comes after the new one.
        $default = $this->storages->getDefaultStorage();
        if ($default === null) {
            $io->error('There is no default file storage.');
            return Command::FAILURE;
        }
        $protected = $this->storages->getStorageObject((string)$storageUid);
        $languages = $this->languages($records);

        $folders = [];
        foreach (self::LISTS as $key => $_) {
            $publicFolder = SampleFiles::PUBLIC_FOLDERS[$key] ?? null;
            $folders[$key] = $publicFolder === null ? [$protected, $key] : [$default, $publicFolder];
        }
        $changes = 0;
        foreach (SampleFiles::all() as $sample) {
            [$storage, $folder] = $folders[$sample['folder']];
            [$file, $changed] = $this->file($storage, $folder, $sample['path'], $sample['file']);
            $changes += (int)$changed;
            foreach ($languages as $languageId => $code) {
                $changes += $this->metadata($file->getUid(), $languageId, ['title' => $sample['title'][$code], 'description' => $sample['description'][$code]]);
            }
        }
        foreach (self::LISTS as $key => [$marker, $title]) {
            [$storage, $folder] = $folders[$key];
            $identifier = $storage->getUid() . ':/' . $folder . '/';
            $collection = $this->uid('sys_file_collection', ['pid' => $records, 'title' => $title])
                ?? $this->create('sys_file_collection', ['pid' => $records, 'title' => $title, 'type' => 'folder', 'folder_identifier' => $identifier]);
            $fields = ['file_collections' => (string)$collection] + ($key === 'team' ? ['fe_group' => (string)$group] : []);
            $changes += $this->elements(DeveloperToolsPayload::MARKER_PREFIX . $marker, $fields);
        }
        // A link lives as long as its page may stay in the cache, plus an hour.
        $page = $this->uid('pages', ['slug' => self::MEMBERS_SLUG, 'sys_language_uid' => 0]);
        if ($page !== null) {
            $changes += $this->update('pages', $page, ['cache_timeout' => self::CACHE_LIFETIME]);
        }
        $io->success(sprintf('The downloads are ready. %d files or records changed.', $changes));

        return Command::SUCCESS;
    }

    private function createStorage(): int
    {
        return $this->create('sys_file_storage', [
            'pid' => 0,
            'name' => self::STORAGE,
            'description' => 'Outside the document root. EXT:secure_downloads hands the files out (sitepackage:seed-downloads).',
            'driver' => 'sdl',
            'is_browsable' => 1,
            'is_writable' => 1,
            'is_online' => 1,
            'is_public' => 0,
            'configuration' => ['data' => ['sDEF' => ['lDEF' => [
                'basePath' => ['vDEF' => PathUtility::getRelativePath(Environment::getPublicPath(), Environment::getVarPath()) . self::STORAGE_DIRECTORY . '/'],
                'pathType' => ['vDEF' => 'relative'],
                'caseSensitive' => ['vDEF' => '1'],
            ]]]],
        ]);
    }

    /**
     * @return array{File, bool} The file, and whether it was written
     */
    private function file(ResourceStorage $storage, string $folderName, string $path, string $name): array
    {
        $storage->setEvaluatePermissions(false);
        $root = $storage->getRootLevelFolder(false);
        $folder = $root->hasFolder($folderName) ? $root->getSubfolder($folderName) : $storage->createFolder($folderName, $root);
        if ($folder->hasFile($name)) {
            $file = $storage->getFile($folder->getIdentifier() . $name);
            if ($file instanceof File && $file->getSha1() === sha1_file($path)) {
                return [$file, false];
            }
        }
        // addFile() moves its source, so it gets a copy.
        $copy = GeneralUtility::tempnam('download');
        copy($path, $copy);

        return [$storage->addFile($copy, $folder, $name, DuplicationBehavior::REPLACE), true];
    }

    /**
     * @param non-empty-array<string, string> $fields
     * @return int<0, 1> 1 when something changed
     */
    private function metadata(int $file, int $languageId, array $fields): int
    {
        $original = $this->uid('sys_file_metadata', ['file' => $file, 'sys_language_uid' => 0]);
        if ($original === null) {
            throw new \RuntimeException(sprintf('File %d has no metadata record.', $file), 1797760022);
        }
        $uid = $languageId === 0 ? $original : $this->uid('sys_file_metadata', ['l10n_parent' => $original, 'sys_language_uid' => $languageId]);
        if ($uid === null) {
            $this->create('sys_file_metadata', ['pid' => 0, 'file' => $file, 'sys_language_uid' => $languageId, 'l10n_parent' => $original] + $fields);
            return 1;
        }

        return $this->update('sys_file_metadata', $uid, $fields);
    }

    /**
     * The element of a block and its translations.
     *
     * @param non-empty-array<string, string> $fields
     */
    private function elements(string $marker, array $fields): int
    {
        $query = $this->query('tt_content');
        $uids = $query->select('uid')->from('tt_content')->where(
            $query->expr()->eq('rowDescription', $query->createNamedParameter($marker)),
            $query->expr()->eq('t3ver_wsid', 0),
        )->executeQuery()->fetchFirstColumn();
        $changes = 0;
        foreach ($uids as $uid) {
            $changes += $this->update('tt_content', (int)$uid, $fields);
        }

        return $changes;
    }

    /**
     * @param non-empty-array<string, string> $fields
     * @return int<0, 1> 1 when something changed
     */
    private function update(string $table, int $uid, array $fields): int
    {
        $row = $this->pool->getConnectionForTable($table)->select(array_keys($fields), $table, ['uid' => $uid])->fetchAssociative();
        $changed = array_filter($fields, static fn(string $value, string $field): bool => (string)($row[$field] ?? '') !== $value, ARRAY_FILTER_USE_BOTH);
        if ($changed === []) {
            return 0;
        }
        $this->write([$table => [$uid => $changed]]);

        return 1;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function create(string $table, array $fields): int
    {
        $id = 'NEW' . bin2hex(random_bytes(8));
        $uid = $this->write([$table => [$id => $fields]])->substNEWwithIDs[$id] ?? null;
        if (!is_numeric($uid)) {
            throw new \RuntimeException(sprintf('No %s record was created.', $table), 1797760023);
        }

        return (int)$uid;
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     */
    private function write(array $data): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog), 1797760024);
        }

        return $handler;
    }

    /**
     * @return array<int, string> Language id => language code of the texts
     */
    private function languages(int $page): array
    {
        $languages = [];
        foreach ($this->sites->getSiteByPageId($page)->getAllLanguages() as $language) {
            $code = $language->getLocale()->getLanguageCode();
            if (in_array($code, ['en', 'de', 'zh', 'hu'], true)) {
                $languages[$language->getLanguageId()] = $code;
            }
        }
        ksort($languages);

        return $languages;
    }

    /**
     * @param non-empty-array<string, int|string> $identity
     */
    private function uid(string $table, array $identity): ?int
    {
        $query = $this->query($table);
        $query->select('uid')->from($table)->orderBy('uid')->setMaxResults(1);
        foreach ($identity as $column => $value) {
            $query->andWhere($query->expr()->eq($column, $query->createNamedParameter($value, is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR)));
        }
        $uid = $query->executeQuery()->fetchOne();

        return is_numeric($uid) ? (int)$uid : null;
    }

    private function query(string $table): QueryBuilder
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $query;
    }
}
