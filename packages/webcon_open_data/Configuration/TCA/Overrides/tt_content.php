<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

foreach (['catalog', 'tokens'] as $element) {
    ExtensionManagementUtility::addPlugin([
        'label' => 'LLL:EXT:webcon_open_data/Resources/Private/Language/locallang.xlf:plugin.' . $element,
        'value' => 'webconopendata_' . $element,
        'icon' => 'webcon-open-data',
        'group' => 'plugins',
    ]);
}
