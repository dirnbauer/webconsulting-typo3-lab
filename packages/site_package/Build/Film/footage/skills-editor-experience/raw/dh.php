<?php
// Runs one DataHandler datamap given as JSON (argv[1]) with the CLI backend user; prints errorLog.
declare(strict_types=1);
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
$loader = require getcwd() . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($loader);
Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
Bootstrap::initializeBackendAuthentication();
$data = json_decode($argv[1], true, 512, JSON_THROW_ON_ERROR);
$cmd = isset($argv[2]) ? json_decode($argv[2], true, 512, JSON_THROW_ON_ERROR) : [];
$dh = GeneralUtility::makeInstance(DataHandler::class);
$dh->start($data, $cmd);
$dh->process_datamap();
$dh->process_cmdmap();
echo json_encode(['errors' => $dh->errorLog, 'new' => $dh->substNEWwithIDs]), PHP_EOL;
