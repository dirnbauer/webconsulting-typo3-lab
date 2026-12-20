<?php

declare(strict_types=1);

use Webconsulting\SitePackage\Research\ImportController;

return [
    'content_research' => [
        'parent' => 'content',
        'position' => ['bottom'],
        'access' => 'admin',
        'workspaces' => 'live',
        'path' => '/module/content/research',
        'iconIdentifier' => 'actions-search',
        'labels' => 'site_package.research',
        'routes' => ['_default' => ['target' => ImportController::class . '::handle']],
    ],
];
