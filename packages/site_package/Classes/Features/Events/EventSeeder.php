<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Events;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\RelationHandler;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Writes SampleRecord objects into one folder through DataHandler.
 *
 * Records are found again by what they are: slug and folder, or position below
 * their event. Only differences are written, so a second run writes nothing.
 * In dry-run mode nothing is written at all and only the first level of
 * changes is counted.
 */
final class EventSeeder
{
    private const string IMAGES = 'EXT:desiderio/Resources/Public/Styleguide/';
    private const string IMAGE_FOLDER = 'events';

    /** @var array<string, int|string> "table:key" => uid or NEW placeholder */
    private array $uids = [];

    /** @var array<string, array<int|string, array<string, mixed>>> */
    private array $data = [];

    /** @var array<string, array<int, array<string, mixed>>> */
    private array $commands = [];

    private int $written = 0;
    private int $deleted = 0;
    private int $folder = 0;
    private bool $dryRun = false;

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly StorageRepository $storages,
    ) {}

    /**
     * @param array<string, int> $languages Language code => uid, without English.
     * @return array{written: int, deleted: int}
     */
    public function seed(SampleEvents $samples, int $folder, array $languages, int $member, bool $dryRun): array
    {
        $this->folder = $folder;
        $this->dryRun = $dryRun;

        $events = $samples->events();
        foreach ([$samples->masterData(), $events] as $records) {
            foreach ($records as $record) {
                $this->uids[$record->reference()] = $this->find($record) ?? self::placeholder($record->reference());
            }
            foreach ($records as $record) {
                $this->write($record, $this->uids[$record->reference()]);
            }
            $this->flush();
            foreach ($languages as $uid) {
                foreach ($records as $record) {
                    $this->localize($record->table, $this->uids[$record->reference()], $uid);
                }
            }
            $this->flush();
            foreach ($languages as $code => $uid) {
                foreach ($records as $record) {
                    $this->translate($record, $this->uids[$record->reference()], $code, $uid);
                }
            }
            $this->flush();
        }
        $this->registrations($samples, $events, $member);
        $this->flush();
        $this->deleteObsolete($events);
        $this->flush();

        return ['written' => $this->written, 'deleted' => $this->deleted];
    }

    private function find(SampleRecord $record): ?int
    {
        foreach ($this->rows($record->table, ['pid' => $this->folder, 'sys_language_uid' => 0]) as $row) {
            if (self::isSlug((string)$row['slug'], $record->slug())) {
                return (int)$row['uid'];
            }
        }

        return null;
    }

    /**
     * TYPO3 appends a number when another record of the site has the slug already.
     */
    private static function isSlug(string $stored, string $wanted): bool
    {
        return $stored === $wanted || preg_match('/^' . preg_quote($wanted, '/') . '-\d+$/', $stored) === 1;
    }

    private function write(SampleRecord $record, int|string $uid): void
    {
        $fields = [];
        foreach ($record->defaultFields() as $field => $value) {
            $fields[$field] = is_array($value) ? implode(',', array_map(fn(string $key): string => (string)$this->uids[$key], $value)) : $value;
        }
        foreach ($record->files as $field => $path) {
            $reference = $this->fileReference($record, $uid, $field, $path);
            if ($reference !== null) {
                $fields[$field] = $reference;
            }
        }
        foreach ($record->children as $field => $children) {
            $list = $this->children($record, $uid, $field, $children);
            if ($list !== null) {
                $fields[$field] = $list;
            }
        }
        $changed = is_int($uid) ? $this->changes($record->table, $uid, $fields) : ['pid' => $this->folder] + $fields;
        if ($changed !== []) {
            $this->data[$record->table][$uid] = $changed;
        }
    }

    /**
     * Writes the inline records of a field and returns the new list when a
     * record was added or is left over.
     *
     * @param list<SampleRecord> $children
     */
    private function children(SampleRecord $parent, int|string $parentUid, string $field, array $children): ?string
    {
        $existing = is_int($parentUid) ? $this->related($parent->table, $parentUid, $field) : [];
        $uids = [];
        foreach ($children as $position => $child) {
            $uid = $existing[$position] ?? self::placeholder($parent->reference() . $parentUid . $field . $position);
            $uids[] = $uid;
            $this->write($child, $uid);
        }
        foreach (array_slice($existing, count($children)) as $uid) {
            $this->commands[$children[0]->table ?? $this->childTable($parent->table, $field)][$uid]['delete'] = 1;
        }

        return $uids === $existing ? null : implode(',', $uids);
    }

    private function localize(string $table, int|string $uid, int $language): void
    {
        if (is_int($uid) && $this->translation($table, $uid, $language) === null) {
            $this->commands[$table][$uid]['localize'] = $language;
            // One command per record and run: the next language needs the next run of DataHandler.
            $this->flush();
        }
    }

    private function translate(SampleRecord $record, int|string $uid, string $code, int $language): void
    {
        $translation = is_int($uid) ? $this->translation($record->table, $uid, $language) : null;
        if ($translation === null) {
            return;
        }
        $fields = $record->translatedFields($code);
        $changed = $this->changes($record->table, $translation, $fields);
        // TYPO3 hides a localised content element until somebody has translated it.
        $hidden = $GLOBALS['TCA'][$record->table]['ctrl']['enablecolumns']['disabled'] ?? null;
        if (is_string($hidden)) {
            $changed += $this->changes($record->table, $translation, [$hidden => 0]);
        }
        // A field that otherwise follows the original needs to say that it has its own text.
        $columns = $GLOBALS['TCA'][$record->table]['columns'] ?? [];
        $row = $this->rows($record->table, ['uid' => $translation])[0] ?? [];
        $state = json_decode((string)($row['l10n_state'] ?? ''), true);
        foreach (array_keys($fields) as $field) {
            if (($columns[$field]['config']['behaviour']['allowLanguageSynchronization'] ?? false) === true && (is_array($state) ? $state[$field] ?? '' : '') !== 'custom') {
                $changed['l10n_state'][$field] = 'custom';
                $changed[$field] = $fields[$field];
            }
        }
        if ($changed !== []) {
            $this->data[$record->table][$translation] = $changed;
        }
        foreach ($record->children as $field => $children) {
            $uids = is_int($uid) ? $this->related($record->table, $uid, $field) : [];
            foreach ($children as $position => $child) {
                if (isset($uids[$position])) {
                    if ($this->translation($child->table, $uids[$position], $language) === null && !$this->dryRun) {
                        $this->commands[$record->table][$translation]['inlineLocalizeSynchronize'] = ['field' => $field, 'language' => $language, 'action' => 'synchronize'];
                        $this->flush();
                    }
                    $this->translate($child, $uids[$position], $code, $language);
                }
            }
        }
    }

    /**
     * @param list<SampleRecord> $events
     */
    private function registrations(SampleEvents $samples, array $events, int $member): void
    {
        $options = [];
        $formFields = [];
        foreach ($events as $event) {
            $uid = $this->uids[$event->reference()];
            $options[$event->key] = is_int($uid) ? $this->related($event->table, $uid, 'price_options') : [];
            $formFields[$event->key] = is_int($uid) ? $this->related($event->table, $uid, 'registration_fields') : [];
        }
        foreach ($samples->registrations() as $entry) {
            $event = $this->uids[SampleEvents::EVENT . ':' . $entry['event']];
            if (!is_int($event) || ($entry['member'] && $member === 0)) {
                continue;
            }
            $fields = $entry['fields'] + [
                'event' => $event,
                'fe_user' => $entry['member'] ? $member : 0,
                'price_option' => $entry['price'] === null ? 0 : $options[$entry['event']][$entry['price']] ?? 0,
            ];
            $existing = array_map(static fn(array $row): int => (int)$row['uid'], $this->rows(SampleEvents::REGISTRATION, [
                'pid' => $this->folder,
                'event' => $event,
                'email' => $fields['email'],
                'registration_date' => $fields['registration_date'],
            ]));
            $main = $existing[0] ?? self::placeholder($entry['event'] . $fields['email']);
            // EXT:sf_event_mgt stores every further person as a registration of its own.
            for ($person = 0; $person < $entry['people']; $person++) {
                $uid = $existing[$person] ?? ($person === 0 ? $main : $main . 'P' . $person);
                $row = $fields + ['amount_of_registrations' => $person === 0 ? $entry['people'] : 1, 'main_registration' => $person === 0 ? 0 : $main];
                if ($person === 0 && $entry['answer'] !== null && isset($formFields[$entry['event']][0])) {
                    $row += $this->answer($uid, $formFields[$entry['event']][0], $entry['answer']);
                }
                $changed = is_int($uid) ? $this->changes(SampleEvents::REGISTRATION, $uid, $row) : ['pid' => $this->folder] + $row;
                if ($changed !== []) {
                    $this->data[SampleEvents::REGISTRATION][$uid] = $changed;
                }
            }
        }
    }

    /**
     * The answer to the first custom field of the form.
     *
     * @return array{field_values?: string}
     */
    private function answer(int|string $registration, int $field, string $value): array
    {
        $table = 'tx_sfeventmgt_domain_model_registration_fieldvalue';
        $existing = is_int($registration) ? $this->related(SampleEvents::REGISTRATION, $registration, 'field_values') : [];
        $row = ['field' => $field, 'value' => $value, 'value_type' => 0];
        if ($existing !== []) {
            $changed = $this->changes($table, $existing[0], $row);
            if ($changed !== []) {
                $this->data[$table][$existing[0]] = $changed;
            }

            return [];
        }
        $uid = self::placeholder('answer' . $registration);
        $this->data[$table][$uid] = ['pid' => $this->folder] + $row;

        return ['field_values' => $uid];
    }

    /**
     * @param list<SampleRecord> $events
     */
    private function deleteObsolete(array $events): void
    {
        $slugs = array_map(static fn(SampleRecord $event): mixed => $event->fields['slug'], $events);
        foreach ($this->rows(SampleEvents::EVENT, ['pid' => $this->folder, 'rowDescription' => SampleEvents::MARKER, 'sys_language_uid' => 0]) as $row) {
            if (!in_array($row['slug'], $slugs, true)) {
                $this->commands[SampleEvents::EVENT][(int)$row['uid']]['delete'] = 1;
            }
        }
    }

    private function fileReference(SampleRecord $record, int|string $uid, string $field, string $path): ?string
    {
        $name = basename($path);
        foreach (is_int($uid) ? $this->related($record->table, $uid, $field) : [] as $reference) {
            $file = $this->rows('sys_file_reference', ['uid' => $reference])[0]['uid_local'] ?? 0;
            if (($this->rows('sys_file', ['uid' => $file])[0]['name'] ?? '') === $name) {
                return null;
            }
        }
        if ($this->dryRun) {
            return 'NEWfile';
        }
        $reference = self::placeholder('file' . $record->reference() . $field);
        $this->data['sys_file_reference'][$reference] = ['pid' => $this->folder, 'uid_local' => $this->file($path)->getUid()];

        return $reference;
    }

    private function file(string $path): File
    {
        $storage = $this->storages->getDefaultStorage() ?? throw new \RuntimeException('There is no default file storage.', 1797850003);
        $root = $storage->getRootLevelFolder(false);
        $folder = $root->hasFolder(self::IMAGE_FOLDER) ? $root->getSubfolder(self::IMAGE_FOLDER) : $root->createFolder(self::IMAGE_FOLDER);
        $name = basename($path);
        if (!$folder->hasFile($name)) {
            // addFile() moves its source: hand it a copy.
            $copy = GeneralUtility::tempnam('events_');
            copy(GeneralUtility::getFileAbsFileName(self::IMAGES . $path), $copy);
            $storage->addFile($copy, $folder, $name, DuplicationBehavior::REPLACE);
        }
        $file = $storage->getFileInFolder($name, $folder);

        return $file instanceof File ? $file : throw new \RuntimeException(sprintf('%s was not imported.', $name), 1797850004);
    }

    /**
     * The fields whose value differs from the database.
     *
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private function changes(string $table, int $uid, array $fields): array
    {
        $row = $this->rows($table, ['uid' => $uid])[0] ?? [];
        $columns = $GLOBALS['TCA'][$table]['columns'] ?? [];

        return array_filter($fields, function (mixed $value, string $field) use ($table, $uid, $row, $columns): bool {
            $type = $columns[$field]['config']['type'] ?? '';
            if (in_array($type, ['inline', 'file'], true)) {
                return true;
            }
            if ($type === 'category' || ($type === 'group' && isset($columns[$field]['config']['MM']))) {
                return implode(',', $this->related($table, $uid, $field)) !== $value;
            }
            $current = $row[$field] ?? '';
            if ($type === 'slug') {
                return !self::isSlug((string)$current, (string)$value);
            }
            if (is_numeric($value) && is_numeric($current)) {
                return (float)$value !== (float)$current;
            }

            return self::normalize((string)$current) !== self::normalize((string)$value);
        }, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Rich text comes back with line breaks and encoded characters.
     */
    private static function normalize(string $text): string
    {
        return trim((string)preg_replace('~\s*(</?(?:p|h3|ul|li)>)\s*~', '$1', html_entity_decode(str_replace("\r\n", "\n", $text), ENT_QUOTES | ENT_HTML5)));
    }

    /**
     * @return list<int>
     */
    private function related(string $table, int $uid, string $field): array
    {
        $config = $GLOBALS['TCA'][$table]['columns'][$field]['config'] ?? [];
        // "allowed" names tables for a group field, file types for a file field.
        $tables = ($config['type'] ?? '') === 'group' ? $config['allowed'] ?? '' : $config['foreign_table'] ?? '';
        $value = $this->rows($table, ['uid' => $uid])[0][$field] ?? '';
        $relations = GeneralUtility::makeInstance(RelationHandler::class);
        $relations->start((string)$value, (string)$tables, (string)($config['MM'] ?? ''), $uid, $table, ['foreign_table' => $this->childTable($table, $field)] + $config);

        return array_map(static fn(array $item): int => (int)$item['id'], array_values($relations->itemArray));
    }

    private function childTable(string $table, string $field): string
    {
        return (string)($GLOBALS['TCA'][$table]['columns'][$field]['config']['foreign_table'] ?? '');
    }

    private function translation(string $table, int $uid, int $language): ?int
    {
        $parent = (string)($GLOBALS['TCA'][$table]['ctrl']['transOrigPointerField'] ?? 'l10n_parent');
        $row = $this->rows($table, [$parent => $uid, 'sys_language_uid' => $language])[0] ?? null;

        return $row === null ? null : (int)$row['uid'];
    }

    /**
     * @param array<string, mixed> $where
     * @return list<array<string, mixed>>
     */
    private function rows(string $table, array $where): array
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll();
        if (isset($GLOBALS['TCA'][$table]['ctrl']['delete'])) {
            $query->getRestrictions()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        }
        $conditions = [];
        foreach ($where as $field => $value) {
            $conditions[] = $query->expr()->eq($field, $query->createNamedParameter($value, is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR));
        }

        return $query->select('*')->from($table)->where(...$conditions)->orderBy('uid')->executeQuery()->fetchAllAssociative();
    }

    private function flush(): void
    {
        $this->written += array_sum(array_map(count(...), $this->data));
        foreach ($this->commands as $records) {
            foreach ($records as $command) {
                $this->deleted += isset($command['delete']) ? 1 : 0;
                $this->written += isset($command['delete']) ? 0 : 1;
            }
        }
        if (($this->data !== [] || $this->commands !== []) && !$this->dryRun) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start($this->data, $this->commands);
            $handler->process_datamap();
            $handler->process_cmdmap();
            if ($handler->errorLog !== []) {
                throw new \RuntimeException(implode("\n", $handler->errorLog), 1797850005);
            }
            foreach ($this->uids as $reference => $uid) {
                $this->uids[$reference] = $handler->substNEWwithIDs[$uid] ?? $uid;
            }
        }
        $this->data = [];
        $this->commands = [];
    }

    private static function placeholder(string $key): string
    {
        return 'NEW' . md5($key);
    }
}
