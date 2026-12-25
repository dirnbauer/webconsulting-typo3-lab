<?php

declare(strict_types=1);

use Webconsulting\WebconSecureDownloads\DownloadController;

// The dependency on secure_downloads loads this replacement after its module.
// Keep the original route and existing backend group permissions.
return [
    'web_sdl_traffic' => [
        'parent' => 'content',
        'position' => ['after' => 'content_status'],
        'access' => 'user',
        'path' => '/module/page/secure-downloads',
        'labels' => 'LLL:EXT:webcon_secure_downloads/Resources/Private/Language/locallang.xlf',
        'iconIdentifier' => 'tx_securedownloads-module',
        'moduleData' => ['view' => 'files'],
        'routes' => [
            '_default' => ['target' => DownloadController::class . '::handleRequest'],
        ],
    ],
];
