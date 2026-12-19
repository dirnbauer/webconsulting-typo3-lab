<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Members;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * The site set webconsulting/site-package-members turns the public demo of the
 * member area on. On every other site femanager and felogin work as installed.
 */
final class DemoMode
{
    public const string SITE_SET = 'webconsulting/site-package-members';

    public static function isOn(?ServerRequestInterface $request): bool
    {
        $site = $request?->getAttribute('site');

        return $site instanceof Site && in_array(self::SITE_SET, $site->getSets(), true);
    }

    public static function request(): ?ServerRequestInterface
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;

        return $request instanceof ServerRequestInterface ? $request : null;
    }
}
