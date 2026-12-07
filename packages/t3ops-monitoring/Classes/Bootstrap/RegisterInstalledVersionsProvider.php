<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Bootstrap;

use TYPO3\CMS\Core\Core\Event\BootCompletedEvent;
use Webconsulting\T3opsMonitoring\Provider\HardeningProvider;
use Webconsulting\T3opsMonitoring\Provider\InstalledVersionsProvider;
use Webconsulting\T3opsMonitoring\Provider\ReleaseLookupGuard;

/** Registers after extension configuration, including in an existing site package. */
final class RegisterInstalledVersionsProvider
{
    public function __invoke(BootCompletedEvent $event): void
    {
        $providers = (array)($GLOBALS['TYPO3_CONF_VARS']['EXT']['t3monitoring_client']['provider'] ?? []);
        // Do not activate monitoring in an installation that has not enabled the client.
        if ($providers === []) {
            return;
        }
        foreach ([InstalledVersionsProvider::class, HardeningProvider::class] as $provider) {
            if (!in_array($provider, $providers, true)) {
                $providers[] = $provider;
            }
        }
        // Before the client's status report, wherever a site package put the list together.
        $providers = [ReleaseLookupGuard::class, ...array_diff($providers, [ReleaseLookupGuard::class])];
        $GLOBALS['TYPO3_CONF_VARS']['EXT']['t3monitoring_client']['provider'] = $providers;
    }
}
