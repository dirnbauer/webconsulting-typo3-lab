<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional\DatabaseCleanup\Support;

/**
 * A DataHandler hook that lets a given number of deletes through and then
 * throws, as a process killed in the middle of a step would stop: the rows
 * deleted so far are gone, the rest are untouched.
 */
final class InterruptingHook
{
    public static int $allowed = PHP_INT_MAX;

    public static int $seen = 0;

    public static function arm(int $allowed): void
    {
        self::$allowed = $allowed;
        self::$seen = 0;
    }

    public static function disarm(): void
    {
        self::$allowed = PHP_INT_MAX;
        self::$seen = 0;
    }

    /**
     * @param array<mixed>|false $recordToDelete
     */
    public function processCmdmap_deleteAction(string $table, int $uid, mixed $recordToDelete, bool &$recordWasDeleted, mixed $dataHandler): void
    {
        if (++self::$seen > self::$allowed) {
            throw new \RuntimeException(sprintf('Interrupted before deleting %s:%d (after %d deletes)', $table, $uid, self::$allowed), 1764950001);
        }
    }
}
