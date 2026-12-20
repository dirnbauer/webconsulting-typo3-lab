<?php

declare(strict_types=1);

namespace Webconsulting\WebconJobapplications;

use TYPO3\CMS\Backend\Module\BeforeModuleCreationEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener]
final class ReplaceModule
{
    public const MODULE = 'jobapplications_backend';

    public function __invoke(BeforeModuleCreationEvent $event): void
    {
        if ($event->getIdentifier() !== self::MODULE) {
            return;
        }

        // Retain the original path, permissions, workspace restrictions and menu position.
        $config = $event->getConfiguration();
        unset($config['controllerActions'], $config['extensionName']);
        $config['packageName'] = 'webconsulting/webcon-jobapplications';
        $config['absolutePackagePath'] = dirname(__DIR__) . '/';
        $config['routes'] = [
            '_default' => ['target' => InboxController::class . '::index'],
            'update' => ['target' => InboxController::class . '::update', 'methods' => ['POST']],
            'download' => ['target' => InboxController::class . '::download', 'methods' => ['GET']],
        ];
        $event->setConfiguration($config);
    }
}
