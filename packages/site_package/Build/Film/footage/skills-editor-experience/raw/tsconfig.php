<?php
declare(strict_types=1);
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
$loader = require getcwd() . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($loader);
$ts = BackendUtility::getPagesTSconfig((int)$argv[1]);
echo json_encode($ts['mod.']['web_list.'] ?? null, JSON_PRETTY_PRINT), PHP_EOL;
