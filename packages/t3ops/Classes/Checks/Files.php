<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Result};

#[AsCheck('security.files', Area::Security)]
final readonly class Files extends Policy
{
    public function run(): Result
    {
        return $this->section(1, 'files');
    }
}
