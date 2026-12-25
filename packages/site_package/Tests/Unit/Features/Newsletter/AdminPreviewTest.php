<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Newsletter;

use Doctrine\DBAL\Result;
use Netresearch\NrVault\Configuration\ExtensionConfigurationInterface;
use Netresearch\NrVault\Security\TechnicalActorContextInterface;
use Netresearch\NrVault\Service\VaultServiceInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Http\Response;
use Webconsulting\SitePackage\Features\Newsletter\AdminPreview;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Locking\LockingStrategyInterface;
use Webconsulting\WebconNewsletter\Domain\Dto\EmailDocument;
use Webconsulting\WebconNewsletter\Domain\Model\Issue;
use Webconsulting\WebconNewsletter\Domain\Repository\IssueRepository;
use Webconsulting\WebconNewsletter\Email\EmailDocumentFactory;
use Webconsulting\WebconNewsletter\Email\EmailRenderer;
use Webconsulting\WebconNewsletter\Transport\TransportFactory;

final class AdminPreviewTest extends TestCase
{
    private const string EMAIL = 'admin@example.org';
    private const string PROFILE = '{"key":"unit-test","adminUid":7,"email":"admin@example.org"}';
    private mixed $lock;

    protected function setUp(): void
    {
        $this->lock = $_ENV[TransportFactory::LOCK] ?? null;
        $_ENV[TransportFactory::LOCK] = '1';
    }

    protected function tearDown(): void
    {
        if ($this->lock === null) {
            unset($_ENV[TransportFactory::LOCK]);
        } else {
            $_ENV[TransportFactory::LOCK] = $this->lock;
        }
    }

    public static function denied(): iterable
    {
        yield 'different site' => ['other', 'draft', self::EMAIL, self::PROFILE];
        yield 'approved' => ['desiderio', 'approved', self::EMAIL, self::PROFILE];
        yield 'no active administrator' => ['desiderio', 'draft', false, self::PROFILE];
        yield 'changed email' => ['desiderio', 'draft', 'other@example.org', self::PROFILE];
        yield 'missing key' => ['desiderio', 'draft', self::EMAIL, null];
        yield 'invalid profile' => ['desiderio', 'draft', self::EMAIL, 'invalid'];
        yield 'different administrator' => ['desiderio', 'draft', self::EMAIL, str_replace(':7', ':8', self::PROFILE)];
    }

    #[DataProvider('denied')]
    public function testNoNetworkForInvalidInputs(string $site, string $state, string|false $email, ?string $profile): void
    {
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::never())->method('request');
        self::assertSame('failed', $this->service($http, $site, $state, $email, $profile)->send(7, 42));
    }

    public function testProtectedListMixedListsAndSegmentsNeverReachBrevo(): void
    {
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::never())->method('request');
        foreach ([['[8]', '[]'], ['[1,"8",10]', '[]'], ['[1]', '[3]']] as [$lists, $segments]) {
            self::assertSame('failed', $this->service($http, lists: $lists, segments: $segments)->send(7, 42));
        }
    }

    public function testCooldownStopsBeforeAnyRequest(): void
    {
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::never())->method('request');
        self::assertSame('wait', $this->service($http, coolingDown: true)->send(7, 42));
    }

    public function testUnverifiedSenderStopsBeforeDelivery(): void
    {
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::once())->method('request')->with('https://api.brevo.com/v3/senders', 'GET')
            ->willReturn($this->json(200, '{"senders":[{"id":2,"email":"admin@example.org","active":false}]}'));
        self::assertSame('failed', $this->service($http)->send(7, 42));
    }

    public function testOnlyOneTestRecipientAndNoAudienceOrScheduling(): void
    {
        $calls = [];
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::exactly(2))->method('request')->willReturnCallback(
            function (string $uri, string $method, array $options) use (&$calls): Response {
                self::assertFalse($options['allow_redirects']);
                self::assertSame('unit-test', $options['headers']['api-key']);
                $calls[] = [$uri, $method, $options['json'] ?? null];
                return match (count($calls)) {
                    1 => $this->json(200, '{"senders":[{"id":2,"email":"admin@example.org","active":true}]}'),
                    2 => $this->json(201, '{"messageId":"proof-001"}'),
                };
            },
        );
        self::assertSame('sent', $this->service($http)->send(7, 42));
        self::assertSame([
            ['https://api.brevo.com/v3/senders', 'GET', null],
            ['https://api.brevo.com/v3/smtp/email', 'POST', [
                'sender' => ['email' => self::EMAIL], 'to' => [['email' => self::EMAIL]],
                'subject' => 'Subject', 'htmlContent' => '<p>Draft</p>', 'textContent' => 'Draft',
            ]],
        ], $calls);
    }

    private function json(int $status, string $body): Response
    {
        $response = new Response(statusCode: $status);
        $response->getBody()->write($body);
        return $response;
    }

    private function service(
        RequestFactory $http,
        string $site = 'desiderio',
        string $state = 'draft',
        string|false $email = self::EMAIL,
        ?string $profile = self::PROFILE,
        string $lists = '[1]',
        string $segments = '[]',
        bool $coolingDown = false,
    ): AdminPreview {
        $issues = $this->createStub(IssueRepository::class);
        $issues->method('find')->willReturn(Issue::fromRow(['uid' => 42, 'site_identifier' => $site, 'state' => $state, 'list_ids' => $lists, 'segment_ids' => $segments, 'brevo_campaign_id' => 501]));
        $result = $this->createStub(Result::class);
        $result->method('fetchOne')->willReturn($email);
        $connection = $this->createMock(Connection::class);
        $connection->expects($site === 'desiderio' && $state === 'draft' && $lists === '[1]' && $segments === '[]' ? self::once() : self::never())
            ->method('select')->with(['email'], 'be_users', ['uid' => 7, 'pid' => 0, 'admin' => 1])->willReturn($result);
        $pool = $this->createStub(ConnectionPool::class);
        $pool->method('getConnectionForTable')->willReturn($connection);
        $configuration = $this->createStub(ExtensionConfigurationInterface::class);
        $configuration->method('getProvisioningBeUserUid')->willReturn(31);
        $actor = $this->createStub(TechnicalActorContextInterface::class);
        $actor->method('runAs')->willReturnCallback(static function (int $owner, callable $read): ?string {
            self::assertSame(31, $owner);
            return $read();
        });
        $vault = $this->createStub(VaultServiceInterface::class);
        $vault->method('retrieve')->willReturnMap([['site:desiderio:newsletter_admin_preview', $profile]]);
        $documents = $this->createStub(EmailDocumentFactory::class);
        $documents->method('forIssue')->willReturn((new \ReflectionClass(EmailDocument::class))->newInstanceWithoutConstructor());
        $renderer = $this->createStub(EmailRenderer::class);
        $renderer->method('testMessage')->willReturn((new Email())->subject('Subject')->html('<p>Draft</p>')->text('Draft')
            ->to('other@example.org')->bcc('bcc@example.org'));
        $cache = $this->createStub(FrontendInterface::class);
        $cache->method('has')->willReturn($coolingDown);
        $lock = $this->createStub(LockingStrategyInterface::class);
        $lock->method('acquire')->willReturn(true);
        $locks = $this->createStub(LockFactory::class);
        $locks->method('createLocker')->willReturn($lock);
        return new AdminPreview($pool, $issues, $documents, $renderer, $vault, $configuration, $actor, $http, $cache, $locks);
    }
}
