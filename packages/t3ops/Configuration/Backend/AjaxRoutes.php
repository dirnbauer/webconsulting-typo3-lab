<?php

declare(strict_types=1);

use Webconsulting\T3ops\Surface\Module;

return [
    't3ops_checks_queue' => [
        'path' => '/t3ops/checks/queue',
        'methods' => ['POST'],
        'target' => Module::class . '::queueAjaxAction',
        'inheritAccessFromModule' => 't3ops_health',
    ],
    't3ops_run_status' => [
        'path' => '/t3ops/runs/status',
        'methods' => ['GET'],
        'target' => Module::class . '::runStatusAjaxAction',
        'inheritAccessFromModule' => 't3ops_health',
    ],
];
