<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use TYPO3\CMS\Core\Information\Typo3Version;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('updates.typo3', Area::Updates, 3600, ['updates.release'])]
final class Core implements Check
{
    public function run(): Result
    {
        $version = (new Typo3Version())->getVersion();
        return new Result(preg_match('/^14\.3\.\d+$/D', $version) ? State::Ok : State::Unknown,
            'version', [$version], compact('version'), new NextStep('version', inT3Ops: true));
    }
}
