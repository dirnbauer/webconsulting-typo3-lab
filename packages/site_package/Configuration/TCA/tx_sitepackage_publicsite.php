<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Austrian public websites',
        'label' => 'title',
        'hideTable' => true,
        'readOnly' => true,
        'searchFields' => 'title,domain',
    ],
    'types' => ['0' => ['showitem' => 'title,site_url,slug']],
    'columns' => [
        'title' => ['label' => 'Institution', 'config' => ['type' => 'input', 'readOnly' => true]],
        'slug' => ['label' => 'Profile', 'config' => ['type' => 'input', 'readOnly' => true]],
        'site_url' => ['label' => 'Website', 'config' => ['type' => 'input', 'readOnly' => true]],
    ],
];
