<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};
use Webconsulting\T3ops\Store;

#[AsCheck('links.scan', Area::Links, 86400, ['links.broken'])]
final readonly class Scan implements Check
{
    public function __construct(private Store $store) {}

    public function run(): Result
    {
        $data = $this->store->snapshot('@links');
        if (empty($data['checkedAt']) || $data['checkedAt'] < time() - 172800 || !empty($data['failed'])) {
            return new Result(State::Unknown, 'noScan', next: new NextStep('scan'));
        }
        $issue = $data['closedSites'] || $data['excludedFields'] || $data['excludedRecords'];
        return new Result($issue ? State::Warn : State::Ok, 'scan', [$data['sites'], $data['closedSites'], $data['excludedFields'], $data['excludedRecords']],
            array_intersect_key($data, array_flip(['sites', 'closedSites', 'excludedFields', 'excludedRecords', 'checkedAt'])),
            $issue ? new NextStep('scan') : null);
    }
}
