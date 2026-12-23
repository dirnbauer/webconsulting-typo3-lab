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
use Webconsulting\WebconNewsletter\Configuration\Secret;
use Webconsulting\WebconNewsletter\Domain\Dto\CampaignPayload;
use Webconsulting\WebconNewsletter\Domain\Enum\IssueState;
use Webconsulting\WebconNewsletter\Domain\Repository\IssueRepository;
use Webconsulting\WebconNewsletter\Handover\CampaignPayloadFactory;
use Webconsulting\WebconNewsletter\Transport\Brevo\BrevoClient;
use Webconsulting\WebconNewsletter\Transport\Brevo\BrevoTransport;
use Webconsulting\WebconNewsletter\Transport\Brevo\RateLimit;
use Webconsulting\WebconNewsletter\Transport\TransportFactory;

/** Private to the admin module. The demo transport and its site settings have no access to this profile. */
final readonly class AdminPreview
{
    public const string SITE = 'desiderio';
    private const string PROFILE = 'site:desiderio:newsletter_admin_preview';

    public function __construct(
        private ConnectionPool $pool,
        private IssueRepository $issues,
        private CampaignPayloadFactory $payloads,
        private VaultServiceInterface $vault,
        private ExtensionConfigurationInterface $configuration,
        private TechnicalActorContextInterface $actor,
        private RequestFactory $http,
        #[Autowire(service: 'cache.webcon_newsletter')]
        private FrontendInterface $cache,
    ) {}

    /** Only the authenticated administrator's UID and the draft UID come from the backend. */
    public function send(int $adminUid, int $issueUid): bool
    {
        if ($adminUid <= 0 || $issueUid <= 0 || !TransportFactory::isLocked()) {
            return false;
        }
        $issue = $this->issues->find($issueUid);
        if ($issue === null || $issue->siteIdentifier !== self::SITE || $issue->state !== IssueState::Draft) {
            return false;
        }
        // Keep TYPO3's default restrictions for disabled, deleted and time-limited accounts.
        $email = $this->pool->getConnectionForTable('be_users')->select(
            ['email'], 'be_users', ['uid' => $adminUid, 'pid' => 0, 'admin' => 1],
        )->fetchOne();
        $owner = $this->configuration->getProvisioningBeUserUid();
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || $owner <= 0) {
            return false;
        }
        $secret = $this->actor->runAs($owner, fn(): ?string => $this->vault->retrieve(self::PROFILE));
        $profile = json_decode((string)$secret, true);
        if (!is_array($profile) || ($profile['adminUid'] ?? null) !== $adminUid || ($profile['email'] ?? null) !== $email
            || !is_string($profile['key'] ?? null) || trim($profile['key']) === ''
        ) {
            return false;
        }
        $client = new BrevoClient($this->http, new Secret($profile['key']), new RateLimit($this->cache, 'newsletter_admin_preview'));
        unset($secret, $profile);
        $brevo = new BrevoTransport($client);
        foreach ($brevo->senders() as $sender) {
            if (!$sender->active || $sender->id <= 0 || strcasecmp($sender->email, $email) !== 0) {
                continue;
            }
            // Never update a campaign referenced by the wizard or copy its audience, sender or reply address.
            $source = $this->payloads->create($issue, '');
            $draft = $brevo->createCampaign(new CampaignPayload(
                name: '[Admin test] ' . $source->name,
                senderId: $sender->id,
                subject: $source->subject,
                htmlContent: $source->htmlContent,
                previewText: $source->previewText,
                replyTo: $email,
                listIds: [],
                segmentIds: [],
                exclusionListIds: [],
                tag: '',
            ));
            $result = $brevo->sendTest($draft, [$email]);
            return !$result->dryRun && $result->isSuccess() && $result->sent === [$email];
        }
        return false;
    }
}
