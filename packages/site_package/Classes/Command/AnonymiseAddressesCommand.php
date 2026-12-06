<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\ReferenceIndex;
use Webconsulting\SitePackage\AddressAnonymisation\AddressAnonymiser;

/**
 * Replaces the real values of tt_address records by fictional ones and
 * removes their copies from the rest of the database (QA6, December 2026).
 *
 * The work is done by AddressAnonymiser, which production can run without
 * this command through Build/Scripts/anonymise-addresses.php. This command
 * adds what needs TYPO3: it rebuilds the reference index of the records it
 * changed, so their e-mail soft references point at the fictional values.
 *
 * Writes go through plain UPDATE/DELETE statements, not DataHandler, so no
 * previous value reaches sys_history or sys_log. Output holds counts only.
 */
#[AsCommand(
    name: 'sitepackage:addresses:anonymise',
    description: 'Replace real tt_address values by fictional ones derived from the uid, and remove their copies elsewhere in the database.',
)]
final class AnonymiseAddressesCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly ReferenceIndex $referenceIndex,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Count what would change, per field and per table; change nothing.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool)$input->getOption('dry-run');
        $anonymiser = new AddressAnonymiser($this->connectionPool->getConnectionForTable(AddressAnonymiser::TABLE));
        try {
            $report = $anonymiser->run($dryRun, static fn(string $message) => $output->writeln('<comment>' . $message . '</comment>'));
        } catch (\Throwable $exception) {
            // The message of a database error can quote a value: class and code only.
            $output->writeln('<error>Failed: ' . $exception::class . ' (code ' . $exception->getCode() . '). Nothing was committed.</error>');
            return Command::FAILURE;
        }
        foreach ($report['anonymised'] ?? [] as $uid) {
            $this->referenceIndex->updateRefIndexTable(AddressAnonymiser::TABLE, $uid);
        }
        foreach (AddressAnonymiser::format($report) as $line) {
            $output->writeln($line);
        }
        if (!$dryRun && isset($report['anonymised'])) {
            $output->writeln('reference index rebuilt for ' . count($report['anonymised']) . ' records');
        }
        $output->writeln('checksum of the replaced columns: ' . $anonymiser->checksum());

        $status = (string)$report['status'];
        return str_starts_with($status, 'refused') || str_starts_with($status, 'copies remain') ? Command::FAILURE : Command::SUCCESS;
    }
}
