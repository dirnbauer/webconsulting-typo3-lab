<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Jobs;

use ITX\Jobapplications\Domain\Model\Application;
use ITX\Jobapplications\Event\BeforeApplicationPersisted;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactoryInterface;
use TYPO3\CMS\Frontend\Event\ModifyPageLinkConfigurationEvent;
use Webconsulting\SitePackage\Features\Jobs\ApplicationMail;

final class ApplicationMailTest extends TestCase
{
    #[Test]
    public function unavailableTransportReportsFailureOnlyForApplicationMessages(): void
    {
        $config = $GLOBALS['TYPO3_CONF_VARS'] ?? [];
        try {
            $GLOBALS['TYPO3_CONF_VARS']['MAIL'] = ['transport' => 'mbox', 'transport_mbox_file' => 'test.mbox'];
            $listener = new ApplicationMail($this->createStub(RateLimiterFactoryInterface::class));
            $application = new Application();
            $application->setEmail('applicant@example.org');
            $listener->rememberRecipient(new BeforeApplicationPersisted($application));
            $email = $this->createStub(FluidEmail::class);
            $sender = new Address('office@example.org');
            foreach (['other@example.org' => false, 'applicant@example.org' => true] as $recipient => $expected) {
                $event = new MessageEvent($email, new Envelope($sender, [new Address($recipient)]), 'test.mbox');
                $listener->deliver($event);
                self::assertSame($expected, $event->isRejected());
            }
            $key = 'tx_jobapplications_successpage';
            $url = new ModifyPageLinkConfigurationEvent([], [], [], [$key => ['problems' => ['savedInBackend' => true]]], '', new ServerRequest());
            $listener->reportDelivery($url);
            self::assertSame([
                'savedInBackend' => true,
                'problemWithNotificationMail' => true,
                'problemWithApplicantMail' => true,
            ], $url->getQueryParameters()[$key]['problems']);
        } finally {
            $GLOBALS['TYPO3_CONF_VARS'] = $config;
        }
    }
}
