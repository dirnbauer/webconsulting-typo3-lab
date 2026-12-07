<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\HtmlResponse;
use Webconsulting\T3opsMonitoring\Provider\HardeningProvider;
use Webconsulting\T3opsMonitoring\Security\SecurityReport;

#[AsController]
final class SecurityReportController
{
    public function __construct(private readonly ModuleTemplateFactory $templates) {}

    public function show(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'] ?? null;
        if (!$user instanceof BackendUserAuthentication || !$user->isAdmin()) {
            return new HtmlResponse('Forbidden', 403, ['Cache-Control' => 'private, no-store']);
        }

        $data = (new HardeningProvider())->get([]);
        $report = $data['systemInfo']['hardening'] ?? [];
        $view = $this->templates->create($request);
        $view->setTitle('T3 Ops Security Review');
        $view->assignMultiple([
            'sections' => SecurityReport::sections($report),
            'collectionFailed' => isset($report['error']),
        ]);

        return $view->renderResponse('SecurityReport')->withHeader('Cache-Control', 'private, no-store');
    }
}
