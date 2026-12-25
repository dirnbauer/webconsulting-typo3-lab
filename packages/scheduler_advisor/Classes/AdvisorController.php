<?php

declare(strict_types=1);

namespace Webconsulting\SchedulerAdvisor;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity as Severity;

#[AsController]
final readonly class AdvisorController
{
    public function __construct(
        private ModuleTemplateFactory $templates,
        private UriBuilder $uris,
        private Advisor $advisor,
        private AiReview $ai,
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
        $picks = [];
        try {
            $configuration = $this->ai->configuration();
            if ($action === 'review' && $configuration) {
                $picks = $this->ai->review($configuration, $jobs, $language);
            }
        } catch (\Throwable) {
            if ($action === 'review') {
                $view->addFlashMessage($label('aiFailed'), '', Severity::WARNING, false);
            }
        }
        $groups = [];
        $existing = [];
        foreach (['essential', 'recommended', 'optional'] as $tier) {
            $groups[$tier] = ['title' => $label($tier), 'jobs' => []];
        }
        foreach ($jobs as $id => $job) {
            if ($job['existing']) {
                $existing[] = $job;
                continue;
            }
            $job['frequency'] = $this->frequency($job['cron']);
            $job['checked'] = in_array($id, $selected, true);
            $job['advice'] = $picks[$job['catalogId']] ?? '';
            $groups[$job['tier']]['jobs'][] = $job;
        }
        return $view->assignMultiple([
            'url' => (string)$url,
            'schedulerUrl' => (string)$this->uris->buildUriFromRoute('scheduler'),
            'groups' => $groups,
            'existing' => $existing,
            'missing' => count($jobs) - count($existing),
            'model' => $configuration?->getModelId(),
            'picks' => $picks,
        ])->renderResponse('Advisor');
    }

    private function frequency(string $cron): string
    {
        [$minute, $hour, $day, $month, $weekday] = explode(' ', $cron);
        $key = match (true) {
            $day !== '*' || $month !== '*' => '',
            $weekday === '0' => 'sunday',
            $weekday !== '*' => '',
            $hour !== '*' => 'daily',
            $minute === '*' => 'minute',
            str_starts_with($minute, '*/') => 'minutes',
            default => 'hourly',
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
