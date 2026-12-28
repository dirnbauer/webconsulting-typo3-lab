<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('updates.release', Area::Updates)]
final class Release implements Check
{
    public function run(): Result
    {
        $file = Environment::getPublicPath() . '/.well-known/t3ops-release.json';
        $raw = is_file($file) && !is_link($file) ? file_get_contents($file, false, null, 0, 4097) : '';
        $receipt = $raw && strlen($raw) <= 4096 ? json_decode($raw, true) : [];
        $commit = $receipt['commit'] ?? '';
        $date = $receipt['deployedAt'] ?? '';
        $time = is_string($date) && \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $date);
        if (!$time || \DateTimeImmutable::getLastErrors() || !is_string($commit) || !preg_match('/^[a-f0-9]{40}$/D', $commit)) {
            return new Result(State::Unknown, 'noRelease', next: new NextStep('release', inT3Ops: true));
        }
        return Result::ok('release', [$date], ['commit' => $commit, 'deployedAt' => $date]);
    }
}
