<?php
// Writes the go-live values through TYPO3's own ConfigurationManager (as the Install Tool does).
declare(strict_types=1);
use TYPO3\CMS\Core\Configuration\ConfigurationManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
$loader = require getcwd() . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($loader);
$values = [
    'SYS/trustedHostsPattern' => 'film-skills-security-operations\\.ddev\\.site',
    'SYS/displayErrors' => 0,
    'SYS/devIPmask' => '',
    'BE/lockSSL' => true,
    'BE/requireMfa' => 1,
    'SYS/features/security.frontend.enforceContentSecurityPolicy' => true,
];
GeneralUtility::makeInstance(ConfigurationManager::class)->setLocalConfigurationValuesByPathValuePairs($values);
foreach ($values as $path => $value) {
    printf("set %-62s %s\n", $path, var_export($value, true));
}
