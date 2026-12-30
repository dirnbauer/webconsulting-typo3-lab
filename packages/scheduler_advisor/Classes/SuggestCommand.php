<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Attribute\AsNonSchedulableCommand;

/** Read-only counterpart of the backend module. It never creates or changes a task. */
#[AsCommand('scheduler:suggest', 'Lists the Scheduler tasks recommended for this installation that do not exist yet.')]
#[AsNonSchedulableCommand]
final class SuggestCommand extends Command
{
    private const TIERS = [
        'essential' => 'Essential',
        'recommended' => 'Recommended',
        'optional' => 'Optional',
    ];

    public function __construct(private readonly Advisor $advisor)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setHelp('Uses the local rules of the Scheduler Advisor. Nothing is created, changed or sent to an AI provider. Create the tasks in the backend under Scheduler > Recommended tasks.')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Also list recommended tasks that already exist')
            ->addOption('tier', 't', InputOption::VALUE_REQUIRED, 'Only one group: ' . implode(', ', array_keys(self::TIERS)))
            ->addOption('language', 'l', InputOption::VALUE_REQUIRED, 'Language of names and reasons: en, de, zh, hu', 'en')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format: text, json', 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $tier = $input->getOption('tier');
        $format = $input->getOption('format');
        $language = $input->getOption('language');
        foreach ([
            'tier' => $tier === null || isset(self::TIERS[$tier]),
            'format' => in_array($format, ['text', 'json'], true),
            'language' => in_array($language, ['en', 'de', 'zh', 'hu'], true),
        ] as $option => $valid) {
            if (!$valid) {
                $io->getErrorStyle()->error(sprintf('Unknown value "%s" for --%s.', $input->getOption($option), $option));
                return Command::INVALID;
            }
        }

        $jobs = self::select($this->advisor->recommendations($language), (bool)$input->getOption('all'), $tier);
        if ($format === 'json') {
            $output->writeln(
                json_encode($jobs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                OutputInterface::OUTPUT_RAW,
            );
            return Command::SUCCESS;
        }
        if ($jobs === []) {
            $io->success('No suggestions. Every recommended task in this selection already exists.');
            return Command::SUCCESS;
        }
        foreach (self::TIERS as $key => $title) {
            $rows = [];
            foreach ($jobs as $job) {
                if ($job['tier'] === $key) {
                    $rows[] = [
                        $job['name'] . ($job['site'] === '' ? '' : ' (' . $job['site'] . ')'),
                        $job['currentCron'] ?: $job['cron'],
                        $job['removesData'] ? 'yes' : '',
                        match ($job['status']) {
                            'missing' => 'missing',
                            'disabled' => 'off, task ' . $job['task'],
                            default => 'on, task ' . $job['task'],
                        },
                        $job['reason'],
                    ];
                }
            }
            if ($rows !== []) {
                $io->section($title);
                $io->createTable()
                    ->setHeaders(['Task', 'Schedule', 'Deletes data', 'Status', 'Why'])
                    ->setRows($rows)
                    ->setColumnMaxWidth(0, 44)
                    ->setColumnMaxWidth(4, 56)
                    ->render();
                $io->newLine();
            }
        }
        $missing = count(array_filter($jobs, static fn(array $job): bool => $job['status'] === 'missing'));
        $io->writeln($missing . ' missing. Create them in the backend under Scheduler > Recommended tasks.');
        return Command::SUCCESS;
    }

    /**
     * @param array<string, array<string, mixed>> $jobs
     * @return list<array<string, mixed>>
     */
    public static function select(array $jobs, bool $all, ?string $tier): array
    {
        $result = [];
        foreach ($jobs as $job) {
            if (($job['existing'] && !$all) || ($tier !== null && $job['tier'] !== $tier)) {
                continue;
            }
            $result[] = [
                'id' => $job['id'],
                'name' => $job['name'],
                'tier' => $job['tier'],
                'site' => $job['site'],
                'status' => match (true) {
                    !$job['existing'] => 'missing',
                    (bool)$job['disabled'] => 'disabled',
                    default => 'enabled',
                },
                'task' => $job['existing'] ? (int)$job['existing'] : null,
                'type' => $job['type'],
                'cron' => $job['cron'],
                'currentCron' => $job['currentCron'],
                'removesData' => $job['removesData'] ?? false,
                'settings' => (object)$job['settings'],
                'reason' => $job['reason'],
            ];
        }
        return $result;
    }
}
