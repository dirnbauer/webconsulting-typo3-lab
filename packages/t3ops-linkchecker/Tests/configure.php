<?php
declare(strict_types=1);
// Run only in a disposable, normally installed SQLite TYPO3 fixture.
$root = $argv[1] ?? getcwd();
$loader = require $root . '/vendor/autoload.php';
\TYPO3\CMS\Core\Core\SystemEnvironmentBuilder::run(1, \TYPO3\CMS\Core\Core\SystemEnvironmentBuilder::REQUESTTYPE_CLI);
\TYPO3\CMS\Core\Core\Bootstrap::init($loader);

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\T3opsLinkchecker\Access;
use Webconsulting\T3opsLinkchecker\ConfigureCommand;

$db = $GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default'];
if (getenv('T3OPS_NATIVE_ENROLLMENT_FIXTURE') !== '1' || ($db['driver'] ?? '') !== 'pdo_sqlite' || !str_starts_with(realpath($db['path']), realpath($root) . '/')) {
    throw new RuntimeException('Use an explicitly selected disposable SQLite fixture.');
}
Bootstrap::initializeBackendUser(\TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication::class);
Bootstrap::initializeBackendAuthentication();
$pool = GeneralUtility::makeInstance(ConnectionPool::class);
$managed = $pool->getConnectionForTable('be_users')->select(['uid'], 'be_users', ['username' => '_t3ops_linkchecker', 'deleted' => 0])->fetchOne();
$group = $pool->getConnectionForTable('be_groups')->select(['uid'], 'be_groups', ['title' => 'T3 Ops Link Checker', 'deleted' => 0])->fetchOne();
if ($managed || $group) throw new RuntimeException('Start this regression with a fresh fixture; retain failed state for inspection.');
$site = array_values(GeneralUtility::makeInstance(SiteFinder::class)->getAllSites())[0];
$seed = GeneralUtility::makeInstance(DataHandler::class);
$seed->start(['be_groups' => ['NEW_editor' => ['pid' => 0, 'title' => 'Fixture page editors']]], []);
$seed->process_datamap();
$editor = (int)($seed->substNEWwithIDs['NEW_editor'] ?? 0);
if ($seed->errorLog || !$editor) throw new RuntimeException('Could not seed native page permissions.');
$pages = GeneralUtility::makeInstance(DataHandler::class);
$pages->start(['pages' => [$site->getRootPageId() => ['perms_groupid' => $editor]]], []);
$pages->process_datamap();
if ($pages->errorLog) throw new RuntimeException('Could not persist the existing editor group.');
$key = tempnam(Environment::getVarPath(), 'enrollment-key-');
chmod($key, 0600);
file_put_contents($key, bin2hex(random_bytes(32)));
try {
    foreach (['first enrollment', 'repeated enrollment'] as $label) {
        Bootstrap::initializeBackendUser(\TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication::class);
        Bootstrap::initializeBackendAuthentication();
        $command = new ConfigureCommand();
        $input = new \Symfony\Component\Console\Input\ArrayInput(['--secret-file' => $key, '--backend-url' => 'https://fixture.example.test/typo3/', '--sites' => 'all', '--page-access' => true]);
        $output = new \Symfony\Component\Console\Output\BufferedOutput();
        if ($command->run($input, $output) !== 0) throw new RuntimeException($label . ' did not complete.');
        $user = GeneralUtility::makeInstance(Access::class)->authenticate();
        $groupId = (int)$pool->getConnectionForTable('be_groups')->select(['uid'], 'be_groups', ['title' => 'T3 Ops Link Checker', 'deleted' => 0])->fetchOne();
        $memberships = array_map('intval', explode(',', $user->user['usergroup']));
        if (!$groupId || !in_array($groupId, $memberships, true) || !in_array($editor, $memberships, true)) throw new RuntimeException($label . ': TYPO3 dropped the dedicated service group from the persisted user memberships.');
        $ts = BackendUtility::getPagesTSconfig($site->getRootPageId())['mod.']['linkvalidator.']['searchFields.'] ?? [];
        foreach ($ts as $table => $names) foreach (GeneralUtility::trimExplode(',', $names, true) as $field) {
            if (!isset($GLOBALS['TCA'][$table]['columns'][$field])) continue;
            if (!$user->check('tables_select', $table) || !$user->check('tables_modify', $table) || (!empty($GLOBALS['TCA'][$table]['columns'][$field]['exclude']) && !$user->check('non_exclude_fields', $table . ':' . $field))) throw new RuntimeException($label . ': required native field permission was not persisted.');
        }
        if ($user->isAdmin()) throw new RuntimeException('Enrollment must retain a non-administrator account.');
        echo $label . ': native persisted memberships and field permissions confirmed.' . PHP_EOL;
    }
} finally {
    unlink($key);
}
