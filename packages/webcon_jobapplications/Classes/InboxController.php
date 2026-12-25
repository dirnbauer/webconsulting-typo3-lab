<?php

declare(strict_types=1);

namespace Webconsulting\WebconJobapplications;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Pagination\SlidingWindowPagination;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileRepository;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

#[AsController]
final readonly class InboxController
{
    private const SEARCHES = 'webcon_jobapplications.searches';
    private const LABELS = 'EXT:webcon_jobapplications/Resources/Private/Language/locallang.xlf';

    public function __construct(
        private ModuleTemplateFactory $templates,
        private ComponentFactory $components,
        private IconFactory $icons,
        private UriBuilder $uris,
        private ApplicationRepository $applications,
        private FileRepository $files,
    ) {}

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'];
        $searches = $user->getSessionData(self::SEARCHES) ?? [];
        if ($request->getMethod() === 'POST') {
            $input = new Filters((array)$request->getParsedBody());
            $key = '';
            if ($input->q !== '') {
                $key = bin2hex(random_bytes(8));
                $searches[$key] = $input->q;
                // Keep recent searches separate when reviewers work in multiple tabs.
                $user->setAndSaveSessionData(self::SEARCHES, array_slice($searches, -10, null, true));
            }
            return new RedirectResponse($this->url($input->parameters(['search' => $key, 'page' => 1])), 303);
        }

        $params = array_filter($request->getQueryParams(), 'is_scalar');
        $params['q'] = $searches[(string)($params['search'] ?? '')] ?? '';
        $filters = new Filters($params);
        $labels = $GLOBALS['LANG']->getLabelsFromResource(self::LABELS);
        $view = $this->templates->create($request);
        $view->setTitle($labels['title'])->setModuleClass('job-inbox');
        $view->assignMultiple(['l' => $labels, 'filters' => $filters, 'reset' => $this->url()]);
        if (isset($params['application'])) {
            return $this->detail($view, $filters, (int)$params['application']);
        }

        $transitions = $this->applications->transitions();
        if ($GLOBALS['BE_USER']->isAdmin()) {
            $workflowUrl = $this->url($filters->parameters(['workflow' => 1]));
            if (isset($params['workflow'])) {
                $view->addButtonToButtonBar($this->components->createBackButton($this->url($filters->parameters())));
                $view->assignMultiple([
                    'statuses' => $this->applications->statuses(),
                    'transitions' => $transitions,
                    'returnUrl' => $workflowUrl,
                ]);
                return $view->renderResponse('Workflow');
            }
            $view->addButtonToButtonBar($this->components->createLinkButton()
                ->setHref($workflowUrl)->setTitle($labels['manage'])->setShowLabelText(true)
                ->setIcon($this->icons->getIcon('actions-cog', IconSize::SMALL)));
        }

        $data = $this->applications->inbox($GLOBALS['BE_USER'], $filters);
        $paginator = $data['paginator'];
        $pagination = new SlidingWindowPagination($paginator, 5);
        $tabs = $columns = $rows = $pages = [];
        foreach ($data['totals'] as $name => $count) {
            $tabs[] = [
                'name' => $name, 'count' => $count,
                'url' => $this->url($filters->parameters(['view' => $name, 'page' => 1])),
            ];
        }
        foreach (array_keys(Filters::COLUMNS) as $name) {
            $active = $filters->sort === $name;
            $direction = $active && $filters->direction === 'asc' ? 'desc' : 'asc';
            $columns[] = [
                'name' => $name, 'active' => $active,
                'order' => $active ? ($direction === 'asc' ? 'descending' : 'ascending') : 'none',
                'url' => $this->url($filters->parameters(['sort' => $name, 'direction' => $direction, 'page' => 1])),
            ];
        }
        $editable = [];
        foreach ($paginator->getPaginatedItems() as $row) {
            $editable[$row['pid']] ??= $this->canManage($row);
            $row['next'] = $editable[$row['pid']] && !$row['archived'] ? ($transitions[$row['status']] ?? []) : [];
            $row['url'] = $this->url($filters->parameters(['application' => $row['uid']]));
            $row['stage'] = ApplicationRepository::stage($row);
            $rows[] = $row;
        }
        foreach ($pagination->getAllPageNumbers() as $number) {
            $pages[$number] = $this->url($filters->parameters(['page' => $number]));
        }
        $options = $data['options'];
        $options['posting'] = [-1 => $labels['unsolicited']] + $options['posting'];
        if ($data['mine']) {
            $options['contact'] = [$data['mine'] => $labels['mine']] + $options['contact'];
        }
        $selects = [];
        foreach ($options as $name => $choices) {
            $selects[] = ['name' => $name, 'choices' => [0 => $labels[$name . 'All']] + $choices];
        }
        if ($filters->q === '') {
            $view->getDocHeaderComponent()->setShortcutContext(ReplaceModule::MODULE, $labels['title'], $filters->parameters());
        }
        $view->assign('updateUrl', (string)$this->uris->buildUriFromRoute(ReplaceModule::MODULE . '.update', $filters->parameters()));
        $view->assignMultiple(compact('tabs', 'columns', 'rows', 'selects', 'pages', 'pagination', 'paginator'));
        return $view->renderResponse('Inbox');
    }

    private function detail(ModuleTemplate $view, Filters $filters, int $uid): ResponseInterface
    {
        $row = $this->applications->find($GLOBALS['BE_USER'], $uid);
        $view->addButtonToButtonBar($this->components->createBackButton($this->url($filters->parameters())));
        if (!$row) {
            return $view->renderResponse('Detail')->withStatus(404);
        }
        $row['stage'] = ApplicationRepository::stage($row);
        $files = [];
        foreach ($this->attachments($row) as $id => [$field, $file]) {
            $files[] = [
                'field' => $field, 'name' => $file->getName(), 'size' => $file->getSize(),
                'url' => (string)$this->uris->buildUriFromRoute(ReplaceModule::MODULE . '.download', [
                    'application' => $uid, 'reference' => $id,
                ]),
            ];
        }
        $editable = $this->canManage($row);
        $view->assignMultiple([
            'row' => $row,
            'files' => $files,
            'editable' => $editable,
            'admin' => $GLOBALS['BE_USER']->isAdmin(),
            'next' => $editable && !$row['archived'] ? ($this->applications->transitions()[$row['status']] ?? []) : [],
            'returnUrl' => $this->url($filters->parameters(['application' => $uid])),
            'updateUrl' => (string)$this->uris->buildUriFromRoute(ReplaceModule::MODULE . '.update', $filters->parameters()),
        ]);
        return $view->renderResponse('Detail');
    }

    public function update(ServerRequestInterface $request): ResponseInterface
    {
        $body = array_filter((array)$request->getParsedBody(), 'is_scalar');
        $uid = (int)($body['application'] ?? 0);
        $row = $this->applications->find($GLOBALS['BE_USER'], $uid);
        if (!$row || !$this->canManage($row)) {
            return (new Response())->withStatus(403);
        }
        $action = (string)($body['operation'] ?? '');
        $saved = (int)($body['previousStatus'] ?? -1) === (int)$row['status']
            && (int)($body['previousArchive'] ?? -1) === (int)$row['archived']
            && $this->applications->change($row, $action, (int)($body['status'] ?? 0));
        $labels = $GLOBALS['LANG']->getLabelsFromResource(self::LABELS);
        $this->templates->create($request)->addFlashMessage(
            $saved ? $labels['saved'] : $labels['conflict'],
            severity: $saved ? ContextualFeedbackSeverity::OK : ContextualFeedbackSeverity::WARNING,
        );
        $params = (new Filters($request->getQueryParams()))->parameters();
        if (!isset($body['inline']) && (!$saved || $action === 'status')) {
            $params['application'] = $uid;
        }
        return new RedirectResponse($this->url($params), 303);
    }

    public function download(ServerRequestInterface $request): ResponseInterface
    {
        $params = array_filter($request->getQueryParams(), 'is_scalar');
        $row = $this->applications->find($GLOBALS['BE_USER'], (int)($params['application'] ?? 0));
        if ($row) {
            foreach ($this->attachments($row) as $id => [, $file]) {
                if ($id === (int)($params['reference'] ?? 0)) {
                    return $file->getStorage()->streamFile($file, true, null, 'application/octet-stream')
                        ->withHeader('Cache-Control', 'private, no-store');
                }
            }
        }
        return (new Response())->withStatus(404);
    }

    /**
     * @param array<string, mixed> $row
     * @return \Generator<int, array{string, File}>
     */
    private function attachments(array $row): \Generator
    {
        foreach (['cv', 'cover_letter', 'testimonials', 'other_files', 'files'] as $field) {
            if (!$row[$field]) {
                continue;
            }
            foreach ($this->files->findByRelation(ApplicationRepository::TABLE, $field, (int)$row['uid']) as $reference) {
                $file = $reference->getOriginalFile();
                if (!$file->isMissing() && $file->getStorage()->checkFileActionPermission('read', $file)) {
                    yield $reference->getUid() => [$field, $file];
                }
            }
        }
    }

    /** @param array<string, mixed> $row */
    private function canManage(array $row): bool
    {
        $user = $GLOBALS['BE_USER'];
        return $user->isAdmin() || (bool)BackendUtility::readPageAccess(
            $row['pid'], $user->getPagePermsClause(Permission::PAGE_SHOW | Permission::CONTENT_EDIT),
        );
    }

    /** @param array<string, int|string> $parameters */
    private function url(array $parameters = []): string
    {
        return (string)$this->uris->buildUriFromRoute(ReplaceModule::MODULE, $parameters);
    }
}
