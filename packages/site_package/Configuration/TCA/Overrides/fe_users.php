<?php

declare(strict_types=1);

defined('TYPO3') or die();

// Use the same translated labels as femanager profiles and notification mails.
$gender = $GLOBALS['TCA']['fe_users']['columns']['gender'] ?? null;
if (($gender['config']['type'] ?? null) === 'radio') {
    $label = 'LLL:EXT:femanager/Resources/Private/Language/locallang.xlf:tx_femanager_domain_model_user.gender';
    $gender['label'] = $label;
    foreach ($gender['config']['items'] as $index => $item) {
        if (in_array((string)$item['value'], ['0', '1', '2'], true)) {
            $gender['config']['items'][$index]['label'] = $label . '.item' . $item['value'];
        }
    }

    // Keep femanager's stored values. "Open" is distinct from leaving the field unspecified.
    foreach (['3', '4', '5'] as $value) {
        $gender['config']['items'][] = ['label' => $label . '.item' . $value, 'value' => $value];
    }
    $gender['config']['default'] = 5;
    $GLOBALS['TCA']['fe_users']['columns']['gender'] = $gender;
}
