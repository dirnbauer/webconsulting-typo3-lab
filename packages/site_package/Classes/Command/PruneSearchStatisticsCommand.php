<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Webconsulting\SitePackage\Search\SearchStatisticsMaintenance;

/** The daily Scheduler job that sitepackage:search-statistics:setup creates. */
#[AsCommand(name: self::NAME, description: 'Delete search statistics older than 30 days and keep the starter entries current.')]
final class PruneSearchStatisticsCommand extends Command
{
    public const string NAME = 'sitepackage:search-statistics:prune';

    public function __construct(private readonly SearchStatisticsMaintenance $maintenance)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = time();
        $surplus = $this->maintenance->surplus($now);
        $this->maintenance->apply($surplus, $now);
        $output->writeln(sprintf('%d search statistics entries deleted.', count($surplus)));
        return Command::SUCCESS;
    }
}
