<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Error;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Error\PageErrorHandler\PageContentErrorHandler;
use TYPO3\CMS\Core\Error\PageErrorHandler\RedirectLoginErrorHandler;

/**
 * 403 in the site configuration: a visitor without a login goes to the login page, as with TYPO3's
 * own handler. Somebody who is logged in gets the page `errorContentSource` instead of TYPO3's plain
 * "Page Not Found": another login would not help. Without that setting nothing changes.
 */
final class AccessDeniedErrorHandler extends RedirectLoginErrorHandler
{
    private readonly string $contentSource;

    /**
     * @param array<string, mixed> $configuration
     */
    public function __construct(int $statusCode, array $configuration)
    {
        parent::__construct($statusCode, $configuration);
        $source = $configuration['errorContentSource'] ?? '';
        $this->contentSource = is_string($source) ? $source : '';
    }

    /**
     * @param array<array-key, mixed> $reasons
     */
    #[\Override]
    public function handlePageError(ServerRequestInterface $request, string $message, array $reasons = []): ResponseInterface
    {
        if ($this->contentSource === '' || $this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn') !== true) {
            return parent::handlePageError($request, $message, $reasons);
        }

        return (new PageContentErrorHandler($this->statusCode, ['errorContentSource' => $this->contentSource]))
            ->handlePageError($request, $message, $reasons);
    }
}
