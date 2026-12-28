<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Result};

#[AsCheck('security.requests', Area::Security)]
final readonly class Requests extends Policy
{
    public function run(): Result
    {
        return $this->section(3, 'requests');
    }
}
