<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Webconsulting\T3ops\Check\{Check, NextStep, Result, State};
use Webconsulting\T3ops\Inventory\SecurityReport;
use Webconsulting\T3ops\Store;

abstract readonly class Policy implements Check
{
    public function __construct(private Store $store) {}

    protected function section(int $index, string $step): Result
    {
        $report = $this->store->snapshot('@inventory')['hardening'] ?? [];
        $checks = array_values(SecurityReport::sections($report))[$index];
        $counts = array_count_values(array_column($checks, 'status'));
        $review = $counts['Review'] ?? 0;
        $unverified = $counts['Unverified'] ?? 0;
        $state = $unverified ? State::Unknown : ($review ? State::Warn : State::Ok);
        // Fixed names, no values. They say which settings are meant without a visit to T3 Ops.
        $settings = array_column(array_filter($checks, static fn(array $check) => $check['status'] !== 'Pass'), 'key');
        return new Result($state, 'policy', [$review, $unverified, $settings], compact('review', 'unverified'),
            $state === State::Ok ? null : new NextStep($step, inT3Ops: true));
    }
}
