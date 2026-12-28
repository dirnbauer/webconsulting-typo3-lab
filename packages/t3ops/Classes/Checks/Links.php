<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use Doctrine\DBAL\ArrayParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, Item, NextStep, Result, State};
use Webconsulting\T3ops\Store;

#[AsCheck('links.broken', Area::Links, 86400, ['links.scan'], adminOnly: false)]
final readonly class Links implements Check
{
    public function __construct(private Store $store, private ConnectionPool $pool) {}

    public function run(): Result
    {
        $data = $this->store->snapshot('@links');
        if (empty($data['checkedAt']) || $data['checkedAt'] < time() - 172800 || !empty($data['failed'])) {
            return new Result(State::Unknown, 'noScan', next: new NextStep('scan'));
        }
        $sources = array_column($data['items'], 'source');
        $pages = $this->names('pages', 'title', [...array_column($sources, 'pageId'), ...$this->targets($data['items'], 'page')]);
        $files = $this->names('sys_file', 'name', $this->targets($data['items'], 'file'));
        $items = [];
        foreach ($data['items'] as $finding) {
            $source = $finding['source'];
            $next = new NextStep('edit', arguments: ['id' => $source['pageId'], 'target' => $finding['target'], 'type' => $finding['type']], record: ['table' => $source['table'], 'uid' => $source['uid']]);
            $target = match ($finding['type']) {
                'page' => $pages[self::uid($finding['target'])] ?? $finding['target'],
                'file' => $files[self::uid($finding['target'])] ?? $finding['target'],
                default => $finding['target'],
            };
            $items[] = new Item($finding['id'], ($pages[$source['pageId']] ?? $source['label']) . ' → ' . mb_substr($target, 0, 200), next: $next);
        }
        $broken = $data['broken'];
        $needsReview = $data['needsReview'];
        return new Result($broken ? State::Fail : ($needsReview ? State::Warn : State::Ok), 'broken', [$broken, $needsReview],
            compact('broken', 'needsReview') + ['checkedAt' => $data['checkedAt']], $items ? new NextStep('broken', inT3Ops: true) : null, $items, $broken + $needsReview);
    }

    private function targets(array $findings, string $type): array
    {
        return array_map(static fn(array $finding) => self::uid($finding['target']),
            array_filter($findings, static fn(array $finding) => $finding['type'] === $type));
    }

    public static function uid(string $target): int
    {
        parse_str((string)parse_url($target, PHP_URL_QUERY), $query);
        return (int)(is_string($query['uid'] ?? null) ? $query['uid'] : explode('#', $target)[0]);
    }

    /** Names for people. Deleted pages count too: their title explains best what is missing. */
    private function names(string $table, string $field, array $ids): array
    {
        $names = [];
        foreach (array_chunk(array_unique(array_filter($ids)), 500) as $chunk) {
            $query = $this->pool->getQueryBuilderForTable($table);
            $query->getRestrictions()->removeAll();
            $names += $query->select('uid', $field)->from($table)->where($query->expr()->in('uid',
                $query->createNamedParameter($chunk, ArrayParameterType::INTEGER)))->executeQuery()->fetchAllKeyValue();
        }
        return array_filter($names, static fn($name) => trim((string)$name) !== '');
    }
}
