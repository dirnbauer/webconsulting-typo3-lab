<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Forschungseinrichtungen', 'label' => 'title', 'delete' => 'deleted',
        'searchFields' => 'title,origin', 'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'title,origin']],
    'columns' => [
        'title' => ['label' => 'Einrichtung', 'config' => ['type' => 'input', 'required' => true]],
        'origin' => ['label' => 'Quelle', 'config' => ['type' => 'input', 'readOnly' => true]],
    ],
];
