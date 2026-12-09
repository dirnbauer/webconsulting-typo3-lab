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
    description: 'Publish the Powermail Studio feature page below /features/powermail and link it from the parent page.',
)]
final class SeedPowermailStudioCommand extends Command
{
    private const PAYLOAD_PATH = 'EXT:site_package/Resources/Private/Data/Content/powermail/powermail-studio.payload.json';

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
        $parent = $this->findPowermailParentPage($root);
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
            if (($record['pid'] ?? null) === 0) {
                $record['pid'] = $parent;
                if (is_array($record['match'] ?? null)) {
                    $record['match']['pid'] = $parent;
                }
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

            $linked = $this->linkCollections($records, $uids);
            $moved = $this->orderContent($parent, $records, $uids);
            $io->success(sprintf(
                'Powermail Studio page ready (page uid=%d, %d collection(s) linked, %d move(s)).',
                $uids['NEW_ps_page'] ?? 0,
                $linked,
                $moved,
            ));

            return Command::SUCCESS;
        } finally {
            @unlink($file);
            @unlink($keysFile);
        }
    }

    private function findPowermailParentPage(int $root): int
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

        $powermail = $conn->select(['uid'], 'pages', [
            'pid' => (int)$features[0],
            'slug' => '/features/powermail',
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if (count($powermail) !== 1) {
            throw new \RuntimeException('Expected one /features/powermail page below /features.');
        }

        return (int)$powermail[0];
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

    /**
     * @param list<array<string, mixed>> $records
     * @param array<string, int> $uids
     */
    private function orderContent(int $parent, array $records, array $uids): int
    {
        $moves = [];
        $pageUid = $uids['NEW_ps_page'] ?? 0;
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

        // Place the parent-page link card right after desiderio_benefitcards (or before desiderio_ctabanner) on /features/powermail
        $cardUid = $uids['NEW_ps_parent_link'] ?? 0;
        if ($cardUid > 0) {
            $parentContent = $this->contentOn($parent);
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

        if ($moves === []) {
            return 0;
        }
        $this->runDataHandler([], ['tt_content' => $moves]);

        return count($moves);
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
