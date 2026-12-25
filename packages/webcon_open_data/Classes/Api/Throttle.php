<?php

declare(strict_types=1);

namespace Webconsulting\WebconOpenData\Api;

use Symfony\Component\RateLimiter\RateLimit;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\RateLimiter\RateLimiterFactoryInterface;

final readonly class Throttle
{
    public function __construct(private RateLimiterFactoryInterface $limiters, private LockFactory $locks) {}

    public function consume(string $scope, string $key, int $perMinute): RateLimit
    {
        $key = hash('sha256', $scope . ':' . $key);
        // TYPO3's cache-backed limiter reads, increments and saves. Serialize this small
        // section with a bounded set of locks, including simultaneous requests to different datasets.
        $lock = $this->locks->createLocker('open-data-rate-' . substr($key, 0, 2));
        if (!$lock->acquire()) {
            throw new \RuntimeException('Rate limit is unavailable.');
        }
        try {
            $limiter = $this->limiters->createLimiter([
                'id' => 'webcon-open-data-' . $scope,
                'policy' => 'fixed_window',
                'interval' => '1 minute',
                'limit' => $perMinute,
            ], $key);
            return $limiter->consume();
        } finally {
            $lock->release();
        }
    }
}
