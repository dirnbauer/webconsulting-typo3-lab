<?php

declare(strict_types=1);

use Webconsulting\SitePackage\Features\Newsletter\AdminTestController;
use Webconsulting\SitePackage\Research\ImportController;

return [
    AdminTestController::MODULE => [
        'parent' => 'webcon_newsletter',
        'position' => ['bottom'],
        'access' => 'admin',
        'workspaces' => 'live',
        'inheritNavigationComponentFromMainModule' => false,
        'path' => '/module/content/newsletter/admin-test',
        'iconIdentifier' => 'webcon-newsletter-issue',
        'labels' => 'site_package.newsletteradmin',
        'routes' => ['_default' => ['target' => AdminTestController::class . '::handle']],
    ],
    'content_research' => [
        'parent' => 'content',
        'position' => ['bottom'],
        'access' => 'admin',
        'workspaces' => 'live',
        'path' => '/module/content/research',
        'iconIdentifier' => 'module-indexed_search',
        'labels' => 'site_package.research',
        'routes' => ['_default' => ['target' => ImportController::class . '::handle']],
    ],
];
