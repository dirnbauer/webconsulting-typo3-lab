<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DatabaseCleanup;

/**
 * The page tree as uid => pid, whatever the deleted flag says.
 */
final class PageTree
{
    /** @var array<int, list<int>> */
    private array $children = [];

    /**
     * @param array<int, int> $pidByUid every pages row, deleted or not
     */
    public function __construct(private readonly array $pidByUid)
    {
        foreach ($pidByUid as $uid => $pid) {
            $this->children[$pid][] = $uid;
        }
    }

    public function exists(int $uid): bool
    {
        return isset($this->pidByUid[$uid]);
    }

    /**
     * Pages whose chain of parents reaches the root (pid 0), as TYPO3's
     * cleanup:orphanrecords sees it.
     *
     * @return array<int, true>
     */
    public function connected(): array
    {
        $connected = [];
        $queue = $this->children[0] ?? [];
        while ($queue !== []) {
            $uid = array_shift($queue);
            if (isset($connected[$uid])) {
                continue;
            }
            $connected[$uid] = true;
            foreach ($this->children[$uid] ?? [] as $child) {
                $queue[] = $child;
            }
        }

        return $connected;
    }

    /**
     * The page and every page below it.
     *
     * @return list<int>
     */
    public function subtree(int $uid): array
    {
        $seen = [];
        $queue = [$uid];
        while ($queue !== []) {
            $current = array_shift($queue);
            if (isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;
            foreach ($this->children[$current] ?? [] as $child) {
                $queue[] = $child;
            }
        }

        return array_keys($seen);
    }

    public function depth(int $uid): int
    {
        $depth = 0;
        $seen = [];
        while (($pid = $this->pidByUid[$uid] ?? 0) > 0 && !isset($seen[$uid])) {
            $seen[$uid] = true;
            $uid = $pid;
            $depth++;
        }

        return $depth;
    }

    /**
     * Splits deleted pages into those that can be removed and those that must
     * stay because a protected row lives on them or below them: DataHandler
     * removes a page together with its subpages and every record on them.
     *
     * @param list<int> $deletedPages
     * @param array<int, string> $blockedPages page uid => what protects it
     * @return array{deletable: list<int>, kept: array<int, string>} deletable deepest first
     */
    public function splitDeletable(array $deletedPages, array $blockedPages): array
    {
        $deletable = [];
        $kept = [];
        foreach ($deletedPages as $uid) {
            $reasons = [];
            foreach ($this->subtree($uid) as $page) {
                if (isset($blockedPages[$page])) {
                    $reasons[] = $page === $uid ? $blockedPages[$page] : sprintf('page %d below it: %s', $page, $blockedPages[$page]);
                }
            }
            if ($reasons === []) {
                $deletable[] = $uid;
            } else {
                $kept[$uid] = implode('; ', $reasons);
            }
        }
        usort($deletable, fn(int $a, int $b): int => [$this->depth($b), $b] <=> [$this->depth($a), $a]);
        ksort($kept);

        return ['deletable' => $deletable, 'kept' => $kept];
    }
}
