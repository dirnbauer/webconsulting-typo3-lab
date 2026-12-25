<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use Netresearch\NrVault\Configuration\ExtensionConfigurationInterface;
use Netresearch\NrVault\Security\TechnicalActorContextInterface;
use Netresearch\NrVault\Service\VaultServiceInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Locking\LockFactory;
use Webconsulting\WebconNewsletter\Configuration\Secret;
use Webconsulting\WebconNewsletter\Domain\Enum\IssueState;
use Webconsulting\WebconNewsletter\Domain\Model\Issue;
use Webconsulting\WebconNewsletter\Domain\Repository\IssueRepository;
use Webconsulting\WebconNewsletter\Email\EmailDocumentFactory;
use Webconsulting\WebconNewsletter\Email\EmailRenderer;
use Webconsulting\WebconNewsletter\Transport\Brevo\BrevoClient;
use Webconsulting\WebconNewsletter\Transport\Brevo\BrevoTransport;
use Webconsulting\WebconNewsletter\Transport\Brevo\RateLimit;
use Webconsulting\WebconNewsletter\Transport\BrevoProof;
use Webconsulting\WebconNewsletter\Transport\TransportFactory;

/** The only real delivery in the lab. No campaign, even for an issue with an existing campaign ID. */
final readonly class AdminPreview
{
    public const string SITE = 'desiderio';
    private const int PROTECTED_LIST = 8; // Newsletter 2027, regardless of its name or current size.
    private const string PROFILE = 'site:desiderio:newsletter_admin_preview';
    private const string ORIGIN = 'https://typo3-lab.webconsulting.at';
    private const string LOCK = 'newsletter_admin_preview';

    public function __construct(
        private ConnectionPool $pool,
        private IssueRepository $issues,
        private EmailDocumentFactory $documents,
        private EmailRenderer $renderer,
        private VaultServiceInterface $vault,
        private ExtensionConfigurationInterface $configuration,
        private TechnicalActorContextInterface $actor,
        private RequestFactory $http,
        #[Autowire(service: 'cache.webcon_newsletter')]
        private FrontendInterface $cache,
        private LockFactory $locks,
    ) {}

    public static function allowed(Issue $issue): bool
    {
        return $issue->siteIdentifier === self::SITE && $issue->state === IssueState::Draft
            && !in_array(self::PROTECTED_LIST, $issue->listIds, true) && $issue->segmentIds === [];
    }

    public function address(int $adminUid): string
    {
        try {
            return $this->profile($adminUid)['email'] ?? '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** @return array{email: string, key: Secret}|null */
    private function profile(int $adminUid): ?array
    {
        if ($adminUid <= 0 || !TransportFactory::isLocked()) {
            return null;
        }
        $email = $this->pool->getConnectionForTable('be_users')->select(
            ['email'], 'be_users', ['uid' => $adminUid, 'pid' => 0, 'admin' => 1],
        )->fetchOne();
        $owner = $this->configuration->getProvisioningBeUserUid();
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $owner <= 0) {
            return null;
        }
        $secret = $this->actor->runAs($owner, fn(): ?string => $this->vault->retrieve(self::PROFILE));
        $profile = json_decode((string)$secret, true);
        if (!is_array($profile) || ($profile['adminUid'] ?? null) !== $adminUid || ($profile['email'] ?? null) !== $email
            || !is_string($profile['key'] ?? null) || trim($profile['key']) === ''
        ) {
            return null;
        }
        return ['email' => $email, 'key' => new Secret($profile['key'])];
    }

    /** @return 'sent'|'wait'|'images'|'failed' */
    public function send(int $adminUid, int $issueUid): string
    {
        try {
            $issue = $issueUid > 0 ? $this->issues->find($issueUid) : null;
            if ($issue === null || !self::allowed($issue) || ($profile = $this->profile($adminUid)) === null) {
                return 'failed';
            }
            $lock = $this->locks->createLocker(self::LOCK);
            if (!$lock->acquire()) {
                return 'wait';
            }
            try {
                if ($this->cache->has(self::LOCK)) {
                    return 'wait';
                }
                $client = new BrevoClient($this->http, $profile['key'], new RateLimit($this->cache, self::SITE));
                $senders = (new BrevoTransport($client))->senders();
                if (!array_any($senders, static fn($sender): bool => $sender->active && $sender->email === $profile['email'])) {
                    return 'failed';
                }
                $mail = $this->renderer->testMessage($this->documents->forIssue($issue), self::ORIGIN);
                $proof = new BrevoProof($this->http, $this->cache, new PublicCrops());
                $this->cache->set(self::LOCK, true, [], 60);
                $status = $proof->sendWithStatus($mail, $profile['email'], self::ORIGIN, self::SITE, $profile['key']);
                if ($status === 'images') {
                    // The image preflight failed before contacting Brevo.
                    $this->cache->remove(self::LOCK);
                }
                return $status;
            } finally {
                $lock->release();
            }
        } catch (\Throwable) {
            // Never retry an ambiguous response or forward provider details to the backend.
            return 'failed';
        }
    }
}
