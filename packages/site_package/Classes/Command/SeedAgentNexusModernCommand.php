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
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\Navigation\RootScopedPageFinder;

/**
 * Writes the introductions of the Agent Nexus pages: the animated stages, the
 * comparison of the six protocols and the texts of playground and docs.
 *
 * It takes over the plain text elements that agentnexus:seed-site and earlier
 * versions of sitepackage:seed-poppy created, so their uids and anchors stay.
 * Demo plugins, explainers and the Poppy field guide are read for their
 * position and never written. Both other seeders put their own version back,
 * so this command runs after them; a second run changes nothing.
 *
 *     ddev exec env SITEPACKAGE_RESEED_WITHOUT_HISTORY=1 vendor/bin/typo3 sitepackage:seed-agent-nexus-modern
 */
#[AsCommand(name: 'sitepackage:seed-agent-nexus-modern', description: 'Write the animated introductions and the protocol comparison of the Agent Nexus pages.')]
final class SeedAgentNexusModernCommand extends Command
{
    private const string TYPE = 'sitepackage_nexusstage';
    private const string PAYLOAD = __DIR__ . '/../../Resources/Private/Data/Content/agent-nexus/pages.yaml';
    /** Fields the payload may set; a field it leaves out is emptied. */
    private const array FIELDS = [
        'nexus_animation', 'subheader', 'header', 'bodytext',
        'primary_button_text', 'primary_button_link', 'secondary_button_text', 'secondary_button_link',
    ];

    public function __construct(private readonly ConnectionPool $pool, private readonly SiteFinder $sites)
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
        /** @var array{pages: array<string, list<array<string, string|array<string, string>>>>} $payload */
        $payload = Yaml::parseFile(self::PAYLOAD);
        $root = $this->sites->getSiteByIdentifier('agent-nexus')->getRootPageId();
        $pages = [];
        foreach (array_keys($payload['pages']) as $slug) {
            $pages[$slug] = $this->page($slug, $root);
        }
        if (!$dryRun) {
            Bootstrap::initializeBackendAuthentication();
            $user = $GLOBALS['BE_USER'] ?? null;
            if (!$user instanceof CommandLineUserAuthentication) {
                throw new \RuntimeException('CLI backend authentication failed.');
            }
            $user->setTemporaryWorkspace(0);
        }

        // Every element exists before a text links to it.
        $log = $uids = [];
        foreach ($payload['pages'] as $slug => $elements) {
            foreach ($elements as $element) {
                $marker = $this->string($element, 'marker');
                $uid = $this->find($pages[$slug], $element);
                if ($uid === 0) {
                    $log[] = $slug . ' create ' . $marker;
                    if (!$dryRun) {
                        $uid = $this->create($pages[$slug], $marker, $this->string($element, 'header'));
                    }
                }
                $uids[$marker] = $uid;
            }
        }
        foreach ($payload['pages'] as $slug => $elements) {
            foreach ($elements as $element) {
                $marker = $this->string($element, 'marker');
                $uid = $uids[$marker];
                if ($uid === 0) {
                    continue;
                }
                $changed = $this->changed($uid, $marker, $element, $root, $uids);
                if ($changed !== []) {
                    $log[] = $slug . ' update ' . $marker . ': ' . implode(', ', array_keys($changed));
                    if (!$dryRun) {
                        $this->process(['tt_content' => [$uid => $changed]], []);
                    }
                }
                $target = $this->misplaced($pages[$slug], $uid, $this->string($element, 'after'));
                if ($target !== null) {
                    $log[] = $slug . ' move ' . $marker;
                    if (!$dryRun) {
                        $this->process([], ['tt_content' => [$uid => ['move' => $target]]]);
                    }
                }
            }
        }
        $io->listing($log);
        $io->success(sprintf('%s%d change(s).', $dryRun ? '[dry-run] ' : '', count($log)));

        return Command::SUCCESS;
    }

    /** @param array<string, string|array<string, string>> $element */
    private function string(array $element, string $key): string
    {
        $value = $element[$key] ?? '';

        return is_string($value) ? $value : throw new \RuntimeException('Expected text for ' . $key);
    }

    /**
     * The element with this marker, or the older one it replaces.
     *
     * @param array<string, string|array<string, string>> $element
     */
    private function find(int $page, array $element): int
    {
        $lookups = [['rowDescription' => $this->string($element, 'marker')]];
        if (is_array($element['adopt'] ?? null)) {
            $lookups[] = $element['adopt'];
        }
        foreach ($lookups as $match) {
            $uids = $this->pool->getConnectionForTable('tt_content')->select(
                ['uid'],
                'tt_content',
                $match + ['pid' => $page, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0],
            )->fetchFirstColumn();
            if (count($uids) > 1) {
                throw new \RuntimeException('More than one element matches ' . implode(', ', $match));
            }
            if ($uids !== []) {
                return (int)$uids[0];
            }
        }

        return 0;
    }

    private function create(int $page, string $marker, string $header): int
    {
        $handler = $this->process(['tt_content' => ['NEW_stage' => [
            'pid' => $page, 'CType' => self::TYPE, 'colPos' => 0, 'sys_language_uid' => 0,
            'rowDescription' => $marker, 'header' => $header,
        ]]], []);

        return (int)($handler->substNEWwithIDs['NEW_stage'] ?? 0);
    }

    /**
     * @param array<string, string|array<string, string>> $element
     * @param array<string, int> $uids
     * @return array<string, string>
     */
    private function changed(int $uid, string $marker, array $element, int $root, array $uids): array
    {
        $wanted = ['CType' => self::TYPE, 'rowDescription' => $marker, 'header_layout' => '2', 'hidden' => '0'];
        foreach (self::FIELDS as $field) {
            $wanted[$field] = $this->links(trim($this->string($element, $field)), $root, $uids);
        }
        $row = $this->pool->getConnectionForTable('tt_content')
            ->select(array_keys($wanted), 'tt_content', ['uid' => $uid])->fetchAssociative() ?: [];

        return array_filter(
            $wanted,
            static fn (string $value, string $field): bool => self::normalise((string)($row[$field] ?? '')) !== self::normalise($value),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** The rich text transformation breaks lines between blocks; that is not a change. */
    private static function normalise(string $value): string
    {
        return trim((string)preg_replace('/>\s+</', '><', $value));
    }

    /** @param array<string, int> $uids */
    private function links(string $value, int $root, array $uids): string
    {
        return (string)preg_replace_callback('/\{(page|element):([^}]+)\}/', function (array $match) use ($root, $uids): string {
            if ($match[1] === 'page') {
                return 't3://page?uid=' . $this->page($match[2], $root);
            }
            $connection = $this->pool->getConnectionForTable('tt_content');
            $uid = $uids[$match[2]] ?? (int)$connection->select(
                ['uid'],
                'tt_content',
                ['tx_agentnexus_seed_key' => $match[2], 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0],
            )->fetchOne();
            if ($uid === 0) {
                // Only a dry run can get here for an element of this payload.
                return isset($uids[$match[2]]) ? '#' : throw new \RuntimeException('Missing element ' . $match[2] . '. Run agentnexus:seed-site first.');
            }
            $page = (int)$connection->select(['pid'], 'tt_content', ['uid' => $uid])->fetchOne();

            return 't3://page?uid=' . $page . '#' . $uid;
        }, $value);
    }

    /** The move target when the element is not right behind its predecessor, null when it is. */
    private function misplaced(int $page, int $uid, string $after): ?int
    {
        $rows = $this->pool->getConnectionForTable('tt_content')->select(
            ['uid', 'CType', 'rowDescription'],
            'tt_content',
            ['pid' => $page, 'colPos' => 0, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0],
            [],
            ['sorting' => 'ASC', 'uid' => 'ASC'],
        )->fetchAllAssociative();
        $anchor = $previous = $current = 0;
        foreach ($rows as $row) {
            if ((int)$row['uid'] === $uid) {
                $current = $previous;
            }
            if ($anchor === 0 && $after !== '' && in_array($after, [$row['CType'], $row['rowDescription']], true)) {
                $anchor = (int)$row['uid'];
            }
            $previous = (int)$row['uid'];
        }
        if ($current === $anchor) {
            return null;
        }

        return $anchor === 0 ? $page : -$anchor;
    }

    private function page(string $slug, int $root): int
    {
        return RootScopedPageFinder::findOptional($this->pool, $slug, $root, includeHidden: false)
            ?? throw new \RuntimeException('Missing Agent Nexus page ' . $slug);
    }

    /**
     * @param array<string, array<int|string, array<string, string|int>>> $data
     * @param array<string, array<int, array<string, int>>> $commands
     */
    private function process(array $data, array $commands): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $handler->errorLog));
        }

        return $handler;
    }
}
