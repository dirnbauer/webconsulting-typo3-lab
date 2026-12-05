<?php

declare(strict_types=1);

/*
 * One reviewable change in a workspace, for the redaktion film's picture of TYPO3's workspace review
 * (footage/redaktion/capture.mjs, step "workspace"), and its removal afterwards:
 *
 *   ddev exec php packages/site_package/Build/Film/footage/redaktion/workspace-change.php create <be_users.uid>
 *   ddev exec php packages/site_package/Build/Film/footage/redaktion/workspace-change.php discard <be_users.uid>
 *
 * "create" edits two headers of the Typewright product page (tt_content 201448, 201449) in the workspace
 * "Typewright Tests" (20) through the DataHandler, as the one-run admin of with-film-admin.sh, so the
 * workspace module lists them as changes waiting for review. "discard" removes every version the admin has
 * left in workspace 20 with the DataHandler's own discard command. Nothing is published.
 */

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

$classLoader = require dirname(__DIR__, 6) . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($classLoader);

const WORKSPACE = 20;
const CHANGES = [
    201448 => 'Build pages the TYPO3 way, in every language',
    201449 => 'Write, edit and link, then send it to TYPO3',
];

/** Uids of the live versions' workspace versions: the records and their translations, not deleted. */
function versionsOf(array $records): array
{
    $query = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tt_content');
    $query->getRestrictions()->removeAll();
    $live = $query->select('uid')->from('tt_content')
        ->where($query->expr()->or(
            $query->expr()->in('uid', $query->createNamedParameter($records, \Doctrine\DBAL\ArrayParameterType::INTEGER)),
            $query->expr()->in('l18n_parent', $query->createNamedParameter($records, \Doctrine\DBAL\ArrayParameterType::INTEGER)),
        ))
        ->andWhere($query->expr()->eq('t3ver_wsid', 0))
        ->executeQuery()->fetchFirstColumn();
    $query = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tt_content');
    $query->getRestrictions()->removeAll();
    return array_map('intval', $query->select('uid')->from('tt_content')
        ->where(
            $query->expr()->eq('t3ver_wsid', WORKSPACE),
            $query->expr()->eq('deleted', 0),
            $query->expr()->in('t3ver_oid', $query->createNamedParameter(array_map('intval', $live), \Doctrine\DBAL\ArrayParameterType::INTEGER)),
        )
        ->executeQuery()->fetchFirstColumn());
}

$action = $argv[1] ?? '';
$uid = (int)($argv[2] ?? 0);
if (!in_array($action, ['create', 'discard'], true) || $uid <= 0) {
    fwrite(STDERR, "Usage: workspace-change.php create|discard <be_users.uid>\n");
    exit(1);
}

$user = GeneralUtility::makeInstance(BackendUserAuthentication::class);
$GLOBALS['BE_USER'] = $user;
$user->setBeUserByUid($uid);
$user->fetchGroupData();
if (!$user->isAdmin()) {
    fwrite(STDERR, "be_users $uid is not the film admin\n");
    exit(1);
}
$user->setWorkspace(WORKSPACE);
$GLOBALS['LANG'] = GeneralUtility::makeInstance(LanguageServiceFactory::class)->createFromUserPreferences($user);

$dataHandler = GeneralUtility::makeInstance(DataHandler::class);
if ($action === 'create') {
    $data = [];
    foreach (CHANGES as $record => $header) {
        $data['tt_content'][$record] = ['header' => $header];
    }
    $dataHandler->start($data, [], $user);
    $dataHandler->process_datamap();
} else {
    // The workspace versions of the changed records; discarding a version removes it from the workspace.
    // Only the versions of the two records this script changes and of their translations (the DataHandler
    // versions those too when a header changes): other runs use workspace 20 as well.
    $commands = [];
    foreach (versionsOf(array_keys(CHANGES)) as $version) {
        $commands['tt_content'][$version]['version'] = ['action' => 'clearWSID'];
    }
    $dataHandler->start([], $commands, $user);
    $dataHandler->process_cmdmap();
}
if ($dataHandler->errorLog !== []) {
    fwrite(STDERR, implode("\n", $dataHandler->errorLog) . "\n");
    exit(1);
}
$left = count(versionsOf(array_keys(CHANGES)));
echo "$action: versions of tt_content " . implode(', ', array_keys(CHANGES)) . " and their translations in workspace " . WORKSPACE . ": $left\n";
