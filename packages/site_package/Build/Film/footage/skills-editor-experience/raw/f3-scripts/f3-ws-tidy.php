<?php
// F3 rebuild: discards the "Release notes" page that an import put into workspace 1 by mistake, and sets the
// headline version back to "Ready to publish" (stage -10; the Timestamp test had edited it, which resets the stage).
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
$dh->start([], ['pages' => [2 => ['version' => ['action' => 'clearWSID']]], 'tt_content' => [2 => ['version' => ['action' => 'setStage', 'stageId' => -10, 'comment' => 'Reviewed, ready for the launch']]]]);
$dh->process_cmdmap();
$GLOBALS['BE_USER']->setTemporaryWorkspace(0);
echo json_encode(['errors' => $dh->errorLog]), PHP_EOL;
