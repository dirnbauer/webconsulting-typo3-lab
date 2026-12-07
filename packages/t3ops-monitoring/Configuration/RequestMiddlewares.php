<?php

declare(strict_types=1);

use Mfd\Prometheus\Middleware\MetricsHandler;
use Webconsulting\T3opsMonitoring\Middleware\PrometheusAccess;

if (!class_exists(MetricsHandler::class)) {
    return [];
}

return [
    'frontend' => [
        'webconsulting/t3ops-monitoring/prometheus-access' => [
            'target' => PrometheusAccess::class,
            'before' => ['mfd/prometheus/metrics-middleware'],
        ],
    ],
];
