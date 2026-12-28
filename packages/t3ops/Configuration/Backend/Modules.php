<?php

declare(strict_types=1);

use Webconsulting\T3ops\Surface\Module;

return [
    't3ops_health' => [
        'parent' => 'admin',
        'position' => ['before' => '*'],
        'access' => 'user',
        'path' => '/module/admin/site-health',
        'iconIdentifier' => 'module-t3ops',
        'labels' => 't3ops.mod',
        'routes' => [
            '_default' => [
                'target' => Module::class . '::handleRequest',
            ],
        ],
    ],
];
