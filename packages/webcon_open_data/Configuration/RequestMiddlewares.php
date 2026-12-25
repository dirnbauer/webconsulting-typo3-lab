<?php

declare(strict_types=1);

use Webconsulting\WebconOpenData\Api\Middleware;

return [
    'frontend' => [
        'webconsulting/webcon-open-data' => [
            'target' => Middleware::class,
            'after' => ['typo3/cms-frontend/authentication'],
            'before' => ['typo3/cms-frontend/page-resolver'],
        ],
    ],
];
