<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class Access
{
    public function config(): array { return $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['t3ops_linkchecker'] ?? []; }
    public function authenticate(): BackendUserAuthentication
    {
        $id = (int)($this->config()['backendUser'] ?? 0);
        $row = $id > 0 ? BackendUtility::getRecord('be_users', $id) : null;
        if (!$row || $row['admin'] || $row['disable'] || ($row['starttime'] && $row['starttime'] > time()) || ($row['endtime'] && $row['endtime'] <= time())) {
            throw new \RuntimeException('Configure an enabled, non-administrator TYPO3 service user.', 403);
        }
        if (isset($this->config()['backendUsername']) && $row['username'] !== $this->config()['backendUsername']) throw new \RuntimeException('The service-user identity changed after a database copy. Configure this installation again before checking or repairing links.', 403);
        $user = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $user->setBeUserByUid($id);
        $user->fetchGroupData();
        $user->setWorkspace(0);
        if ($user->workspace !== 0) throw new \RuntimeException('The connector requires explicit live-workspace permission.', 403);
        $GLOBALS['BE_USER'] = $user;
        $GLOBALS['LANG'] = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Localization\LanguageServiceFactory::class)->createFromUserPreferences($user);
        return $user;
    }
    public function sites(): array
    {
        $allowed = GeneralUtility::trimExplode(',', (string)($this->config()['sites'] ?? ''), true);
        $sites = GeneralUtility::makeInstance(SiteFinder::class)->getAllSites();
        $selected = array_filter($sites, static fn($site): bool => in_array($site->getIdentifier(), $allowed, true));
        if (!$selected) throw new \RuntimeException('Configure at least one TYPO3 site identifier for link checking.', 403);
        return array_values($selected);
    }
    public function record(string $table, int $uid, string $field, bool $write = false): array
    {
        $config = $GLOBALS['TCA'][$table]['columns'][$field]['config'] ?? null;
        if (!$config || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field)) throw new \RuntimeException('Unknown content field.', 403);
        $row = BackendUtility::getRecord($table, $uid);
        if (!$row || (int)($row['t3ver_wsid'] ?? 0) !== 0 || (int)($row['t3ver_state'] ?? 0) > 0) throw new \RuntimeException('The record is no longer in the checked workspace.', 409);
        $config = $this->fieldConfiguration($table, $field, $row);
        $pageId = $table === 'pages' ? $uid : (int)$row['pid'];
        $site = GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId($pageId);
        if (!in_array($site->getIdentifier(), array_map(static fn($site) => $site->getIdentifier(), $this->sites()), true)) throw new \RuntimeException('The record belongs to a different site.', 403);
        $user = $GLOBALS['BE_USER'];
        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? null;
        if ($languageField && !$user->checkLanguageAccess((int)($row[$languageField] ?? 0))) throw new \RuntimeException('The service user cannot access this record language.', 403);
        if (!empty($GLOBALS['TCA'][$table]['columns'][$field]['exclude']) && !$user->check('non_exclude_fields', $table . ':' . $field)) throw new \RuntimeException('The service user cannot access this field.', 403);
        $page = BackendUtility::getRecord('pages', $pageId);
        if (!$page || !$user->isInWebMount($pageId) || !$user->doesUserHaveAccess($page, $write ? ($table === 'pages' ? 2 : 16) : 1) || !$user->check($write ? 'tables_modify' : 'tables_select', $table)) throw new \RuntimeException('The service user cannot access this record.', 403);
        if ($write && !(method_exists($user, 'checkRecordEditAccess') ? $user->checkRecordEditAccess($table, $row)->isAllowed : $user->recordEditAccessInternals($table, $row))) throw new \RuntimeException('The service user cannot edit this record type. Check its allowed content types, languages and record locks in TYPO3.', 403);
        if ($write && !empty($config['behaviour']['allowLanguageSynchronization'])) {
            $state = json_decode((string)($row['l10n_state'] ?? '{}'), true) ?: [];
            if (isset($state[$field]) && $state[$field] !== 'custom') throw new \RuntimeException('This field inherits another language. Edit its source in TYPO3.', 422);
            $parent = $GLOBALS['TCA'][$table]['ctrl']['transOrigPointerField'] ?? null;
            if ($parent) {
                $query = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Database\ConnectionPool::class)->getQueryBuilderForTable($table);
                $dependent = $query->select('uid')->from($table)->where($query->expr()->eq($parent, $query->createNamedParameter($uid)))->executeQuery()->fetchOne();
                if ($dependent) throw new \RuntimeException('This record has linked translations. Edit it in TYPO3 to review their synchronization together.', 422);
            }
        }
        return $row;
    }
    public function fieldConfiguration(string $table, string $field, array $record): array
    {
        $type = BackendUtility::getTCAtypeValue($table, $record);
        return array_replace_recursive($GLOBALS['TCA'][$table]['columns'][$field]['config'] ?? [], $GLOBALS['TCA'][$table]['types'][$type]['columnsOverrides'][$field]['config'] ?? []);
    }
    public function richText(string $table, string $field, array $record): bool
    {
        return (bool)($this->fieldConfiguration($table, $field, $record)['enableRichtext'] ?? false);
    }
    public function replaceable(string $table, string $field, array $record): bool
    {
        $config = $this->fieldConfiguration($table, $field, $record);
        return $this->richText($table, $field, $record) || ($config['type'] ?? '') === 'link' || ($config['renderType'] ?? '') === 'inputLink';
    }
}
