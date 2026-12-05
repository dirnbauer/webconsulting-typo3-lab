<?php

declare(strict_types=1);

use Film\FilmV14Demo\Controller\RecentPagesController;

return [
    'film_recent_pages' => [
        'parent' => 'content',
        'position' => ['after' => 'records'],
        'access' => 'admin',
        'iconIdentifier' => 'module-list',
        'path' => '/module/content/recent-pages',
        'labels' => 'film_v14_demo.modules.recent_pages',
        'routes' => [
            '_default' => [
                'target' => RecentPagesController::class . '::indexAction',
            ],
        ],
    ],
];
