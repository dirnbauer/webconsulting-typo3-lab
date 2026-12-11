<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\SitePackage\NetresearchTalk\TalkOrdering;

#[AsCommand(name: 'sitepackage:seed-typewright-connector', description: 'Apply the Typewright Connector diagram page and its AI overview link.')]
final class SeedTypewrightConnectorCommand extends Command
{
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
        $root = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        $parents = $this->pool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'pid' => $root,
            'slug' => '/ai',
            'sys_language_uid' => 0,
            'deleted' => 0,
            't3ver_wsid' => 0,
        ])->fetchFirstColumn();
        if (count($parents) !== 1) {
            throw new \RuntimeException('Expected one AI overview below the Desiderio site root.');
        }
        $parent = (int)$parents[0];
        $source = GeneralUtility::getFileAbsFileName('EXT:site_package/Resources/Private/Data/Content/typewright/connector.payload.json');
        $payload = json_decode((string)file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);
        $payload['root'] = $root;
        foreach ($payload['records'] as &$record) {
            if ($record['pid'] === 0) {
                $record['pid'] = $parent;
                $record['match']['pid'] = $parent;
            }
        }
        unset($record);

        $file = tempnam(Environment::getVarPath(), 'typewright-connector-');
        if ($file === false) {
            throw new \RuntimeException('Cannot prepare the Typewright Connector payload.');
        }
        $keysFile = $file . '.keys';
        try {
            file_put_contents($file, json_encode($payload, JSON_THROW_ON_ERROR));
            $apply = $this->getApplication()?->find('sitepackage:content:apply');
            if ($apply === null) {
                throw new \RuntimeException('sitepackage:content:apply is unavailable.');
            }
            $dryRun = (bool)$input->getOption('dry-run');
            $arguments = [
                'payload' => $file,
                '--dry-run' => $dryRun,
                '--allow-production' => (bool)$input->getOption('allow-production'),
            ];
            if (!$dryRun) {
                $arguments['--keys-file'] = $keysFile;
            }
            $status = $apply->run(new ArrayInput($arguments), $output);
            if ($status === Command::SUCCESS && !$dryRun) {
                $keys = json_decode((string)file_get_contents($keysFile), true, 512, JSON_THROW_ON_ERROR);
                $this->orderContent($parent, $keys);
            }
            return $status;
        } finally {
            unlink($file);
            if (is_file($keysFile)) {
                unlink($keysFile);
            }
        }
    }

    /** @param array<string, int> $keys */
    private function orderContent(int $parent, array $keys): void
    {
        $intro = $keys['NEW_typewright_connector_intro'];
        $diagram = $keys['NEW_typewright_connector_diagram'];
        $card = $keys['NEW_typewright_connector_ai_link'];
        $hub = $this->contentOn($parent);
        $anchor = TalkOrdering::cardAnchor($hub, $card);
        foreach ($hub as $row) {
            if ($row['rowDescription'] === 'nrtalk:hub-ai') {
                $anchor = $row['uid'];
                break;
            }
        }

        $moves = [];
        if (!TalkOrdering::cardInPlace($this->contentOn($keys['NEW_typewright_connector_page']), $diagram, $intro)) {
            $moves[$diagram] = ['move' => -$intro];
        }
        if ($anchor > 0 && !TalkOrdering::cardInPlace($hub, $card, $anchor)) {
            $moves[$card] = ['move' => -$anchor];
        }
        if ($moves === []) {
            return;
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start([], ['tt_content' => $moves]);
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException('DataHandler could not order the Typewright Connector content.');
        }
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
}
