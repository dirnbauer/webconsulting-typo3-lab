<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('operation.errors', Area::Operation, 300)]
final readonly class Errors implements Check
{
    public function __construct(private ConnectionPool $pool) {}

    public function run(): Result
    {
        $db = $this->pool->getConnectionForTable('sys_log');
        $count = (int)$db->fetchOne('SELECT COUNT(*) FROM sys_log WHERE error = 2 AND tstamp >= ?', [time() - 3600]);
        return new Result($count ? State::Fail : State::Ok, 'errors', [$count], ['errorsLastHour' => $count],
            $count ? new NextStep('errors', 'system_log') : null);
    }
}
