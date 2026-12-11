<?php

// An inline child the way Content Blocks collections look: the parent uid in
// foreign_table_parent_uid, no field naming the parent table, translatable,
// versioned, soft-deletable, with a translation diff source.
return [
    'ctrl' => [
        'title' => 'Cleanup fixture item',
        'label' => 'title',
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'versioningWS' => true,
        'languageField' => 'sys_language_uid',
        'transOrigPointerField' => 'l10n_parent',
        'transOrigDiffSourceField' => 'l10n_diffsource',
        'translationSource' => 'l10n_source',
        'hideTable' => true,
        'enablecolumns' => ['disabled' => 'hidden'],
    ],
    'columns' => [
        'title' => ['label' => 'Title', 'config' => ['type' => 'input']],
        'foreign_table_parent_uid' => ['config' => ['type' => 'passthrough']],
        'image' => ['label' => 'Image', 'config' => ['type' => 'file', 'allowed' => 'common-image-types']],
    ],
    'types' => ['0' => ['showitem' => 'title, image']],
];
