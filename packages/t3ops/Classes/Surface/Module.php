<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Surface;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\{ButtonBar, ComponentFactory};
use TYPO3\CMS\Backend\Template\Enum\ModuleLayout;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Imaging\{IconFactory, IconSize};
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use Webconsulting\T3ops\Check\{Area, Item, NextStep, State, StoredResult};
use Webconsulting\T3ops\Checks\Links;
use Webconsulting\T3ops\Registry;

/**
 * The "Site health" screen: one card for each check, or for each finding of a check, in five groups.
 * TYPO3 itself checks the module access, also for the two AJAX routes (inheritAccessFromModule).
 */
#[AsController]
final readonly class Module
{
    private const ROUTE = 't3ops_health';
    private const T3OPS_URL = 'https://t3-ops.webconsulting.at/sites';
    private const WORKER_MAX_AGE = 900;
    private const CARDS_PER_CHECK = 5;
    private const AREA_ICONS = [
        'updates' => 'actions-upload', 'links' => 'actions-link', 'security' => 'actions-shield',
        'content' => 'actions-document', 'operation' => 'actions-cog',
    ];
    private const STATE_ICONS = [
        'fail' => 'actions-exclamation-circle', 'warn' => 'actions-exclamation-triangle',
        'unknown' => 'actions-question-circle', 'ok' => 'actions-check',
    ];

    public function __construct(
        private ModuleTemplateFactory $templates,
        private Registry $registry,
        private PageRenderer $page,
        private UriBuilder $uris,
        private IconFactory $icons,
        private ComponentFactory $components,
        private ModuleProvider $modules,
        private ResourceFactory $files,
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'];
        $now = time();
        $lastRun = $this->registry->workerLastRun();
        $stopped = $lastRun === null || $now - $lastRun > self::WORKER_MAX_AGE;
        $checks = $this->filterChecksForUser($this->registry->results(), $user, $user->isAdmin());
        $cards = $this->relate($this->buildCards($checks, $user, $now), $checks);
        $real = array_filter($cards, static fn(array $card) => !$card['isMore']);
        $cardCounts = [
            'total' => count($real),
            'attention' => count(array_filter($real, static fn(array $card) => $card['isProblem'])),
            'unknown' => count(array_filter($real, static fn(array $card) => $card['state'] === 'unknown')),
        ];
        $cardCounts['fine'] = $cardCounts['total'] - $cardCounts['attention'];
        $counts = array_fill_keys(array_column(State::cases(), 'value'), 0);
        foreach ($checks as $entry) {
            ++$counts[$entry['state']->value];
        }
        $fineZones = $this->zones($cards, false);
        $title = $GLOBALS['LANG']->translate('title', 't3ops.mod') ?: 'Site health';

        $view = $this->templates->create($request);
        $view->setLayout(ModuleLayout::NORMAL);
        $view->setTitle($title);
        $view->setModuleId('t3ops-site-health');
        $header = $view->getDocHeaderComponent();
        $header->setShortcutContext(self::ROUTE, $title);
        $header->getButtonBar()->addButton($this->components->createGenericButton()
            ->setTag('button')
            ->setLabel($this->msg('action.checkNow'))
            ->setTitle($this->msg('action.checkNow'))
            ->setIcon($this->icons->getIcon('actions-refresh', IconSize::SMALL))
            ->setShowLabelText(true)
            ->setAttributes(['type' => 'button', 'data-t3ops-check-now' => '1']), ButtonBar::BUTTON_POSITION_LEFT, 1);
        $this->page->addCssFile('EXT:t3ops/Resources/Public/Css/site-health.css');
        $this->page->loadJavaScriptModule('@webconsulting/t3ops/site-health.js');

        return $view->assignMultiple([
            'isAdmin' => $user->isAdmin(),
            'isPaired' => $this->registry->isPaired(),
            't3opsUrl' => self::T3OPS_URL,
            'moduleUrl' => (string)$this->uris->buildUriFromRoute(self::ROUTE),
            'verdict' => $this->verdict($counts, $stopped, $lastRun, max([0, ...array_map(static fn($entry) => $entry['stored']->checkedAt, $checks)]), $user->isAdmin(), $now),
            'attentionZones' => $this->zones($cards, true),
            'fineZones' => $fineZones,
            'fineGroupSummary' => implode(' · ', array_map(static fn(array $zone) => $zone['title'] . ' ' . $zone['count'], $fineZones)),
            'fineToggleTitle' => $this->many('fine.toggle', $cardCounts['fine']),
            'cardCounts' => $cardCounts,
            'calmBannerSub' => !$stopped && !$cardCounts['attention'] && $cardCounts['fine'] ? $this->many('calmBanner.sub', $counts['ok']) : '',
            'configJson' => json_encode($this->clientConfig($real), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ])->renderResponse('SiteHealth');
    }

    public function queueAjaxAction(): ResponseInterface
    {
        try {
            $run = $this->registry->requestRun('checks.run', [], (string)Uuid::v4(), 'be:' . $GLOBALS['BE_USER']->user['username']);
        } catch (\Throwable) {
            return new JsonResponse(['ok' => false], 500);
        }
        return new JsonResponse(['ok' => true, 'runId' => $run->id]);
    }

    public function runStatusAjaxAction(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $state = $this->registry->run((string)($request->getQueryParams()['id'] ?? ''))?->state;
        } catch (\Throwable) {
            $state = null;
        }
        return new JsonResponse(['finished' => in_array($state, ['done', 'failed'], true)]);
    }

    /**
     * Administrators see everything. Editors see the checks marked for them, and of the links only those on pages they may edit.
     *
     * @param list<StoredResult> $results
     * @return list<array{stored: StoredResult, state: State, items: list<Item>, total: int, cleared: bool}>
     */
    private function filterChecksForUser(array $results, BackendUserAuthentication $user, bool $isAdmin): array
    {
        $visible = [];
        foreach ($results as $stored) {
            if (!$isAdmin && $stored->check->adminOnly) {
                continue;
            }
            $result = $stored->result;
            $entry = ['stored' => $stored, 'state' => $stored->state(), 'items' => $stored->stale ? [] : $result->items, 'cleared' => false];
            $entry['total'] = max(count($entry['items']), $result->total);
            if (!$isAdmin && $entry['items'] && $stored->check->area === Area::Links) {
                $editable = $titles = [];
                $entry['items'] = [];
                foreach ($result->items as $item) {
                    $record = $item->next?->record;
                    $page = (int)($item->next?->arguments['id'] ?? 0);
                    if ($editable[$page . ':' . ($record['table'] ?? '')] ??= $this->mayEdit($user, $page, $record)) {
                        $entry['items'][] = $this->withoutForeignTitle($item, $user, $titles);
                    }
                }
                // A shortened list never proves that this editor has no broken link.
                $entry['cleared'] = !$entry['items'] && $entry['total'] <= count($result->items);
                $entry['total'] = count($entry['items']);
                $entry['state'] = $entry['cleared'] ? State::Ok : $entry['state'];
            }
            $visible[] = $entry;
        }
        return $visible;
    }

    private function mayEdit(BackendUserAuthentication $user, int $pageId, ?array $record): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $page = $pageId > 0 ? BackendUtility::getRecord('pages', $pageId) : null;
        $table = $record['table'] ?? '';
        return $page && $table && $user->isInWebMount($page) !== null && $user->check('tables_modify', $table)
            && $user->doesUserHaveAccess($page, $table === 'pages' ? Permission::PAGE_EDIT : Permission::CONTENT_EDIT);
    }

    /** TYPO3 shows an editor no name of a page or file they may not see. Neither does this screen. */
    private function withoutForeignTitle(Item $item, BackendUserAuthentication $user, array &$titles): Item
    {
        $target = (string)($item->next?->arguments['target'] ?? '');
        $type = $item->next?->arguments['type'] ?? '';
        if (!in_array($type, ['page', 'file'], true)) {
            return $item;
        }
        $id = Links::uid($target);
        // The rule of TYPO3's own link field, but deleted pages count too: their title explains best what is missing.
        $titles[$type . $id] ??= $type === 'page'
            ? (bool)BackendUtility::getRecord('pages', $id, 'uid', $user->getPagePermsClause(Permission::PAGE_SHOW), false)
            : $this->maySeeFile($id);
        return $titles[$type . $id] ? $item : new Item($item->id, strstr($item->about, ' → ', true) . ' → ' . $target, $item->since, $item->next);
    }

    /** TYPO3 has put the file mounts of the signed-in person into the storage. */
    private function maySeeFile(int $id): bool
    {
        try {
            $file = $this->files->getFileObject($id);
            return $file->getStorage()->isWithinFileMountBoundaries($file);
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<string, array<string, mixed>> by card id, in the order of urgency */
    private function buildCards(array $checks, BackendUserAuthentication $user, int $now): array
    {
        $cards = [];
        foreach ($checks as $entry) {
            $stored = $entry['stored'];
            $result = $stored->result;
            $id = $stored->check->id;
            $title = Texts::title($GLOBALS['LANG'], $id);
            $problem = $entry['state'] !== State::Ok;
            if (!$entry['items']) {
                [$summary, $next] = match (true) {
                    $stored->stale => [Texts::get($GLOBALS['LANG'], 'message.stale'), new NextStep('worker')],
                    $entry['cleared'] => [$this->msg('editor.noBrokenLinksOnEditablePages'), null],
                    default => [Texts::get($GLOBALS['LANG'], 'message.' . $result->message, $result->arguments), $result->next],
                };
                $cards[$id] = $this->card($id, $entry, $title, '', $summary, $stored->stale ? 0 : $stored->since, $this->action($next, $user), 0, $now);
                continue;
            }
            foreach (array_slice($entry['items'], 0, self::CARDS_PER_CHECK) as $item) {
                $cards[$id . '::' . $item->id] = $this->card($id . '::' . $item->id, $entry, trim($item->about) ?: $title, $title, '',
                    $item->since ?? $stored->since, $this->action($item->next ?? $result->next, $user), (int)($item->next?->arguments['id'] ?? 0), $now);
            }
            if ($entry['total'] > self::CARDS_PER_CHECK) {
                $cards[$id . '::more'] = [
                    'domId' => self::domId($id . '::more'), 'checkId' => $id, 'area' => $stored->check->area->value,
                    'state' => $entry['state']->value, 'isProblem' => $problem, 'isMore' => true, 'eyebrow' => $title,
                    'title' => $this->msg('card.more', ['count' => $entry['total'] - self::CARDS_PER_CHECK]), 'action' => $this->action($result->next, $user),
                ];
            }
        }
        return $cards;
    }

    private function card(string $id, array $entry, string $title, string $eyebrow, string $summary, int $since, ?array $action, int $page, int $now): array
    {
        $stored = $entry['stored'];
        $state = $entry['state'];
        $lasting = $state !== State::Ok && $since;
        $time = $lasting ? $since : $stored->checkedAt;
        $areaLabel = $this->msg('area.' . $stored->check->area->value);
        $pillLabel = $this->msg('state.' . $state->value);
        $sinceText = match (true) {
            !$time => $this->msg('time.notYet'),
            $lasting => $this->age($time, $now, 'since'),
            default => $this->msg('verdict.sub.checked', ['time' => $this->age($time, $now)]),
        };
        return [
            'id' => $id, 'domId' => self::domId($id), 'checkId' => $stored->check->id,
            'area' => $stored->check->area->value, 'areaLabel' => $areaLabel,
            'state' => $state->value, 'isProblem' => $state !== State::Ok, 'isMore' => false,
            'pillLabel' => $pillLabel, 'pillIcon' => self::STATE_ICONS[$state->value],
            'eyebrow' => $eyebrow, 'title' => $title, 'summary' => $summary,
            'sinceText' => $sinceText, 'sinceTitle' => $time ? date('Y-m-d H:i', $time) : '',
            'action' => $action, 'page' => $page,
            'searchText' => mb_strtolower(implode(' ', array_filter([$eyebrow, $title, $summary, $areaLabel, $pillLabel, $sinceText, $action['label'] ?? '']))),
        ];
    }

    /** Cards belong together when their checks say so, or when they concern the same page. */
    private function relate(array $cards, array $checks): array
    {
        $groups = $pages = $relations = [];
        foreach ($cards as $id => $card) {
            if (!$card['isMore']) {
                $groups[$card['checkId']][] = $id;
                if ($card['page']) {
                    $pages[$card['page']][] = $id;
                }
            }
        }
        $connect = static function (array $from, array $to) use (&$relations): void {
            foreach ($from as $source) {
                foreach ($to as $target) {
                    if ($source !== $target) {
                        $relations[$source][$target] = $relations[$target][$source] = true;
                    }
                }
            }
        };
        foreach ($checks as $entry) {
            foreach ($entry['stored']->check->related as $other) {
                $connect($groups[$entry['stored']->check->id] ?? [], $groups[$other] ?? []);
            }
        }
        foreach ($pages as $ids) {
            $connect($ids, $ids);
        }
        foreach ($cards as $id => &$card) {
            $related = array_keys($relations[$id] ?? []);
            $names = implode(', ', array_map(static fn(string $other) => $cards[$other]['title'], $related));
            $card += [
                'relatedIds' => $related, 'relatedCount' => count($related), 'relatedLabel' => $this->many('card.related', count($related)),
                'relatedAria' => $related ? $this->msg('card.relatedAria', ['names' => $names]) : '',
                'firstRelatedDomId' => $related ? $cards[$related[0]]['domId'] : '',
            ];
        }
        return $cards;
    }

    private function zones(array $cards, bool $problems): array
    {
        $zones = [];
        foreach (Area::cases() as $area) {
            $own = array_values(array_filter($cards, static fn(array $card) => $card['area'] === $area->value && $card['isProblem'] === $problems));
            if ($own) {
                $zones[] = [
                    'key' => $area->value, 'title' => $this->msg('area.' . $area->value), 'icon' => self::AREA_ICONS[$area->value],
                    'count' => count(array_filter($own, static fn(array $card) => !$card['isMore'])),
                    'single' => count($own) === 1, 'wide' => count($own) >= ($problems ? 3 : 5), 'cards' => $own,
                ];
            }
        }
        return $zones;
    }

    /** @param array<string, int> $counts checks by state */
    private function verdict(array $counts, bool $stopped, ?int $lastRun, int $checkedAt, bool $isAdmin, int $now): array
    {
        if ($stopped) {
            return [
                'tone' => 'stopped', 'icon' => self::STATE_ICONS['warn'], 'title' => $this->msg('verdict.workerStopped.title'),
                'sub' => $this->msg('verdict.workerStopped.' . ($isAdmin ? 'admin' : 'editor')) . ' · ' . ($lastRun
                    ? $this->msg('verdict.workerStopped.lastRun', ['time' => $this->age($lastRun, $now)]) : $this->msg('verdict.workerStopped.neverRun')),
            ];
        }
        if (!array_sum($counts)) {
            return ['tone' => 'neutral', 'icon' => 'actions-info-circle', 'title' => $this->msg('verdict.empty.title'), 'sub' => $this->msg('verdict.empty.sub')];
        }
        $attention = $counts['fail'] + $counts['warn'] + $counts['unknown'];
        [$tone, $state, $title] = match (true) {
            $counts['fail'] > 0 => ['danger', 'fail', $this->many('verdict.attention', $attention)],
            $counts['warn'] > 0 => ['attention', 'warn', $this->many('verdict.attention', $attention)],
            $counts['unknown'] > 0 => ['unknown', 'unknown', $this->many('verdict.unknown', $attention)],
            default => ['fine', 'ok', $this->msg('verdict.fine.title')],
        };
        return ['tone' => $tone, 'icon' => self::STATE_ICONS[$state], 'title' => $title, 'sub' => implode(' · ', array_filter([
            $counts['unknown'] && $tone !== 'unknown' ? $this->many('verdict.sub.unknownCount', $counts['unknown']) : '',
            $counts['ok'] ? $this->many($tone === 'fine' ? 'verdict.sub.allFine' : 'verdict.sub.otherFine', $counts['ok']) : '',
            $this->msg('verdict.sub.checked', ['time' => $this->age($checkedAt ?: $lastRun, $now)]),
        ]))];
    }

    /** One link for the next step, or its text alone when this person cannot follow it. */
    private function action(?NextStep $step, BackendUserAuthentication $user): ?array
    {
        if (!$step) {
            return null;
        }
        $url = null;
        try {
            if ($step->inT3Ops) {
                $url = self::T3OPS_URL;
            } elseif ($step->record) {
                if ($this->mayEdit($user, (int)($step->arguments['id'] ?? 0), $step->record)) {
                    $url = (string)$this->uris->buildUriFromRoute('record_edit', [
                        'edit' => [$step->record['table'] => [$step->record['uid'] => 'edit']],
                        'returnUrl' => (string)$this->uris->buildUriFromRoute(self::ROUTE),
                    ]);
                }
            } elseif ($step->module && (!$this->modules->isModuleRegistered($step->module) || $this->modules->accessGranted($step->module, $user))) {
                $url = (string)$this->uris->buildUriFromRoute($step->module, $step->arguments);
            }
        } catch (RouteNotFoundException) {
            // The module is not installed here. The text still says what to do.
        }
        return ['label' => Texts::get($GLOBALS['LANG'], 'step.' . $step->label), 'url' => $url, 'external' => $step->inT3Ops];
    }

    private function clientConfig(array $cards): array
    {
        $labels = [];
        foreach ([
            'checkNow' => 'action.checkNow', 'checking' => 'action.checking', 'queuedTitle' => 'queued.title', 'queuedMessage' => 'queued.message',
            'queuedError' => 'queued.error', 'filterMatch' => 'toolbar.filterMatch', 'selectionConnectedTo' => 'selection.connectedTo',
            'selectionNone' => 'selection.none', 'selectionClear' => 'selection.clear', 'fineShow' => 'fine.show', 'fineHide' => 'fine.hide',
            'emptyFilterQuery' => 'empty.filterQuery', 'emptyFilterState' => 'empty.filterState', 'announceSelected' => 'announce.selected',
            'announceSelectedConnected' => 'announce.selectedConnected', 'announceCleared' => 'announce.cleared', 'announceFilter' => 'announce.filter',
        ] as $name => $key) {
            $labels[$name] = $this->msg($key);
        }
        return [
            'queueUrl' => (string)$this->uris->buildUriFromRoute('ajax_t3ops_checks_queue'),
            'runStatusUrl' => (string)$this->uris->buildUriFromRoute('ajax_t3ops_run_status'),
            'labels' => $labels,
            'cards' => array_map(static fn(array $card) => [
                'id' => $card['id'], 'domId' => $card['domId'], 'checkId' => $card['checkId'], 'area' => $card['area'], 'areaLabel' => $card['areaLabel'],
                'state' => $card['state'], 'isProblem' => $card['isProblem'], 'title' => $card['title'], 'search' => $card['searchText'],
                'related' => $card['relatedIds'], 'action' => $card['action'],
            ], $cards),
        ];
    }

    /** "5 minutes ago", or with $prefix "since": "for 5 minutes". */
    private function age(int $time, int $now, string $prefix = ''): string
    {
        $seconds = max(0, $now - $time);
        [$unit, $count] = match (true) {
            $seconds < 60 => ['JustNow', 0],
            $seconds < 3600 => ['Minutes', intdiv($seconds, 60)],
            $seconds < 86400 => ['Hours', intdiv($seconds, 3600)],
            default => ['Days', intdiv($seconds, 86400)],
        };
        $key = 'time.' . ($prefix ? $prefix . $unit : lcfirst($unit) . ($count ? 'Ago' : ''));
        return $count ? $this->many($key, $count) : $this->msg($key);
    }

    private function many(string $key, int $count): string
    {
        return $this->msg($key . ($count === 1 ? '.one' : '.many'), ['count' => $count]);
    }

    /** @param array<string, string|int> $arguments */
    private function msg(string $key, array $arguments = []): string
    {
        return $GLOBALS['LANG']->translate($key, 't3ops.messages', $arguments) ?: $key;
    }

    private static function domId(string $id): string
    {
        return 't3ops-card-' . trim((string)preg_replace('/[^a-zA-Z0-9_-]+/', '-', $id), '-');
    }
}
