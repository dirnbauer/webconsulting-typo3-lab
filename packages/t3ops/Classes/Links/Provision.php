<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class Provision
{
    private const USER = '_t3ops_repair';
    private const MARK = 'Managed by T3 Ops Link Repair';

    /** Without the repair permission the account has no purpose. It stays, disabled, for the change history. */
    public function disable(): void
    {
        GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('be_users')
            ->update('be_users', ['disable' => 1], ['username' => self::USER, 'description' => self::MARK]);
    }

    public function create(): int
    {
        Bootstrap::initializeBackendAuthentication();
        $fields = []; $mounts = []; $languages = []; $allow = [];
        foreach (GeneralUtility::makeInstance(SiteFinder::class)->getAllSites() as $site) {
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
        $username = self::USER;
        $existing = $this->find('be_users', 'username', $username, ['uid', 'admin', 'description', 'password']);
        if ($existing && ((int)$existing['admin'] !== 0 || $existing['description'] !== self::MARK)) throw new \RuntimeException('An unrelated backend account uses the reserved service name.');
        $group = $this->find('be_groups', 'title', 'T3 Ops Link Repair', ['uid', 'description']);
        if ($group && $group['description'] !== self::MARK) throw new \RuntimeException('An unrelated backend group uses the reserved service name.');
        $groupId = $group ? (string)$group['uid'] : 'NEW_t3ops_links_group';
        $userId = $existing ? (string)$existing['uid'] : 'NEW_t3ops_links_user';
        $data = [
            'be_groups' => [$groupId => [
                'pid' => 0, 'title' => 'T3 Ops Link Repair', 'description' => self::MARK,
                'db_mountpoints' => implode(',', array_unique($mounts)), 'workspace_perms' => 1,
                'tables_select' => implode(',', array_unique(['pages', ...array_keys($fields)])),
                'tables_modify' => implode(',', array_keys($fields)), 'non_exclude_fields' => implode(',', $excluded),
                'allowed_languages' => implode(',', array_unique($languages)), 'explicit_allowdeny' => implode(',', array_unique($allow)),
            ]],
            'be_users' => [$userId => [
                'pid' => 0, 'username' => $username, 'realName' => 'T3 Ops Link Repair',
                'description' => self::MARK, 'admin' => 0, 'disable' => 0,
                'usergroup' => $groupId, 'workspace_perms' => 1,
                ...(!empty($existing['password']) ? [] : ['password' => 'T3!a' . bin2hex(random_bytes(48))]),
            ]],
        ];
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start(['be_groups' => $data['be_groups']], []);
        $handler->process_datamap();
        if ($handler->errorLog) throw new \RuntimeException('TYPO3 refused service-group setup. Inspect the backend system log.');
        $createdGroup = $group ? (int)$groupId : (int)($handler->substNEWwithIDs[$groupId] ?? 0);
        if ($createdGroup < 1) throw new \RuntimeException('TYPO3 did not create the service group.');
        // Pages belong to the editors' groups. Without them the account could read the links but not correct a single one.
        // It has a random password, so nobody can sign in with these rights.
        $pages = $pool->getQueryBuilderForTable('pages');
        $owners = $pages->select('perms_groupid')->distinct()->from('pages')->where($pages->expr()->gt('perms_groupid', 0))
            ->orderBy('perms_groupid')->executeQuery()->fetchFirstColumn();
        $data['be_users'][$userId]['usergroup'] = implode(',', array_unique([$createdGroup, ...$owners]));
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start(['be_users' => $data['be_users']], []);
        $handler->process_datamap();
        if ($handler->errorLog) throw new \RuntimeException('TYPO3 refused service-account setup.');
        $uid = $existing ? (int)$userId : (int)($handler->substNEWwithIDs[$userId] ?? 0);
        if ($uid < 1) throw new \RuntimeException('TYPO3 did not create the service account.');
        return $uid;
    }
    /** Disabled records count too, or pairing again would create a second account. */
    private function find(string $table, string $field, string $value, array $columns): array|false
    {
        $query = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($table);
        $query->getRestrictions()->removeAll()->add(new DeletedRestriction());
        return $query->select(...$columns)->from($table)->where($query->expr()->eq($field, $query->createNamedParameter($value)))
            ->orderBy('uid')->executeQuery()->fetchAssociative();
    }
}
