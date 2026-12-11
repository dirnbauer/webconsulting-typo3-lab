<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// A mirror that does not declare itself, shaped like t3g/blog's sys_category.posts:
// it reads the rows tt_content.categories writes (MM_match_fields fieldname
// "categories"), without MM_opposite_field.
ExtensionManagementUtility::addTCAcolumns('sys_category', [
    'tx_cleanupfixture_elements' => [
        'label' => 'Elements',
        'config' => [
            'type' => 'group',
            'allowed' => 'tt_content',
            'foreign_table' => 'tt_content',
            'MM' => 'sys_category_record_mm',
            'MM_match_fields' => [
                'fieldname' => 'categories',
                'tablenames' => 'tt_content',
            ],
            'maxitems' => 1000,
        ],
    ],
]);
