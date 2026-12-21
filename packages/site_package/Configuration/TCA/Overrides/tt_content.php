<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

// tt_address is a Composer dependency, so its CType is registered first.
foreach ($GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'] as $index => $item) {
    if (($item['value'] ?? '') === 'ttaddress_listview') {
        $GLOBALS['TCA']['tt_content']['columns']['CType']['config']['items'][$index]['icon'] = 'site-ce-address';
        $GLOBALS['TCA']['tt_content']['ctrl']['typeicon_classes']['ttaddress_listview'] = 'site-ce-address';
    }
}

ExtensionManagementUtility::addTcaSelectItem('tt_content', 'CType', [
    'label' => 'Typewright Connector diagram',
    'value' => 'sitepackage_typewrightdiagram',
    'icon' => 'content-special-html',
    'group' => 'special',
]);
$GLOBALS['TCA']['tt_content']['types']['sitepackage_typewrightdiagram'] = [
    'showitem' => '--palette--;;general,header,bodytext,subheader,--div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:access,--palette--;;hidden',
];

$GLOBALS['TCA']['tt_content']['columns']['tx_sitepackage_xsnapshot'] = [
    'config' => ['type' => 'passthrough'],
    'l10n_mode' => 'exclude',
];

\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    'SitePackage',
    'ResearchSelection',
    'LLL:EXT:site_package/Resources/Private/Language/research.xlf:manual.title',
    'content-listgroup',
    'plugins',
    'LLL:EXT:site_package/Resources/Private/Language/research.xlf:manual.hint',
    'FILE:EXT:site_package/Configuration/FlexForms/ResearchSelection.xml',
);
