<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Members;

use In2code\Femanager\Domain\Model\User;
use In2code\Femanager\Event\BeforeMailSendEvent;
use In2code\Femanager\Event\BeforeUpdateUserEvent;
use In2code\Femanager\Event\BeforeUserConfirmEvent;
use In2code\Femanager\Event\BeforeUserCreateEvent;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Mail\FluidEmail;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\FrontendLogin\Event\SendRecoveryEmailEvent;

/**
 * Keeps the public demo of the member area from writing to anybody.
 *
 * Anybody may register here, with any address. So the demo replaces the
 * address, marks every mail of femanager, and stops marked mails before the
 * transport, whichever transport the server uses. The visitor who registered
 * reads the confirmation mail on the page.
 */
final readonly class DemoListener
{
    private const string HEADER = 'X-Lab-Demo-Mail';

    public function __construct(private DemoMailbox $mailbox) {}

    #[AsEventListener('site-package/member-demo-create')]
    public function replaceAddressOfNewMember(BeforeUserCreateEvent $event): void
    {
        $request = DemoMode::request();
        $user = $event->getUser();
        if ($request === null || !$user instanceof User || !DemoMode::isOn($request)) {
            return;
        }
        $this->replaceAddress($user);
        $this->mailbox->claim($request, $user->getUsername());
    }

    #[AsEventListener('site-package/member-demo-update')]
    public function replaceAddressOfMember(BeforeUpdateUserEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof User && DemoMode::isOn(DemoMode::request())) {
            $this->replaceAddress($user);
        }
    }

    #[AsEventListener('site-package/member-demo-mail', after: 'desiderio/member-mail-language')]
    public function keepMail(BeforeMailSendEvent $event): void
    {
        $request = DemoMode::request();
        if ($request === null || !DemoMode::isOn($request)) {
            return;
        }
        $email = $event->getEmail();
        $this->mark($email);
        $user = $event->getVariables()['user'] ?? null;
        if (!$email instanceof FluidEmail || !$user instanceof User || !$this->mailbox->owns($request, $user->getUsername())) {
            return;
        }
        $language = $request->getAttribute('language');
        $text = $email->getTextBody();
        $recipient = $email->getTo()[0] ?? null;
        // A mail to an administrator would let the visitor approve the own account.
        if (is_string($text) && $recipient instanceof Address && $recipient->getAddress() === $user->getEmail()) {
            $this->mailbox->keep($request, $user->getUsername(), [
                'to' => $recipient->getAddress(),
                'subject' => (string)$email->getSubject(),
                'lines' => DemoMailbox::lines($text, $language instanceof SiteLanguage ? (string)$language->getBase() : ''),
            ]);
        }
    }

    /**
     * The link worked: the mail has done its job.
     */
    #[AsEventListener('site-package/member-demo-confirm')]
    public function emptyMailbox(BeforeUserConfirmEvent $event): void
    {
        $request = DemoMode::request();
        $user = $event->getUser();
        if ($request !== null && $user instanceof User && $this->mailbox->owns($request, $user->getUsername())) {
            $this->mailbox->clear($request);
        }
    }

    /**
     * "Forgot your password?" of EXT:felogin, for demo accounts only.
     */
    #[AsEventListener('site-package/member-demo-recovery')]
    public function keepRecoveryMail(SendRecoveryEmailEvent $event): void
    {
        if (!DemoMode::isOn(DemoMode::request())) {
            return;
        }
        $recipients = $event->getEmail()->getTo();
        $reserved = array_filter($recipients, static fn(Address $address): bool => DemoAddress::isReserved($address->getAddress()));
        if ($recipients !== [] && count($reserved) === count($recipients)) {
            $this->mark($event->getEmail());
        }
    }

    #[AsEventListener('site-package/member-demo-transport')]
    public function stopMail(MessageEvent $event): void
    {
        $message = $event->getMessage();
        if ($message instanceof Email && $message->getHeaders()->has(self::HEADER)) {
            $event->reject();
        }
    }

    private function mark(Email $email): void
    {
        if (!$email->getHeaders()->has(self::HEADER)) {
            $email->getHeaders()->addTextHeader(self::HEADER, 'kept');
        }
    }

    private function replaceAddress(User $user): void
    {
        $user->setEmail(DemoAddress::for($user->getEmail(), $user->getUsername()));
    }
}
