<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use ITX\Jobapplications\Event\BeforeApplicationPersisted;
use ITX\Jobapplications\Event\BeforeApplicationProcessedEvent;
use Netresearch\NrVault\Service\VaultServiceInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactoryInterface;
use TYPO3\CMS\Frontend\Event\ModifyPageLinkConfigurationEvent;

/**
 * The lab captures mail from unrelated forms in mbox. Only the two messages
 * from a validated application may use the dedicated SMTP account.
 * DDEV continues to deliver through Mailpit.
 */
final class ApplicationMail
{
    public const string SMTP_ACCOUNT = 'jobs_smtp_account';
    private const string JOBS = 'jobs@webconsulting.at';

    private ?string $applicant = null;

    private bool $deliveryUnavailable = false;

    public function __construct(
        private readonly RateLimiterFactoryInterface $limits,
        private readonly VaultServiceInterface $vault,
        private readonly EsmtpTransport $smtp,
    ) {}

    #[AsEventListener('sitepackage/jobs-mail-limit', after: 'desiderio/validate-job-application')]
    public function limit(BeforeApplicationProcessedEvent $event): void
    {
        $this->applicant = null;
        $this->deliveryUnavailable = false;
        if ($event->getResponse() !== null) {
            return;
        }
        $policy = ['policy' => 'sliding_window', 'interval' => '1 hour'];
        $ip = $this->limits->createRequestBasedLimiter($event->getRequest(), $policy + ['id' => 'jobs-ip', 'limit' => 10]);
        $address = hash('sha256', strtolower(trim((string)$event->getApplication()->getEmail())));
        $recipient = $this->limits->createLimiter($policy + ['id' => 'jobs-email', 'limit' => 3], $address);
        if (!$ip->consume()->isAccepted() || !$recipient->consume()->isAccepted()) {
            $event->setResponse(new Response(null, 429, ['Retry-After' => '3600']));
        }
    }

    #[AsEventListener('sitepackage/jobs-mail-recipient')]
    public function rememberRecipient(BeforeApplicationPersisted $event): void
    {
        $this->applicant = $event->getApplication()->getEmail();
    }

    #[AsEventListener('sitepackage/jobs-smtp')]
    public function deliver(MessageEvent $event): void
    {
        $mail = $event->getMessage();
        if ($this->applicant === null || !$mail instanceof FluidEmail || $event->isRejected()
            || ($GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport'] ?? '') !== 'mbox'
            || $event->getTransport() !== ($GLOBALS['TYPO3_CONF_VARS']['MAIL']['transport_mbox_file'] ?? '')) {
            return;
        }
        $recipients = $event->getEnvelope()->getRecipients();
        if (count($recipients) !== 1 || !in_array($recipients[0]->getAddress(), [self::JOBS, $this->applicant], true)) {
            return;
        }

        // Never duplicate an application in mbox or retry via direct MX.
        $event->reject();
        try {
            $secret = $this->vault->retrieveForFrontend(self::SMTP_ACCOUNT);
            $account = json_decode($secret ?? '', true, flags: JSON_THROW_ON_ERROR);
            if (!is_array($account) || !is_string($account['username'] ?? null)
                || !is_string($account['password'] ?? null) || $account['password'] === '') {
                $this->deliveryUnavailable = true;
                return;
            }

            $sender = new Address($account['username'], 'webconsulting TYPO3 Lab');
            $mail->from($sender);
            // The extension already sets the applicant as Reply-To on the staff notification.
            if ($mail->getReplyTo() === []) {
                $mail->replyTo(self::JOBS);
            }
            $this->smtp->setRequireTls(true);
            $this->smtp->setUsername($sender->getAddress());
            $this->smtp->setPassword($account['password']);
            if ($this->smtp->send($mail, new Envelope($sender, $recipients)) === null) {
                $this->deliveryUnavailable = true;
            }
        } catch (\Exception) {
            // The extension logs exceptions with the full email. Keep SMTP details
            // and personal data out of logs and surface the receipt warning instead.
            $this->deliveryUnavailable = true;
        }
    }

    #[AsEventListener('sitepackage/jobs-mail-status')]
    public function reportDelivery(ModifyPageLinkConfigurationEvent $event): void
    {
        $query = $event->getQueryParameters();
        $key = 'tx_jobapplications_successpage';
        if (!is_array($query[$key]['problems'] ?? null)) {
            return;
        }
        if ($this->deliveryUnavailable) {
            $query[$key]['problems']['problemWithNotificationMail'] = true;
            $query[$key]['problems']['problemWithApplicantMail'] = true;
            $event->setQueryParameters($query);
        }
        $this->applicant = null;
        $this->deliveryUnavailable = false;
    }
}
