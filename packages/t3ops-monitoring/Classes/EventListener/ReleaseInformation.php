<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\EventListener;

use TYPO3\CMS\Backend\Backend\Event\SystemInformationToolbarCollectorEvent;
use TYPO3\CMS\Core\Core\Environment;

/**
 * Adds the date and commit of the release T3 Ops deployed, from its release
 * receipt, to the backend's system information menu.
 *
 * spooner/deployer-information ("Last Deployment") reads Deployer's numbered
 * release log. T3 Ops names releases by commit and never updates that log, so
 * the line keeps the date of the last Deployer release. That extension stays
 * installed; this line shows the T3 Ops release.
 */
final class ReleaseInformation
{
    public const RECEIPT = '/.well-known/t3ops-release.json';

    public function __construct(private readonly ?string $publicPath = null) {}

    public function __invoke(SystemInformationToolbarCollectorEvent $event): void
    {
        $release = $this->release();
        if ($release === null) {
            return;
        }
        [$deployedAt, $commit] = $release;
        $event->getToolbarItem()->addSystemInformation(
            'T3 Ops Release',
            $this->format($deployedAt) . ' (' . substr($commit, 0, 8) . ')',
            'actions-upload'
        );
    }

    /** @return array{\DateTimeImmutable, string}|null */
    public function release(): ?array
    {
        $file = ($this->publicPath ?? Environment::getPublicPath()) . self::RECEIPT;
        $content = is_file($file) && is_readable($file) ? file_get_contents($file, false, null, 0, 4097) : false;
        if (!is_string($content) || strlen($content) > 4096) {
            return null;
        }
        $receipt = json_decode($content, true);
        $commit = is_array($receipt) ? ($receipt['commit'] ?? null) : null;
        $deployedAt = is_array($receipt) ? ($receipt['deployedAt'] ?? null) : null;
        if (!is_string($commit) || !preg_match('/\A[0-9a-f]{40}\z/', $commit) || !is_string($deployedAt)) {
            return null;
        }
        $time = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $deployedAt);
        return $time === false ? null : [$time, $commit];
    }

    private function format(\DateTimeImmutable $time): string
    {
        $zone = new \DateTimeZone(($GLOBALS['TYPO3_CONF_VARS']['SYS']['phpTimeZone'] ?? '') ?: date_default_timezone_get());
        $local = $time->setTimezone($zone);
        if (!class_exists(\IntlDateFormatter::class)) {
            return $local->format('Y-m-d H:i T');
        }
        $language = (string)($GLOBALS['BE_USER']->user['lang'] ?? '');
        $formatter = new \IntlDateFormatter(
            in_array($language, ['', 'default'], true) ? 'en' : $language,
            \IntlDateFormatter::FULL,
            \IntlDateFormatter::SHORT,
            $zone
        );
        return (string)$formatter->format($local);
    }
}
