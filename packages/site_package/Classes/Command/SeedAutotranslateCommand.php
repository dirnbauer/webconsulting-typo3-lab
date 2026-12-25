<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Yaml;
use ThieleUndKlose\Autotranslate\Hooks\DataHandler as AutotranslateHook;
use ThieleUndKlose\Autotranslate\Translation\TranslationProviderFactory;
use ThieleUndKlose\Autotranslate\Utility\TranslationHelper;
use ThieleUndKlose\Autotranslate\Utility\Translator;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Translation\RiverStoryProvider;

/**
 * The English source and a separate, opt-in German translation of this page.
 * The record API accepts an exact UID. The queue runner cannot select a page.
 */
#[AsCommand(
    name: 'sitepackage:seed-autotranslate',
    description: 'Seed the Desiderio river story and optionally translate just that story into German.',
)]
final class SeedAutotranslateCommand extends Command
{
    private const OVERVIEW = '/desiderio/extensions/autotranslate';
    private const SLUG = self::OVERVIEW . '/story';
    // The lab's translation memory skips this UID, including on fresh imports.
    private const PAGE = 12320;
    private const OWNER = 'lab:autotranslate';
    private const ENGLISH = ['sys_language_uid' => 0, 'deleted' => 0];
    private const MEDIA = ['tablenames' => 'tt_content', 'fieldname' => 'media'];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly StorageRepository $storages,
        private readonly ExtensionConfiguration $extensions,
        private readonly RiverStoryProvider $storyProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Inspect the plan without writing or calling the provider.')
            ->addOption('translate-de-local', null, InputOption::VALUE_NONE, 'Create German records with the offline translation memory for this story.')
            ->addOption('translate-de', null, InputOption::VALUE_NONE, 'Authorize one German translation through the configured provider. Keep existing translations.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow writing in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        $local = (bool)$input->getOption('translate-de-local');
        $configured = (bool)$input->getOption('translate-de');
        if ($local && $configured) {
            $io->error('Select either the local story memory or the configured provider.');
            return Command::INVALID;
        }
        try {
            $site = $this->sites->getSiteByIdentifier('desiderio');
            if ($site->getDefaultLanguage()->getLocale()->getLanguageCode() !== 'en'
                || $site->getLanguageById(1)->getLocale()->getLanguageCode() !== 'de') {
                throw new \RuntimeException('Expected English (0) and German (1) on the Desiderio site.');
            }
            if ($local || $configured) {
                $this->checkConfiguration($site, $configured);
                $io->writeln($local ? 'Autotranslate with the local EN to DE story memory.' : 'Autotranslate with the configured provider.');
            }
            if (!$dryRun) {
                if (Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
                    throw new \RuntimeException('Writing in Production requires --allow-production.');
                }
                Bootstrap::initializeBackendAuthentication();
                $user = $GLOBALS['BE_USER'] ?? null;
                if (!$user instanceof CommandLineUserAuthentication || !$user->setTemporaryWorkspace(0)) {
                    throw new \RuntimeException('Could not enter the live workspace as the CLI user.');
                }
                $user->uc['neverHideAtCopy'] = true;
            }

            $connection = $this->pool->getConnectionForTable('pages');
            $seed = fn(): array => $this->seed($site, $dryRun, $io);
            // Do not trigger translation-on-save, even if an editor has selected languages.
            [$page, $elements] = $dryRun ? $seed() : $connection->transactional(
                static fn(): array => AutotranslateHook::runWithSuspendedHook($seed)
            );
            $io->writeln(sprintf('%s (English, %s)', self::SLUG, $page ? 'page ' . $page : 'new page'));
            if (!$local && !$configured) {
                $io->writeln('English only. No translation requested.');
            } elseif (!$dryRun) {
                // A provider error must not leave a partly translated public page.
                $translate = fn() => $connection->transactional(fn() => AutotranslateHook::runWithSuspendedHook(
                    fn() => $this->translate($page, $elements, $io)
                ));
                if ($local) {
                    $this->storyProvider->withMemory($translate);
                } else {
                    $translate();
                }
            }
            $io->success($dryRun ? 'Dry run. No writes or provider calls.' : 'Done.');
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }
    }

    /** @return array{int, list<int>} Page and the exact content UIDs owned by this demo. */
    private function seed(Site $site, bool $dryRun, SymfonyStyle $io): array
    {
        $parent = $site->getRootPageId();
        foreach (['/desiderio', '/desiderio/extensions', self::OVERVIEW] as $slug) {
            $record = $this->one('pages', ['pid' => $parent, 'slug' => $slug, 't3ver_wsid' => 0] + self::ENGLISH);
            if (!$record || $record['hidden']) {
                throw new \RuntimeException('Expected a visible parent at ' . $slug);
            }
            $parent = (int)$record['uid'];
        }
        $story = Yaml::parseFile(RiverStoryProvider::SOURCE);
        $current = $this->one('pages', ['pid' => $parent, 'slug' => self::SLUG] + self::ENGLISH);
        $reserved = $this->one('pages', ['uid' => self::PAGE]);
        if (($current['uid'] ?? null) !== ($reserved['uid'] ?? null)
            || ($current && $current['rowDescription'] !== self::OWNER)) {
            throw new \RuntimeException('The demo slug or UID 12320 belongs to another page or draft.');
        }
        $page = $this->save('pages', $current, $parent, [
            'slug' => self::SLUG, 'rowDescription' => self::OWNER, 'doktype' => 1,
            'hidden' => 0, 'nav_hide' => 0, 'tx_desiderio_h1_sronly' => 1,
        ] + $story['page'], $dryRun, $io);
        if (!$dryRun && ($page !== self::PAGE || !$this->one('pages', ['uid' => $page, 'pid' => $parent, 'slug' => self::SLUG] + self::ENGLISH))) {
            throw new \RuntimeException('TYPO3 did not save the requested page path.');
        }

        $elements = [];
        $position = $page;
        foreach ($story['elements'] as $key => $fields) {
            $marker = self::OWNER . ':' . $key;
            $existing = $page ? $this->one('tt_content', ['pid' => $page, 'rowDescription' => $marker] + self::ENGLISH) : null;
            $image = $fields['image'] ?? null;
            $alternative = $fields['alternative'] ?? '';
            unset($fields['image'], $fields['alternative']);
            if (isset($fields['content'])) {
                // TYPO3 stores the RTE paragraphs with CRLF separators.
                $fields['content'] = str_replace("\n", "\r\n", $fields['content']);
            }
            $uid = $this->save('tt_content', $existing, $position, [
                'rowDescription' => $marker, 'colPos' => 0, 'hidden' => 0,
            ] + $fields, $dryRun, $io);
            $elements[] = $uid;
            // A negative pid inserts a new element directly after the preceding one.
            $position = -$uid;
            if ($image !== null) {
                $this->media($page, $uid, (int)($existing['media'] ?? 0), $image, $alternative, $dryRun, $io);
            }
        }
        return [$page, $elements];
    }

    private function media(int $page, int $uid, int $count, string $image, string $alternative, bool $dryRun, SymfonyStyle $io): void
    {
        $identifier = '/desiderio-element-library/' . $image;
        $file = $this->one('sys_file', ['storage' => 1, 'identifier' => $identifier, 'missing' => 0]);
        if (!$file || !$this->storages->getStorageObject(1)->hasFile($identifier) || trim($alternative) === '') {
            throw new \RuntimeException('Missing local file, index entry or alternative text for ' . $identifier);
        }
        $relation = self::MEDIA + ['uid_foreign' => $uid, 'pid' => $page];
        $reference = $uid ? $this->one('sys_file_reference', $relation + self::ENGLISH) : null;
        if ($reference && (int)$reference['uid_local'] !== (int)$file['uid']) {
            throw new \RuntimeException('An editor replaced the image on tt_content ' . $uid);
        }
        // Both directions need real UIDs. A NEW placeholder can leave media at zero.
        $refUid = $this->save('sys_file_reference', $reference, $page, $relation + [
            'uid_local' => $file['uid'], 'alternative' => $alternative,
        ], $dryRun, $io);
        if (!$reference || $count !== 1) {
            $io->writeln('Attach ' . $identifier);
            if (!$dryRun) {
                $this->write(['tt_content' => [$uid => ['media' => (string)$refUid]]]);
            }
        }
    }

    /**
     * @param array<string, mixed>|null $existing
     * @param array<string, mixed> $fields
     */
    private function save(string $table, ?array $existing, int $position, array $fields, bool $dryRun, SymfonyStyle $io): int
    {
        $uid = (int)($existing['uid'] ?? 0);
        if ($existing) {
            $fields = array_diff_assoc($fields, $existing);
            if ($fields === []) {
                return $uid;
            }
        } else {
            $fields += ['pid' => $position, 'sys_language_uid' => 0];
        }
        $io->writeln(trim(($uid ? 'Update ' . $uid : 'Create') . ' ' . $table . ' ' . ($fields['rowDescription'] ?? '')));
        if ($dryRun) {
            return $uid;
        }
        $handler = $this->write([$table => [($uid ?: 'NEW_demo') => $fields]]);
        return $uid ?: (int)($handler->substNEWwithIDs['NEW_demo'] ?? throw new \RuntimeException('No UID for ' . $table));
    }

    /** @param array<string, array<int|string, array<string, mixed>>> $map */
    private function write(array $map): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        if (isset($map['pages']['NEW_demo'])) {
            $map['pages']['NEW_demo']['uid'] = self::PAGE;
            $handler->suggestedInsertUids['pages:' . self::PAGE] = true;
        }
        $handler->start($map, []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog));
        }
        return $handler;
    }

    /**
     * @phpstan-impure The extension can create translations between reads.
     * @param array<string, int|string> $where
     * @return array<string, mixed>|null
     */
    private function one(string $table, array $where): ?array
    {
        $rows = $this->pool->getConnectionForTable($table)->select(['*'], $table, $where, [], [], 2)->fetchAllAssociative();
        if (count($rows) > 1 || ($rows[0]['t3ver_wsid'] ?? 0) != 0) {
            throw new \RuntimeException('Ambiguous match or workspace draft in ' . $table);
        }
        return $rows[0] ?? null;
    }

    private function checkConfiguration(Site $site, bool $configured): void
    {
        $config = $site->getConfiguration();
        $languages = array_column($config['languages'], null, 'languageId');
        $expected = Yaml::parseFile(__DIR__ . '/../../Configuration/Autotranslate/Demo.yaml');
        if (($languages[0]['deeplSourceLang'] ?? '') !== 'EN' || ($languages[1]['deeplTargetLang'] ?? '') !== 'DE'
            || array_intersect_key($config, $expected) != $expected
            || TranslationHelper::additionalReferenceTables() !== ['sys_file_reference']) {
            throw new \RuntimeException('Check the Desiderio Autotranslate field list, EN and DE language mapping and FAL settings in docs/autotranslate.md.');
        }
        // TranslationHelper::apiKey() can fall back to another site's key. Reject that fallback.
        if ($configured && !TranslationProviderFactory::usesCustomProvider()
            && empty($config['deeplAuthKey']) && empty($this->extensions->get('autotranslate', 'apiKey'))) {
            throw new \RuntimeException('No Autotranslate provider or DeepL key configured for this site. German translation skipped.');
        }
    }

    /** @param list<int> $elements */
    private function translate(int $page, array $elements, SymfonyStyle $io): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        // The freshly localized page briefly receives a slug generated from its title.
        // That unpublished intermediate address must never redirect visitors.
        $hooks = &$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'];
        $originalHooks = $hooks;
        try {
            $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest())->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
            unset($hooks['redirects']);
            $this->createGermanRecords($page, $elements, $io);
        } finally {
            $hooks = $originalHooks;
            if ($request === null) {
                unset($GLOBALS['TYPO3_REQUEST']);
            } else {
                $GLOBALS['TYPO3_REQUEST'] = $request;
            }
        }
    }

    /** @param list<int> $elements */
    private function createGermanRecords(int $page, array $elements, SymfonyStyle $io): void
    {
        $translator = GeneralUtility::makeInstance(Translator::class, $page);
        foreach (['pages' => [$page], 'tt_content' => $elements] as $table => $ids) {
            $parentField = $table === 'pages' ? 'l10n_parent' : 'l18n_parent';
            foreach ($ids as $uid) {
                $where = [$parentField => $uid, 'sys_language_uid' => 1, 'deleted' => 0];
                if ($this->one($table, $where)) {
                    $io->writeln('Keep existing German translation of ' . $table . ' ' . $uid);
                    continue;
                }
                $result = $translator->translateWithResult($table, $uid, null, '1', Translator::TRANSLATE_MODE_CREATE_ONLY);
                $translated = $this->one($table, $where);
                if ($result->hasErrors() || !$result->hasTranslations() || !$translated || !$translated['autotranslate_last']) {
                    throw new \RuntimeException(sprintf('Autotranslate failed for %s %d. %s', $table, $uid, $result->getSkippedReasonSummary()));
                }
                if ($table === 'pages') {
                    // Keep the public demo route stable in both languages.
                    $navigation = ['slug' => self::SLUG, 'nav_title' => 'Fährgeschichte'];
                    $this->write(['pages' => [$translated['uid'] => $navigation]]);
                    if (!$this->one('pages', $where + $navigation)) {
                        throw new \RuntimeException('Could not retain the demo path and menu label in German.');
                    }
                }
                if ($table === 'tt_content' && $this->one('sys_file_reference', self::MEDIA + ['uid_foreign' => $uid] + self::ENGLISH)) {
                    $media = $this->one('sys_file_reference', self::MEDIA + [
                        'uid_foreign' => $translated['uid'], 'pid' => $page, 'sys_language_uid' => 1, 'deleted' => 0,
                    ]);
                    if (!$media || !$media['autotranslate_last'] || trim((string)$media['alternative']) === '') {
                        throw new \RuntimeException('Missing translated alternative text for tt_content ' . $uid);
                    }
                }
                $io->writeln(sprintf('Translated %s %d into German (%d fields).', $table, $uid, $result->getTranslatedFieldCount()));
            }
        }
    }
}
