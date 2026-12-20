<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'Forschungsthemen', 'label' => 'title', 'delete' => 'deleted',
        'searchFields' => 'title,keywords,origin', 'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'title,keywords,icon,origin']],
    'columns' => [
        'title' => ['label' => 'Thema', 'config' => ['type' => 'input', 'required' => true]],
        'keywords' => ['label' => 'Suchbegriffe für den internationalen Vergleich (öffentlich, Englisch)', 'config' => ['type' => 'input', 'max' => 100]],
        'icon' => ['label' => 'Desiderio-Icon', 'config' => ['type' => 'input', 'default' => 'search']],
        'origin' => ['label' => 'Quelle', 'config' => ['type' => 'input', 'readOnly' => true]],
    ],
];
