<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:institutions', 'label' => 'title', 'delete' => 'deleted',
        'searchFields' => 'title,origin', 'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'title,title_language,origin']],
    'columns' => [
        'title' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:institution', 'config' => ['type' => 'input', 'required' => true]],
        'title_language' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:languageHint', 'config' => ['type' => 'input', 'max' => 12, 'default' => 'en', 'required' => true]],
        'origin' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:source', 'config' => ['type' => 'input', 'readOnly' => true]],
    ],
];
