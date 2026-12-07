<?php
declare(strict_types=1);

defined('TYPO3') || die();

// The Composer dependency orders this extension after t3monitoring_client.
// First in the chain, before the client's status report: no question to get.typo3.org per monitoring call.
$GLOBALS['TYPO3_CONF_VARS']['EXT']['t3monitoring_client']['provider'] = [
    \Webconsulting\T3opsMonitoring\Provider\ReleaseLookupGuard::class,
    ...(array)($GLOBALS['TYPO3_CONF_VARS']['EXT']['t3monitoring_client']['provider'] ?? []),
];
$GLOBALS['TYPO3_CONF_VARS']['EXT']['t3monitoring_client']['provider'][] = \Webconsulting\T3opsMonitoring\Provider\InstalledVersionsProvider::class;
// Security configuration for the T3 Ops hardening checklist: booleans and counts only.
$GLOBALS['TYPO3_CONF_VARS']['EXT']['t3monitoring_client']['provider'][] = \Webconsulting\T3opsMonitoring\Provider\HardeningProvider::class;
