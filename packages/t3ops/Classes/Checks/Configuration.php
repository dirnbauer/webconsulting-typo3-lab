<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Result};

#[AsCheck('security.configuration', Area::Security)]
final readonly class Configuration extends Policy
{
    public function run(): Result
    {
        return $this->section(0, 'configuration');
    }
}
