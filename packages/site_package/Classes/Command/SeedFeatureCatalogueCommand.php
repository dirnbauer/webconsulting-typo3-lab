<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Puts the feature catalogue on the home page and on /extensions, right below
 * the film, and hides the blocks it replaces. Those come back with every
 * styleguide seed, so the command runs after it. The hidden blocks stay in
 * the page module, where an editor can show them again.
 */
#[AsCommand(name: 'sitepackage:seed-feature-catalogue', description: 'Show every lab feature with a screenshot on the home page and on /extensions, and hide the blocks this replaces.')]
final class SeedFeatureCatalogueCommand extends Command
{
    private const string TYPE = 'sitepackage_featurecatalogue';
    private const string COPY = __DIR__ . '/../../Resources/Private/Data/Content/desiderio/lab-home.json';
    /** The catalogue follows the last of these on the page. */
    private const array ABOVE = ['desiderio_hero', 'desiderio_featurevideo', 'sitepackage_transcript'];
    /** Page path => replaced blocks, by type and by every heading the seeds gave them. */
    private const array REPLACED = [
        '/' => [
            ['desiderio_contenthighlight', 'Poppy: connect personal agents to TYPO3'],
            ['desiderio_featurecards', 'Six things we wanted in TYPO3'],
            ['desiderio_featurecards', 'Six problems Desiderio solves'],
            ['desiderio_featurealternating', 'Change the theme in three steps'],
            ['desiderio_featurecards', '244 content elements in 10 groups'],
            ['desiderio_featurecards', 'Nine forms, ready to use'],
            ['desiderio_gallery', 'Five elements to start with'],
            ['desiderio_categorycards', 'Everything in this lab'],
            ['desiderio_ctainline', 'See the lab'],
        ],
        '/extensions' => [
            ['desiderio_contenthighlight', 'Poppy: connect personal agents to TYPO3'],
            ['desiderio_blogteasers', 'Design systems for finished pages'],
            ['desiderio_blogteasers', 'Editing that saves editors clicks'],
            ['desiderio_blogteasers', 'Search and forms that fit your site'],
            ['desiderio_blogteasers', 'Sign-in, payments and APIs without custom code'],
        ],
    ];

    public function __construct(private readonly ConnectionPool $connections, private readonly SiteFinder $sites)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show changes without writing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Publish in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production execution requires --allow-production.');
            return Command::FAILURE;
        }
        /** @var array{catalogue: array{header: string, bodytext: string}, extensions: array{hero: array<string, string>, page: array<string, string>}} $copy */
        $copy = json_decode((string)file_get_contents(self::COPY), true, 512, JSON_THROW_ON_ERROR);
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $data = $commands = $log = [];
        foreach (self::REPLACED as $path => $replaced) {
            $page = $path === '/' ? $root : $this->page($path, $root);
            $rows = $this->elements($page);
            $above = $catalogue = $previous = null;
            foreach ($rows as $row) {
                if (in_array($row['CType'], self::ABOVE, true) && !$row['hidden']) {
                    $above = $row['uid'];
                }
            }
            foreach ($rows as $row) {
                if ($row['CType'] === self::TYPE) {
                    $catalogue = ['uid' => $row['uid'], 'after' => $previous] + $row;
                }
                $previous = $row['uid'];
                if (!$row['hidden'] && in_array([$row['CType'], $row['header']], $replaced, true)) {
                    foreach ([$row['uid'], ...$this->translations($row['uid'])] as $uid) {
                        $data['tt_content'][$uid]['hidden'] = 1;
                    }
                    $log[] = $path . ' hide ' . $row['header'];
                }
            }
            $target = $above === null ? $page : -$above;
            if ($catalogue === null) {
                $data['tt_content']['NEW' . md5($path)] = ['pid' => $target, 'CType' => self::TYPE, 'colPos' => 0, 'sys_language_uid' => 0] + $copy['catalogue'];
                $log[] = $path . ' create catalogue';
                continue;
            }
            foreach ($copy['catalogue'] as $field => $value) {
                if ($catalogue[$field] !== $value) {
                    $data['tt_content'][$catalogue['uid']][$field] = $value;
                    $log[] = $path . ' update ' . $field;
                }
            }
            if ($catalogue['after'] !== $above) {
                $commands['tt_content'][$catalogue['uid']]['move'] = $target;
                $log[] = $path . ' move catalogue';
            }
        }
        // The first screen of /extensions names no number: the catalogue counts.
        $page = $this->page('/extensions', $root);
        $hero = array_column($this->elements($page), 'uid', 'CType')['desiderio_hero'] ?? null;
        foreach (['tt_content' => [$hero, $copy['extensions']['hero']], 'pages' => [$page, $copy['extensions']['page']]] as $table => [$uid, $fields]) {
            $changed = $uid === null ? [] : $this->changed($table, $uid, $fields);
            if ($changed !== []) {
                $data[$table][$uid] = $changed;
                $log[] = '/extensions update ' . implode(', ', array_keys($changed));
            }
        }
        $io->listing($log);
        if (!$dryRun && $log !== []) {
            Bootstrap::initializeBackendAuthentication();
            $user = $GLOBALS['BE_USER'] ?? null;
            if (!$user instanceof CommandLineUserAuthentication) {
                throw new \RuntimeException('CLI backend authentication failed.');
            }
            $user->setTemporaryWorkspace(0);
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start($data, $commands);
            $handler->process_datamap();
            $handler->process_cmdmap();
            if ($handler->errorLog !== []) {
                $io->error($handler->errorLog);
                return Command::FAILURE;
            }
        }
        $io->success(sprintf('%s%d change(s).', $dryRun ? '[dry-run] ' : '', count($log)));
        return Command::SUCCESS;
    }

    private function page(string $slug, int $root): int
    {
        $uid = $this->connections->getConnectionForTable('pages')
            ->select(['uid'], 'pages', ['slug' => $slug, 'pid' => $root, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0])->fetchOne();
        return $uid === false ? throw new \RuntimeException('Missing page ' . $slug) : (int)$uid;
    }

    /** @return list<array{uid: int, CType: string, header: string, bodytext: string, hidden: bool}> */
    private function elements(int $page): array
    {
        $rows = $this->connections->getConnectionForTable('tt_content')->select(
            ['uid', 'CType', 'header', 'bodytext', 'hidden'],
            'tt_content',
            ['pid' => $page, 'colPos' => 0, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0],
            [],
            ['sorting' => 'ASC', 'uid' => 'ASC'],
        )->fetchAllAssociative();

        return array_map(static fn (array $row): array => [
            'uid' => (int)$row['uid'],
            'CType' => (string)$row['CType'],
            'header' => (string)$row['header'],
            'bodytext' => (string)$row['bodytext'],
            'hidden' => (bool)$row['hidden'],
        ], $rows);
    }

    /**
     * @param array<string, string> $fields
     * @return array<string, string>
     */
    private function changed(string $table, int $uid, array $fields): array
    {
        $row = $this->connections->getConnectionForTable($table)->select(array_keys($fields), $table, ['uid' => $uid])->fetchAssociative() ?: [];
        return array_filter($fields, static fn (string $value, string $field): bool => ($row[$field] ?? '') !== $value, ARRAY_FILTER_USE_BOTH);
    }

    /** @return list<int> */
    private function translations(int $uid): array
    {
        return array_map(intval(...), $this->connections->getConnectionForTable('tt_content')
            ->select(['uid'], 'tt_content', ['l18n_parent' => $uid, 'deleted' => 0, 't3ver_wsid' => 0])->fetchFirstColumn());
    }
}
