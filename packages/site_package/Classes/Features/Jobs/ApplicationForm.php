<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use ITX\Jobapplications\Event\BeforeApplicationProcessedEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Frontend\Event\ModifyPageLinkConfigurationEvent;

final readonly class ApplicationForm
{
    private const array UPLOAD_FIELDS = ['files', 'cv', 'cover_letter', 'testimonials', 'other_files'];

    #[AsEventListener('sitepackage/jobs-refuse-uploads', before: 'desiderio/validate-job-application')]
    public function refuseUploads(BeforeApplicationProcessedEvent $event): void
    {
        $arguments = array_intersect_key($event->getRequest()->getArguments(), array_flip(self::UPLOAD_FIELDS));
        if (array_filter($arguments) !== [] || $event->getRequest()->getUploadedFiles() !== []) {
            $event->setResponse(new Response(null, 403));
        }
    }

    // EXT:jobapplications normally includes names in the redirect, which puts
    // them in access logs. Keep the posting and any delivery errors instead.
    #[AsEventListener('sitepackage/jobs-success-url')]
    public function removeNames(ModifyPageLinkConfigurationEvent $event): void
    {
        $query = $event->getQueryParameters();
        $key = 'tx_jobapplications_successpage';
        if (!is_array($query[$key] ?? null)) {
            return;
        }
        unset($query[$key]['firstName'], $query[$key]['lastName'], $query[$key]['salutation']);
        $event->setQueryParameters($query);
    }
}
