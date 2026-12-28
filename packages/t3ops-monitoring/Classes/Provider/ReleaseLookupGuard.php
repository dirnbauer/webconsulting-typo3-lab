<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Provider;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use Psr\Http\Message\RequestInterface;
use T3Monitor\T3monitoringClient\Provider\DataProviderInterface;

/**
 * Runs first in the provider chain and adds no data: for the rest of this
 * monitoring request, TYPO3 does not ask typo3.org's release and extension
 * servers.
 *
 * The client's status report includes Core's "new version" status, which asks
 * get.typo3.org up to four times, and the Extension Manager's check of
 * extensions without a title in composer.json, which asks
 * extensions.typo3.org. Neither is cached. In the backend that is one click;
 * in the monitoring answer it was every five minutes, and a slow or failed
 * reply became a timeout or an HTTP 500 for the whole answer (27 and 28
 * November 2026: get.typo3.org answered IPv4 requests in 8 to 18 seconds, and
 * the Hetzner servers prefer IPv4). Core treats a refused request like an
 * unreachable server; T3 Ops compares versions from its own release and
 * extension data. Other requests (backend status report, Install Tool,
 * Extension Manager) ask as before.
 */
final class ReleaseLookupGuard implements DataProviderInterface
{
    public const HOSTS = ['get.typo3.org', 'extensions.typo3.org'];

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function get(array $data): array
    {
        $guard = static fn (callable $next): callable => static function (RequestInterface $request, array $options) use ($next) {
            $host = strtolower($request->getUri()->getHost());
            if (in_array($host, self::HOSTS, true)) {
                // Message and request: the constructor Guzzle 7 and 8 share (sites run both).
                throw new ConnectException('The T3 Ops monitoring answer does not ask ' . $host . '.', $request);
            }
            return $next($request, $options);
        };
        // $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler']: middlewares Core adds to every request it sends.
        $handlers = $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler'] ?? [];
        if ($handlers instanceof HandlerStack) {
            $handlers->push($guard, self::class);
        } else {
            $GLOBALS['TYPO3_CONF_VARS']['HTTP']['handler'] = [...(array)$handlers, self::class => $guard];
        }
        return $data;
    }
}
