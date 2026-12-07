<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** Explicit CLI enrollment. Never called by the HTTP connector or scheduler. */
final class ConfigureCommand extends Command
{
    protected function configure(): void
    {
        $this->addOption('secret-file', null, InputOption::VALUE_REQUIRED, 'Private file containing the installation key (never printed)')
            ->addOption('backend-url', null, InputOption::VALUE_REQUIRED, 'Actual HTTPS backend URL')
            ->addOption('http-auth-file', null, InputOption::VALUE_REQUIRED, 'Optional private JSON file for this installation’s HTTP Basic authentication')
            ->addOption('sites', null, InputOption::VALUE_REQUIRED, 'Comma-separated site identifiers, or all', 'all')
            ->addOption('page-access', null, InputOption::VALUE_NONE, 'Join existing page editor groups; assign ungrouped site pages to the dedicated group');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = (string)$input->getOption('secret-file');
        $real = realpath($file);
        if (!$real || !is_file($real) || is_link($file) || (fileperms($real) & 0077) !== 0 || str_starts_with($real, Environment::getPublicPath() . '/') || filesize($real) > 514) {
            throw new \RuntimeException('Use a private key file with mode 0600 outside the public directory.');
        }
        $secret = trim((string)file_get_contents($real));
        if (strlen($secret) < 32 || strlen($secret) > 512) throw new \RuntimeException('The key must contain 32–512 characters.');
        $backendUrl = (string)$input->getOption('backend-url');
        $url = parse_url($backendUrl);
        if (!$url || ($url['scheme'] ?? '') !== 'https' || empty($url['host']) || isset($url['user']) || isset($url['pass']) || isset($url['query']) || isset($url['fragment'])) throw new \RuntimeException('Use the actual HTTPS backend URL.');
        $selfAuth = [];
        if ($authFile = $input->getOption('http-auth-file')) {
            $authPath = realpath($authFile);
            if (!$authPath || !is_file($authPath) || is_link($authFile) || (fileperms($authPath) & 0077) !== 0 || str_starts_with($authPath, Environment::getPublicPath() . '/') || filesize($authPath) > 4096) throw new \RuntimeException('Use a private HTTP authentication file outside the public directory.');
            $auth = json_decode((string)file_get_contents($authPath), true, 8, JSON_THROW_ON_ERROR);
            if (!is_string($auth['username'] ?? null) || !is_string($auth['password'] ?? null) || !$auth['username'] || !$auth['password']) throw new \RuntimeException('The HTTP authentication file needs a username and password.');
            $selfAuth = [$auth['username'], $auth['password']];
        }
        $all = [];
        foreach (GeneralUtility::makeInstance(SiteFinder::class)->getAllSites() as $site) $all[$site->getIdentifier()] = $site;
        $selected = $input->getOption('sites') === 'all' ? array_keys($all) : GeneralUtility::trimExplode(',', (string)$input->getOption('sites'), true);
        if (!$selected || array_diff($selected, array_keys($all))) throw new \RuntimeException('Select existing TYPO3 site identifiers.');
        Bootstrap::initializeBackendAuthentication();
        $fields = []; $mounts = []; $languages = []; $allow = [];
        foreach ($selected as $identifier) {
            $site = $all[$identifier];
            $mounts[] = $site->getRootPageId();
            foreach ($site->getLanguages() as $language) $languages[] = $language->getLanguageId();
            $ts = BackendUtility::getPagesTSconfig($site->getRootPageId())['mod.']['linkvalidator.'] ?? [];
            foreach ($ts['searchFields.'] ?? [] as $table => $names) {
                foreach (GeneralUtility::trimExplode(',', $names, true) as $field) {
                    if (isset($GLOBALS['TCA'][$table]['columns'][$field])) $fields[$table][$field] = true;
                }
            }
        }
        if (!$fields) throw new \RuntimeException('Configure native Linkvalidator search fields before connecting.');
        $excluded = [];
        foreach ($fields as $table => $columns) {
            foreach (array_keys($columns) as $field) $excluded[] = $table . ':' . $field;
            foreach ($GLOBALS['TCA'][$table]['columns'] as $field => $definition) {
                if (empty($definition['config']['authMode'])) continue;
                foreach ($definition['config']['items'] ?? [] as $item) {
                    $value = $item['value'] ?? $item[1] ?? null;
                    if (is_scalar($value) && $value !== '--div--') $allow[] = $table . ':' . $field . ':' . $value;
                }
            }
        }
        $pool = GeneralUtility::makeInstance(ConnectionPool::class);
        $username = '_t3ops_linkchecker';
        $existing = $pool->getConnectionForTable('be_users')->select(['uid', 'admin', 'description', 'password'], 'be_users', ['username' => $username, 'deleted' => 0])->fetchAssociative();
        if ($existing && ((int)$existing['admin'] !== 0 || $existing['description'] !== 'Managed by T3 Ops Link Checker')) throw new \RuntimeException('An unrelated backend account uses the reserved service name.');
        $group = $pool->getConnectionForTable('be_groups')->select(['uid', 'description'], 'be_groups', ['title' => 'T3 Ops Link Checker', 'deleted' => 0])->fetchAssociative();
        if ($group && $group['description'] !== 'Managed by T3 Ops Link Checker') throw new \RuntimeException('An unrelated backend group uses the reserved service name.');
        $groupId = $group ? (string)$group['uid'] : 'NEW_t3ops_links_group';
        $userId = $existing ? (string)$existing['uid'] : 'NEW_t3ops_links_user';
        $pageGroups = []; $ungrouped = [];
        if ($input->getOption('page-access')) {
            foreach ($pool->getConnectionForTable('pages')->select(['uid', 'perms_groupid', 'perms_everybody'], 'pages', ['deleted' => 0])->fetchAllAssociative() as $page) {
                try { $site = GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId((int)$page['uid']); }
                catch (\TYPO3\CMS\Core\Exception\SiteNotFoundException) { continue; }
                if (!in_array($site->getIdentifier(), $selected, true)) continue;
                if ((int)$page['perms_groupid'] > 0) $pageGroups[] = (int)$page['perms_groupid'];
                elseif (((int)$page['perms_everybody'] & 1) === 0) $ungrouped[] = (int)$page['uid'];
            }
        }
        $data = [
            'be_groups' => [$groupId => [
                'pid' => 0, 'title' => 'T3 Ops Link Checker', 'description' => 'Managed by T3 Ops Link Checker',
                'db_mountpoints' => implode(',', array_unique($mounts)), 'workspace_perms' => 1,
                'tables_select' => implode(',', array_unique(['pages', ...array_keys($fields)])),
                'tables_modify' => implode(',', array_keys($fields)), 'non_exclude_fields' => implode(',', $excluded),
                'allowed_languages' => implode(',', array_unique($languages)), 'explicit_allowdeny' => implode(',', array_unique($allow)),
            ]],
            'be_users' => [$userId => [
                'pid' => 0, 'username' => $username, 'realName' => 'T3 Ops Link Checker',
                'description' => 'Managed by T3 Ops Link Checker', 'admin' => 0, 'disable' => 0,
                'usergroup' => implode(',', array_unique([$groupId, ...$pageGroups])), 'workspace_perms' => 1,
                ...(!empty($existing['password']) ? [] : ['password' => 'T3!a' . bin2hex(random_bytes(48))]),
            ]],
        ];
        // Persist the group before assigning its numeric ID. TYPO3 can drop a
        // NEW placeholder from a comma-separated usergroup select without
        // reporting an error when existing page-editor groups are also present.
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start(['be_groups' => $data['be_groups']], []);
        $handler->process_datamap();
        if ($handler->errorLog) throw new \RuntimeException('TYPO3 refused service-group setup. Inspect the backend system log.');
        $createdGroup = $group ? (int)$groupId : (int)($handler->substNEWwithIDs[$groupId] ?? 0);
        if ($createdGroup < 1) throw new \RuntimeException('TYPO3 did not create the service group.');
        $data['be_users'][$userId]['usergroup'] = implode(',', array_unique([$createdGroup, ...$pageGroups]));
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start(['be_users' => $data['be_users']], []);
        $handler->process_datamap();
        if ($handler->errorLog) throw new \RuntimeException('TYPO3 refused service-account setup: ' . str_replace([$secret, (string)($data['be_users'][$userId]['password'] ?? '[unused]')], '[redacted]', implode('; ', $handler->errorLog)));
        $uid = $existing ? (int)$userId : (int)($handler->substNEWwithIDs[$userId] ?? 0);
        if ($uid < 1) throw new \RuntimeException('TYPO3 did not create the service account.');
        if ($ungrouped) {
            $changes = [];
            foreach ($ungrouped as $pageId) $changes[$pageId] = ['perms_groupid' => $createdGroup];
            $permissions = GeneralUtility::makeInstance(DataHandler::class);
            $permissions->start(['pages' => $changes], []);
            $permissions->process_datamap();
            if ($permissions->errorLog) throw new \RuntimeException('TYPO3 refused access to previously ungrouped pages. Inspect the backend system log.');
        }
        // This installation-only call uses the same writer as TYPO3's extension manager.
        // The normal release process already preserves these private instance settings.
        GeneralUtility::makeInstance(ExtensionConfiguration::class)->set('t3ops_linkchecker', [
            'secret' => $secret, 'backendUser' => $uid, 'backendUsername' => '_t3ops_linkchecker', 'sites' => implode(',', $selected), 'backendUrl' => $backendUrl,
            'selfAuthUsername' => $selfAuth[0] ?? '', 'selfAuthPassword' => $selfAuth[1] ?? '',
        ]);
        $user = GeneralUtility::makeInstance(Access::class)->authenticate();
        if (!in_array($createdGroup, array_map('intval', explode(',', $user->user['usergroup'])), true)) throw new \RuntimeException('TYPO3 did not retain the service-group membership. Review the account in TYPO3 before connecting.');
        foreach ($fields as $table => $columns) {
            if (!$user->check('tables_select', $table) || !$user->check('tables_modify', $table)) throw new \RuntimeException('TYPO3 did not retain the required table permissions for ' . $table . '. Review the dedicated service group before connecting.');
            foreach (array_keys($columns) as $field) {
                if (!empty($GLOBALS['TCA'][$table]['columns'][$field]['exclude']) && !$user->check('non_exclude_fields', $table . ':' . $field)) throw new \RuntimeException('TYPO3 did not retain access to ' . $table . ':' . $field . '. Review the dedicated service group before connecting.');
            }
        }
        $output->writeln(json_encode(['configured' => true, 'backendUser' => $uid, 'administrator' => false, 'sites' => $selected, 'tables' => array_keys($fields), 'pageEditorGroups' => array_values(array_unique($pageGroups)), 'previouslyUngroupedPages' => $ungrouped], JSON_THROW_ON_ERROR));
        return Command::SUCCESS;
    }
}
