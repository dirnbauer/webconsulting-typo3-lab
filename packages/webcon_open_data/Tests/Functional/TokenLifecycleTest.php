<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Tests\Functional;

use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactory;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Core\Session\UserSession;
use TYPO3\CMS\Core\Settings\Settings;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteSettings;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use Webconsulting\WebconOpenData\Api\Middleware;
use Webconsulting\WebconOpenData\Api\Throttle;
use Webconsulting\WebconOpenData\Token\MemberAccess;
use Webconsulting\WebconOpenData\Token\MemberEndpoint;
use Webconsulting\WebconOpenData\Token\TokenStore;

final class TokenLifecycleTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['backend', 'frontend', 'extbase', 'fluid', 'scheduler', 'reports', 'tstemplate'];
    protected array $testExtensionsToLoad = ['apache-solr-for-typo3/solr', 'webconsulting/webcon-open-data'];
    private const string TABLE = 'tx_webconopendata_token';
    private Site $site;
    private TokenStore $tokens;
    private MemberEndpoint $members;
    private Context $context;
    private Throttle $throttle;

    protected function setUp(): void
    {
        parent::setUp();
        $pool = $this->getConnectionPool();
        $pool->getConnectionForTable('fe_users')->insert('fe_users', ['uid' => 21, 'pid' => 12, 'username' => 'member-test']);
        $this->site = new Site('lab', 1, ['base' => 'https://example.org/', 'settings' => ['openData' => ['memberStoragePid' => 12]]]);
        $this->context = new Context();
        $access = new MemberAccess($pool);
        $locks = new LockFactory();
        $this->tokens = new TokenStore($pool, $locks, $access);
        $this->throttle = new Throttle(GeneralUtility::makeInstance(RateLimiterFactory::class), $locks);
        $this->members = new MemberEndpoint($this->context, $this->tokens, $access, $this->throttle);
    }

    private static function request(int $sessionUser = 21, bool $isNew = false, string $session = 'session-test'): ServerRequest
    {
        $user = self::createStub(FrontendUserAuthentication::class);
        $user->method('getUserId')->willReturn(21);
        $user->method('getSession')->willReturn(UserSession::createFromRecord($session, ['ses_userid' => $sessionUser], $isNew));
        return (new ServerRequest())->withAttribute('frontend.user', $user);
    }

    public function testMemberFolderSlugRequiresOneMatchingFolderBelowTheSiteRoot(): void
    {
        $pool = $this->getConnectionPool();
        $access = new MemberAccess($pool);
        $site = new Site('lab', 1, ['base' => 'https://example.org/', 'settings' => [
            'openData' => ['memberStorageSlug' => '/website-users'],
        ]]);
        $pages = $pool->getConnectionForTable('pages');
        $folder = ['slug' => '/website-users', 'doktype' => 254];
        $pages->insert('pages', ['uid' => 45, 'pid' => 2] + $folder);
        self::assertFalse($access->eligible($site, 21));
        $pages->insert('pages', ['uid' => 12, 'pid' => 1] + $folder);
        self::assertTrue($access->eligible($site, 21));
        $pool->getConnectionForTable('fe_users')->insert('fe_users', ['uid' => 22, 'pid' => 45, 'username' => 'other-site']);
        self::assertFalse($access->eligible($site, 22));
        $pages->insert('pages', ['uid' => 46, 'pid' => 1] + $folder);
        self::assertFalse($access->eligible($site, 21));
    }

    public function testProfileRequiresAnEstablishedMatchingSessionAndAScopedRequestToken(): void
    {
        foreach ([new ServerRequest(), self::request(22), self::request(21, true)] as $anonymous) {
            self::assertSame(401, $this->members->handle($anonymous, $this->site)->getStatusCode());
        }
        $get = self::request();
        $post = $get->withMethod('POST')->withParsedBody(['action' => 'create', 'days' => '7', 'label' => 'First feed']);
        self::assertSame(403, $this->members->handle($post, $this->site)->getStatusCode());
        $security = SecurityAspect::provideIn($this->context);
        $post = $post->withHeader(RequestToken::HEADER_NAME, 'verified-by-core');
        $security->setReceivedRequestToken(RequestToken::create('webcon_open_data/tokens/lab/22'));
        self::assertSame(403, $this->members->handle($post, $this->site)->getStatusCode());
        $security->setReceivedRequestToken(RequestToken::create('webcon_open_data/tokens/lab/21'));
        self::assertSame(403, $this->members->handle($post->withHeader('Sec-Fetch-Site', 'cross-site'), $this->site)->getStatusCode());
        $created = $this->members->handle($post, $this->site);
        self::assertSame(201, $created->getStatusCode());
        $data = json_decode((string)$created->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertMatchesRegularExpression('/^od_[a-f0-9]{64}$/', $data['secret']);
        $record = $this->getConnectionPool()->getConnectionForTable(self::TABLE)
            ->select(['*'], self::TABLE, ['token_id' => $data['id']])->fetchAssociative();
        self::assertSame(hash('sha256', $data['secret']), $record['secret_hash']);
        self::assertNotContains($data['secret'], $record);
        self::assertSame(7 * 86400, $record['expires_at'] - $record['created_at']);
        $listed = json_decode((string)$this->members->handle($get, $this->site)->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('requestToken', $listed);
        self::assertArrayNotHasKey('secret', $listed);
        self::assertSame(['token_id', 'label', 'created_at', 'expires_at', 'last_used_at'], array_keys($listed['tokens'][0]));
        self::assertSame($data['id'], $listed['tokens'][0]['token_id']);
        $deleted = $this->members->handle($post->withParsedBody(['action' => 'delete', 'id' => $data['id']]), $this->site);
        self::assertSame(200, $deleted->getStatusCode());
        self::assertNull($this->tokens->authenticate($this->site, $data['secret']));
    }

    public function testSharedDemoOnlyPermitsOneShortLivedTokenPerSession(): void
    {
        $site = new Site('lab', 1, [], SiteSettings::create(new Settings([
            'openData.demoMemberUid' => 21,
            'openData.requireConfirmedRegistration' => true,
            'openData.memberStoragePid' => 12,
        ])));
        $security = SecurityAspect::provideIn($this->context);
        $first = self::request(session: 'first');
        $second = self::request(session: 'second');
        $scope = 'webcon_open_data/tokens/lab/21/';
        $security->setReceivedRequestToken(RequestToken::create($scope . hash('sha256', 'first')));
        $post = $first->withMethod('POST')->withHeader(RequestToken::HEADER_NAME, 'verified-by-core');
        $details = ['action' => 'create', 'label' => 'Test token'];
        $long = $post->withParsedBody($details + ['days' => '90']);
        self::assertSame(400, $this->members->handle($long, $site)->getStatusCode());
        $create = $post->withParsedBody($details + ['days' => '0']);
        $issued = $this->members->handle($create, $site);
        self::assertSame(201, $issued->getStatusCode());
        $data = json_decode((string)$issued->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(900, $data['tokens'][0]['expires_at'] - $data['tokens'][0]['created_at']);
        self::assertSame(409, $this->members->handle($create, $site)->getStatusCode());
        self::assertSame(21, $this->tokens->authenticate($site, $data['secret'])['owner']);
        self::assertNull($this->tokens->authenticate($this->site, $data['secret']));
        $request = $post->withParsedBody(['id' => $data['id']]);
        self::assertSame($data['id'], $this->members->downloadToken($request, $site)['token_id']);
        self::assertNull($this->members->downloadToken($request->withoutHeader(RequestToken::HEADER_NAME), $site));
        self::assertNull($this->members->downloadToken($request->withHeader('Sec-Fetch-Site', 'cross-site'), $site));

        $other = json_decode((string)$this->members->handle($second, $site)->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([], $other['tokens']);
        $remove = $second->withMethod('POST')->withHeader(RequestToken::HEADER_NAME, 'verified-by-core')
            ->withParsedBody(['action' => 'delete', 'id' => $data['id']]);
        self::assertSame(403, $this->members->handle($remove, $site)->getStatusCode());
        $security->setReceivedRequestToken(RequestToken::create($scope . hash('sha256', 'second')));
        self::assertNull($this->members->downloadToken($remove, $site));
        self::assertSame(404, $this->members->handle($remove, $site)->getStatusCode());
        self::assertSame(201, $this->members->handle($remove->withParsedBody($details + ['days' => '0']), $site)->getStatusCode());
        self::assertCount(1, $this->tokens->active('lab', 21, hash('sha256', 'first')));
        $security->setReceivedRequestToken(RequestToken::create($scope . hash('sha256', 'first')));
        self::assertSame(200, $this->members->handle($post->withParsedBody(['action' => 'delete', 'id' => $data['id']]), $site)->getStatusCode());
        self::assertNull($this->members->downloadToken($request, $site));
        self::assertNull($this->tokens->authenticate($site, $data['secret']));
    }

    public function testAccessTracksSiteOwnerAndMembershipRestrictionsAtReadTime(): void
    {
        $credential = $this->tokens->issue('lab', 21, 'Directory', 1);
        $secret = $credential['secret'];
        self::assertSame(21, $this->tokens->authenticate($this->site, $secret)['owner']);
        self::assertNull($this->tokens->authenticate(new Site('elsewhere', 2, []), $secret));
        self::assertFalse($this->tokens->delete('elsewhere', 21, $credential['id']));
        self::assertFalse($this->tokens->delete('lab', 22, $credential['id']));
        $members = $this->getConnectionPool()->getConnectionForTable('fe_users');
        foreach (['pid' => 99, 'disable' => 1, 'starttime' => time() + 120, 'endtime' => time() - 120, 'deleted' => 1] as $field => $value) {
            $members->update('fe_users', [$field => $value], ['uid' => 21]);
            self::assertNull($this->tokens->authenticate($this->site, $secret), $field);
            $members->update('fe_users', [$field => $field === 'pid' ? 12 : 0], ['uid' => 21]);
        }
        self::assertSame(21, $this->tokens->authenticate($this->site, $secret)['owner']);
    }

    public function testExpiryReleasesASlotWithoutWaitingForScheduledCleanup(): void
    {
        for ($i = 1; $i <= TokenStore::MAX_ACTIVE; $i++) {
            $token = $this->tokens->issue('lab', 21, 'Feed ' . $i, 1);
            self::assertNotNull($token);
        }
        self::assertNull($this->tokens->issue('lab', 21, 'Over the limit', 1));
        $this->getConnectionPool()->getConnectionForTable(self::TABLE)
            ->update(self::TABLE, ['expires_at' => time() - 1], ['token_id' => $token['id']]);
        self::assertNull($this->tokens->authenticate($this->site, $token['secret']));
        self::assertCount(TokenStore::MAX_ACTIVE - 1, $this->tokens->active('lab', 21));
        self::assertNotNull($this->tokens->issue('lab', 21, 'Replacement', 1));
    }

    public function testRateLimitIsSharedWithinOneScopeAndMember(): void
    {
        self::assertTrue($this->throttle->consume('export', 'rate-test:21', 2)->isAccepted());
        self::assertTrue($this->throttle->consume('export', 'rate-test:21', 2)->isAccepted());
        self::assertFalse($this->throttle->consume('export', 'rate-test:21', 2)->isAccepted());
        self::assertTrue($this->throttle->consume('export', 'rate-test:22', 2)->isAccepted());
        self::assertTrue($this->throttle->consume('manage', 'rate-test:21', 2)->isAccepted());
    }

    public function testExportMiddlewareRejectsUnsafeRequestsBeforeContactingSolr(): void
    {
        $settings = SiteSettings::create(new Settings([
            'openData.enabled' => true,
            'openData.formats' => ['json'],
            'openData.endpoints' => ['events'],
            'openData.requestsPerMinute' => 2,
        ]));
        $site = new Site('feeds', 1, ['base' => 'https://example.org/'], $settings);
        $request = (new ServerRequest('https://example.org/open-data/v1/events.json', 'GET', serverParams: [
            'REMOTE_ADDR' => '127.0.0.1', 'HTTPS' => 'on', 'HTTP_HOST' => 'example.org',
        ]))->withAttribute('site', $site)->withAttribute('language', $site->getDefaultLanguage());
        $middleware = GeneralUtility::makeInstance(Middleware::class);
        $next = self::createMock(RequestHandlerInterface::class);
        $next->expects(self::never())->method('handle');
        self::assertSame(403, $middleware->process($request, $next)->getStatusCode());
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $anonymous = $middleware->process($request, $next);
        self::assertSame(401, $anonymous->getStatusCode());
        self::assertSame('private, no-store', $anonymous->getHeaderLine('Cache-Control'));
        self::assertSame(405, $middleware->process($request->withMethod('POST'), $next)->getStatusCode());
        foreach (['download/events.json', 'download/all.json.zip'] as $name) {
            $download = $request->withUri($request->getUri()->withPath('/open-data/v1/' . $name));
            self::assertSame(401, $middleware->process($download, $next)->getStatusCode());
            self::assertSame(401, $middleware->process($download->withMethod('POST')->withParsedBody(['id' => 'unknown']), $next)->getStatusCode());
        }
        foreach (['all.json.zip', 'download/events.json.zip', 'download/all.xml.zip', 'download/../jobs.json'] as $name) {
            $invalid = $request->withUri($request->getUri()->withPath('/open-data/v1/' . $name));
            self::assertSame(404, $middleware->process($invalid, $next)->getStatusCode());
        }
        $first = $this->tokens->issue('feeds', 21, 'First', 1);
        $second = $this->tokens->issue('feeds', 21, 'Second', 1);
        $authorized = $request->withHeader('Authorization', 'Bearer ' . $first['secret']);
        self::assertSame(400, $middleware->process($authorized->withQueryParams(['q' => '*:*']), $next)->getStatusCode());
        $other = $authorized->withUri($request->getUri()->withPath('/open-data/v1/jobs.json'));
        self::assertSame(404, $middleware->process($other, $next)->getStatusCode());
        $limited = $middleware->process($request->withHeader('X-Open-Data-Token', $second['secret']), $next);
        self::assertSame(429, $limited->getStatusCode());
        self::assertGreaterThan(0, (int)$limited->getHeaderLine('Retry-After'));
    }
}
