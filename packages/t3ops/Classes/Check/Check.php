<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/** One question about this site. Add #[AsCheck] to the class; nothing else needs registering. */
interface Check
{
    public function run(): Result;
}
