<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Result};

#[AsCheck('security.accounts', Area::Security)]
final readonly class Accounts extends Policy
{
    public function run(): Result
    {
        return $this->section(2, 'accounts');
    }
}
