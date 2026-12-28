<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Check;

/** Unknown means "could not verify". It never counts as fine. */
enum State: string
{
    case Ok = 'ok';
    case Warn = 'warn';
    case Fail = 'fail';
    case Unknown = 'unknown';

    /** Order of urgency for summaries: fail, unknown, warn, ok. */
    public function rank(): int
    {
        return match ($this) { self::Fail => 3, self::Unknown => 2, self::Warn => 1, self::Ok => 0 };
    }
}
