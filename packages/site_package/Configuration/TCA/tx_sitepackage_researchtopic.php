<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:researchTopics', 'label' => 'title', 'delete' => 'deleted',
        'searchFields' => 'title,keywords,origin', 'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'title,title_language,keywords,icon,origin']],
    'columns' => [
        'title' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:topic', 'config' => ['type' => 'input', 'required' => true]],
        'keywords' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:keywords', 'config' => ['type' => 'input', 'max' => 100]],
        'icon' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:icon', 'config' => ['type' => 'input', 'default' => 'search']],
        'title_language' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:languageHint', 'config' => ['type' => 'input', 'max' => 12, 'default' => 'de', 'required' => true]],
        'origin' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:source', 'config' => ['type' => 'input', 'readOnly' => true]],
    ],
];
