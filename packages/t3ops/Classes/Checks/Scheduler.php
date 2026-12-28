<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, Item, NextStep, Result, State};

#[AsCheck('operation.scheduler', Area::Operation, related: ['content.search'])]
final readonly class Scheduler implements Check
{
    public function __construct(private ConnectionPool $pool) {}

    public function run(): Result
    {
        if (!ExtensionManagementUtility::isLoaded('scheduler')) {
            return new Result(State::Unknown, 'noScheduler', next: new NextStep('installScheduler'));
        }
        $rows = $this->pool->getConnectionForTable('tx_scheduler_task')->select(
            ['uid', 'description', 'tasktype', 'lastexecution_failure', 'nextexecution'], 'tx_scheduler_task', ['disable' => 0, 'deleted' => 0]);
        return self::evaluate($rows->iterateAssociative(), time());
    }

    public static function evaluate(iterable $rows, int $now): Result
    {
        $failedTasks = $overdueTasks = $tasks = $total = 0;
        $items = [];
        $next = new NextStep('scheduler', 'scheduler');
        foreach ($rows as $row) {
            ++$tasks;
            $failed = (string)$row['lastexecution_failure'] !== '';
            $due = (int)$row['nextexecution'];
            $overdue = $due > 0 && $due < $now - 3600;
            $failedTasks += (int)$failed;
            $overdueTasks += (int)$overdue;
            $total += (int)($failed || $overdue);
            if (($failed || $overdue) && count($items) < 20) {
                $title = trim($row['description'] ?? '') ?: $row['tasktype'];
                $items[] = new Item((string)$row['uid'], mb_substr($title, 0, 100), $overdue ? $due : null, $next);
            }
        }
        return new Result($failedTasks ? State::Fail : ($overdueTasks ? State::Warn : State::Ok), 'scheduler',
            [$failedTasks, $overdueTasks], compact('tasks', 'failedTasks', 'overdueTasks'), $items ? $next : null, $items, $total);
    }
}
