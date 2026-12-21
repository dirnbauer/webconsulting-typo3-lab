<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use Webconsulting\SitePackage\Research\Catalog;
use Webconsulting\SitePackage\Research\Search;
use Webconsulting\SitePackage\Research\Sources;

#[AsCommand(name: 'sitepackage:research', description: 'Index research records or install the initial Desiderio demo.')]
final class ResearchCommand extends Command
{
    private const OLD_SLUG = '/resources/forschungsportal';

    private const INTRO = [
        'header' => 'Research that turns questions into better decisions.',
        'subheadline' => 'Where does a schoolyard need shade? How can we keep water clean? We take measurements, check the results and show what works in everyday life.',
    ];

    private const INTRO_DE = [
        'header' => 'Wir forschen, damit aus Fragen gute Entscheidungen werden.',
        'subheadline' => 'Wo braucht ein Schulhof Schatten? Wie bleibt unser Wasser sauber? Wir messen vor Ort, prüfen unsere Ergebnisse und zeigen, was sich im Alltag bewährt.',
    ];

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly Catalog $catalog,
        private readonly Search $search,
        private readonly Sources $sources,
        private readonly SiteFinder $sites,
        private readonly FlexFormTools $flexForms,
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
        $this->redirectFormerUrls($db);
        // Earlier installations rendered the introduction directly in the template.
        $original = ['pid' => $pid, 'CType' => 'sitepackage_research', 'header' => 'Forschungsportal', 'deleted' => 0];
        foreach ($db->select(['uid', 'subheadline', 'sys_language_uid'], 'tt_content', $original)->fetchAllAssociative() as $element) {
            if (trim((string)$element['subheadline']) === '') {
                $db->update('tt_content', $element['sys_language_uid'] ? self::INTRO_DE : self::INTRO, ['uid' => $element['uid']]);
            }
        }
        $db->update('pages', ['title' => 'Research Atlas'], ['uid' => $pid, 'title' => 'Forschungsportal']);
        $db->update('pages', ['title' => 'Forschungsatlas'], ['l10n_parent' => $pid, 'sys_language_uid' => 1, 'title' => 'Forschungsportal']);
        $db->update('tt_content', self::INTRO, [
            'pid' => $pid, 'CType' => 'sitepackage_research', 'sys_language_uid' => 0, 'deleted' => 0,
        ] + self::INTRO_DE);
        $db->update(Catalog::ENTRY, ['text_language' => 'de'], ['pid' => $pid, 'text_language' => '']);
        $db->update(Catalog::TOPIC, ['title_language' => 'de'], ['pid' => $pid, 'title_language' => '']);
        $db->update(Catalog::INSTITUTION, ['title_language' => 'en'], ['pid' => $pid, 'title' => 'University of Vienna', 'title_language' => '']);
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
        $guide = $this->createGuide($db, $pid);
        $this->createSelection($db, $guide);
    }

    private function createSelection(Connection $db, int $guide): void
    {
        $element = ['pid' => $guide, 'CType' => 'sitepackage_researchselection', 'sys_language_uid' => 0];
        if ($db->count('*', 'tt_content', $element)) {
            return;
        }
        $records = array_column($this->catalog->records(Catalog::ENTRY), 'uid', 'title');
        $ids = array_filter([
            $records['Nachtfalter im Licht der Straßenlaternen'] ?? null,
            $records['Wie viel Schatten braucht ein Schulhof?'] ?? null,
            $records['Wie viel Brot braucht ein Dorf?'] ?? null,
        ]);
        if (!$ids) {
            return;
        }
        $db->insert('tt_content', $element + [
            'header' => 'From the Research Atlas',
            'pi_flexform' => $this->flexForms->flexArray2Xml([
                'data' => ['sDEF' => ['lDEF' => ['settings.entries' => ['vDEF' => implode(',', $ids)]]]],
            ]),
            'sorting' => 1024, 'colPos' => 0, 'tstamp' => time(), 'crdate' => time(),
        ]);
    }

    private function createGuide(Connection $db, int $portal): int
    {
        $slug = '/features/forschungsdatenbank';
        $pid = (int)$db->select(['uid'], 'pages', [
            'pid' => 1068, 'slug' => $slug, 'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0,
        ])->fetchOne();
        if ($pid) {
            $db->update('pages', ['title' => 'Research Atlas in TYPO3'], ['uid' => $pid, 'title' => 'Research database']);
            $db->update('pages', ['title' => 'Forschungsatlas in TYPO3'], ['l10n_parent' => $pid, 'sys_language_uid' => 1, 'title' => 'Forschungsdatenbank']);
            $hero = ['pid' => $pid, 'CType' => 'desiderio_headerpage', 'sys_language_uid' => 0, 'deleted' => 0];
            $db->update('tt_content', ['header' => 'Research Atlas in TYPO3'], $hero + ['header' => 'Research database']);
            $db->update('tt_content', ['button_text' => 'Open the Research Atlas'], $hero + ['button_text' => 'Open the research portal']);
            $db->update('tt_content', [
                'subheadline' => 'How does a research project get into the Research Atlas? Find an institution, select its research topics and add your own introduction to the source record.',
            ], $hero + [
                'subheadline' => 'How does a research project get into the portal? Find an institution, select its research topics and add your own introduction to the source record.',
            ]);
            return $pid;
        }
        if (!$db->count('*', 'pages', ['uid' => 1068, 'pid' => 505, 'deleted' => 0])) {
            throw new \RuntimeException('Missing Desiderio features page.');
        }
        $page = ['pid' => 1068, 'title' => 'Research Atlas in TYPO3', 'slug' => $slug, 'doktype' => 1,
            'sorting' => 29000, 'tx_desiderio_h1_sronly' => 1, 'tstamp' => time(), 'crdate' => time()];
        $db->insert('pages', $page);
        $pid = (int)$db->lastInsertId();
        $db->insert('pages', ['title' => 'Forschungsatlas in TYPO3', 'sys_language_uid' => 1, 'l10n_parent' => $pid] + $page);
        $db->insert('tt_content', [
            'pid' => $pid, 'CType' => 'desiderio_headerpage', 'sys_language_uid' => 0,
            'header' => 'Research Atlas in TYPO3', 'eyebrow' => 'Website tools',
            'subheadline' => 'How does a research project get into the Research Atlas? Find an institution, select its research topics and add your own introduction to the source record.',
            'button_text' => 'Open the Research Atlas', 'button_link' => 't3://page?uid=' . $portal,
            'sorting' => 128, 'colPos' => 0, 'tstamp' => time(), 'crdate' => time(),
        ]);
        return $pid;
    }

    private function redirectFormerUrls(Connection $db): void
    {
        foreach ($this->sites->getSiteByIdentifier('desiderio')->getLanguages() as $language) {
            $base = $language->getBase();
            $prefix = rtrim($base->getPath(), '/');
            $source = [
                'source_host' => $base->getHost() ?: '*',
                'source_path' => $prefix . self::OLD_SLUG,
            ];
            if (!$db->count('*', 'sys_redirect', $source + ['deleted' => 0])) {
                // A page link adds a cHash to search queries, causing a second redirect.
                $db->insert('sys_redirect', $source + [
                    'target' => (string)$base->withPath($prefix . Catalog::SLUG . '/'),
                    'target_statuscode' => 301, 'keep_query_parameters' => 1,
                    'createdon' => time(), 'updatedon' => time(),
                ]);
            }
        }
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
        // Rename the original atlas in place so record UIDs and curated links survive reseeding.
        $legacy = ['pid' => $parent, 'slug' => self::OLD_SLUG, 'deleted' => 0, 't3ver_wsid' => 0];
        $existing = (int)$db->select(['uid'], 'pages', $legacy + ['sys_language_uid' => 0])->fetchOne();
        if ($existing) {
            $rename = ['slug' => Catalog::SLUG, 'tstamp' => time()];
            $db->update('pages', $rename, $legacy + ['uid' => $existing]);
            $db->update('pages', $rename, $legacy + ['l10n_parent' => $existing]);
            return;
        }
        $page = ['pid' => $parent, 'title' => 'Research Atlas', 'slug' => Catalog::SLUG, 'doktype' => 1,
            'sorting' => 30000, 'tstamp' => time(), 'crdate' => time(), 'no_index' => 1];
        $db->insert('pages', $page);
        $pid = (int)$db->lastInsertId();
        $db->insert('pages', ['title' => 'Forschungsatlas', 'sys_language_uid' => 1, 'l10n_parent' => $pid] + $page);
        $content = ['pid' => $pid, 'CType' => 'sitepackage_research',
            'tstamp' => time(), 'crdate' => time(), 'colPos' => 0] + self::INTRO;
        $db->insert('tt_content', $content);
        $db->insert('tt_content', self::INTRO_DE + $content + ['sys_language_uid' => 1, 'l18n_parent' => (int)$db->lastInsertId()]);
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
            $db->insert(Catalog::TOPIC, ['pid' => $pid, 'title_language' => 'de'] + $topic);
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
