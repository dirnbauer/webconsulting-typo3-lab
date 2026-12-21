<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Features\Addresses\AddressSample;

/**
 * Fills the folder "Address" of the Desiderio site with complete, invented
 * addresses in four languages, their categories, and the address plugin on
 * /desiderio/extensions/addresses/directory.
 *
 * The folder held placeholders ("Load User 93", "Test User 4", "Sample Person
 * 8"). A record of the sample is found by its e-mail address; one that is not
 * there yet takes the next placeholder, and only without a placeholder left
 * does it become a new record. Uids differ between installations, so nothing
 * refers to one. Addresses in other folders are never touched.
 *
 * Everything goes through DataHandler (sitepackage:content:apply and the
 * localize command). A second run reports no changes.
 *
 *     ddev exec vendor/bin/typo3 sitepackage:seed-addresses --dry-run
 *     ddev exec env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-addresses
 *
 * Run it after `sitepackage:seed-developer-tools --feature=addresses`, which
 * creates the page of the plugin, and before the translation step.
 */
#[AsCommand(name: 'sitepackage:seed-addresses', description: 'Fill the folder "Address" of the Desiderio site with complete sample addresses in four languages.')]
final class SeedAddressesCommand extends Command
{
    private const string FOLDER_SLUG = '/address';
    private const string FOLDER_TITLE = 'Address';
    private const string DIRECTORY_SLUG = '/desiderio/extensions/addresses/directory';
    private const string PLACEHOLDERS = '/^(?:load-user|test-user|sample-person)-?\d+(?:-\d+)?$/';
    private const array TRANSLATED = ['position', 'city', 'region', 'description'];
    private const string IMAGE_FOLDER = '1:/user_upload/addresses/';
    private const string PLUGIN_MARKER = 'addresses:directory';
    private const string TSCONFIG_MARKER = '# Category trees of the address fields, written by sitepackage:seed-addresses.';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would change; write nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Write in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Writing in the Production context requires --allow-production.');

            return Command::FAILURE;
        }
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $folder = $this->folder($root);
        if ($folder === 0) {
            $io->error('The Desiderio site has no folder "Address" (/address) below its root page.');

            return Command::FAILURE;
        }

        $sample = AddressSample::fromDirectory();
        $addresses = $sample->addresses();
        $uids = $this->match($folder, array_column($addresses, 'email'));
        $io->writeln(sprintf('Folder "Address": uid %d. %d addresses: %d found or placeholder, %d new.', $folder, count($addresses), count($uids), count($addresses) - count($uids)));

        $keys = $this->apply($this->payload($sample, $addresses, $uids, $folder), $dryRun, $output);
        if ($dryRun) {
            $io->note('Dry run: translations, the plugin and the category trees are checked in a real run only.');

            return Command::SUCCESS;
        }

        foreach ($addresses as $index => $address) {
            $uids[$address['email']] ??= $keys['NEW_address_' . $index];
        }
        Bootstrap::initializeBackendAuthentication();
        $categories = [];
        foreach (array_keys($sample->categories()) as $key) {
            $categories[$key] = $keys['NEW_category_' . $key];
        }
        $this->localize('sys_category', array_values($categories), $io);
        $this->localize('tt_address', array_values($uids), $io);

        $records = [];
        $changed = 0;
        foreach (array_keys(array_slice(AddressSample::LANGUAGES, 1, null, true)) as $language) {
            $overlays = $this->overlays('sys_category', array_values($categories), $language);
            foreach ($sample->categories() as $key => $category) {
                $records[] = ['table' => 'sys_category', 'action' => 'update', 'uid' => $overlays[$categories[$key]], 'set' => ['title' => $category['title'][$language]]];
            }
            $overlays = $this->overlays('tt_address', array_values($uids), $language);
            $translations = [];
            foreach ($addresses as $address) {
                $translations[$overlays[$uids[$address['email']]]] = $address['fields'] + $address['texts'][$language];
            }
            $changed += $this->translate($translations);
        }
        $io->writeln(sprintf('tt_address: %d translations updated.', $changed));
        $records[] = $this->folderRecord($folder, $categories);
        $plugin = $this->pluginRecord($root, $folder);
        if ($plugin === null) {
            $io->warning(sprintf('No page %s yet: run sitepackage:seed-developer-tools --feature=addresses, then this command again for the address plugin.', self::DIRECTORY_SLUG));
        } else {
            $records[] = $plugin;
        }
        $this->apply(['version' => 1, 'site' => 'desiderio', 'language' => 0, 'records' => $records], false, $output);
        if ($plugin !== null) {
            $this->placeAfterIntroduction((int)$plugin['pid']);
        }

        $left = $this->placeholders($folder, array_values($uids));
        if ($left !== []) {
            $io->note(sprintf('%d placeholder addresses are left over in the folder: %s', count($left), implode(', ', $left)));
        }
        $io->success(sprintf('%d addresses, %d categories, %d languages.', count($uids), count($categories), count(AddressSample::LANGUAGES)));

        return Command::SUCCESS;
    }

    /**
     * @param list<array{email: string, fields: array<string, int|float|string>, industry: string, services: list<string>, image: string, texts: array<int, array<string, string>>}> $addresses
     * @param array<string, int> $uids
     * @return array<string, mixed>
     */
    private function payload(AddressSample $sample, array $addresses, array $uids, int $folder): array
    {
        $records = [];
        foreach ($sample->categories() as $key => $category) {
            $parent = $category['parent'] === '' ? 0 : '@NEW_category_' . $category['parent'];
            $identity = ['pid' => $folder, 'parent' => $parent, 'title' => $category['title'][0], 'sys_language_uid' => 0];
            $records[] = [
                'table' => 'sys_category',
                'action' => 'create',
                'key' => 'NEW_category_' . $key,
                'pid' => $folder,
                'match' => $identity,
                'set' => ['parent' => $parent, 'title' => $category['title'][0], 'sys_language_uid' => 0],
            ];
        }
        foreach ($addresses as $index => $address) {
            $record = [
                'table' => 'tt_address',
                'set' => $address['fields'] + $address['texts'][0] + [
                    'hidden' => 0,
                    'sys_language_uid' => 0,
                    'tx_desiderio_industry' => '@NEW_category_' . $address['industry'],
                    'tx_desiderio_services' => implode(',', array_map(static fn(string $key): string => '@NEW_category_' . $key, $address['services'])),
                ],
                'files' => ['image' => $address['image'] === '' ? [] : [[
                    'source' => AddressSample::PORTRAITS . $address['image'],
                    'folder' => self::IMAGE_FOLDER,
                    'alternative' => (string)$address['fields']['name'],
                ]]],
            ];
            $records[] = isset($uids[$address['email']])
                ? $record + ['action' => 'update', 'uid' => $uids[$address['email']]]
                : $record + ['action' => 'create', 'key' => 'NEW_address_' . $index, 'pid' => $folder];
        }

        return ['version' => 1, 'site' => 'desiderio', 'language' => 0, 'records' => $records];
    }

    /**
     * The categories a backend field offers: only its own tree.
     *
     * @param array<string, int> $categories
     * @return array<string, mixed>
     */
    private function folderRecord(int $folder, array $categories): array
    {
        $current = $this->pool->getConnectionForTable('pages')->select(['TSconfig'], 'pages', ['uid' => $folder])->fetchOne();
        $current = is_string($current) ? $current : '';
        $foreign = trim((string)preg_replace('/' . preg_quote(self::TSCONFIG_MARKER, '/') . '.*$/s', '', $current));
        $own = self::TSCONFIG_MARKER . sprintf(
            "\nTCEFORM.tt_address {\n  tx_desiderio_industry.config.treeConfig.startingPoints = %d\n  tx_desiderio_services.config.treeConfig.startingPoints = %d\n}",
            $categories['industry'],
            $categories['service'],
        );

        return ['table' => 'pages', 'action' => 'update', 'uid' => $folder, 'set' => ['TSconfig' => trim($foreign . "\n\n" . $own)]];
    }

    /**
     * The list and detail plugin. It names the folder by uid, which only a
     * command knows: a plugin without a folder shows every address there is.
     *
     * @return array<string, mixed>|null
     */
    private function pluginRecord(int $root, int $folder): ?array
    {
        $page = $root;
        $path = '';
        foreach (explode('/', trim(self::DIRECTORY_SLUG, '/')) as $part) {
            $path .= '/' . $part;
            $page = $this->page($path, $page);
            if ($page === 0) {
                return null;
            }
        }
        $value = static fn(string $name, string $content): string => sprintf('<field index="%s"><value index="vDEF">%s</value></field>', $name, htmlspecialchars($content, ENT_XML1));
        $flexForm = '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data>'
            . '<sheet index="sDEF"><language index="lDEF">'
            . $value('settings.pages', (string)$folder) . $value('settings.recursive', '0')
            . $value('settings.sortBy', 'name') . $value('settings.sortOrder', 'ASC')
            . '</language></sheet><sheet index="sDISPLAY"><language index="lDEF">'
            . $value('settings.displayMode', 'list')
            . '</language></sheet></data></T3FlexForms>';

        return [
            'table' => 'tt_content',
            'action' => 'create',
            'key' => 'NEW_address_plugin',
            'pid' => $page,
            'match' => ['pid' => $page, 'rowDescription' => self::PLUGIN_MARKER, 'sys_language_uid' => 0],
            'set' => [
                'CType' => 'ttaddress_listview',
                'colPos' => 0,
                'sys_language_uid' => 0,
                'rowDescription' => self::PLUGIN_MARKER,
                'pi_flexform' => $flexForm,
            ],
        ];
    }

    /**
     * A new record lands at the top of its page. The introduction, which comes
     * from features/addresses/30-directory.yaml, has to stay above the plugin.
     */
    private function placeAfterIntroduction(int $page): void
    {
        $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid', 'rowDescription'], 'tt_content', [
            'pid' => $page, 'colPos' => 0, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
        ], [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchAllAssociative();
        if (!isset($rows[1]) || $rows[0]['rowDescription'] !== self::PLUGIN_MARKER) {
            return;
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([], ['tt_content' => [(int)$rows[0]['uid'] => ['move' => -(int)$rows[1]['uid']]]]);
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('The address plugin could not be moved below the introduction: ' . implode(' ', array_filter($handler->errorLog, is_string(...))));
        }
    }

    private function folder(int $root): int
    {
        $uid = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'pid' => $root, 'title' => self::FOLDER_TITLE, 'slug' => self::FOLDER_SLUG, 'doktype' => 254, 'deleted' => 0, 'sys_language_uid' => 0,
        ])->fetchOne();

        return is_numeric($uid) ? (int)$uid : 0;
    }

    private function page(string $slug, int $parent): int
    {
        $uid = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', ['pid' => $parent, 'slug' => $slug, 'deleted' => 0, 'sys_language_uid' => 0])->fetchOne();

        return is_numeric($uid) ? (int)$uid : 0;
    }

    /**
     * The record of each sample address: the one with its e-mail address, else
     * the next placeholder.
     *
     * @param list<string> $emails
     * @return array<string, int>
     */
    private function match(int $folder, array $emails): array
    {
        $known = [];
        foreach ($this->rows($folder) as $row) {
            $known[$row['email']] ??= $row['uid'];
        }
        $matched = array_intersect_key($known, array_flip($emails));
        $free = array_keys($this->placeholders($folder, array_values($matched)));
        $result = [];
        foreach ($emails as $email) {
            $uid = $matched[$email] ?? array_shift($free);
            if ($uid !== null) {
                $result[$email] = $uid;
            }
        }

        return $result;
    }

    /**
     * @param list<int> $taken
     * @return array<int, string> uid => slug
     */
    private function placeholders(int $folder, array $taken): array
    {
        $placeholders = [];
        foreach ($this->rows($folder) as $row) {
            if (!in_array($row['uid'], $taken, true) && preg_match(self::PLACEHOLDERS, $row['slug']) === 1) {
                $placeholders[$row['uid']] = $row['slug'];
            }
        }

        return $placeholders;
    }

    /** @return list<array{uid: int, email: string, slug: string}> */
    private function rows(int $folder): array
    {
        $rows = $this->pool->getConnectionForTable('tt_address')
            ->select(['uid', 'email', 'slug'], 'tt_address', ['pid' => $folder, 'deleted' => 0, 'sys_language_uid' => 0], [], ['uid' => 'ASC'])
            ->fetchAllAssociative();

        return array_map(static fn(array $row): array => [
            'uid' => is_numeric($row['uid']) ? (int)$row['uid'] : 0,
            'email' => is_string($row['email']) ? $row['email'] : '',
            'slug' => is_string($row['slug']) ? $row['slug'] : '',
        ], $rows);
    }

    /**
     * Creates the missing translations.
     *
     * @param list<int> $uids
     */
    private function localize(string $table, array $uids, SymfonyStyle $io): void
    {
        foreach (array_keys(array_slice(AddressSample::LANGUAGES, 1, null, true)) as $language) {
            $missing = array_values(array_diff($uids, array_keys($this->overlays($table, $uids, $language))));
            foreach (array_chunk($missing, 50) as $chunk) {
                $handler = GeneralUtility::makeInstance(DataHandler::class);
                $handler->start([], [$table => array_fill_keys($chunk, ['localize' => $language])]);
                $handler->process_cmdmap();
                if ($handler->errorLog !== []) {
                    throw new \RuntimeException(sprintf('%s could not be translated: %s', $table, implode(' ', array_filter($handler->errorLog, is_string(...)))));
                }
            }
            if ($missing !== []) {
                $io->writeln(sprintf('%s: %d translations created for language %d.', $table, count($missing), $language));
            }
        }
    }

    /**
     * Writes the texts of the translations. The texts of tt_address follow
     * the original until the translation says "custom" (l10n_state), which
     * the form of the backend does with its radio buttons.
     *
     * @param array<int, array<string, int|float|string>> $translations
     */
    private function translate(array $translations): int
    {
        $queryBuilder = $this->pool->getQueryBuilderForTable('tt_address');
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('*')->from('tt_address')
            ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter(array_keys($translations), Connection::PARAM_INT_ARRAY)))
            ->executeQuery()->fetchAllAssociative();
        $data = [];
        foreach ($rows as $row) {
            $uid = is_numeric($row['uid']) ? (int)$row['uid'] : 0;
            $changes = array_filter(
                $translations[$uid],
                static fn(int|float|string $value, string $field): bool => (string)$value !== (is_scalar($row[$field] ?? null) ? (string)$row[$field] : ''),
                ARRAY_FILTER_USE_BOTH,
            );
            if ($changes !== []) {
                $data[$uid] = $changes + ['l10n_state' => array_fill_keys(self::TRANSLATED, 'custom')];
            }
        }
        foreach (array_chunk($data, 100, true) as $chunk) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start(['tt_address' => $chunk], []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                throw new \RuntimeException('The translated addresses could not be written: ' . implode(' ', array_filter($handler->errorLog, is_string(...))));
            }
        }

        return count($data);
    }

    /**
     * @param list<int> $uids
     * @return array<int, int> uid of the original => uid of its translation
     */
    private function overlays(string $table, array $uids, int $language): array
    {
        $queryBuilder = $this->pool->getQueryBuilderForTable($table);
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('uid', 'l10n_parent')->from($table)
            ->where(
                $queryBuilder->expr()->in('l10n_parent', $queryBuilder->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)),
                $queryBuilder->expr()->eq('sys_language_uid', $queryBuilder->createNamedParameter($language, Connection::PARAM_INT)),
                $queryBuilder->expr()->eq('deleted', 0),
            )
            ->executeQuery()->fetchAllAssociative();
        $overlays = [];
        foreach ($rows as $row) {
            if (is_numeric($row['l10n_parent']) && is_numeric($row['uid'])) {
                $overlays[(int)$row['l10n_parent']] = (int)$row['uid'];
            }
        }

        return $overlays;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, int> key of a created or matched record => uid
     */
    private function apply(array $payload, bool $dryRun, OutputInterface $output): array
    {
        $apply = $this->getApplication()?->find('sitepackage:content:apply') ?? throw new \RuntimeException('sitepackage:content:apply is unavailable.');
        $file = tempnam(Environment::getVarPath(), 'addresses-');
        if ($file === false) {
            throw new \RuntimeException('Cannot write the payload of the addresses.');
        }
        try {
            file_put_contents($file, json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $arguments = ['payload' => $file, '--dry-run' => $dryRun, '--allow-production' => Environment::getContext()->isProduction()];
            if (!$dryRun) {
                $arguments['--keys-file'] = $file . '.keys';
            }
            if ($apply->run(new ArrayInput($arguments), $output) !== Command::SUCCESS) {
                throw new \RuntimeException('sitepackage:content:apply failed for the addresses.');
            }
            $keys = $dryRun ? [] : json_decode((string)file_get_contents($file . '.keys'), true, 512, JSON_THROW_ON_ERROR);

            return array_filter(is_array($keys) ? $keys : [], is_int(...));
        } finally {
            foreach ([$file, $file . '.keys'] as $temporary) {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }
    }
}
