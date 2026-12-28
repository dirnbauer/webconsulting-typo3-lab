<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Database\Schema\{SchemaMigrator, SqlReader};
use TYPO3\CMS\Core\Service\UpgradeWizardsService;
use TYPO3\CMS\Core\Upgrades\UpgradeWizardRegistry;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('updates.database', Area::Updates, 86400, ['updates.typo3'])]
final readonly class Database implements Check
{
    public function __construct(
        private SqlReader $reader,
        private SchemaMigrator $migrator,
        private UpgradeWizardRegistry $registered,
        private UpgradeWizardsService $wizards,
        private LoggerInterface $logger,
    ) {}

    public function run(): Result
    {
        $tables = $this->reader->getCreateTableStatementArray($this->reader->getTablesDefinitionString());
        $changes = $pending = $failed = 0;
        foreach ($this->migrator->getUpdateSuggestions($tables) as $suggestions) {
            foreach (['create_table', 'add', 'change'] as $kind) {
                $changes += count($suggestions[$kind] ?? []);
            }
        }
        // One by one: an upgrade of an extension that reads a column TYPO3 has dropped must not hide the others.
        foreach (array_keys($this->registered->getUpgradeWizards()) as $id) {
            try {
                $pending += !$this->wizards->isWizardDone($id) && $this->wizards->getWizardInformationByIdentifier($id)['shouldRenderWizard'] ? 1 : 0;
            } catch (\Throwable $error) {
                ++$failed;
                $this->logger->warning('T3 Ops could not ask the upgrade {id}', ['id' => $id, 'exception' => $error]);
            }
        }
        $state = $changes || $pending ? State::Warn : ($failed ? State::Unknown : State::Ok);
        return new Result($state, $failed ? 'databasePartly' : 'database', $failed ? [$changes, $pending, $failed] : [$changes, $pending],
            ['schemaChanges' => $changes, 'upgradeWizards' => $pending, 'upgradeWizardsFailed' => $failed],
            $state === State::Ok ? null : new NextStep('database', 'system_upgrade'));
    }
}
