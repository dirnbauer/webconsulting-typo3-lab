<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Locking\LockFactory;

final class WorkCommand extends Command
{
    public function __construct(private readonly Store $store, private readonly Scanner $scanner, private readonly Repair $repair, private readonly LockFactory $locks, private readonly \TYPO3\CMS\Core\Database\ConnectionPool $pool) { parent::__construct(); }
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $lock = $this->locks->createLocker('t3ops-links-worker');
        if (!$lock->acquire(\TYPO3\CMS\Core\Locking\LockingStrategyInterface::LOCK_CAPABILITY_EXCLUSIVE | \TYPO3\CMS\Core\Locking\LockingStrategyInterface::LOCK_CAPABILITY_NOBLOCK)) return Command::SUCCESS;
        $failed = false;
        try {
            // The exclusive process lock proves the previous worker has gone.
            // Preserve its partial receipts and flag any remaining records;
            // never replay a potentially committed content write.
            $interrupted = $this->pool->getConnectionForTable('tx_t3opslinks_job')->select(['id'], 'tx_t3opslinks_job', ['status' => 'running'])->fetchFirstColumn();
            foreach ($interrupted as $id) {
                $job = $this->store->get($id);
                $this->fail($job, 'The worker stopped before confirming completion. Inspect TYPO3 history before retrying.');
                $failed = true;
            }
            foreach ($this->store->pending() as $id) {
                $job = $this->store->get($id);
                try {
                    InstallationIdentity::assertJob($job);
                    $this->store->save($id, 'running', []);
                    $result = $job['kind'] === 'check' ? ['snapshot' => $this->scanner->scan($id)] : $this->repair->execute($job);
                    $this->store->save($id, 'complete', $result);
                    $output->writeln($job['kind'] . ' ' . $id . ': complete');
                } catch (\Throwable $error) {
                    $failed = true;
                    \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Log\LogManager::class)->getLogger(self::class)->error('Link-check worker failed', ['job' => $id, 'exception' => $error]);
                    $this->fail($this->store->get($id), $error instanceof \RuntimeException ? $error->getMessage() : 'TYPO3 could not finish the operation. Inspect the worker log.');
                    $output->writeln($job['kind'] . ' ' . $id . ': failed');
                }
            }
            $this->store->prune();
        } finally { $lock->release(); }
        return $failed ? Command::FAILURE : Command::SUCCESS;
    }
    private function fail(array $job, string $reason): void
    {
        $result = $job['result'];
        if ($job['kind'] === 'repair') {
            $preview = $this->store->get($job['payload']['token']);
            $result = ['requestId' => $job['id'], 'results' => $result['results'] ?? []];
            $done = array_column($result['results'], 'id');
            foreach ($preview['payload']['findings'] ?? [] as $finding) if (!in_array($finding['id'], $done, true)) $result['results'][] = ['id' => $finding['id'], 'status' => 'failed', 'message' => $reason];
        } else $result = ['error' => $reason];
        $this->store->save($job['id'], 'failed', $result);
    }
}
