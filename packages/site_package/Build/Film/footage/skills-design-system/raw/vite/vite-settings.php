<?php
// typo3-vite, "Manifest Mode": the complete key set, useDevServer off.
declare(strict_types=1);
use TYPO3\CMS\Core\Configuration\ConfigurationManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
$loader = require getcwd() . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($loader);
GeneralUtility::makeInstance(ConfigurationManager::class)->setLocalConfigurationValuesByPathValuePairs([
    'EXTENSIONS/vite_asset_collector/useDevServer' => '0',
    'EXTENSIONS/vite_asset_collector/devServerUri' => 'auto',
    'EXTENSIONS/vite_asset_collector/defaultManifest' => '_assets/vite/.vite/manifest.json',
]);
echo "vite_asset_collector: useDevServer 0, devServerUri auto, defaultManifest _assets/vite/.vite/manifest.json\n";
