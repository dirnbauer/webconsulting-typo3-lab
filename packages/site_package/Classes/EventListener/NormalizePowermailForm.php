<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use In2code\Powermail\Events\FormControllerInitializeObjectEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Extbase uses the original UID for language overlays. Normalize the plugin's
 * selection before Powermail loads and validates the form, including opt-in.
 */
#[AsEventListener('site-package/powermail-form-language')]
final readonly class NormalizePowermailForm
{
    private const TABLE = 'tx_powermail_domain_model_form';

    public function __construct(private ConnectionPool $pool) {}

    public function __invoke(FormControllerInitializeObjectEvent $event): void
    {
        $settings = $event->getSettings();
        $selection = (string)($settings['main']['form'] ?? '');
        if (!preg_match('/^\d+(?:\s*,\s*\d+)*$/D', $selection)) {
            return;
        }
        $ids = GeneralUtility::intExplode(',', $selection);
        $query = $this->pool->getQueryBuilderForTable(self::TABLE);
        $parents = $query->select('uid', 'l10n_parent')->from(self::TABLE)
            ->where(
                $query->expr()->in('uid', $query->createNamedParameter($ids, Connection::PARAM_INT_ARRAY)),
                $query->expr()->gt('l10n_parent', $query->createNamedParameter(0, Connection::PARAM_INT)),
            )
            ->executeQuery()->fetchAllKeyValue();
        if ($parents !== []) {
            $settings['main']['form'] = implode(',', array_map(static fn(int $id): int => (int)($parents[$id] ?? $id), $ids));
            $event->setSettings($settings);
        }
    }
}
