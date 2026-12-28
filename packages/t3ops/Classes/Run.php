<?php
declare(strict_types=1);
namespace Webconsulting\T3ops;

final readonly class Run
{
    public function __construct(
        public string $id,
        public string $action,
        public string $state,
        public ?string $startedAt,
        public ?string $finishedAt,
        public ?int $durationMs,
        public array $result,
    ) {}

    public static function fromRow(array $row): self
    {
        $finished = in_array($row['status'], ['done', 'failed'], true);
        return new self($row['id'], $row['kind'], $row['status'],
            $row['started_at'] ? gmdate('Y-m-d\TH:i:s\Z', $row['started_at']) : null,
            $finished ? gmdate('Y-m-d\TH:i:s\Z', $row['updated_at']) : null,
            $finished ? (int)$row['duration_ms'] : null, $row['result']);
    }
}
