<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Domain\RecordInterface;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\Event\AfterContentHasBeenFetchedEvent;

#[AsEventListener('site-package/public-site-detail')]
final class PublicSiteDetail
{
    public function __invoke(AfterContentHasBeenFetchedEvent $event): void
    {
        $routing = $event->request->getAttribute('routing');
        if (!$routing instanceof PageArguments || empty($routing->getRouteArguments()['publicSite'])) {
            return;
        }
        $records = array_filter(
            $event->groupedContent['main']['records'] ?? [],
            static fn(RecordInterface $record): bool => $record->getRecordType() === 'sitepackage_publicsites',
        );
        if ($records !== []) {
            $event->groupedContent['main']['records'] = array_values($records);
        }
    }
}
