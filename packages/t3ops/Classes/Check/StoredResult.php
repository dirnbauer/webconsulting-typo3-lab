<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/** A result with its identity and age. This is what every surface reads. */
final readonly class StoredResult
{
    public function __construct(
        public AsCheck $check,
        public Result $result,
        public int $checkedAt,
        /** Start of the current state; survives repeated runs with the same state. */
        public int $since,
        public bool $stale = false,
    ) {}

    /** A result that is too old cannot be called fine. */
    public function state(): State
    {
        return $this->stale ? State::Unknown : $this->result->state;
    }
}
