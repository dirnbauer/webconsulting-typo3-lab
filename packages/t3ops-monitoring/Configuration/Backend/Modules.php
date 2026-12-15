<?php
declare(strict_types=1);

use TYPO3\CMS\Core\Information\Typo3Version;
use Webconsulting\T3opsMonitoring\Controller\SecurityReportController;

// The monitoring endpoint still supports 12.4 and 13.4. This module uses the 14.3 menu.
if ((new Typo3Version())->getMajorVersion() < 14) {
    return [];
}

return [
    't3ops_security_report' => [
        'parent' => 'admin',
        'access' => 'admin',
        'path' => '/module/admin/t3ops-security-report',
        'iconIdentifier' => 'module-config',
        'labels' => 'LLL:EXT:t3ops_monitoring/Resources/Private/Language/locallang_mod.xlf',
        'routes' => [
            '_default' => [
                'target' => SecurityReportController::class . '::show',
                'methods' => ['GET'],
            ],
        ],
    ],
];
