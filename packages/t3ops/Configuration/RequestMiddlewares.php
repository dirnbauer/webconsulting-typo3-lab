<?php
declare(strict_types=1);

return [
    'frontend' => [
        'webconsulting/t3ops' => [
            'target' => \Webconsulting\T3ops\Surface\Api::class,
            'after' => ['typo3/cms-core/normalized-params-attribute'],
            'before' => ['typo3/cms-frontend/site', 'typo3/cms-frontend/eid'],
        ],
    ],
];
