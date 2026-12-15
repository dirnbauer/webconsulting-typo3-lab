<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\BeforePageCacheIdentifierIsHashedEvent;

/** Separate old and new HTML during a rollout while keeping TYPO3's shared tag invalidation. */
#[AsEventListener('site-package/release-page-cache')]
final class ReleasePageCache
{
    public function __invoke(BeforePageCacheIdentifierIsHashedEvent $event): void
    {
        $revision = getenv('LAB_WEB_REVISION');
        if (is_string($revision) && $revision !== '') {
            $parameters = $event->getPageCacheIdentifierParameters();
            $parameters['labRelease'] = $revision;
            $event->setPageCacheIdentifierParameters($parameters);
        }
    }
}
