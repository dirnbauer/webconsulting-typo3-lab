<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use DERHANSEN\SfEventMgt\Service\EventCacheService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\SitePackage\Features\Events\SampleEvents;

/**
 * Deletes what visitors entered in the registration form of the demo: the
 * rows are removed, not marked as deleted. The sample registrations of
 * `sitepackage:seed-events` stay; they are known by address and date.
 *
 * Meant for the scheduler ("Execute console commands"), once a day or more often.
 */
#[AsCommand(name: 'sitepackage:purge-demo-registrations', description: 'Delete the event registrations visitors sent in the demo, after a number of hours.')]
final class PurgeDemoRegistrationsCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly EventCacheService $cache,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('hours', null, InputOption::VALUE_REQUIRED, 'Keep registrations that are younger than this. Cancelled ones go at once.', '24')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count the registrations; delete nothing.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Delete in the Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if (Environment::getContext()->isProduction() && $input->getOption('allow-production') !== true) {
            $io->error('Deleting in production requires --allow-production.');
            return Command::FAILURE;
        }
        $hours = $input->getOption('hours');
        if (!is_numeric($hours) || (int)$hours < 1) {
            $io->error('--hours must be 1 or more.');
            return Command::INVALID;
        }
        $folder = $this->pool->getConnectionForTable('pages')
            ->select(['uid'], 'pages', ['slug' => SeedEventsCommand::FOLDER_SLUG, 'sys_language_uid' => 0, 'deleted' => 0])->fetchOne();
        $uids = is_numeric($folder) ? $this->registrations((int)$folder, time() - (int)$hours * 3600) : [];
        if ($input->getOption('dry-run') === true) {
            $io->success(sprintf('%d demo registrations would be deleted.', count($uids)));
            return Command::SUCCESS;
        }
        foreach (array_chunk($uids, 200) as $chunk) {
            $this->delete('tx_sfeventmgt_domain_model_registration_fieldvalue', 'registration', $chunk);
            $this->delete(SampleEvents::REGISTRATION, 'uid', $chunk);
        }
        if ($uids !== []) {
            // The pages show the free places.
            $this->cache->flushEventCache(0, (int)$folder);
        }
        $io->success(sprintf('%d demo registrations deleted.', count($uids)));

        return Command::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function registrations(int $folder, int $olderThan): array
    {
        $samples = [];
        foreach (SampleEvents::fromPackage()->registrations() as $sample) {
            $samples[$sample['fields']['email'] . '|' . $sample['fields']['registration_date']] = true;
        }
        $query = $this->pool->getQueryBuilderForTable(SampleEvents::REGISTRATION);
        $query->getRestrictions()->removeAll();
        $rows = $query->select('uid', 'email', 'registration_date')->from(SampleEvents::REGISTRATION)->where(
            $query->expr()->eq('pid', $folder),
            $query->expr()->or(
                $query->expr()->eq('deleted', 1),
                $query->expr()->lt('crdate', $olderThan),
            ),
        )->executeQuery()->fetchAllAssociative();

        return array_values(array_map(
            static fn(array $row): int => (int)$row['uid'],
            array_filter($rows, static fn(array $row): bool => !isset($samples[$row['email'] . '|' . $row['registration_date']])),
        ));
    }

    /**
     * @param list<int> $uids
     */
    private function delete(string $table, string $column, array $uids): void
    {
        $query = $this->pool->getQueryBuilderForTable($table);
        $query->delete($table)
            ->where($query->expr()->in($column, $query->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
            ->executeStatement();
    }
}
