<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Localization\{LanguageService, LanguageServiceFactory};
use Webconsulting\T3ops\Check\{Area, Item, State};
use Webconsulting\T3ops\{Pairing, Registry};

final readonly class Status
{
    public function __construct(private Registry $registry, private Pairing $pairing, private LanguageServiceFactory $languages) {}

    public function report(?Area $area = null): array
    {
        $counts = array_fill_keys(array_column(State::cases(), 'value'), 0);
        $worst = State::Ok;
        $checks = [];
        $complete = true;
        foreach ($this->registry->results($area) as $row) {
            $check = $row->check;
            $result = $row->result;
            $state = $row->state();
            ++$counts[$state->value];
            if ($state->rank() > $worst->rank()) {
                $worst = $state;
            }
            $complete = $complete && !$row->stale && $row->checkedAt && !isset($result->evidence['errorClass']);
            $step = $row->stale ? 'worker' : $result->next?->label;
            $checks[] = [
                'id' => $check->id, 'area' => $check->area->value, 'state' => $state->value, 'stale' => $row->stale,
                'title' => $this->both(static fn($language) => Texts::title($language, $check->id)),
                'summary' => $this->both(static fn($language) => $row->stale ? Texts::get($language, 'message.stale')
                    : Texts::get($language, 'message.' . $result->message, $result->arguments)),
                'checkedAt' => self::iso($row->checkedAt), 'since' => self::iso($row->since), 'ttl' => $check->ttl,
                'evidence' => (object)$result->evidence, 'nextStep' => $step ? $this->both(static fn($language) => Texts::get($language, 'step.' . $step)) : null,
                'related' => $check->related, 'items' => array_map(static fn(Item $item) =>
                    ['id' => $item->id, 'since' => self::iso($item->since)] + ($check->area === Area::Links ? ['about' => $item->about] : []),
                    array_slice($result->items, 0, 20)),
            ];
        }
        $pairing = $this->pairing->current();
        return [
            'schema' => 1, 'site' => ['id' => $pairing['id'] ?? null, 'instance' => $this->pairing->instance(),
                'context' => (string)Environment::getContext(), 'scopes' => $pairing['scopes'] ?? []],
            'state' => $worst->value, 'counts' => $counts, 'worker' => ['lastRun' => self::iso($this->registry->workerLastRun())],
            'complete' => $complete, 'checks' => $checks,
        ];
    }

    private static function iso(?int $time): ?string
    {
        return $time ? gmdate('Y-m-d\TH:i:s\Z', $time) : null;
    }

    /** @param callable(LanguageService): string $text */
    private function both(callable $text): array
    {
        return array_map(fn(string $locale) => $text($this->languages->create($locale)), ['en' => 'en', 'de' => 'de']);
    }
}
