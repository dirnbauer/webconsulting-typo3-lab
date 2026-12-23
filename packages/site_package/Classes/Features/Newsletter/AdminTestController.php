<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use Webconsulting\WebconNewsletter\Domain\Enum\IssueState;
use Webconsulting\WebconNewsletter\Domain\Repository\IssueRepository;
use Webconsulting\WebconNewsletter\Transport\TransportFactory;

#[AsController]
final readonly class AdminTestController
{
    public const string MODULE = 'site_package_newsletter_admin';

    public function __construct(
        private ModuleTemplateFactory $templates,
        private UriBuilder $uris,
        private FormProtectionFactory $protection,
        private IssueRepository $issues,
        private AdminPreview $preview,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $user = $GLOBALS['BE_USER'] ?? null;
        if (!$user instanceof BackendUserAuthentication || !$user->isAdmin() || $user->workspace !== 0
            || !$user->getUserId() || !ApplicationType::fromRequest($request)->isBackend()
        ) {
            return new Response(statusCode: 403);
        }
        $enabled = Environment::getContext()->isProduction() && TransportFactory::isLocked();
        $form = $this->protection->createFromRequest($request);
        $post = array_filter((array)$request->getParsedBody(), 'is_string');
        if ($request->getMethod() === 'POST' && (!$enabled || !$form->validateToken($post['formToken'] ?? '', self::MODULE, 'send'))) {
            return new Response(statusCode: 403);
        }
        $action = (string)$this->uris->buildUriFromRoute(self::MODULE);
        $view = $this->templates->create($request);
        if ($request->getMethod() === 'POST') {
            try {
                $sent = $this->preview->send((int)$user->getUserId(), (int)($post['issue'] ?? 0)) === 'sent';
            } catch (\Throwable) {
                // A failed request may already have reached Brevo. Never retry or display provider details.
                $sent = false;
            }
            $view->addFlashMessage(
                (string)$GLOBALS['LANG']->translate($sent ? 'sent' : 'failed', 'site_package.newsletteradmin'),
                severity: $sent ? ContextualFeedbackSeverity::OK : ContextualFeedbackSeverity::ERROR,
            );
            return new RedirectResponse($action, 303);
        }

        $email = $enabled ? $this->preview->address((int)$user->getUserId()) : '';
        $view->assignMultiple([
            'action' => $action,
            'formToken' => $form->generateToken(self::MODULE, 'send'),
            'email' => $email,
            'issues' => $email !== '' ? array_filter($this->issues->findBySite(AdminPreview::SITE, IssueState::Draft), AdminPreview::allowed(...)) : [],
        ]);
        return $view->renderResponse('NewsletterAdmin');
    }
}
