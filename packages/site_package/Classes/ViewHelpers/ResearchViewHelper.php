<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Research\Search;

final class ResearchViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly Search $search) {}

    /**
     * @return array<string, mixed>
     */
    public function render(): array
    {
        $params = (array)($this->request()?->getAttributes()['researchFilters'] ?? []);
        $detail = $this->request()?->getAttributes()['researchDetail'] ?? null;
        if ($detail) {
            try {
                $more = $this->search->find(['topic' => [$detail['topic']]], (int)$detail['uid'])['items'];
            } catch (\Throwable $exception) {
                // A failed recommendation request must not take the article offline.
                error_log($exception->getMessage());
                $more = [];
            }
            return ['detail' => $detail, 'back' => Search::returnUrl($params), 'more' => $more, 'related' => $detail['topic']];
        }
        try {
            return $this->search->find($params);
        } catch (\InvalidArgumentException $exception) {
            $values = array_intersect_key(array_filter($params, 'is_string'), array_flip(['q', 'from', 'to']));
            return ['error' => $exception->getMessage()] + $values + $this->search->find(['from' => '', 'to' => ''] + $params);
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
            return ['error' => 'Die Suche ist derzeit nicht verfügbar. Bitte versuchen Sie es später erneut.'];
        }
    }
}
