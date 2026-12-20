<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Jobs;

use ITX\Jobapplications\Event\BeforeApplicationPersisted;
use ITX\Jobapplications\Event\BeforeApplicationProcessedEvent;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactoryInterface;
use TYPO3\CMS\Frontend\Event\ModifyPageLinkConfigurationEvent;

/**
 * The lab captures mail from unrelated forms in mbox. Only the two messages
 * from a validated application may use Sendmail or the dedicated SMTP account.
 * DDEV continues to deliver through Mailpit.
 */
final class ApplicationMail
{
    private const string PASSWORD_FILE = '/run/typo3-secrets/jobs-smtp-password';

    private ?string $applicant = null;

    private bool $deliveryUnavailable = false;

    public function __construct(private readonly RateLimiterFactoryInterface $limits) {}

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
        if (count($recipients) !== 1 || !in_array($recipients[0]->getAddress(), ['jobs@webconsulting.at', $this->applicant], true)) {
            return;
        }

        // Do not write a second copy to the lab mailbox. The extension catches
        // delivery exceptions and displays a warning on the receipt page.
        $event->reject();
        $password = is_readable(self::PASSWORD_FILE) ? trim((string)file_get_contents(self::PASSWORD_FILE)) : '';
        $server = (string)getenv('TYPO3_MAIL_SMTP_SERVER');
        $username = (string)getenv('TYPO3_MAIL_SMTP_USERNAME');
        if ($password === '' && getenv('TYPO3_JOBS_SENDMAIL') === '1') {
            $recipient = $recipients[0]->getEncodedAddress();
            // The submission program can return zero when it only queued a
            // message. These containers have no queue runner. Require a remote
            // acceptance and keep the SMTP transcript out of application logs.
            $process = new Process([
                '/usr/sbin/sendmail', '-Ac', '-odi', '-ep', '-oi', '-N', 'NEVER', '-v',
                '-f', $event->getEnvelope()->getSender()->getEncodedAddress(), '--', $recipient,
            ], input: str_replace("\r\n", "\n", $mail->toString()), timeout: 45);
            try {
                if ($process->run() !== 0 || !str_contains($process->getOutput(), $recipient . '... Sent')) {
                    $this->deliveryUnavailable = true;
                }
            } catch (ProcessTimedOutException) {
                $this->deliveryUnavailable = true;
            }
            return;
        }
        if ($password === '' || $username === '' || !preg_match('/^([a-z0-9.-]+):([0-9]+)$/iD', $server, $parts)) {
            $this->deliveryUnavailable = true;
            return;
        }
        $smtp = new EsmtpTransport($parts[1], (int)$parts[2], filter_var(getenv('TYPO3_MAIL_SMTP_ENCRYPT'), FILTER_VALIDATE_BOOL));
        $smtp->setRequireTls(true);
        $smtp->setUsername($username);
        $smtp->setPassword($password);
        $smtp->send($mail, $event->getEnvelope());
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
