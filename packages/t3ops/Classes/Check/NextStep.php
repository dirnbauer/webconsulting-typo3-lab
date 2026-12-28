<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/** One thing a person can do. Exactly one target, or none when the text is enough. */
final readonly class NextStep
{
    /**
     * @param string $label language key below "step." in locallang_checks.xlf
     * @param string|null $module TYPO3 backend route identifier, for example "scheduler"
     * @param array<string, scalar> $arguments route arguments
     * @param array{table: string, uid: int}|null $record record to edit
     */
    public function __construct(
        public string $label,
        public ?string $module = null,
        public array $arguments = [],
        public ?array $record = null,
        public bool $inT3Ops = false,
    ) {}
}
