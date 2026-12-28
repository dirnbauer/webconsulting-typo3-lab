<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Webconsulting\T3ops\Check\{Area, State};
use Webconsulting\T3ops\Surface\Status;
use Webconsulting\T3ops\Worker;

#[AsCommand('t3ops:status', 'Show stored check results.')]
final class StatusCommand extends Command
{
    public function __construct(private readonly Status $status, private readonly Worker $worker)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('refresh', null, InputOption::VALUE_NONE, 'Refresh checks before reading')
            ->addOption('area', null, InputOption::VALUE_REQUIRED, 'Limit output to one area')
            ->addOption('fail-on', null, InputOption::VALUE_REQUIRED, 'fail, unknown or warn', 'fail')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'text or json', 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $threshold = State::from($input->getOption('fail-on'));
            $area = $input->getOption('area') === null ? null : Area::from($input->getOption('area'));
            $format = $input->getOption('format');
            if ($threshold === State::Ok || !in_array($format, ['json', 'text'], true)) {
                return 2;
            }
            if ($input->getOption('refresh') && $this->worker->work(true)) {
                return 2;
            }
            $report = $this->status->report($area);
            if ($format === 'json') {
                $output->writeln(json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), OutputInterface::OUTPUT_RAW);
            } else {
                foreach ($report['checks'] as $check) {
                    $output->writeln(sprintf('%-8s %s  %s', $check['state'], $check['id'], $check['summary']['en']), OutputInterface::OUTPUT_RAW);
                }
            }
            return State::from($report['state'])->rank() >= $threshold->rank() ? 1 : ($report['complete'] && !$report['counts']['unknown'] ? 0 : 2);
        } catch (\Throwable $error) {
            $output->writeln('Cannot read status (' . $error::class . ').');
            return 2;
        }
    }
}
