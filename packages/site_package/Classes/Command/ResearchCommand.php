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
        $this->addOption('seed', null, InputOption::VALUE_NONE, 'Install the demo on an empty page in Development.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('seed')) {
            if (!Environment::getContext()->isDevelopment()) {
                throw new \RuntimeException('Only seed in Development.');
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
        if ($this->catalog->pid()) {
            return;
        }
        if (!$db->count('*', 'pages', ['uid' => 2232, 'pid' => 505, 'deleted' => 0])) {
            throw new \RuntimeException('Missing Desiderio resources page.');
        }
        $page = ['pid' => 2232, 'title' => 'Forschungsportal', 'slug' => Catalog::SLUG, 'doktype' => 1,
            'sorting' => 30000, 'tstamp' => time(), 'crdate' => time(), 'no_index' => 1];
        $db->insert('pages', $page);
        $pid = (int)$db->lastInsertId();
        $db->insert('pages', $page + ['sys_language_uid' => 1, 'l10n_parent' => $pid]);
        $content = ['pid' => $pid, 'CType' => 'sitepackage_research', 'header' => 'Forschungsportal',
            'tstamp' => time(), 'crdate' => time(), 'colPos' => 0];
        $db->insert('tt_content', $content);
        $db->insert('tt_content', $content + ['sys_language_uid' => 1, 'l18n_parent' => (int)$db->lastInsertId()]);
        $path = dirname(__DIR__, 2) . '/Resources/Private/Data/Research/';
        $topics = [];
        $features = [
            'Wie viel Schatten braucht ein Schulhof?' => [1, 'Wir messen zur selben Uhrzeit unter Bäumen, unter Sonnensegeln und auf offenem Asphalt. Die Temperaturkarten helfen Schulen, den nächsten Baum dort zu pflanzen, wo Kinder ihre Pause verbringen.'],
            'Nachtfalter im Licht der Straßenlaternen' => [2, 'An zwölf Wegabschnitten zählen wir Blütenbesuche nach Einbruch der Dunkelheit. Wir vergleichen beleuchtete Wege mit benachbarten dunklen Säumen.'],
            'Wie viel Brot braucht ein Dorf?' => [3, 'Drei Bäckereien protokollieren, was am Abend übrig bleibt. Wir prüfen, wie sich Markttage, Ferien und Wetter auf den Bedarf auswirken.'],
        ];
        foreach (Yaml::parseFile($path . 'examples.yaml') as $n => $topic) {
            $examples = $topic['examples'];
            unset($topic['examples']);
            $db->insert(Catalog::TOPIC, ['pid' => $pid] + $topic);
            $topics[$n] = (int)$db->lastInsertId();
            foreach ($examples as $i => $title) {
                [$priority, $summary] = $features[$title] ?? [0, ''];
                $db->insert(Catalog::ENTRY, [
                    'pid' => $pid, 'title' => $title, 'kind' => $i % 3 === 1 ? 'paper' : 'project',
                    'topic' => $topics[$n], 'priority' => $priority, 'title_language' => 'de', 'summary' => $summary, 'demo' => 1,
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
