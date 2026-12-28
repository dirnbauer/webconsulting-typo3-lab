<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/**
 * What a check found. Texts are language keys with arguments, so the screen, the API
 * and the command line say the same thing in German and English.
 */
final readonly class Result
{
    /**
     * @param string $message language key below "message." in locallang_checks.xlf
     * @param list<string|int|float|list<string>> $arguments values for the message; a list holds language keys below "setting."
     * @param array<string, bool|int|float|string|null> $evidence counts, booleans, times and fixed words; never log text, names or paths
     * @param list<Item> $items single findings, for example one broken link each
     * @param int $total number of findings when "items" had to be shortened
     */
    public function __construct(
        public State $state,
        public string $message,
        public array $arguments = [],
        public array $evidence = [],
        public ?NextStep $next = null,
        public array $items = [],
        public int $total = 0,
    ) {}

    /** @param array<string, bool|int|float|string|null> $evidence */
    public static function ok(string $message, array $arguments = [], array $evidence = []): self
    {
        return new self(State::Ok, $message, $arguments, $evidence);
    }
}
