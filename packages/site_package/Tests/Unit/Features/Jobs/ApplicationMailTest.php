<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Jobs;

use ITX\Jobapplications\Domain\Model\Application;
use ITX\Jobapplications\Event\BeforeApplicationPersisted;
use Netresearch\NrVault\Service\VaultServiceInterface;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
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
            $smtp = $this->createMock(EsmtpTransport::class);
            $smtp->expects(self::never())->method('send');
            $listener = new ApplicationMail(
                $this->createStub(RateLimiterFactoryInterface::class),
                $this->createStub(VaultServiceInterface::class),
                $smtp,
            );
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

    #[Test]
    public function authenticatedSenderIsUsedForBothMessagesAndRepliesGoToTheOtherParty(): void
    {
        $config = $GLOBALS['TYPO3_CONF_VARS'] ?? [];
        try {
            $GLOBALS['TYPO3_CONF_VARS']['MAIL'] = ['transport' => 'mbox', 'transport_mbox_file' => 'test.mbox'];
            $vault = $this->createMock(VaultServiceInterface::class);
            $vault->expects(self::exactly(2))->method('retrieveForFrontend')->with(ApplicationMail::SMTP_ACCOUNT)
                ->willReturn('{"username":"sender@example.org","password":"fixture"}');
            $smtp = $this->createMock(EsmtpTransport::class);
            $smtp->expects(self::exactly(2))->method('setRequireTls')->with(true);
            $smtp->expects(self::exactly(2))->method('setUsername')->with('sender@example.org');
            $smtp->expects(self::exactly(2))->method('setPassword')->with('fixture');
            $smtp->expects(self::exactly(2))->method('send')->willReturnCallback(
                function (FluidEmail $mail, Envelope $envelope): SentMessage {
                    self::assertSame('sender@example.org', $envelope->getSender()->getAddress());
                    self::assertEquals($mail->getTo(), $envelope->getRecipients());
                    return $this->createStub(SentMessage::class);
                },
            );
            $listener = new ApplicationMail($this->createStub(RateLimiterFactoryInterface::class), $vault, $smtp);
            $application = new Application();
            $applicant = new Address('applicant@example.org');
            $application->setEmail($applicant->getAddress());
            $listener->rememberRecipient(new BeforeApplicationPersisted($application));
            foreach ([new Address('jobs@webconsulting.at'), $applicant] as $recipient) {
                $email = $this->createMock(FluidEmail::class);
                $email->method('getTo')->willReturn([$recipient]);
                $email->expects(self::once())->method('from')->with(new Address('sender@example.org', 'webconsulting TYPO3 Lab'));
                if ($recipient === $applicant) {
                    $email->method('getReplyTo')->willReturn([]);
                    $email->expects(self::once())->method('replyTo')->with('jobs@webconsulting.at');
                } else {
                    $email->method('getReplyTo')->willReturn([$applicant]);
                    $email->expects(self::never())->method('replyTo');
                }
                $event = new MessageEvent($email, new Envelope(new Address('office@example.org'), [$recipient]), 'test.mbox');
                $listener->deliver($event);
                self::assertTrue($event->isRejected());
            }
        } finally {
            $GLOBALS['TYPO3_CONF_VARS'] = $config;
        }
    }
}
