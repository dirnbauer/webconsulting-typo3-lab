<?php

declare(strict_types=1);

namespace Webconsulting\WebconSecureDownloads;

use Leuchtfeuer\SecureDownloads\Domain\Repository\LogRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Module\ModuleProvider;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

#[AsController]
final readonly class DownloadController
{
    private const LABELS = 'LLL:EXT:webcon_secure_downloads/Resources/Private/Language/locallang.xlf:';

    public function __construct(
        private ComponentFactory $components,
        private IconFactory $icons,
        private ModuleTemplateFactory $templates,
        private PageRenderer $renderer,
        private UriBuilder $uris,
        private ModuleProvider $modules,
        private ExtensionConfiguration $configuration,
        private FileInventory $inventory,
        private DownloadLog $log,
        private LogRepository $repository,
        private FormProtectionFactory $protection,
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'];
        $query = $request->getQueryParams();
        $id = filter_var($query['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($id === false) {
            return new HtmlResponse('', 400);
        }
        $showLog = $request->getAttribute('moduleData')?->get('view') === 'log';
        $filesUrl = $this->url(['id' => $id, 'view' => 'files']);
        $logUrl = $this->url(['id' => $id, 'view' => 'log']);
        $view = $this->templates->create($request);
        $this->configureHeader($view, $id, $showLog, $filesUrl, $logUrl);
        $this->renderer->loadJavaScriptModule('@typo3/backend/action-dispatcher.js');
        $view->assignMultiple([
            'lll' => self::LABELS,
            'dateFormat' => $GLOBALS['TYPO3_CONF_VARS']['SYS']['ddmmyy'] . ' ' . $GLOBALS['TYPO3_CONF_VARS']['SYS']['hhmm'],
            'id' => $id,
            'showLog' => $showLog,
            'logging' => (bool)$this->configuration->get('secure_downloads', 'log'),
            'filesUrl' => $filesUrl,
            'logUrl' => $logUrl,
        ]);
        if (!$showLog) {
            $this->renderer->loadJavaScriptModule('@webconsulting/secure-downloads/inventory.js');
            $inventory = $this->inventory->forUser($user, (int)($query['storage'] ?? 0));
            if (!empty($inventory['rootUrl'])) {
                $view->addButtonToButtonBar($this->components->createLinkButton()
                    ->setTitle($GLOBALS['LANG']->sL(self::LABELS . 'openList'))
                    ->setShowLabelText(true)
                    ->setIcon($this->icons->getIcon('actions-folder', IconSize::SMALL))
                    ->setHref($inventory['rootUrl'])
                    ->setDataAttributes([
                        'dispatch-action' => 'TYPO3.ModuleMenu.showModule',
                        'dispatch-args-list' => 'media_management,id=' . $inventory['rootId'],
                    ]));
            }
            if ($user->isAdmin() && !empty($inventory['files'])) {
                $counts = $this->log->countsByFile(array_keys($inventory['files']));
                foreach ($inventory['files'] as $uid => $file) {
                    $inventory['files'][$uid]['downloads'] = $counts[$uid] ?? 0;
                    if (isset($counts[$uid])) {
                        $inventory['files'][$uid]['logUrl'] = $this->url(['view' => 'log', 'id' => 0, 'file' => $uid]);
                    }
                }
                $inventory['showCounts'] = true;
            }
            $view->assignMultiple($inventory);
            return $view->renderResponse('Downloads');
        }

        $page = BackendUtility::readPageAccess($id, $user->getPagePermsClause(Permission::PAGE_SHOW));
        if (!$page) {
            $view->assign('noAccess', true);
            return $view->renderResponse('Downloads');
        }
        $fileId = max(0, (int)($query['file'] ?? 0));
        $body = (array)$request->getParsedBody();
        $form = $this->protection->createForType('backend');
        if ($request->getMethod() === 'POST' && isset($body['clear'])) {
            if (!$user->isAdmin() || $fileId || ($body['confirm'] ?? '') !== 'yes' || !is_string($body['tokenClear'] ?? null)
                || !$form->validateToken($body['tokenClear'], 'web_sdl_traffic', 'clear', (string)$id)) {
                return new HtmlResponse('', 403);
            }
            if ($id === 0) {
                $this->repository->clearLog();
            } else {
                $this->repository->clearLogForPage($id);
            }
            return new RedirectResponse($logUrl, 303);
        }

        $scope = ['id' => $id, 'view' => 'log'];
        if ($fileId) {
            $scope['file'] = $fileId;
        }
        $data = $this->log->read($id, $fileId, $query, $user->isAdmin());
        if ($data['hasHistory']) {
            $base = $scope + $data['filter'];
            if ($data['current'] > 1) {
                $data['previousUrl'] = $this->url($base + ['currentPage' => $data['current'] - 1]);
            }
            if ($data['current'] < $data['last']) {
                $data['nextUrl'] = $this->url($base + ['currentPage' => $data['current'] + 1]);
            }
        }
        $filterUrl = $this->url($scope);
        parse_str((string)parse_url($filterUrl, PHP_URL_QUERY), $routeParams);
        $view->assignMultiple($data + [
            'page' => $page,
            'fileId' => $fileId,
            'filterUrl' => $filterUrl,
            'routeParams' => $routeParams,
            'allUrl' => $id && $user->isAdmin() ? $this->url(['view' => 'log', 'id' => 0]) : null,
            'settingsUrl' => $this->modules->getModule('system_settings', $user) ? (string)$this->uris->buildUriFromRoute('system_settings') : null,
            'tokenClear' => !$fileId && $user->isAdmin() ? $form->generateToken('web_sdl_traffic', 'clear', (string)$id) : null,
        ]);
        return $view->renderResponse('Downloads');
    }

    private function configureHeader(ModuleTemplate $view, int $id, bool $showLog, string $filesUrl, string $logUrl): void
    {
        $title = $GLOBALS['LANG']->sL(self::LABELS . 'mlang_tabs_tab');
        $view->setTitle($title);
        $view->getDocHeaderComponent()->setShortcutContext('web_sdl_traffic', $title, [
            'id' => $id,
            'view' => $showLog ? 'log' : 'files',
        ]);
        $menu = $this->components->createDropDownButton()
            ->setLabel($GLOBALS['LANG']->sL('backend.messages:moduleMenu.dropdown.label'))
            ->setShowActiveLabelText(true)
            ->setShowLabelText(true);
        foreach (['files' => $filesUrl, 'log' => $logUrl] as $key => $url) {
            $menu->addItem($this->components->createDropDownRadio()
                ->setLabel($GLOBALS['LANG']->sL(self::LABELS . $key))
                ->setHref($url)
                ->setActive($showLog === ($key === 'log')));
        }
        $view->addButtonToButtonBar($menu, buttonGroup: 0);
    }

    /** @param array<string, int|string> $parameters */
    private function url(array $parameters): string
    {
        return (string)$this->uris->buildUriFromRoute('web_sdl_traffic', $parameters);
    }
}
