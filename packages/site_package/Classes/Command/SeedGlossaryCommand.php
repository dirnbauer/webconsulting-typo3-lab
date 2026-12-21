<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Features\Glossary\GlossaryData;

/**
 * The sample glossary of /desiderio/extensions/glossary in four languages, after
 * `sitepackage:seed-developer-tools --feature=glossary` created its pages.
 *
 * The terms come from Resources/Private/Data/Content/glossary/. They are found
 * by their slug in the folder /desiderio/extensions/glossary/records. A term that left the
 * files is deleted only when this command created it. A second run changes
 * nothing.
 *
 *     ddev exec env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-glossary
 */
#[AsCommand(name: 'sitepackage:seed-glossary', description: 'Create the sample terms of /desiderio/extensions/glossary in four languages.')]
final class SeedGlossaryCommand extends Command
{
    private const string FOLDER_SLUG = '/desiderio/extensions/glossary/records';
    private const string LIST_SLUG = '/desiderio/extensions/glossary/terms';
    private const string TOPIC_SLUG = '/desiderio/extensions/glossary';
    private const string TERM = 'tx_dpnglossary_domain_model_term';
    private const string SYNONYM = 'tx_dpnglossary_domain_model_synonym';
    private const string DESCRIPTION = 'tx_dpnglossary_domain_model_description';
    /** The terms this command created: sys_registry, "<folder uid>" => {key: uid}. */
    private const string REGISTRY = 'site_package.glossary';

    private bool $dryRun = false;
    private int $written = 0;
    private int $deleted = 0;

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly Registry $registry,
        private readonly FlexFormTools $flexForms,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $this->dryRun = $input->getOption('dry-run') === true;
        $this->written = $this->deleted = 0;
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $data = GlossaryData::fromDirectory();
        $problems = $data->problems();
        if ($problems !== []) {
            $io->error(['The glossary source is inconsistent:', ...$problems]);
            return Command::FAILURE;
        }
        $folder = $this->pageUid(self::FOLDER_SLUG);
        $list = $this->pageUid(self::LIST_SLUG);
        if ($folder === null || $list === null) {
            $io->error('Run sitepackage:seed-developer-tools --feature=glossary first: it creates the pages.');
            return Command::FAILURE;
        }
        if (!$this->dryRun) {
            Bootstrap::initializeBackendAuthentication();
        }

        try {
            $uids = $this->terms($data, $folder);
            $this->deleteObsolete($data, $folder);
            $this->children($data, $folder, $uids);
            $this->selectPreviewTerms($uids, $folder);
        } catch (\RuntimeException $exception) {
            $io->error($exception->getMessage());
            return Command::FAILURE;
        }

        $io->success(sprintf(
            $this->dryRun ? '%d records would be written, %d deleted.' : '%d records written, %d deleted.',
            $this->written,
            $this->deleted,
        ));
        $io->writeln([
            'Site settings of this installation:',
            sprintf('  dpn-glossary.storagePidList: \'%d\'', $folder),
            sprintf('  dpn-glossary.glossaryPage: %d', $list),
            sprintf('  dpn-glossary.parsingPids: \'%s\'', implode(',', $this->topicPages($folder))),
        ]);

        return Command::SUCCESS;
    }

    /**
     * The term records in all languages, without synonyms and descriptions.
     *
     * @return array<string, int> key => uid in the default language
     */
    private function terms(GlossaryData $data, int $folder): array
    {
        $uids = [];
        foreach (GlossaryData::LANGUAGES as $language => $languageUid) {
            $existing = $this->existingTerms($folder, $languageUid);
            $records = [];
            $new = [];
            foreach ($data->terms as $term) {
                $key = $term['key'];
                $fields = GlossaryData::fields($term, $language);
                $parent = $uids[$key] ?? 0;
                // Translations belong to their parent, whatever their slug is.
                $row = $existing[$languageUid === 0 ? $key : $parent] ?? null;
                if ($row !== null) {
                    $records[(int)$row['uid']] = $this->changed($row, $fields);
                    $uids[$key] ??= (int)$row['uid'];
                    continue;
                }
                $placeholder = 'NEW' . md5($key . $language);
                $new[$placeholder] = $key;
                $records[$placeholder] = ['pid' => $folder, 'sys_language_uid' => $languageUid] + $fields;
                if ($languageUid > 0) {
                    $records[$placeholder] += ['l10n_parent' => $parent, 'l10n_source' => $parent];
                }
            }
            $created = $this->write(self::TERM, $records);
            if ($languageUid !== 0) {
                continue;
            }
            $own = $this->ownTerms($folder);
            foreach ($new as $placeholder => $key) {
                $uids[$key] = $created[$placeholder] ?? 0;
                $own[$key] = $uids[$key];
            }
            if ($new !== [] && !$this->dryRun) {
                $this->registry->set(self::REGISTRY, (string)$folder, $own);
            }
        }

        return $uids;
    }

    /**
     * Synonyms and descriptions. They are matched by their position, and a
     * translation belongs to the record at the same position in English.
     *
     * @param array<string, int> $uids
     */
    private function children(GlossaryData $data, int $folder, array $uids): void
    {
        foreach ([self::SYNONYM => 'synonyms', self::DESCRIPTION => 'descriptions'] as $table => $field) {
            foreach (GlossaryData::LANGUAGES as $language => $languageUid) {
                $owners = $languageUid === 0 ? array_combine($uids, $uids) : array_map(
                    static fn(array $row): int => (int)$row['uid'],
                    $this->existingTerms($folder, $languageUid),
                );
                $existing = $this->existingChildren($table, $folder, $languageUid);
                $parents = $languageUid === 0 ? [] : $this->existingChildren($table, $folder, 0);
                $records = [];
                $lists = [];
                $obsolete = [];
                foreach ($data->terms as $term) {
                    $uid = $uids[$term['key']] ?? 0;
                    $owner = $owners[$uid] ?? 0;
                    $rows = $existing[$owner] ?? [];
                    $wanted = $table === self::SYNONYM
                        ? GlossaryData::synonyms($term, $language)
                        : $data->descriptions($term, $language, $uids);
                    $ids = [];
                    $complete = true;
                    foreach ($wanted as $position => $fields) {
                        $row = $rows[$position] ?? null;
                        if ($row !== null) {
                            $ids[] = (string)$row['uid'];
                            $records[(int)$row['uid']] = $this->changed($row, $fields);
                            continue;
                        }
                        $complete = false;
                        $placeholder = 'NEW' . md5($table . $term['key'] . $language . $position);
                        $ids[] = $placeholder;
                        $parent = (int)($parents[$uid][$position]['uid'] ?? 0);
                        $records[$placeholder] = ['pid' => $folder, 'sys_language_uid' => $languageUid] + $fields
                            + ($languageUid === 0 ? [] : ['l10n_parent' => $parent, 'l10n_source' => $parent]);
                    }
                    foreach (array_slice($rows, count($wanted)) as $row) {
                        $obsolete[] = (int)$row['uid'];
                        $complete = false;
                    }
                    if (!$complete && $owner > 0) {
                        $lists[$owner] = [$field => implode(',', $ids)];
                    }
                }
                $this->delete($table, $obsolete);
                $this->write($table, $records, $lists);
            }
        }
    }

    private function deleteObsolete(GlossaryData $data, int $folder): void
    {
        $own = $this->ownTerms($folder);
        $kept = array_intersect_key($own, array_flip(array_column($data->terms, 'key')));
        $existing = $this->existingTerms($folder, 0);
        $obsolete = [];
        foreach (array_diff_key($own, $kept) as $key => $uid) {
            if ((int)($existing[$key]['uid'] ?? 0) === $uid) {
                $obsolete[] = $uid;
            }
        }
        $this->delete(self::TERM, $obsolete);
        if ($kept !== $own && !$this->dryRun) {
            $this->registry->set(self::REGISTRY, (string)$folder, $kept);
        }
    }

    /**
     * The "selected" preview names its terms by uid, so the YAML of the page
     * cannot contain them. A translated element names the translated terms: the
     * extension finds no others there.
     *
     * @param array<string, int> $uids
     */
    private function selectPreviewTerms(array $uids, int $folder): void
    {
        $query = $this->query('tt_content');
        $elements = $query->select('uid', 'sys_language_uid', 'pi_flexform')->from('tt_content')
            ->where(
                $query->expr()->eq('rowDescription', $query->createNamedParameter(DeveloperToolsPayload::MARKER_PREFIX . 'glossarypreviews:selected')),
                $query->expr()->eq('t3ver_wsid', 0),
            )
            ->executeQuery()->fetchAllAssociative();
        $translated = [0 => []];
        foreach (array_filter(GlossaryData::LANGUAGES) as $languageUid) {
            $translated[$languageUid] = $this->existingTerms($folder, $languageUid);
        }
        $records = [];
        foreach ($elements as $element) {
            $terms = $translated[self::int($element['sys_language_uid'])] ?? [];
            $wanted = implode(',', array_map(
                static fn(string $key): int => self::int($terms[$uids[$key] ?? 0]['uid'] ?? $uids[$key] ?? 0),
                GlossaryData::SELECTED,
            ));
            $flexForm = $element['pi_flexform'];
            $current = $this->flexForms->convertFlexFormContentToArray(is_string($flexForm) ? $flexForm : '');
            $settings = is_array($current['settings'] ?? null) ? $current['settings'] : [];
            if (($settings['previewSelected'] ?? '') !== $wanted) {
                $records[self::int($element['uid'])] = ['pi_flexform' => ['data' => ['sDEF' => ['lDEF' => ['settings.previewSelected' => ['vDEF' => $wanted]]]]]];
            }
        }
        $this->write('tt_content', $records);
    }

    /**
     * Creates and updates records of one table, and the inline lists of the
     * terms that own them.
     *
     * @param array<int|string, array<string, mixed>> $records
     * @param array<int, array<string, string>> $lists
     * @return array<string, int> placeholder => uid
     */
    private function write(string $table, array $records, array $lists = []): array
    {
        $records = array_filter($records);
        $this->written += count($records);
        if ($this->dryRun || ($records === [] && $lists === [])) {
            return [];
        }
        $handler = $this->dataHandler(array_filter([self::TERM => $lists, $table => $records]), []);
        $created = [];
        foreach ($handler->substNEWwithIDs as $placeholder => $uid) {
            $created[(string)$placeholder] = self::int($uid);
        }

        return $created;
    }

    /**
     * @param list<int> $uids
     */
    private function delete(string $table, array $uids): void
    {
        $this->deleted += count($uids);
        if ($uids !== [] && !$this->dryRun) {
            $this->dataHandler([], [$table => array_fill_keys($uids, ['delete' => 1])]);
        }
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @param array<string, array<int, array<string, int>>> $commands
     */
    private function dataHandler(array $data, array $commands): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", array_map(self::string(...), array_slice($handler->errorLog, 0, 10))), 1797600001);
        }

        return $handler;
    }

    /**
     * The fields whose stored value differs.
     *
     * @param array<string, mixed> $row
     * @param array<string, int|string> $fields
     * @return array<string, int|string>
     */
    private function changed(array $row, array $fields): array
    {
        // The rich text editor setup stores a line break between two blocks.
        $plain = static fn(string $value): string => (string)preg_replace('/>\s+</', '><', trim($value));

        return array_filter(
            $fields,
            static fn(int|string $value, string $field): bool => $plain(self::string($row[$field] ?? '')) !== $plain((string)$value),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * Terms of one language: by slug in the default language, by the uid of
     * the translated term in the others.
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function existingTerms(int $folder, int $language): array
    {
        $query = $this->query(self::TERM);
        $rows = $query->select('*')->from(self::TERM)
            ->where(
                $query->expr()->eq('pid', $folder),
                $query->expr()->eq('sys_language_uid', $language),
                $query->expr()->eq('t3ver_wsid', 0),
            )
            ->orderBy('uid')->executeQuery()->fetchAllAssociative();

        return array_column($rows, null, $language === 0 ? 'url_segment' : 'l10n_parent');
    }

    /**
     * @return array<int, list<array<string, mixed>>> uid of the term in this language => records in order
     */
    private function existingChildren(string $table, int $folder, int $language): array
    {
        $query = $this->query($table);
        $rows = $query->select('*')->from($table)
            ->where(
                $query->expr()->eq('pid', $folder),
                $query->expr()->eq('sys_language_uid', $language),
                $query->expr()->eq('t3ver_wsid', 0),
            )
            ->orderBy('sorting')->addOrderBy('uid')->executeQuery()->fetchAllAssociative();
        $children = [];
        foreach ($rows as $row) {
            $children[self::int($row['term'])][] = $row;
        }

        return $children;
    }

    /**
     * @return array<string, int>
     */
    private function ownTerms(int $folder): array
    {
        $stored = $this->registry->get(self::REGISTRY, (string)$folder, []);
        $own = [];
        foreach (is_array($stored) ? $stored : [] as $key => $uid) {
            $own[(string)$key] = self::int($uid);
        }

        return $own;
    }

    /**
     * The pages of the topic, where terms in running text are linked.
     *
     * @return list<int>
     */
    private function topicPages(int $folder): array
    {
        $query = $this->query('pages');
        $uids = $query->select('uid')->from('pages')
            ->where(
                $query->expr()->or(
                    $query->expr()->eq('slug', $query->createNamedParameter(self::TOPIC_SLUG)),
                    $query->expr()->like('slug', $query->createNamedParameter(self::TOPIC_SLUG . '/%')),
                ),
                $query->expr()->eq('sys_language_uid', 0),
                $query->expr()->eq('t3ver_wsid', 0),
                $query->expr()->neq('uid', $folder),
            )
            ->orderBy('uid')->executeQuery()->fetchFirstColumn();

        return array_map(self::int(...), $uids);
    }

    private function pageUid(string $slug): ?int
    {
        $query = $this->query('pages');
        $uid = $query->select('uid')->from('pages')
            ->where(
                $query->expr()->eq('slug', $query->createNamedParameter($slug)),
                $query->expr()->eq('sys_language_uid', 0),
                $query->expr()->eq('t3ver_wsid', 0),
            )
            ->setMaxResults(1)->executeQuery()->fetchOne();

        return is_numeric($uid) ? (int)$uid : null;
    }

    private function query(string $table): QueryBuilder
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $query;
    }

    private static function int(mixed $value): int
    {
        return is_numeric($value) ? (int)$value : 0;
    }

    private static function string(mixed $value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }
}
