<?php

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addTCAcolumns('tt_content', [
    'tx_cleanupfixture_items' => [
        'label' => 'Items',
        'config' => [
            'type' => 'inline',
            'foreign_table' => 'tx_cleanupfixture_item',
            'foreign_field' => 'foreign_table_parent_uid',
            'foreign_sortby' => 'sorting',
        ],
    ],
    // A plain group relation to one table, stored in the row ("21,22").
    'tx_cleanupfixture_related' => [
        'label' => 'Related',
        'config' => [
            'type' => 'group',
            'allowed' => 'tt_content',
        ],
    ],
    // A group MM relation to two tables without a tablenames column: the
    // foreign side cannot be pinned to one table, so its rows are never judged.
    'tx_cleanupfixture_links' => [
        'label' => 'Links',
        'config' => [
            'type' => 'group',
            'allowed' => 'pages,tt_content',
            'MM' => 'tx_cleanupfixture_links_mm',
        ],
    ],
]);
ExtensionManagementUtility::addToAllTCAtypes('tt_content', 'tx_cleanupfixture_items, tx_cleanupfixture_related, tx_cleanupfixture_links');
