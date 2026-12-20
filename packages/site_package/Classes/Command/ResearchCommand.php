<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\SitePackage\Research\Catalog;
use Webconsulting\SitePackage\Research\Search;
use Webconsulting\SitePackage\Research\Sources;

#[AsCommand(name: 'sitepackage:research', description: 'Index research records or install the initial Desiderio demo.')]
final class ResearchCommand extends Command
{
    private const INTRO = [
        'header' => 'Wir forschen, damit aus Fragen gute Entscheidungen werden.',
        'subheadline' => 'Wo braucht ein Schulhof Schatten? Wie bleibt unser Wasser sauber? Wir messen vor Ort, prüfen unsere Ergebnisse und zeigen, was sich im Alltag bewährt.',
    ];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly Catalog $catalog,
        private readonly Search $search,
        private readonly Sources $sources,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('refresh-related', null, InputOption::VALUE_NONE, 'Refresh local OpenAlex snapshots for MCP.');
        $this->addOption('seed', null, InputOption::VALUE_NONE, 'Install or complete the research demo.');
        $this->addOption('allow-production', null, InputOption::VALUE_NONE, 'Allow seeding in Production.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('seed')) {
            $context = Environment::getContext();
            if (!$context->isDevelopment() && !($context->isProduction() && $input->getOption('allow-production'))) {
                throw new \RuntimeException('Seed in Development or explicitly pass --allow-production in Production.');
            }
            $this->pool->getConnectionForTable('pages')->transactional($this->install(...));
        }
        if ($input->getOption('refresh-related')) {
            $status = Command::SUCCESS;
            foreach ($this->catalog->records(Catalog::TOPIC) as $topic) {
                try {
                    $output->writeln($topic['title'] . ' · ' . count($this->sources->related($topic)['items']));
                } catch (\Throwable) {
                    $output->writeln('OpenAlex unavailable · ' . $topic['title']);
                    $status = Command::FAILURE;
                }
            }
            return $status;
        }
        $output->writeln('PID ' . $this->catalog->pid() . ' · Solr ' . $this->search->index());
        $output->writeln('Treffer ' . $this->search->find([])['total']);
        return Command::SUCCESS;
    }

    private function install(Connection $db): void
    {
        $this->createPortal($db);
        $pid = $this->catalog->pid();
        // Earlier installations rendered the introduction directly in the template.
        $original = ['pid' => $pid, 'CType' => 'sitepackage_research', 'header' => 'Forschungsportal', 'deleted' => 0];
        foreach ($db->select(['uid', 'subheadline'], 'tt_content', $original)->fetchAllAssociative() as $element) {
            if (trim((string)$element['subheadline']) === '') {
                $db->update('tt_content', self::INTRO, ['uid' => $element['uid']]);
            }
        }
        $path = dirname(__DIR__, 2) . '/Resources/Private/Data/Research/';
        $stories = json_decode((string)file_get_contents($path . 'stories.json'), true, flags: JSON_THROW_ON_ERROR);
        $leads = json_decode((string)file_get_contents($path . 'leads.json'), true, flags: JSON_THROW_ON_ERROR);
        // Complete the original demo without overwriting editorial changes.
        foreach ($this->catalog->records(Catalog::ENTRY) as $uid => $row) {
            $doi = substr($row['origin'], strlen('https://doi.org/'));
            $copy = $row['demo'] ? ($stories[$row['title']] ?? []) : [];
            if (str_starts_with($row['origin'], 'https://doi.org/') && isset($leads[$doi])) {
                $copy = ['summary' => $leads[$doi]];
            }
            $missing = array_filter($copy, static fn(string $field): bool => trim((string)$row[$field]) === '', ARRAY_FILTER_USE_KEY);
            if ($missing) {
                $db->update(Catalog::ENTRY, $missing, ['uid' => $uid, 'pid' => $pid]);
            }
        }
        $this->createGuide($db, $pid);
    }

    private function createGuide(Connection $db, int $portal): void
    {
        $slug = '/features/forschungsdatenbank';
        if ($db->count('*', 'pages', ['pid' => 1068, 'slug' => $slug, 'deleted' => 0])) {
            return;
        }
        if (!$db->count('*', 'pages', ['uid' => 1068, 'pid' => 505, 'deleted' => 0])) {
            throw new \RuntimeException('Missing Desiderio features page.');
        }
        $page = ['pid' => 1068, 'title' => 'Research database', 'slug' => $slug, 'doktype' => 1,
            'sorting' => 29000, 'tx_desiderio_h1_sronly' => 1, 'tstamp' => time(), 'crdate' => time()];
        $db->insert('pages', $page);
        $pid = (int)$db->lastInsertId();
        $db->insert('pages', ['title' => 'Forschungsdatenbank', 'sys_language_uid' => 1, 'l10n_parent' => $pid] + $page);
        $db->insert('tt_content', [
            'pid' => $pid, 'CType' => 'desiderio_headerpage', 'sys_language_uid' => 0,
            'header' => 'Research database', 'eyebrow' => 'Website tools',
            'subheadline' => 'How does a research project get into the portal? Find an institution, select its research topics and add your own introduction to the source record.',
            'button_text' => 'Open the research portal', 'button_link' => 't3://page?uid=' . $portal,
            'sorting' => 128, 'colPos' => 0, 'tstamp' => time(), 'crdate' => time(),
        ]);
    }

    private function createPortal(Connection $db): void
    {
        if ($this->catalog->pid()) {
            return;
        }
        $parent = $this->catalog->resourcesPid();
        if (!$parent) {
            throw new \RuntimeException('Missing Desiderio resources page.');
        }
        $page = ['pid' => $parent, 'title' => 'Forschungsportal', 'slug' => Catalog::SLUG, 'doktype' => 1,
            'sorting' => 30000, 'tstamp' => time(), 'crdate' => time(), 'no_index' => 1];
        $db->insert('pages', $page);
        $pid = (int)$db->lastInsertId();
        $db->insert('pages', $page + ['sys_language_uid' => 1, 'l10n_parent' => $pid]);
        $content = ['pid' => $pid, 'CType' => 'sitepackage_research',
            'tstamp' => time(), 'crdate' => time(), 'colPos' => 0] + self::INTRO;
        $db->insert('tt_content', $content);
        $db->insert('tt_content', $content + ['sys_language_uid' => 1, 'l18n_parent' => (int)$db->lastInsertId()]);
        $path = dirname(__DIR__, 2) . '/Resources/Private/Data/Research/';
        $topics = [];
        $features = [
            'Wie viel Schatten braucht ein Schulhof?' => 1,
            'Nachtfalter im Licht der Straßenlaternen' => 2,
            'Wie viel Brot braucht ein Dorf?' => 3,
        ];
        foreach (Yaml::parseFile($path . 'examples.yaml') as $n => $topic) {
            $examples = $topic['examples'];
            unset($topic['examples']);
            $db->insert(Catalog::TOPIC, ['pid' => $pid] + $topic);
            $topics[$n] = (int)$db->lastInsertId();
            foreach ($examples as $i => $title) {
                $db->insert(Catalog::ENTRY, [
                    'pid' => $pid, 'title' => $title, 'kind' => $i % 3 === 1 ? 'paper' : 'project',
                    'topic' => $topics[$n], 'priority' => $features[$title] ?? 0, 'title_language' => 'de', 'demo' => 1,
                    'publication_date' => sprintf('%d-%02d-%02d', 2017 + $i, 1 + ($n + $i) % 11, 5 + $n),
                ]);
            }
        }
        $snapshot = json_decode((string)file_get_contents($path . 'crossref.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($snapshot as [$n, $grant, $date, $title, $doi]) {
            $db->insert(Catalog::ENTRY, [
                'pid' => $pid, 'topic' => $topics[$n], 'title' => $title, 'kind' => $grant ? 'project' : 'paper',
                'publication_date' => $date, 'origin' => 'https://doi.org/' . $doi,
                'title_language' => match ($doi) {
                    '10.47668/edusaintek.v10i1.642', '10.56444/agrifoodtech.v1i1.52', '10.55606/jurrikes.v5i2.8808' => 'id',
                    '10.67599/anr-25-ce28-2246' => 'fr',
                    default => 'en',
                },
                'priority' => match ($title) {
                    'Safeguarding European wild pollinators' => 4,
                    'Wildfires jeopardize drinking water safety' => 5,
                    'Air pollution hurts honeybees' => 6,
                    default => 0,
                },
            ]);
        }
    }
}
