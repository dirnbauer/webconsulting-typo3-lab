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
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\NetresearchTalk\TalkOrdering;
use Webconsulting\SitePackage\NetresearchTalk\TalkPayload;

#[AsCommand(
    name: 'sitepackage:seed-powermail-studio',
    description: 'Publish the Powermail Studio feature page at /features/powermail-studio (beside /features/powermail) and link it from /features and /features/powermail.',
)]
final class SeedPowermailStudioCommand extends Command
{
    private const PAYLOAD_PATH = 'EXT:site_package/Resources/Private/Data/Content/powermail/powermail-studio.payload.json';
    private const OLD_SLUG = '/features/powermail/studio';
    private const NEW_SLUG = '/features/powermail-studio';
    private const FEATURES_TEASER_HEADER = 'Search and forms that fit your site';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show content changes without writing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Apply the content in Production.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }

        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        [$featuresUid, $powermailUid] = $this->findFeatureParents($root);
        $teaserUid = $this->findFeaturesTeaserUid($featuresUid);

        if (!$dryRun) {
            $this->initializeLiveBackendUser();
            $migrated = $this->migrateFormerSubpage($featuresUid, $powermailUid, $io);
            if ($migrated > 0) {
                $io->writeln(sprintf('Migrated page uid=%d from %s to %s under /features.', $migrated, self::OLD_SLUG, self::NEW_SLUG));
            }
        }

        $source = GeneralUtility::getFileAbsFileName(self::PAYLOAD_PATH);
        $payload = json_decode((string)file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($payload) || !is_array($payload['records'] ?? null)) {
            throw new \RuntimeException('Powermail Studio payload is invalid.');
        }

        $payload['root'] = $root;
        /** @var list<array<string, mixed>> $records */
        $records = [];
        foreach ($payload['records'] as $record) {
            if (!is_array($record)) {
                continue;
            }
            if (($record['key'] ?? '') === 'NEW_ps_features_teaser' && $teaserUid <= 0) {
                continue;
            }
            $pid = $record['pid'] ?? null;
            if ($pid === 0) {
                $record['pid'] = $featuresUid;
                if (is_array($record['match'] ?? null)) {
                    $record['match']['pid'] = $featuresUid;
                }
            } elseif ($pid === -1) {
                $record['pid'] = $powermailUid;
                if (is_array($record['match'] ?? null)) {
                    $record['match']['pid'] = $powermailUid;
                }
            }
            if (is_array($record['match'] ?? null) && ($record['match']['foreign_table_parent_uid'] ?? null) === -2) {
                $record['match']['foreign_table_parent_uid'] = $teaserUid;
            }
            if (is_array($record['set'] ?? null) && ($record['set']['foreign_table_parent_uid'] ?? null) === -2) {
                $record['set']['foreign_table_parent_uid'] = $teaserUid;
            }
            $records[] = $record;
        }
        $payload['records'] = $records;

        $file = tempnam(Environment::getVarPath(), 'powermail-studio-');
        if ($file === false) {
            throw new \RuntimeException('Cannot prepare the Powermail Studio payload.');
        }
        $keysFile = $file . '.keys';
        try {
            file_put_contents($file, json_encode($payload, JSON_THROW_ON_ERROR));
            $apply = $this->getApplication()?->find('sitepackage:content:apply');
            if ($apply === null) {
                throw new \RuntimeException('sitepackage:content:apply is unavailable.');
            }
            $arguments = [
                'payload' => $file,
                '--dry-run' => $dryRun,
                '--allow-production' => (bool)$input->getOption('allow-production'),
            ];
            if (!$dryRun) {
                $arguments['--keys-file'] = $keysFile;
            }
            $status = $apply->run(new ArrayInput($arguments), $output);
            if ($status !== Command::SUCCESS || $dryRun) {
                return $status;
            }

            $keys = json_decode((string)file_get_contents($keysFile), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($keys)) {
                throw new \RuntimeException('content:apply wrote no record keys.');
            }
            $uids = [];
            foreach ($keys as $key => $uid) {
                $uids[(string)$key] = is_numeric($uid) ? (int)$uid : 0;
            }

            $removed = $this->removeRetiredElements($uids['NEW_ps_page'] ?? 0);
            $linked = $this->linkCollections($records, $uids);
            if ($teaserUid > 0 && ($uids['NEW_ps_features_teaser'] ?? 0) > 0) {
                $linked += $this->appendFeaturesTeaser($teaserUid, $uids['NEW_ps_features_teaser']);
            }
            $moved = $this->orderPageAndContent($featuresUid, $powermailUid, $records, $uids);
            $io->success(sprintf(
                'Powermail Studio page ready at %s (page uid=%d, %d collection(s) linked, %d move(s), %d retired removed).',
                self::NEW_SLUG,
                $uids['NEW_ps_page'] ?? 0,
                $linked,
                $moved,
                $removed,
            ));

            return Command::SUCCESS;
        } finally {
            @unlink($file);
            @unlink($keysFile);
        }
    }

    private function initializeLiveBackendUser(): void
    {
        Bootstrap::initializeBackendAuthentication();
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        if (!$backendUser instanceof CommandLineUserAuthentication) {
            throw new \RuntimeException('No CLI backend user available.');
        }
        $backendUser->setTemporaryWorkspace(0);
    }

    /**
     * Moves an existing /features/powermail/studio page up one level to /features/powermail-studio
     * (right after /features/powermail), preserving all content elements, FAL files and translations.
     */
    private function migrateFormerSubpage(int $featuresUid, int $powermailUid, SymfonyStyle $io): int
    {
        $conn = $this->pool->getConnectionForTable('pages');
        $alreadyAtTarget = $conn->select(['uid'], 'pages', [
            'pid' => $featuresUid,
            'slug' => self::NEW_SLUG,
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if ($alreadyAtTarget !== []) {
            return 0;
        }

        $former = $conn->select(['uid'], 'pages', [
            'pid' => $powermailUid,
            'slug' => self::OLD_SLUG,
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if (count($former) !== 1) {
            return 0;
        }

        $pageUid = (int)$former[0];
        $overlayUids = array_map(
            'intval',
            $conn->select(['uid'], 'pages', [
                'l10n_parent' => $pageUid,
                'deleted' => 0,
                't3ver_wsid' => 0,
            ])->fetchFirstColumn(),
        );

        // Move default page (and DataHandler automatically moves its language overlays) right after /features/powermail
        $this->runDataHandler([], ['pages' => [$pageUid => ['move' => -$powermailUid]]]);

        // Update slug on default page + every localized overlay through DataHandler
        $slugUpdates = [$pageUid => ['slug' => self::NEW_SLUG]];
        foreach ($overlayUids as $overlayUid) {
            $slugUpdates[$overlayUid] = ['slug' => self::NEW_SLUG];
        }
        $this->runDataHandler(['pages' => $slugUpdates], []);

        $io->writeln(sprintf('Updated slug to %s on page %d and %d translation(s).', self::NEW_SLUG, $pageUid, count($overlayUids)));

        return $pageUid;
    }

    /** @return array{0: int, 1: int} */
    private function findFeatureParents(int $root): array
    {
        $conn = $this->pool->getConnectionForTable('pages');
        $features = $conn->select(['uid'], 'pages', [
            'pid' => $root,
            'slug' => '/features',
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if (count($features) !== 1) {
            throw new \RuntimeException('Expected one /features overview below the Desiderio site root.');
        }
        $featuresUid = (int)$features[0];

        $powermail = $conn->select(['uid'], 'pages', [
            'pid' => $featuresUid,
            'slug' => '/features/powermail',
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if (count($powermail) !== 1) {
            throw new \RuntimeException('Expected one /features/powermail page below /features.');
        }

        return [$featuresUid, (int)$powermail[0]];
    }

    private function findFeaturesTeaserUid(int $featuresUid): int
    {
        $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid'], 'tt_content', [
            'pid' => $featuresUid,
            'CType' => 'desiderio_blogteasers',
            'header' => self::FEATURES_TEASER_HEADER,
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();

        return count($rows) === 1 ? (int)$rows[0] : 0;
    }

    /**
     * @param list<array<string, mixed>> $records
     * @param array<string, int> $uids
     */
    private function linkCollections(array $records, array $uids): int
    {
        $byKey = [];
        foreach ($records as $record) {
            $key = (string)($record['key'] ?? '');
            if ($key !== '') {
                $byKey[$key] = $record;
            }
        }

        $linked = 0;
        foreach ($records as $record) {
            $table = (string)($record['table'] ?? '');
            $parentUid = $uids[(string)($record['key'] ?? '')] ?? 0;
            if ($parentUid <= 0) {
                continue;
            }
            foreach (TalkPayload::collections($record) as $collection) {
                $wanted = array_map(static fn (string $k): int => $uids[$k] ?? 0, $collection['keys']);
                $first = $byKey[$collection['keys'][0] ?? ''] ?? null;
                if ($first === null || in_array(0, $wanted, true)) {
                    throw new \RuntimeException(sprintf('%s.%s references an item that was not created.', $table, $collection['field']));
                }
                $childTable = (string)($first['table'] ?? '');
                $set = is_array($first['set'] ?? null) ? $first['set'] : [];
                $rows = $this->collectionChildren($childTable, $parentUid, (string)($set['tablenames'] ?? ''), (string)($set['fieldname'] ?? ''));
                if (TalkOrdering::collectionLinked($rows, $wanted, $this->storedCount($table, $parentUid, $collection['field']))) {
                    continue;
                }
                $this->runDataHandler([$table => [$parentUid => [$collection['field'] => implode(',', $wanted)]]], []);
                $linked++;
            }
        }

        return $linked;
    }

    private function appendFeaturesTeaser(int $teaserUid, int $itemUid): int
    {
        $rows = $this->collectionChildren('blog_teasers_posts', $teaserUid, '', '');
        $existingUids = array_column($rows, 'uid');
        $otherUids = array_values(array_filter($existingUids, static fn (int $u): bool => $u !== $itemUid));
        $wanted = [...$otherUids, $itemUid];
        if (TalkOrdering::collectionLinked($rows, $wanted, $this->storedCount('tt_content', $teaserUid, 'desiderio_blogteasers_posts'))) {
            return 0;
        }
        $this->runDataHandler(['tt_content' => [$teaserUid => ['desiderio_blogteasers_posts' => implode(',', $wanted)]]], []);

        return 1;
    }

    /**
     * @param list<array<string, mixed>> $records
     * @param array<string, int> $uids
     */
    private function orderPageAndContent(int $featuresUid, int $powermailUid, array $records, array $uids): int
    {
        $moved = 0;
        $pageUid = $uids['NEW_ps_page'] ?? 0;

        // Keep /features/powermail-studio immediately after /features/powermail under /features
        if ($pageUid > 0) {
            $siblings = array_map(
                'intval',
                $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
                    'pid' => $featuresUid,
                    'sys_language_uid' => 0,
                    'deleted' => 0,
                    't3ver_wsid' => 0,
                ], [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchFirstColumn(),
            );
            $pmPos = array_search($powermailUid, $siblings, true);
            $psPos = array_search($pageUid, $siblings, true);
            if ($pmPos !== false && $psPos !== $pmPos + 1) {
                $this->runDataHandler([], ['pages' => [$pageUid => ['move' => -$powermailUid]]]);
                $moved++;
            }
        }

        $moves = [];
        if ($pageUid > 0) {
            $ordered = [];
            foreach ($records as $record) {
                if (($record['table'] ?? '') === 'tt_content' && ($record['pid'] ?? '') === '@NEW_ps_page') {
                    $uid = $uids[(string)($record['key'] ?? '')] ?? 0;
                    if ($uid > 0) {
                        $ordered[] = $uid;
                    }
                }
            }
            $current = array_column($this->contentOn($pageUid), 'uid');
            if ($ordered !== [] && $current !== $ordered) {
                $prev = null;
                foreach ($ordered as $uid) {
                    $moves[$uid] = ['move' => $prev === null ? $pageUid : -$prev];
                    $prev = $uid;
                }
            }
        }

        // Place the /features/powermail link card right after desiderio_benefitcards
        $cardUid = $uids['NEW_ps_parent_link'] ?? 0;
        if ($cardUid > 0) {
            $parentContent = $this->contentOn($powermailUid);
            $anchor = 0;
            foreach ($parentContent as $row) {
                if ($row['CType'] === 'desiderio_benefitcards') {
                    $anchor = $row['uid'];
                    break;
                }
            }
            if ($anchor === 0) {
                $anchor = TalkOrdering::cardAnchor($parentContent, $cardUid);
            }
            if ($anchor > 0 && !TalkOrdering::cardInPlace($parentContent, $cardUid, $anchor)) {
                $moves[$cardUid] = ['move' => -$anchor];
            }
        }

        if ($moves !== []) {
            $this->runDataHandler([], ['tt_content' => $moves]);
            $moved += count($moves);
        }

        return $moved;
    }

    private function removeRetiredElements(int $pageUid): int
    {
        if ($pageUid <= 0) {
            return 0;
        }
        $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid'], 'tt_content', [
            'pid' => $pageUid,
            'rowDescription' => 'powermail-studio:install',
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if ($rows === []) {
            return 0;
        }
        $cmdMap = [];
        foreach ($rows as $uid) {
            $cmdMap['tt_content'][(int)$uid] = ['delete' => 1];
        }
        $this->runDataHandler([], $cmdMap);

        return count($rows);
    }

    /** @return list<array{uid: int, sorting: int}> */
    private function collectionChildren(string $table, int $parentUid, string $tablenames, string $fieldname): array
    {
        $qb = $this->pool->getQueryBuilderForTable($table);
        $qb->getRestrictions()->removeAll();
        $constraints = [
            $qb->expr()->eq('foreign_table_parent_uid', $qb->createNamedParameter($parentUid, Connection::PARAM_INT)),
            $qb->expr()->eq('sys_language_uid', 0),
            $qb->expr()->eq('deleted', 0),
            $qb->expr()->eq('t3ver_wsid', 0),
        ];
        if ($tablenames !== '') {
            $constraints[] = $qb->expr()->eq('tablenames', $qb->createNamedParameter($tablenames));
        }
        if ($fieldname !== '') {
            $constraints[] = $qb->expr()->eq('fieldname', $qb->createNamedParameter($fieldname));
        }

        $rows = $qb->select('uid', 'sorting')
            ->from($table)
            ->where(...$constraints)
            ->orderBy('sorting', 'ASC')
            ->addOrderBy('uid', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        return array_map(
            static fn (array $row): array => [
                'uid' => (int)$row['uid'],
                'sorting' => (int)$row['sorting'],
            ],
            $rows,
        );
    }

    private function storedCount(string $table, int $uid, string $field): int
    {
        $value = $this->pool->getConnectionForTable($table)->select([$field], $table, ['uid' => $uid])->fetchOne();
        return is_numeric($value) ? (int)$value : 0;
    }

    /** @return list<array{uid: int, rowDescription: string, CType: string}> */
    private function contentOn(int $page): array
    {
        $rows = $this->pool->getConnectionForTable('tt_content')->select(['uid', 'rowDescription', 'CType'], 'tt_content', [
            'pid' => $page,
            'colPos' => 0,
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ], [], ['sorting' => 'ASC', 'uid' => 'ASC'])->fetchAllAssociative();

        return array_map(static fn (array $row): array => [
            'uid' => (int)$row['uid'],
            'rowDescription' => (string)$row['rowDescription'],
            'CType' => (string)$row['CType'],
        ], $rows);
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $dataMap
     * @param array<string, array<int, array<string, mixed>>> $cmdMap
     */
    private function runDataHandler(array $dataMap, array $cmdMap): void
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($dataMap, $cmdMap);
        if ($dataMap !== []) {
            $handler->process_datamap();
        }
        if ($cmdMap !== []) {
            $handler->process_cmdmap();
        }
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('DataHandler failed: ' . implode('; ', $handler->errorLog));
        }
    }
}
