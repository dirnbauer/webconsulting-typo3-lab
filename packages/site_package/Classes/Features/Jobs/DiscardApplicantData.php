<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use ITX\Jobapplications\Event\BeforeApplicationPersisted;
use ITX\Jobapplications\Event\BeforeApplicationProcessedEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\Response;

/**
 * Anybody can send the application form of the public demo. Two promises of
 * the page are kept here: the demo takes no files, and what a visitor types in
 * is replaced before EXT:jobapplications stores it, writes a mail or puts the
 * name into the address of the thank-you page.
 */
final class DiscardApplicantData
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

    #[AsEventListener('sitepackage/jobs-discard-applicant-data')]
    public function discard(BeforeApplicationPersisted $event): void
    {
        $application = $event->getApplication();
        $application->setSalutation('');
        $application->setFirstName('Demo');
        $application->setLastName('Demo');
        $application->setEmail('demo@example.org');
        $application->setPhone('');
        $application->setAddressStreetAndNumber('');
        $application->setAddressAddition('');
        $application->setAddressPostCode(0);
        $application->setAddressCity('');
        $application->setAddressCountry('');
        $application->setSalaryExpectation('');
        $application->_setProperty('earliestDateOfJoining', null);
        $application->setMessage('');
        $event->setApplication($application);
    }
}
