<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/** A single finding inside a check. "about" names the page or task it concerns; shown only inside TYPO3. */
final readonly class Item
{
    public function __construct(
        public string $id,
        public string $about,
        public ?int $since = null,
        public ?NextStep $next = null,
    ) {}
}
