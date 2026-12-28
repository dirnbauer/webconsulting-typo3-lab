<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity as Severity;

#[AsController]
final readonly class AdvisorController
{
    public function __construct(
        private ModuleTemplateFactory $templates,
        private UriBuilder $uris,
        private Advisor $advisor,
        private AiReview $ai,
        private ComponentFactory $components,
        private IconFactory $icons,
        private Registry $registry,
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->templates->create($request);
        $language = $GLOBALS['LANG']->getLocale()?->getLanguageCode() ?? 'en';
        $label = static fn(string $key): string => $GLOBALS['LANG']->sL('scheduler_advisor.module:' . $key);
        $url = $this->uris->buildUriFromRoute('scheduler_advisor');
        $post = $request->getMethod() === 'POST' ? (array)$request->getParsedBody() : [];
        $action = $post['action'] ?? '';
        $selected = array_filter((array)($post['jobs'] ?? []), 'is_string');
        // The script sets this field after the warning. A stale script or none at all must not skip it.
        if ($action === 'create' && ($post['confirmed'] ?? '') !== '1') {
            $view->addFlashMessage($label('notConfirmed'), '', Severity::WARNING, false);
            $action = '';
        }
        if ($action === 'create') {
            try {
                $count = $this->advisor->create($selected, $language);
                $view->addFlashMessage($count ? sprintf($label('created'), $count) : $label('none'), '', $count ? Severity::OK : Severity::INFO);
            } catch (\Throwable) {
                $view->addFlashMessage($label('failed'), '', Severity::ERROR);
            }
            return new RedirectResponse($url, 303);
        }

        $jobs = $this->advisor->recommendations($language);
        $configuration = null;
        $review = null;
        try {
            $configuration = $this->ai->configuration();
            if ($action === 'review' && $configuration) {
                $review = $this->ai->review($configuration, $jobs, $language);
            }
        } catch (\Throwable) {
            // The local list is still available if the provider or configuration fails.
        }
        if ($action === 'review' && $review === null) {
            $view->addFlashMessage($label('aiFailed'), '', Severity::WARNING, false);
        }
        $picks = $review['picks'] ?? [];
        $groups = [];
        $existing = [];
        foreach (['essential', 'recommended', 'optional'] as $tier) {
            $groups[$tier] = ['title' => $label($tier), 'text' => $label($tier . 'Text'), 'open' => $tier === 'essential', 'jobs' => []];
        }
        foreach ($jobs as $id => $job) {
            if ($job['existing']) {
                $job['frequency'] = $this->frequency($job['currentCron']);
                $existing[] = $job;
                continue;
            }
            $job['frequency'] = $this->frequency($job['cron']);
            $job['checked'] = in_array($id, $selected, true);
            $catalogId = $job['catalogId'];
            $job['aiCheck'] = $picks[$catalogId]['check'] ?? '';
            if (isset($picks[$catalogId])) {
                // Keep the model's order and resolve every matching site locally.
                $picks[$catalogId]['name'] = $job['name'];
                $picks[$catalogId]['frequency'] = $job['frequency'] ?: $job['cron'];
                $picks[$catalogId]['targets'][] = ['id' => $id, 'site' => $job['site']];
            }
            // Never hide a selection or an AI suggestion in a collapsed group.
            $groups[$job['tier']]['open'] = $groups[$job['tier']]['open'] || $job['checked'] || isset($picks[$catalogId]);
            $groups[$job['tier']]['jobs'][] = $job;
        }
        $missing = count($jobs) - count($existing);
        $view->setTitle($label('title'));
        $this->addButtons($view, $label, $missing > 0, $configuration?->getModelId());
        return $view->assignMultiple([
            'url' => (string)$url,
            'groups' => $groups,
            'existing' => $existing,
            'missing' => $missing,
            'picks' => $picks,
            'model' => $review['model'] ?? '',
            'cronMissing' => !$this->ranAutomatically(),
        ])->renderResponse('Advisor');
    }

    /** @param \Closure(string): string $label */
    private function addButtons(ModuleTemplate $view, \Closure $label, bool $missing, ?string $model): void
    {
        if ($missing) {
            $view->addButtonToButtonBar($this->components->createInputButton()
                ->setForm('scheduler-advisor')
                ->setName('action')
                ->setValue('create')
                ->setIcon($this->icons->getIcon('actions-plus', IconSize::SMALL))
                ->setTitle($label('create'))
                ->setShowLabelText(true)
                ->setDisabled(true)
                ->setDataAttributes([
                    'advisor-create' => '1',
                    'title' => $label('confirmTitle'),
                    'content' => $label('confirmText'),
                    'removes' => $label('confirmRemoves'),
                    'cancel' => $GLOBALS['LANG']->sL('core.common:cancel'),
                ]));
            $review = $this->components->createInputButton()
                ->setForm('scheduler-advisor')
                ->setName('action')
                ->setValue('review')
                ->setIcon($this->icons->getIcon('actions-sparkles', IconSize::SMALL))
                ->setTitle($label('review'))
                ->setShowLabelText(true);
            if ($model !== null) {
                $review->setDataAttributes([
                    'advisor-review' => '1',
                    'title' => $label('review'),
                    'content' => $label('privacy') . ' (nr_llm, ' . $model . ')',
                    'cancel' => $GLOBALS['LANG']->sL('core.common:cancel'),
                ]);
            } else {
                $review->setDisabled(true)->setAttributes(['title' => $label('unavailable')]);
            }
            $view->addButtonToButtonBar($review, ButtonBar::BUTTON_POSITION_LEFT, 2);
        }
        $view->addButtonToButtonBar($this->components->createLinkButton()
            ->setHref((string)$this->uris->buildUriFromRoute('scheduler'))
            ->setIcon($this->icons->getIcon('module-scheduler', IconSize::SMALL))
            ->setTitle($label('openScheduler'))
            ->setShowLabelText(true), ButtonBar::BUTTON_POSITION_LEFT, 3);
        // Core's own setup check explains the last run and the cron command.
        $setupCheck = $GLOBALS['LANG']->sL('LLL:EXT:scheduler/Resources/Private/Language/locallang.xlf:function.check');
        $view->addButtonToButtonBar($this->components->createGenericButton()
            ->setTag('typo3-scheduler-setup-check-button')
            ->setIcon($this->icons->getIcon('actions-window-cog', IconSize::SMALL))
            ->setLabel($setupCheck)
            ->setShowLabelText(true)
            ->setAttributes([
                'url' => (string)$this->uris->buildUriFromRoute('ajax_scheduler_setup_check'),
                'subject' => $setupCheck,
            ]), ButtonBar::BUTTON_POSITION_RIGHT, 0);
        $view->getDocHeaderComponent()->setShortcutContext('scheduler_advisor', $label('title'));
    }

    private function ranAutomatically(): bool
    {
        $lastRun = $this->registry->get('tx_scheduler', 'lastRun');
        return is_array($lastRun) && ($lastRun['type'] ?? '') === 'cron' && ($lastRun['end'] ?? 0) > time() - 3600;
    }

    private function frequency(string $cron): string
    {
        $fields = explode(' ', $cron);
        // Existing tasks may use an interval or a cron alias instead of five fields.
        if (count($fields) !== 5) {
            return '';
        }
        [$minute, $hour, $day, $month, $weekday] = $fields;
        $key = match (true) {
            $day !== '*' || $month !== '*' => '',
            $weekday === '0' && ctype_digit($minute . $hour) => 'sunday',
            $weekday !== '*' => '',
            ctype_digit($minute . $hour) => 'daily',
            $hour !== '*' => '',
            $minute === '*' => 'minute',
            str_starts_with($minute, '*/') => 'minutes',
            ctype_digit($minute) => 'hourly',
            default => '',
        };
        if ($key === '') {
            return '';
        }
        $label = $GLOBALS['LANG']->sL('scheduler_advisor.module:' . $key);
        return match ($key) {
            'minutes' => sprintf($label, substr($minute, 2)),
            'daily', 'sunday' => sprintf('%s %02d:%02d', $label, $hour, $minute),
            default => $label,
        };
    }
}
