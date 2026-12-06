<?php
// F3 rebuild: changes tt_content 1's header inside workspace 1 ("Launch") as the admin, then sets the new
// version to "Ready to publish" (stage -10). Prints the DataHandler errorLog.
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
// In this process only; setWorkspace() would store it on the shared command-line user.
$GLOBALS['BE_USER']->setTemporaryWorkspace(1);
$dh = GeneralUtility::makeInstance(DataHandler::class);
$dh->start(['tt_content' => [1 => ['header' => 'Launch day: the new website is live']]], []);
$dh->process_datamap();
$errors = $dh->errorLog;
$version = \TYPO3\CMS\Backend\Utility\BackendUtility::getWorkspaceVersionOfRecord(1, 'tt_content', 1, 'uid');
$dh = GeneralUtility::makeInstance(DataHandler::class);
$dh->start([], ['tt_content' => [$version['uid'] => ['version' => ['action' => 'setStage', 'stageId' => -10, 'comment' => 'Reviewed, ready for the launch']]]]);
$dh->process_cmdmap();
echo json_encode(['errors' => array_merge($errors, $dh->errorLog), 'version' => $version['uid']]), PHP_EOL;
