<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use Netresearch\NrVault\Service\VaultServiceInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactoryInterface;
use Webconsulting\SitePackage\Features\Jobs\ApplicationMail;

/** One single-use code for one address, browser and invoice. Never use global mbox. */
final readonly class DemoDelivery
{
    private const TTL = 600;

    public function __construct(
        private CacheManager $caches,
        private RateLimiterFactoryInterface $limits,
        private LockFactory $locks,
        private HashService $hash,
        private VaultServiceInterface $vault,
        private LanguageServiceFactory $languages,
    ) {}

    private function key(string $scope, string $email): string
    {
        return $this->hash->hmac($scope . ':' . $email, self::class, HashAlgo::SHA256);
    }

    public function status(string $scope, string $email): string
    {
        $state = $this->caches->getCache('hash')->get($this->key($scope, $email));
        return is_array($state) ? $state['status'] : '';
    }

    public function challenge(ServerRequestInterface $request, string $scope, string $email): string
    {
        $key = $this->key($scope, $email);
        $lock = $this->locks->createLocker('demo-invoice-' . $key);
        if (!$lock->acquire()) {
            return 'error';
        }
        try {
            return $this->requestCode($request, $key, $email);
        } finally {
            $lock->release();
        }
    }

    private function requestCode(ServerRequestInterface $request, string $key, string $email): string
    {
        $policy = ['policy' => 'sliding_window', 'interval' => '1 hour'];
        $cache = $this->caches->getCache('hash');
        $state = $cache->get($key);
        if (is_array($state) && $state['status'] === 'sent') {
            return 'sent';
        }
        if (!$this->limits->createRequestBasedLimiter($request, $policy + ['id' => 'demo-invoice-ip', 'limit' => 12])->consume()->isAccepted()
            || !$this->limits->createLimiter($policy + ['id' => 'demo-invoice-mail', 'limit' => 3], $this->key('mail', strtolower($email)))->consume()->isAccepted()) {
            // A refused resend must not invalidate a code already in transit.
            $pending = is_array($state) && ($state['expires'] ?? 0) > time();
            $cache->set($key, $pending ? ['status' => 'limitedCode'] + $state : ['status' => 'limit'], [], self::TTL);
            return 'limit';
        }
        $code = (string)random_int(100000, 999999);
        $lang = $this->languages->createFromSiteLanguage($request->getAttribute('language') ?? throw new \LogicException('Missing storefront language'));
        $text = static fn(string $id): string => $lang->sL('LLL:EXT:site_package/Resources/Private/Language/nook.xlf:billing.' . $id);
        $message = (new Email())->subject('[DEMO] ' . $text('subject'))->text($text('body') . "\n\n" . $code);
        if (!$this->send($message, $email)) {
            $cache->set($key, ['status' => 'error'], [], 60);
            return 'error';
        }
        $cache->set($key, ['status' => 'code', 'proof' => $this->key($key, $code), 'tries' => 5, 'expires' => time() + self::TTL], [], self::TTL);
        return 'code';
    }

    /** @param callable(): Email $build */
    public function confirm(string $scope, string $email, string $code, callable $build): string
    {
        $cache = $this->caches->getCache('hash');
        $key = $this->key($scope, $email);
        $lock = $this->locks->createLocker('demo-invoice-' . $key);
        if (!$lock->acquire()) {
            return 'error';
        }
        try {
            $state = $cache->get($key);
            if (!is_array($state) || !isset($state['proof']) || $state['expires'] <= time()) {
                return is_array($state) && $state['status'] === 'sent' ? 'sent' : 'expired';
            }
            if (!hash_equals($state['proof'], $this->key($key, trim($code)))) {
                $state['status'] = 'wrong';
                if (--$state['tries'] === 0) {
                    $state = ['status' => 'expired'];
                }
                $cache->set($key, $state, [], self::TTL);
                return $state['status'];
            }
            $cache->remove($key);
            try {
                $sent = $this->send($build(), $email);
            } catch (\Throwable) {
                $sent = false;
            }
            $status = $sent ? 'sent' : 'error';
            $cache->set($key, ['status' => $status], [], self::TTL);
            return $status;
        } finally {
            $lock->release();
        }
    }

    /** Only the first successful withdrawal can trigger this, to the verified invoice recipient.
     * @param array<string,mixed> $order
     * @param callable(): Email $build
     */
    public function acknowledge(array $order, callable $build): bool
    {
        if (empty($order['invoice_sent_at']) || empty($order['canceled_at']) || empty($order['billing']['email'])) {
            return false;
        }
        try {
            return $this->send($build(), $order['billing']['email']);
        } catch (\Throwable) {
            // The withdrawal is already committed and its PDF remains available.
            return false;
        }
    }

    private function send(Email $message, string $email): bool
    {
        try {
            if (getenv('IS_DDEV_PROJECT') === 'true') {
                $transport = new EsmtpTransport('localhost', 1025, false);
                $sender = 'shop@example.invalid';
            } elseif (Environment::getContext()->isProduction()) {
                $account = json_decode($this->vault->retrieveForFrontend(ApplicationMail::SMTP_ACCOUNT) ?? '', true, flags: JSON_THROW_ON_ERROR);
                if (!is_string($account['username'] ?? null) || !is_string($account['password'] ?? null) || $account['password'] === '') {
                    return false;
                }
                $sender = $account['username'];
                $transport = new EsmtpTransport('mail.your-server.de', 587, false);
                $transport->setRequireTls(true);
                $transport->setUsername($sender);
                $transport->setPassword($account['password']);
            } else {
                return false;
            }
            $message->from(new Address($sender, 'TYPO3 Lab · Demo'))->to(new Address($email))->date(new \DateTimeImmutable());
            return $transport->send($message) !== null;
        } catch (\Throwable) {
            // SMTP exceptions can contain the message, address or credentials.
            return false;
        }
    }
}
