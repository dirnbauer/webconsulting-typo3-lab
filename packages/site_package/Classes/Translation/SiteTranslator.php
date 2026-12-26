<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Translation;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\DataHandling\Model\CorrelationId;
use TYPO3\CMS\Core\DataHandling\TableColumnType;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Schema\Capability\FieldCapability;
use TYPO3\CMS\Core\Schema\Capability\LanguageAwareSchemaCapability;
use TYPO3\CMS\Core\Schema\Capability\TcaSchemaCapability;
use TYPO3\CMS\Core\Schema\Field\FieldTypeInterface;
use TYPO3\CMS\Core\Schema\TcaSchema;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Redirects\Service\SlugService;
use Webconsulting\SitePackage\ContentAudit\ContentCollector;
use Webconsulting\SitePackage\ContentAudit\FieldRole;

/**
 * Translates a site's pages, content elements and records into one language
 * from a translation memory.
 *
 * Every translation is created the way an editor's "Translate" button creates
 * it: DataHandler `localize` in connected mode, which also localizes Content
 * Blocks collections and file references with the wiring the frontend overlay
 * needs. Then the text fields are filled from the memory. Fields that hold
 * identifiers (icons, variants, anchors) keep the source value.
 *
 * Re-running is idempotent: existing translations are updated in place and
 * only fields whose value differs are written. Only live rows are read or
 * written (workspace 0); drafts in a workspace are never touched.
 */
final class SiteTranslator
{
    private const CONTENT_DOKTYPES_WITHOUT_CONTENT = [199, 254, 255];

    private TranslationMemory $memory;
    private TranslationScope $scope;
    private int $language = 0;
    private bool $dryRun = true;

    /** @var array<string, array{source: string, role: string, where: array<string, true>}> normalised source => report */
    private array $missing = [];

    /** @var array<string, array<string, string>> table.field => text => where */
    private array $copied = [];

    /** @var array<string, array<int|string, array<string, mixed>>> */
    private array $dataMap = [];

    /**
     * Fields whose children a translation lacks, per record.
     *
     * @var array<string, array<int, list<string>>>
     */
    private array $syncFields = [];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var array<string, list<string>> */
    private array $columnNames = [];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TcaSchemaFactory $tcaSchemaFactory,
        private readonly ContentCollector $collector,
        private readonly StorageRepository $storageRepository,
    ) {
        // Replaced at the start of every translate() call.
        $this->memory = new TranslationMemory('');
        $this->scope = new TranslationScope();
    }

    /**
     * @param list<int> $otherRoots roots of other sites inside this tree, left out
     * @param TranslationFilter|null $filter restrict the run to some pages and record kinds
     */
    public function translate(
        int $root,
        array $otherRoots,
        int $language,
        string $languageCode,
        TranslationMemory $memory,
        TranslationScope $scope,
        bool $dryRun,
        ?TranslationFilter $filter = null,
    ): TranslationResult {
        $filter ??= new TranslationFilter();
        $this->memory = $memory;
        $this->scope = $scope;
        $this->language = $language;
        $this->dryRun = $dryRun;
        $this->missing = [];
        $this->copied = [];
        $this->dataMap = [];
        $this->syncFields = [];
        $this->counts = ['pagesLocalized' => 0, 'recordsLocalized' => 0, 'childrenSynchronized' => 0, 'fieldsUpdated' => 0, 'recordsUpdated' => 0];

        [$pages, $records] = $this->units($root, $otherRoots, $languageCode, $filter);

        // 1. Create what does not exist yet: pages first, their content second.
        $newPages = [];
        $localize = [];
        foreach ($pages as $page) {
            if ($this->translationUid('pages', $page['uid']) === null) {
                $newPages[] = $page['uid'];
                $localize['pages'][$page['uid']] = ['localize' => $language];
            }
        }
        $this->counts['pagesLocalized'] = count($newPages);
        if (!$dryRun) {
            $this->processCommands($localize);
        }
        $localize = [];
        foreach ($records as [$table, $uid]) {
            if ($this->translationUid($table, $uid) === null) {
                $localize[$table][$uid] = ['localize' => $language];
                $this->counts['recordsLocalized']++;
            }
        }
        if (!$dryRun) {
            $this->processCommands($localize);
        }

        // 2. Children added to a source after its translation was made.
        foreach ($records as [$table, $uid]) {
            $this->planRecord($table, $uid, true);
        }
        foreach ($pages as $page) {
            $this->planPage($page['uid'], in_array($page['uid'], $newPages, true), true);
        }
        if (!$dryRun) {
            foreach (self::synchronizeRounds($this->syncFields, $language) as $commands) {
                $this->processCommands($commands);
            }
        }

        // 3. Fill every translation from the memory.
        $this->dataMap = [];
        $this->missing = [];
        $this->copied = [];
        foreach ($pages as $page) {
            $this->planPage($page['uid'], in_array($page['uid'], $newPages, true), false);
        }
        foreach ($records as [$table, $uid]) {
            $this->planRecord($table, $uid, false);
        }
        foreach ($this->dataMap as $rows) {
            $this->counts['recordsUpdated'] += count($rows);
            foreach ($rows as $fields) {
                $this->counts['fieldsUpdated'] += count($fields);
            }
        }
        if (!$dryRun && $this->dataMap !== []) {
            $dataHandler = $this->dataHandler();
            // Translations mirror the stored source HTML; running the RTE
            // transformation again would change it on every run.
            $dataHandler->dontProcessTransformations = true;
            $dataHandler->start($this->dataMap, [], correlationId: self::correlationId());
            $dataHandler->process_datamap();
            $this->assertNoErrors($dataHandler, 'write translations');
        }

        $missing = [];
        foreach ($this->missing as $info) {
            $missing[] = ['source' => $info['source'], 'role' => $info['role'], 'where' => array_keys($info['where'])];
        }

        return new TranslationResult($languageCode, $this->counts, $missing, $memory->unused(), $this->copied);
    }

    /**
     * Pages and records in scope, in tree order.
     *
     * Only what the filter selects: its pages (or subtrees), and of those
     * only the page rows, content or record tables it names.
     *
     * @param list<int> $otherRoots
     * @return array{0: list<array{uid: int}>, 1: list<array{0: string, 1: int}>}
     */
    private function units(int $root, array $otherRoots, string $languageCode, TranslationFilter $filter): array
    {
        $tree = $this->collector->pageTree($root, $otherRoots);
        $parents = [];
        foreach ($tree as $page) {
            $parents[$page['uid']] = $page['pid'];
        }

        $pages = [];
        $records = [];
        foreach ($tree as $page) {
            $rootline = $this->rootline($page['uid'], $parents, $root);
            if ($page['hidden'] || !$filter->includesPage($rootline) || $this->scope->skips($rootline, $languageCode)) {
                continue;
            }
            $hasContent = !in_array($page['doktype'], self::CONTENT_DOKTYPES_WITHOUT_CONTENT, true);
            // Folder records (including event content) keep their own seeders.
            $recordFolder = $page['doktype'] === 254 && in_array($page['slug'], $this->scope->recordFolders, true);
            if (($hasContent || $recordFolder) && $filter->includesTable(TranslationFilter::PAGES)) {
                $pages[] = ['uid' => $page['uid']];
            }
            if ($hasContent && $filter->includesTable(TranslationFilter::CONTENT)) {
                foreach ($this->defaultUids('tt_content', ['pid' => $page['uid']], ['colPos', 'sorting']) as $uid) {
                    $records[] = ['tt_content', $uid];
                }
            }
            foreach ($this->scope->recordTables as $table) {
                if (!$filter->includesTable($table) || !$this->tcaSchemaFactory->has($table)) {
                    continue;
                }
                foreach ($this->defaultUids($table, ['pid' => $page['uid']], ['sorting', 'uid']) as $uid) {
                    $records[] = [$table, $uid];
                }
            }
        }

        return [$pages, $records];
    }

    /**
     * @param array<int, int> $parents
     * @return list<int>
     */
    private function rootline(int $uid, array $parents, int $root): array
    {
        $rootline = [$uid];
        while ($uid !== $root && isset($parents[$uid])) {
            $uid = $parents[$uid];
            $rootline[] = $uid;
        }

        return $rootline;
    }

    private function planPage(int $uid, bool $isNew, bool $syncOnly): void
    {
        $source = $this->row('pages', $uid);
        $translationUid = $this->translationUid('pages', $uid);
        if ($source === null) {
            return;
        }
        $translation = $translationUid !== null ? $this->row('pages', $translationUid) : null;
        $where = sprintf('page %d', $uid);

        if (!$syncOnly) {
            $changes = [];
            foreach ([...ContentCollector::PAGE_TEXT_COLUMNS, ...($this->scope->translateFields['pages'] ?? [])] as $field) {
                if (!array_key_exists($field, $source)) {
                    continue;
                }
                $wanted = $this->translatedValue('pages', $field, $this->string($source[$field]), $this->role('pages', $field), $where);
                $this->addChange($changes, $translation, $field, $wanted);
            }
            // Visibility follows the source: a seeder that hides and shows its
            // pages again would otherwise leave the translation hidden.
            $this->addChange($changes, $translation, 'hidden', $this->int($source['hidden'] ?? 0));
            // "Hide in menu" is synchronised from the source (allowLanguageSynchronization),
            // so DataHandler ignores a value written to the translation. Writing the source's
            // own value to the source makes it copy that value to its translations.
            $navHide = $this->int($source['nav_hide'] ?? 0);
            if ($translation !== null && $this->int($translation['nav_hide'] ?? 0) !== $navHide) {
                $this->dataMap['pages'][$uid]['nav_hide'] = $navHide;
            }
            // Page settings that are the same in every language (l10n_mode
            // "exclude": the page template, "title for screen readers only",
            // no_index, …) follow the source, as for records below: a
            // translation keeps the value it got when it was made, and a
            // seeder that changes the source later (the styleguide seed sets
            // tx_desiderio_h1_sronly on pages whose hero shows the title)
            // left /de|zh|hu/desiderio/extensions/blog with a visible second title.
            $columns = $GLOBALS['TCA']['pages']['columns'] ?? [];
            $changes = [...$changes, ...self::excludedScalarChanges(is_array($columns) ? $columns : [], $source, $translation)];
            $changes = [...$changes, ...self::linkChanges(is_array($columns) ? $columns : [], $source, $translation, fn(string $link): ?string => $this->memory->entry($link))];
            // Keep the source path under the language prefix unless the
            // site explicitly translates page slugs in the loop above.
            if ($isNew && !$this->scope->translates('pages', 'slug')) {
                $this->addChange($changes, $translation, 'slug', $this->string($source['slug'] ?? ''));
            }
            if ($changes !== [] && $translationUid !== null) {
                $this->dataMap['pages'][$translationUid] = $changes;
            }
        }

        $this->planFiles('pages', $source, $translationUid, $where, $syncOnly);
    }

    private function planRecord(string $table, int $uid, bool $syncOnly, int $depth = 0): void
    {
        $source = $this->row($table, $uid);
        if ($source === null || $depth > 4) {
            return;
        }
        $translationUid = $this->translationUid($table, $uid);
        $translation = $translationUid !== null ? $this->row($table, $translationUid) : null;
        $schema = $this->recordSchema($table, $source);
        $where = sprintf('page %d %s:%d (%s)', $this->int($source['pid'] ?? 0), $table, $uid, $this->recordType($table, $source));

        if (!$syncOnly) {
            $changes = [];
            foreach ($this->textFields($table, $schema) as $field) {
                $name = $field->getName();
                if (!array_key_exists($name, $source)) {
                    continue;
                }
                $value = $this->string($source[$name]);
                $role = $this->role($table, $name);
                $separator = $this->scope->lineSeparator($table, $name);
                $labelled = null;
                if ($separator === null && str_starts_with(ltrim($value), '[')) {
                    $labelled = self::translateJsonLabels(
                        $value,
                        fn(string $label): string => $this->translatedValue($table, $name, $label, FieldRole::Other, $where),
                    );
                }
                if ($separator !== null) {
                    $wanted = $this->translatedLines($table, $name, $value, $separator, $where);
                } elseif ($labelled !== null) {
                    $wanted = $labelled;
                } elseif ($role === FieldRole::Skip || str_starts_with(ltrim($value), '{') || str_starts_with(ltrim($value), '[')) {
                    $this->reportCopied($table, $name, $value, $where);
                    $wanted = $value;
                } else {
                    $wanted = $this->translatedValue($table, $name, $value, $role, $where);
                }
                $this->addChange($changes, $translation, $name, $wanted);
                // DataHandler otherwise replaces synchronized text (e.g. news
                // descriptions) with the original, even on an explicit update.
                if (isset($changes[$name]) && $wanted !== $value && $this->scope->translates($table, $name)
                    && ($field->getConfiguration()['behaviour']['allowLanguageSynchronization'] ?? false)
                ) {
                    $changes['l10n_state'][$name] = 'custom';
                }
            }
            foreach ($this->scope->flexFormFields[$table] ?? [] as $flexField => $keys) {
                $flexForm = self::translateFlexFormValues(
                    $this->string($source[$flexField] ?? ''),
                    $this->string($translation[$flexField] ?? ''),
                    $keys,
                    fn(string $text): string => $this->translatedValue($table, $flexField, $text, FieldRole::Other, $where),
                );
                if ($flexForm !== null) {
                    $changes[$flexField] = $flexForm;
                }
            }
            $hiddenField = $this->hiddenField($table);
            if ($hiddenField !== null) {
                $this->addChange($changes, $translation, $hiddenField, $this->int($source[$hiddenField] ?? 0));
            }
            // Fields that are the same in every language (l10n_mode "exclude",
            // such as an element's frame and spacing): DataHandler copies them
            // when it localizes a record and on every save of the original,
            // but a translation made before a field became "exclude" keeps
            // its own value, and the frontend renders the stored value. The
            // translation gets the original's value; DataHandler writes the
            // source's value for such a field whatever is sent.
            $columns = $GLOBALS['TCA'][$table]['columns'] ?? [];
            $changes = [...$changes, ...self::excludedScalarChanges(is_array($columns) ? $columns : [], $source, $translation)];
            $changes = [...$changes, ...self::linkChanges(is_array($columns) ? $columns : [], $source, $translation, fn(string $link): ?string => $this->memory->entry($link))];
            // A converted section heading retains its old alignment in translated
            // rows. A split hero needs both layout fields to show the image.
            if ($table === 'tt_content' && ($source['CType'] ?? '') === 'desiderio_hero'
                && ($source['variant'] ?? '') === 'split'
                && str_starts_with($this->string($source['rowDescription'] ?? ''), 'devtools:')
            ) {
                foreach (['variant', 'image_position'] as $name) {
                    $this->addChange($changes, $translation, $name, $this->string($source[$name]));
                }
            }
            // Guide translations share the media position defined in the source YAML.
            // Content Blocks makes this select editable in each language.
            if ($table === 'tt_content' && ($source['CType'] ?? '') === 'desiderio_textmedia'
                && str_starts_with($this->string($source['rowDescription'] ?? ''), 'devtools:')
            ) {
                $this->addChange($changes, $translation, 'shadcn_layout', $this->string($source['shadcn_layout'] ?? ''));
            }
            // A highlight box, such as the thank-you at the end of a page, has the
            // same frame and alignment in every language.
            if ($table === 'tt_content' && ($source['CType'] ?? '') === 'desiderio_contenthighlight') {
                foreach (['variant', 'alignment'] as $name) {
                    $this->addChange($changes, $translation, $name, $this->string($source[$name] ?? ''));
                }
            }
            // Record slugs (news, tags, categories) of a new translation are
            // the source's, not one built from the "[Translate to …]" title
            // that localize starts from, so detail URLs match across languages.
            if ($translation !== null) {
                foreach ($schema->getFields() as $field) {
                    $slug = $this->string($translation[$field->getName()] ?? '');
                    if ($field->isType(TableColumnType::SLUG) && ($slug === '' || str_contains($slug, 'translate-to-'))) {
                        $this->addChange($changes, $translation, $field->getName(), $this->string($source[$field->getName()] ?? ''));
                    }
                }
            }
            if ($changes !== [] && $translationUid !== null) {
                $this->dataMap[$table][$translationUid] = $changes;
            }
        }

        $this->planFiles($table, $source, $translationUid, $where, $syncOnly, $schema);

        foreach ($schema->getFields() as $field) {
            if (!$field->isType(TableColumnType::INLINE)) {
                continue;
            }
            $children = $this->inlineChildren($field, $table, $uid);
            if ($children === null) {
                continue;
            }
            [$childTable, $childUids] = $children;
            $unsynchronized = false;
            foreach ($childUids as $childUid) {
                if ($this->translationUid($childTable, $childUid) === null) {
                    $unsynchronized = true;
                    continue;
                }
                $this->planRecord($childTable, $childUid, $syncOnly, $depth + 1);
            }
            if ($unsynchronized && $syncOnly && $translationUid !== null) {
                $this->syncFields[$table][$uid][] = $field->getName();
                $this->counts['childrenSynchronized']++;
            }
            if (!$syncOnly && $translationUid === null) {
                // Dry run or a failed localize: still report what the children need.
                foreach ($childUids as $childUid) {
                    $this->planRecord($childTable, $childUid, false, $depth + 1);
                }
            }
        }
    }

    /**
     * Alt texts, titles and captions of a record's images. An empty alt text
     * on the reference falls back to the file's own, which is English, so the
     * translation gets the translated fallback written into the reference.
     *
     * @param array<string, mixed> $source
     */
    private function planFiles(string $table, array $source, ?int $translationUid, string $where, bool $syncOnly, ?TcaSchema $schema = null): void
    {
        $schema ??= $this->recordSchema($table, $source);
        $sourceUid = $this->int($source['uid'] ?? 0);
        foreach ($schema->getFields() as $field) {
            if (!$field->isType(TableColumnType::FILE)) {
                continue;
            }
            $references = $this->fileReferences($table, $sourceUid, $field->getName());
            if ($references === []) {
                continue;
            }
            $unsynchronized = false;
            foreach ($references as $reference) {
                $referenceUid = $this->int($reference['uid'] ?? 0);
                $translatedUid = $this->translationUid('sys_file_reference', $referenceUid);
                if ($translatedUid === null) {
                    $unsynchronized = true;
                }
                if ($syncOnly) {
                    continue;
                }
                $translated = $translatedUid !== null ? $this->row('sys_file_reference', $translatedUid) : null;
                $alternative = $this->string($reference['alternative'] ?? '');
                if ($alternative === '') {
                    $alternative = $this->string($reference['file_alternative'] ?? '');
                }
                $changes = [];
                // Change only the target of an explicitly mapped, connected FAL reference.
                $identifier = $this->string($reference['identifier'] ?? '');
                $asset = $this->memory->entry('file:' . $identifier);
                if ($asset !== null && $translated !== null) {
                    $this->addChange($changes, $translated, 'uid_local', $this->localizedFile($identifier, $asset));
                }
                $this->addChange($changes, $translated, 'alternative', $this->translatedValue('sys_file_reference', 'alternative', $alternative, FieldRole::Alt, $where));
                foreach (['title' => FieldRole::Headline, 'description' => FieldRole::Other] as $column => $role) {
                    $this->addChange($changes, $translated, $column, $this->translatedValue('sys_file_reference', $column, $this->string($reference[$column] ?? ''), $role, $where));
                }
                $referenceColumns = $GLOBALS['TCA']['sys_file_reference']['columns'] ?? [];
                $changes = [...$changes, ...self::linkChanges(is_array($referenceColumns) ? $referenceColumns : [], $reference, $translated, fn(string $link): ?string => $this->memory->entry($link))];
                if ($changes !== [] && $translatedUid !== null) {
                    $this->dataMap['sys_file_reference'][$translatedUid] = $changes;
                }
            }
            if ($unsynchronized && $syncOnly && $translationUid !== null) {
                $this->syncFields[$table][$sourceUid][] = $field->getName();
                $this->counts['childrenSynchronized']++;
            }
        }
    }

    /**
     * What a field is for; a field the scope marks as copy is never an identifier.
     */
    private function role(string $table, string $field): FieldRole
    {
        $role = FieldRole::fromField($field, $table);

        return $role === FieldRole::Skip && $this->scope->translates($table, $field) ? FieldRole::Other : $role;
    }

    /**
     * A value kept as it is because its field name marks an identifier, but
     * which reads like copy: a candidate for `translateFields` in the scope.
     */
    private function reportCopied(string $table, string $field, string $value, string $where): void
    {
        $plain = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (preg_match('/\p{L}{2,}[ ,]+\p{L}{2,}/u', $plain) !== 1 || preg_match('#^(https?:|mailto:|t3:|/|\{|\[)#', $plain) === 1) {
            return;
        }
        $this->copied[$table . '.' . $field][$plain] = $where;
    }

    private function translatedValue(string $table, string $field, string $source, FieldRole $role, string $where): string
    {
        if (trim($source) === '') {
            return $source;
        }
        $translation = $this->memory->translate($source);
        if ($translation !== null) {
            return $translation;
        }
        // Reported as stored: line breaks matter in fields that hold one
        // entry per line (chart data, addresses), even though the lookup
        // ignores whitespace.
        $key = TranslationMemory::key($source);
        $this->missing[$key] ??= ['source' => trim($source), 'role' => $role->value, 'where' => []];
        $this->missing[$key]['where'][$where . ' ' . $table . '.' . $field] = true;

        return $source;
    }

    /**
     * `Label|value` per line: the label is translated, the value is what
     * the form submits and stays as it is.
     *
     * @param non-empty-string $separator
     */
    private function translatedLines(string $table, string $field, string $source, string $separator, string $where): string
    {
        $lines = [];
        foreach (preg_split('/\r?\n/', $source) ?: [] as $line) {
            $parts = explode($separator, $line, 2);
            $label = $this->translatedValue($table, $field, $parts[0], FieldRole::Other, $where);
            $lines[] = isset($parts[1]) ? $label . $separator . $parts[1] : $label;
        }

        return implode("\n", $lines);
    }

    /**
     * Chart data stored as JSON rows (`[{"label": "January", "value": 15}, …]`,
     * the `chart_data` of the chart elements): the canvas draws its axis and
     * legend from these labels, while the editor's `Label | Value` list next to
     * it is translated line by line. Each `label` goes through the same memory,
     * values and every other key stay as they are. Returns null for JSON that is
     * not such a row list, so the caller copies it unchanged.
     *
     * @param callable(string): string $translate
     */
    public static function translateJsonLabels(string $json, callable $translate): ?string
    {
        try {
            $rows = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($rows) || $rows === [] || !array_is_list($rows)) {
            return null;
        }
        $changed = false;
        foreach ($rows as $index => $row) {
            if (!is_array($row) || !is_string($row['label'] ?? null)) {
                return null;
            }
            $label = $translate($row['label']);
            if ($label !== $row['label']) {
                $rows[$index]['label'] = $label;
                $changed = true;
            }
        }

        return $changed ? (string)json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $json;
    }

    /**
     * A plugin's FlexForm with the copy among its settings translated: the
     * translation is the source's FlexForm (localize copies it) with each
     * listed key (`settings.flexform.sender.subject` …) run through the
     * memory, in every sheet that has it. Returns the FlexForm as DataHandler
     * takes it, or null when the stored translation already says the same.
     * Without this, every translated Powermail plugin mailed its sender the
     * English subject and text (QA crawl of 2026-12-05).
     *
     * @param list<string> $keys
     * @param callable(string): string $translate
     * @return array{data: array<mixed>}|null
     */
    public static function translateFlexFormValues(string $sourceXml, string $currentXml, array $keys, callable $translate): ?array
    {
        if ($keys === [] || trim($sourceXml) === '') {
            return null;
        }
        $source = GeneralUtility::xml2arrayProcess($sourceXml);
        if (!is_array($source) || !is_array($source['data'] ?? null)) {
            return null;
        }
        $data = $source['data'];
        $changed = false;
        foreach ($data as $sheet => $sheetData) {
            foreach ($keys as $key) {
                $value = $sheetData['lDEF'][$key]['vDEF'] ?? null;
                if (!is_string($value) || trim($value) === '') {
                    continue;
                }
                $translated = $translate($value);
                if ($translated !== $value) {
                    $data[$sheet]['lDEF'][$key]['vDEF'] = $translated;
                    $changed = true;
                }
            }
        }
        if (!$changed) {
            return null;
        }
        $current = trim($currentXml) !== '' ? GeneralUtility::xml2arrayProcess($currentXml) : null;
        if (is_array($current) && ($current['data'] ?? null) == $data) {
            return null;
        }

        return ['data' => $data];
    }

    /**
     * @param array<string, mixed> $changes
     * @param array<string, mixed>|null $current
     */
    private function addChange(array &$changes, ?array $current, string $field, string|int $wanted): void
    {
        if ($current === null) {
            return;
        }
        $now = $current[$field] ?? null;
        if (is_int($wanted) ? $this->int($now) !== $wanted : TranslationMemory::normalise($this->string($now)) !== TranslationMemory::normalise($wanted)) {
            $changes[$field] = $wanted;
        }
    }

    /**
     * Link targets (`link` fields that DataHandler does not synchronise
     * itself) of a translation: the original's target, unless the memory has
     * an entry for exactly that target, which is a deliberate target for this
     * language. Localize copies a link once; without this a link changed on
     * the original later stayed old in every translation (QA of 2026-12-05:
     * 21 links on /de|zh|hu/ai/netresearch-talk/ still pointed to the renamed
     * organisation). An emptied link empties the translation's, a new one
     * reaches it. Only fields whose stored value differs are returned.
     *
     * @param array<array-key, mixed> $columns $GLOBALS['TCA'][<table>]['columns']
     * @param array<string, mixed> $source the original
     * @param array<string, mixed>|null $translation the translation as stored
     * @param callable(string): ?string $entry the memory's own entry for a target, or null
     * @return array<string, string>
     */
    public static function linkChanges(array $columns, array $source, ?array $translation, callable $entry): array
    {
        if ($translation === null) {
            return [];
        }
        $changes = [];
        foreach ($columns as $name => $column) {
            if (!is_string($name) || !is_array($column) || ($column['config']['type'] ?? '') !== 'link'
                || ($column['l10n_mode'] ?? null) === 'exclude'
                || !array_key_exists($name, $source) || !array_key_exists($name, $translation)
            ) {
                continue;
            }
            $original = trim(is_scalar($source[$name]) ? (string)$source[$name] : '');
            $wanted = $original === '' ? '' : ($entry($original) ?? $original);
            $now = trim(is_scalar($translation[$name]) ? (string)$translation[$name] : '');
            if ($now !== $wanted) {
                $changes[$name] = $wanted;
            }
        }

        return $changes;
    }

    /**
     * The values a translation needs so that its plain "exclude" fields
     * (excludedScalarFields()) hold its original's values: only the fields
     * whose stored value differs. Nothing for a translation that does not
     * exist yet; localize copies those fields itself.
     *
     * @param array<array-key, mixed> $columns $GLOBALS['TCA'][<table>]['columns']
     * @param array<string, mixed> $source the original
     * @param array<string, mixed>|null $translation the translation as stored
     * @return array<string, int|string>
     */
    public static function excludedScalarChanges(array $columns, array $source, ?array $translation): array
    {
        if ($translation === null) {
            return [];
        }
        $changes = [];
        foreach (self::excludedScalarFields($columns) as $name) {
            if (!array_key_exists($name, $source) || is_array($source[$name]) || !array_key_exists($name, $translation)) {
                continue;
            }
            $wanted = $source[$name];
            $now = $translation[$name];
            if (is_int($wanted)) {
                if (!is_numeric($now) || (int)$now !== $wanted) {
                    $changes[$name] = $wanted;
                }
                continue;
            }
            $wanted = is_scalar($wanted) ? (string)$wanted : '';
            if (TranslationMemory::normalise(is_scalar($now) ? (string)$now : '') !== TranslationMemory::normalise($wanted)) {
                $changes[$name] = $wanted;
            }
        }

        return $changes;
    }

    /**
     * Columns that hold one plain value and are the same in every language
     * (l10n_mode "exclude"): selects without a relation, checkboxes, numbers,
     * radios and inputs. Relations, files and inline children are synchronised
     * elsewhere.
     *
     * @param array<array-key, mixed> $columns $GLOBALS['TCA'][<table>]['columns']
     * @return list<string>
     */
    public static function excludedScalarFields(array $columns): array
    {
        $fields = [];
        foreach ($columns as $name => $column) {
            if (!is_string($name) || !is_array($column) || ($column['l10n_mode'] ?? null) !== 'exclude') {
                continue;
            }
            $config = is_array($column['config'] ?? null) ? $column['config'] : [];
            $type = $config['type'] ?? '';
            if (!in_array($type, ['select', 'check', 'number', 'radio', 'input'], true)) {
                continue;
            }
            if ($type === 'select' && (isset($config['foreign_table']) || isset($config['MM']))) {
                continue;
            }
            $fields[] = $name;
        }

        return $fields;
    }

    /**
     * Text columns of a record type, the same the content audit reads.
     *
     * @return list<FieldTypeInterface>
     */
    private function textFields(string $table, TcaSchema $schema): array
    {
        $fields = [];
        foreach ($schema->getFields() as $field) {
            $name = $field->getName();
            if (!$field->isType(TableColumnType::INPUT, TableColumnType::TEXT)
                || $this->scope->ignores($table, $name)
                || in_array($name, ContentCollector::IGNORED_COLUMNS, true) && !$this->scope->translates($table, $name)
            ) {
                continue;
            }
            $fields[] = $field;
        }

        return $fields;
    }

    /**
     * @return array{0: string, 1: list<int>}|null
     */
    private function inlineChildren(FieldTypeInterface $field, string $parentTable, int $parentUid): ?array
    {
        $config = $field->getConfiguration();
        $childTable = $this->string($config['foreign_table'] ?? '');
        $foreignField = $this->string($config['foreign_field'] ?? '');
        if ($childTable === '' || $foreignField === '' || $childTable === 'sys_file_reference'
            || !$this->tcaSchemaFactory->has($childTable) || !$this->tcaSchemaFactory->get($childTable)->isLanguageAware()) {
            return null;
        }
        $conditions = [$foreignField => $parentUid];
        $tableField = $this->string($config['foreign_table_field'] ?? '');
        if ($tableField !== '') {
            $conditions[$tableField] = $parentTable;
        }
        $matchFields = $config['foreign_match_fields'] ?? [];
        if (is_array($matchFields)) {
            foreach ($matchFields as $matchField => $matchValue) {
                if (is_scalar($matchValue)) {
                    $conditions[(string)$matchField] = $matchValue;
                }
            }
        }
        $sorting = $this->string($config['foreign_sortby'] ?? '');

        return [$childTable, $this->defaultUids($childTable, $conditions, $sorting !== '' ? [$sorting] : ['uid'], true)];
    }

    /**
     * Visible references of one field, with the file's own alt text.
     *
     * @return list<array<string, mixed>>
     */
    private function fileReferences(string $table, int $uid, string $field): array
    {
        $queryBuilder = $this->queryBuilder('sys_file_reference');
        $rows = $queryBuilder
            ->select('r.uid', 'r.alternative', 'r.title', 'r.description', 'r.link', 'm.alternative AS file_alternative', 'f.identifier')
            ->from('sys_file_reference', 'r')
            ->leftJoin('r', 'sys_file', 'f', 'f.uid = r.uid_local')
            ->leftJoin('r', 'sys_file_metadata', 'm', 'm.file = r.uid_local AND m.sys_language_uid = 0')
            ->where(
                $queryBuilder->expr()->eq('r.tablenames', $queryBuilder->createNamedParameter($table)),
                $queryBuilder->expr()->eq('r.uid_foreign', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('r.fieldname', $queryBuilder->createNamedParameter($field)),
                $queryBuilder->expr()->eq('r.sys_language_uid', 0),
                $queryBuilder->expr()->eq('r.deleted', 0),
                $queryBuilder->expr()->eq('r.hidden', 0),
                $queryBuilder->expr()->eq('r.t3ver_wsid', 0),
            )
            ->orderBy('r.sorting_foreign')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_values($rows);
    }

    private function localizedFile(string $identifier, string $asset): int
    {
        $private = __DIR__ . '/../../Resources/Private/';
        if (preg_match('#^/films/([a-z0-9-]+)/[^/]+\.(mp4|vtt)$#D', $identifier, $film)) {
            // A dub and its timed captions live beside the original, in the same film folder.
            if (!preg_match('#^[a-z0-9-]+-[0-9a-f]{8}\.(mp4|[a-z]{2}\.vtt)$#D', $asset)
                || !str_ends_with($asset, '.' . $film[2])) {
                throw new \RuntimeException('Invalid localized film asset: ' . $asset);
            }
            $source = $private . 'Fixtures/Films/' . $film[1] . '/' . $asset;
            $target = '/films/' . $film[1] . '/';
        } else {
            if (!preg_match('#^[a-z0-9/-]+-[0-9a-f]{8}\.webp$#D', $asset)) {
                throw new \RuntimeException('Invalid localized screenshot: ' . $asset);
            }
            $source = $private . 'ContentImages/' . $asset;
            $target = '/content-images/';
        }
        if (!is_file($source)) {
            throw new \RuntimeException('Missing localized file: ' . $asset);
        }
        $storage = $this->storageRepository->getDefaultStorage() ?? throw new \RuntimeException('No default file storage.');
        $name = basename($asset);
        $folder = $storage->hasFolder($target) ? $storage->getFolder($target) : null;
        $file = $folder?->getFile($name);
        if ($file instanceof File) {
            return $file->getUid();
        }
        // A missing file counts as a planned change without importing it in a dry run.
        if ($this->dryRun) {
            return 0;
        }
        $folder ??= $storage->createFolder(trim($target, '/'));
        return $storage->addFile($source, $folder, $name, removeOriginal: false)->getUid();
    }

    private function translationUid(string $table, int $uid): ?int
    {
        $language = $this->languageCapability($table);
        if ($language === null) {
            return null;
        }
        $queryBuilder = $this->queryBuilder($table);
        $queryBuilder->select('uid')->from($table)->where(
            $queryBuilder->expr()->eq($language->getTranslationOriginPointerField()->getName(), $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
            $queryBuilder->expr()->eq($language->getLanguageField()->getName(), $queryBuilder->createNamedParameter($this->language, Connection::PARAM_INT)),
        );
        $this->liveOnly($queryBuilder, $table);
        $translation = $queryBuilder->orderBy('uid')->setMaxResults(1)->executeQuery()->fetchOne();

        return is_numeric($translation) ? (int)$translation : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function row(string $table, int $uid): ?array
    {
        $queryBuilder = $this->queryBuilder($table);
        $queryBuilder->select('*')->from($table)->where(
            $queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)),
        );
        $this->liveOnly($queryBuilder, $table);
        $row = $queryBuilder->executeQuery()->fetchAssociative();

        return is_array($row) ? $row : null;
    }

    /**
     * Live default-language rows. Hidden rows are left out unless asked for:
     * a hidden element needs no translation, a hidden collection item is
     * localized with its element anyway.
     *
     * @param array<string, scalar> $conditions
     * @param list<string> $orderBy
     * @return list<int>
     */
    private function defaultUids(string $table, array $conditions, array $orderBy, bool $includeHidden = false): array
    {
        $queryBuilder = $this->queryBuilder($table);
        $queryBuilder->select('uid')->from($table);
        foreach ($conditions as $column => $value) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq(
                $column,
                $queryBuilder->createNamedParameter($value, is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR)
            ));
        }
        $language = $this->languageCapability($table);
        if ($language !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq($language->getLanguageField()->getName(), 0));
        }
        $this->liveOnly($queryBuilder, $table);
        $hiddenField = $this->hiddenField($table);
        if (!$includeHidden && $hiddenField !== null) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq($hiddenField, 0));
        }
        foreach ($orderBy as $column) {
            if (in_array(strtolower($column), $this->columnNames($table), true)) {
                $queryBuilder->addOrderBy($column);
            }
        }

        return array_map($this->int(...), $queryBuilder->executeQuery()->fetchFirstColumn());
    }

    private function liveOnly(QueryBuilder $queryBuilder, string $table): void
    {
        $columns = $this->columnNames($table);
        if (in_array('deleted', $columns, true)) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('deleted', 0));
        }
        if (in_array('t3ver_wsid', $columns, true)) {
            $queryBuilder->andWhere($queryBuilder->expr()->eq('t3ver_wsid', 0));
        }
    }

    private function languageCapability(string $table): ?LanguageAwareSchemaCapability
    {
        if (!$this->tcaSchemaFactory->has($table) || !$this->tcaSchemaFactory->get($table)->isLanguageAware()) {
            return null;
        }
        $capability = $this->tcaSchemaFactory->get($table)->getCapability(TcaSchemaCapability::Language);

        return $capability instanceof LanguageAwareSchemaCapability ? $capability : null;
    }

    private function hiddenField(string $table): ?string
    {
        if (!$this->tcaSchemaFactory->has($table)) {
            return null;
        }
        $schema = $this->tcaSchemaFactory->get($table);
        if (!$schema->hasCapability(TcaSchemaCapability::RestrictionDisabledField)) {
            return null;
        }
        $capability = $schema->getCapability(TcaSchemaCapability::RestrictionDisabledField);

        return $capability instanceof FieldCapability ? $capability->getFieldName() : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function recordSchema(string $table, array $row): TcaSchema
    {
        $schema = $this->tcaSchemaFactory->get($table);
        if (!$schema->supportsSubSchema()) {
            return $schema;
        }
        $type = $this->string($row[$schema->getSubSchemaTypeInformation()->getFieldName()] ?? '');

        return $type !== '' && $schema->hasSubSchema($type) ? $schema->getSubSchema($type) : $schema;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function recordType(string $table, array $row): string
    {
        $schema = $this->tcaSchemaFactory->get($table);

        return $schema->supportsSubSchema() ? $this->string($row[$schema->getSubSchemaTypeInformation()->getFieldName()] ?? $table) : $table;
    }

    /**
     * One command map per round: DataHandler takes a single
     * inlineLocalizeSynchronize per record and command map, so a record with
     * two fields to synchronize (its images and a collection) needs two. The
     * second used to overwrite the first, which then waited for the next run.
     *
     * @param array<string, array<int, list<string>>> $syncFields
     * @return list<array<string, array<int, array{inlineLocalizeSynchronize: array{field: string, language: int, action: string}}>>>
     */
    public static function synchronizeRounds(array $syncFields, int $language): array
    {
        $rounds = [];
        foreach ($syncFields as $table => $records) {
            foreach ($records as $uid => $fields) {
                foreach (array_values(array_unique($fields)) as $round => $field) {
                    $rounds[$round][$table][$uid]['inlineLocalizeSynchronize'] = ['field' => $field, 'language' => $language, 'action' => 'synchronize'];
                }
            }
        }

        return array_values($rounds);
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $commands
     */
    private function processCommands(array $commands): void
    {
        if ($commands === []) {
            return;
        }
        $dataHandler = $this->dataHandler();
        $dataHandler->start([], $commands, correlationId: self::correlationId());
        $dataHandler->process_cmdmap();
        $this->assertNoErrors($dataHandler, 'localize');
    }

    private function dataHandler(): DataHandler
    {
        // Logging stays on: DataHandler only collects errors in errorLog
        // when it logs, and a localize that fails must stop the run.
        return GeneralUtility::makeInstance(DataHandler::class);
    }

    /**
     * Marks the translator's DataHandler runs as slug updates of EXT:redirects
     * (passed to DataHandler::start(), which replaces any id set before it).
     *
     * A new page translation gets its source's address (see planPage). Without
     * this mark EXT:redirects treats that as a moved page: it creates redirects
     * from the address localize generated a moment ago, rewrites the slugs of
     * the sub-pages' translations to the parent's new prefix, and, when a new
     * redirect shadows another one, puts a flash message into the backend
     * session, which a CLI user does not have ("Call to a member function
     * set() on null"). The translator never changes an existing translation's
     * address, so no redirect is ever wanted from it.
     */
    public static function correlationId(): CorrelationId
    {
        return CorrelationId::forSubject('sitepackage-content-translate', SlugService::CORRELATION_ID_IDENTIFIER);
    }

    private function assertNoErrors(DataHandler $dataHandler, string $step): void
    {
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException(sprintf('DataHandler (%s): %s', $step, implode(' | ', $dataHandler->errorLog)), 1790100021);
        }
    }

    /**
     * @return list<string>
     */
    private function columnNames(string $table): array
    {
        if (!isset($this->columnNames[$table])) {
            $columns = $this->connectionPool->getConnectionForTable($table)->createSchemaManager()->listTableColumns($table);
            $this->columnNames[$table] = array_values(array_map('strtolower', array_keys($columns)));
        }

        return $this->columnNames[$table];
    }

    private function queryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }

    private function string(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }

    private function int(mixed $value): int
    {
        return is_numeric($value) ? (int)$value : 0;
    }
}
