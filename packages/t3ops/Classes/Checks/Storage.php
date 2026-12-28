<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};
use Webconsulting\T3ops\Inventory\Collector;

#[AsCheck('operation.storage', Area::Operation)]
final class Storage implements Check
{
    public function run(): Result
    {
        $disk = Collector::disk();
        $free = (int)floor(100 * $disk['freeBytes'] / $disk['totalBytes']);
        return new Result($free < 5 ? State::Fail : ($free < 10 ? State::Warn : State::Ok),
            'storage', [$free], $disk, $free < 10 ? new NextStep('storage') : null);
    }
}
