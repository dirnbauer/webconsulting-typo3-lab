<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Backend;

use TYPO3\CMS\Backend\Module\BeforeModuleCreationEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener]
final class ModuleIcons
{
    private const array ICONS = [
        'jobapplications_backend' => 'module-site-applications',
        'web_staticfilecache' => 'module-site-staticfilecache',
        'webcon_newsletter' => 'module-site-newsletter',
    ];

    public function __invoke(BeforeModuleCreationEvent $event): void
    {
        $identifier = self::ICONS[$event->getIdentifier()] ?? null;
        if ($identifier === null) {
            return;
        }

        $configuration = $event->getConfiguration();
        // ModuleFactory resolves legacy icon paths after this event, overriding iconIdentifier.
        unset($configuration['icon']);
        $configuration['iconIdentifier'] = $identifier;
        $event->setConfiguration($configuration);
    }
}
