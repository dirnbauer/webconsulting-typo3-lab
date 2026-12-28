<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('operation.mail', Area::Operation, 3600)]
final class Mail implements Check
{
    public function run(): Result
    {
        $mail = $GLOBALS['TYPO3_CONF_VARS']['MAIL'] ?? [];
        $transport = trim((string)($mail['transport'] ?? ''));
        $configured = match ($transport) {
            '', 'null' => false,
            'smtp' => !empty($mail['transport_smtp_server']),
            default => true,
        };
        return $configured ? Result::ok('mail') : new Result(State::Warn, 'noMail', next: new NextStep('mail', 'system_settings'));
    }
}
