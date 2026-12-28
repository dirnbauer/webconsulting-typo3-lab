<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputArgument, InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Core\Attribute\AsNonSchedulableCommand;
use Webconsulting\T3ops\Registry;

#[AsCommand('t3ops:run', 'Queue an action by name.')]
#[AsNonSchedulableCommand]
final class RunCommand extends Command
{
    public function __construct(private readonly Registry $registry)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('action', InputArgument::REQUIRED)
            ->addOption('input', null, InputOption::VALUE_REQUIRED, 'JSON object', '{}')
            ->addOption('actor', null, InputOption::VALUE_REQUIRED, 'Approving person for a repair');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $data = json_decode($input->getOption('input'), true, 32, JSON_THROW_ON_ERROR);
            $id = $data['id'] ?? (string)Uuid::v4();
            unset($data['id']);
            $run = $this->registry->requestRun($input->getArgument('action'), $data, $id, (string)$input->getOption('actor'));
            $output->writeln(json_encode($run, JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
            return $run->state === 'failed' ? 1 : 0;
        } catch (\Throwable $error) {
            $output->writeln('Action refused (' . $error->getCode() . ').');
            return $error->getCode() === 403 ? 3 : 2;
        }
    }
}
