<?php

declare(strict_types=1);

use Webconsulting\SchedulerAdvisor\AdvisorController;

return [
    'scheduler_advisor' => [
        'parent' => 'admin',
        'position' => ['after' => 'scheduler'],
        'access' => 'admin',
        'workspaces' => 'live',
        'path' => '/module/scheduler-advisor',
        'iconIdentifier' => 'module-scheduler',
        'labels' => 'scheduler_advisor.module',
        'routes' => [
            '_default' => ['target' => AdvisorController::class . '::handleRequest'],
        ],
    ],
];
