<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface\Command;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Webconsulting\T3ops\Worker;

#[AsCommand('t3ops:work', 'Process the queue and refresh due checks.')]
final class WorkCommand extends Command
{
    public function __construct(private readonly Worker $worker, private readonly LoggerInterface $logger)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $code = $this->worker->work();
            $output->writeln($code ? 'Some actions failed.' : 'Worker finished.');
            return $code;
        } catch (\Throwable $error) {
            $this->logger->error('T3 Ops worker failed', ['exception' => $error]);
            $output->writeln('Worker failed (' . $error::class . ').');
            return 2;
        }
    }
}
