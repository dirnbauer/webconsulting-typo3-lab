<?php

declare(strict_types=1);

namespace Webconsulting\WebconJobapplications;

final readonly class Filters
{
    public const VIEWS = ['inbox', 'new', 'ongoing', 'closed', 'archive'];
    public const COLUMNS = [
        'applicant' => 'a.last_name',
        'posting' => 'p.title',
        'contact' => 'c.last_name',
        'status' => 's.name',
        'received' => 'a.crdate',
    ];

    public string $view;
    public string $q;
    public string $search;
    public int $posting;
    public int $contact;
    public int $status;
    public string $sort;
    public string $direction;
    public int $page;

    /** @param array<string, mixed> $input */
    public function __construct(array $input)
    {
        $input = array_filter($input, 'is_scalar');
        $this->view = in_array($input['view'] ?? '', self::VIEWS, true) ? $input['view'] : 'inbox';
        $this->search = (string)($input['search'] ?? '');
        $this->q = mb_substr(trim((string)($input['q'] ?? '')), 0, 100);
        $this->posting = max(-1, (int)($input['posting'] ?? 0));
        $this->contact = max(0, (int)($input['contact'] ?? 0));
        $this->status = max(0, (int)($input['status'] ?? 0));
        $sort = (string)($input['sort'] ?? '');
        $this->sort = isset(self::COLUMNS[$sort]) ? $sort : 'received';
        $this->direction = ($input['direction'] ?? '') === 'asc' ? 'asc' : 'desc';
        $this->page = max(1, (int)($input['page'] ?? 1));
    }

    /**
     * @param array<string, int|string> $overrides
     * @return array<string, int|string>
     */
    public function parameters(array $overrides = []): array
    {
        $params = $overrides + get_object_vars($this);
        // Keep names and email addresses out of backend links, bookmarks and access logs.
        unset($params['q']);
        return array_filter($params, static fn($value) => $value !== '' && $value !== 0);
    }
}
