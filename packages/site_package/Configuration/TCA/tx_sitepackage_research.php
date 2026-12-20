<?php

declare(strict_types=1);

$relation = static fn(string $table, bool $required): array => [
    'type' => 'select', 'renderType' => 'selectSingle', 'foreign_table' => 'tx_sitepackage_research' . $table,
    'foreign_table_where' => 'AND {#tx_sitepackage_research' . $table . '}.{#pid}=###CURRENT_PID### ORDER BY title',
    'items' => [['label' => 'Bitte auswählen', 'value' => 0]], 'minitems' => $required ? 1 : 0,
];
return [
    'ctrl' => [
        'title' => 'Forschungsportal', 'label' => 'title', 'delete' => 'deleted',
        'enablecolumns' => ['disabled' => 'hidden'], 'searchFields' => 'title,summary,origin',
        'security' => ['ignorePageTypeRestriction' => true],
    ],
    'types' => ['0' => ['showitem' => 'hidden,title,title_language,summary,question,details,impact,comparison,kind,topic,institution,publication_date,priority,origin,demo']],
    'columns' => [
        'hidden' => ['label' => 'Ausblenden', 'config' => ['type' => 'check', 'renderType' => 'checkboxToggle']],
        'title' => ['label' => 'Titel', 'config' => ['type' => 'text', 'rows' => 2, 'required' => true]],
        'title_language' => ['label' => 'Sprache des Titels (z. B. de, en, fr)', 'config' => ['type' => 'input', 'max' => 12, 'default' => 'de', 'required' => true]],
        'kind' => ['label' => 'Art', 'config' => ['type' => 'select', 'renderType' => 'selectSingle', 'items' => [
            ['label' => 'Forschungsprojekt', 'value' => 'project'], ['label' => 'Publikation', 'value' => 'paper'],
        ]]],
        'topic' => ['label' => 'Forschungsthema', 'config' => $relation('topic', true)],
        'institution' => ['label' => 'Einrichtung', 'config' => $relation('institution', false)],
        'publication_date' => ['label' => 'Projektbeginn oder Veröffentlichung', 'config' => ['type' => 'datetime', 'format' => 'date', 'dbType' => 'date', 'required' => true]],
        'summary' => ['label' => 'Leadtext', 'config' => ['type' => 'text', 'required' => true, 'rows' => 3, 'eval' => 'trim']],
        'question' => ['label' => 'Forschungsfrage', 'config' => ['type' => 'text', 'rows' => 3]],
        'impact' => ['label' => 'Nutzen für die Praxis', 'config' => ['type' => 'text', 'rows' => 4]],
        'comparison' => [
            'label' => 'Datenvergleich (optional)',
            'description' => 'Erste Zeile mit Messgröße und Zeitpunkten, z. B. Temperatur in °C | 9 Uhr | 12 Uhr. Darunter je eine Zeile pro Messort, z. B. Park | 20 | 26. Nur nichtnegative Zahlen.',
            'config' => ['type' => 'text', 'rows' => 5],
        ],
        'details' => ['label' => 'Methode und Projektbeschreibung', 'config' => ['type' => 'text', 'rows' => 8]],
        'priority' => ['label' => 'Top Picks · 1 zuerst, 0 außerhalb der Auswahl', 'config' => ['type' => 'number', 'range' => ['lower' => 0, 'upper' => 999]]],
        'origin' => ['label' => 'Externer Link zum Original (HTTPS)', 'config' => ['type' => 'input', 'max' => 255]],
        'demo' => ['label' => 'Fiktives Beispiel', 'config' => ['type' => 'check']],
    ],
];
