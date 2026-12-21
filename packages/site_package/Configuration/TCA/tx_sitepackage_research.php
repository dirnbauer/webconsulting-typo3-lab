<?php

declare(strict_types=1);

$relation = static fn(string $table, bool $required): array => [
    'type' => 'select', 'renderType' => 'selectSingle', 'foreign_table' => 'tx_sitepackage_research' . $table,
    'foreign_table_where' => 'AND {#tx_sitepackage_research' . $table . '}.{#pid}=###CURRENT_PID### ORDER BY title',
    'items' => [['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:choose', 'value' => 0]], 'minitems' => $required ? 1 : 0,
];
return [
    'ctrl' => [
        'title' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:title', 'label' => 'title', 'delete' => 'deleted',
        'enablecolumns' => ['disabled' => 'hidden'], 'searchFields' => 'title,summary,origin',
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'hidden,title,title_language,text_language,summary,question,details,impact,comparison,kind,topic,institution,publication_date,priority,origin,demo']],
    'columns' => [
        'hidden' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:hide', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle']],
        'title' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:heading', 'config' => ['type' => 'text', 'rows' => 2, 'required' => true]],
        'title_language' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:languageHint', 'config' => ['type' => 'input', 'max' => 12, 'default' => 'de', 'required' => true]],
        'text_language' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:bodyLanguage', 'config' => ['type' => 'input', 'max' => 12, 'default' => 'de', 'required' => true]],
        'source_titles' => ['config' => ['type' => 'text', 'readOnly' => true]],
        'kind' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:type', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [
            ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:project', 'value' => 'project'], ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:paper', 'value' => 'paper'],
        ]]],
        'topic' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:researchTopic', 'config' => $relation('topic', true)],
        'institution' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:institution', 'config' => $relation('institution', false)],
        'publication_date' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:dateHint', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'required' => true]],
        'summary' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:lead', 'config' => ['type' => 'text', 'required' => true, 'rows' => 3, 'eval' => 'trim']],
        'question' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:question', 'config' => ['type' => 'text', 'rows' => 3]],
        'impact' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:benefit', 'config' => ['type' => 'text', 'rows' => 4]],
        'comparison' => [
            'label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:data',
            'description' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:dataHint',
            'config' => ['type' => 'text', 'rows' => 5],
        ],
        'details' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:details', 'config' => ['type' => 'text', 'rows' => 8]],
        'priority' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:priority', 'config' => ['type' => 'number', 'range' => ['lower' => 0, 'upper' => 999]]],
        'origin' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:origin', 'config' => ['type' => 'input', 'max' => 255]],
        'demo' => ['label' => 'LLL:EXT:site_package/Resources/Private/Language/research.xlf:demo', 'config' => ['type' => 'check']],
    ],
];
