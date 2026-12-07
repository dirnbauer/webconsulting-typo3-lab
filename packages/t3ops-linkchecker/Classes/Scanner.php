<?php
declare(strict_types=1);
namespace Webconsulting\T3opsLinkchecker;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Linkvalidator\LinkAnalyzer;
use TYPO3\CMS\Linkvalidator\Linktype\LinktypeRegistry;

final class Scanner
{
    public function __construct(private readonly Access $access, private readonly ConnectionPool $pool, private readonly RecordResolver $resolver) {}

    public function scan(string $requestId): array
    {
        $this->access->authenticate();
        $findings = []; $sites = []; $coverage = [];
        foreach ($this->access->sites() as $site) {
            $siteId = $site->getIdentifier();
            $languageIds = array_map(static fn($language): int => $language->getLanguageId(), $site->getLanguages());
            $unconfiguredLanguages = 0;
            $sites[] = ['id' => $siteId, 'title' => $site->getConfiguration()['websiteTitle'] ?? $siteId];
            $pageIds = $this->pageIds((int)$site->getRootPageId(), $siteId);
            $ts = BackendUtility::getPagesTSconfig($site->getRootPageId())['mod.']['linkvalidator.'] ?? [];
            $fields = []; $unavailableFields = [];
            foreach ($ts['searchFields.'] ?? [] as $table => $names) {
                // Core's default scope also names optional extensions (for
                // example Redirects). Their absent TCA is not a permission error.
                if (!isset($GLOBALS['TCA'][$table])) { $unavailableFields[] = $table; continue; }
                if (!$GLOBALS['BE_USER']->check('tables_select', $table)) throw new \RuntimeException('The service user cannot read ' . $table . '. Grant read access in TYPO3 or remove this table from Linkvalidator’s configured scope.');
                foreach (GeneralUtility::trimExplode(',', $names, true) as $field) {
                    if (!isset($GLOBALS['TCA'][$table]['columns'][$field])) { $unavailableFields[] = $table . '.' . $field; continue; }
                    $fields[$table][] = $field;
                }
            }
            if (!$fields || !$pageIds) throw new \RuntimeException('No readable pages or linkvalidator search fields configured for ' . $siteId . '.');
            $types = array_values(array_intersect(GeneralUtility::trimExplode(',', (string)($ts['linktypes'] ?? 'db,file,external'), true), GeneralUtility::makeInstance(LinktypeRegistry::class)->getIdentifiers()));
            if (!$types) throw new \RuntimeException('Enable at least one native linkvalidator link type.');
            $analyzer = GeneralUtility::makeInstance(LinkAnalyzer::class);
            $analyzer->init($fields, $pageIds, $ts);
            $analyzer->getLinkStatistics($types, false);
            $native = $this->nativeFindings($pageIds, $types);
            $byField = [];
            foreach ($native as $broken) $byField[$broken['table_name'] . ':' . $broken['record_uid'] . ':' . $broken['field']][] = $broken;
            foreach ($fields as $table => $names) {
                foreach (array_chunk($pageIds, 500) as $chunk) {
                    $qb = $this->pool->getQueryBuilderForTable($table);
                    $records = $qb->select('*')->from($table)->where($qb->expr()->in($table === 'pages' ? 'uid' : 'pid', $qb->createNamedParameter($chunk, \Doctrine\DBAL\ArrayParameterType::INTEGER)))->executeQuery()->fetchAllAssociative();
                    foreach ($records as $record) {
                        if ((int)($record['t3ver_wsid'] ?? 0) !== 0 || (int)($record['t3ver_state'] ?? 0) > 0) continue;
                        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? null;
                        if ($languageField && (int)$record[$languageField] >= 0 && !in_array((int)$record[$languageField], $languageIds, true)) { ++$unconfiguredLanguages; continue; }
                        $pageId = $table === 'pages' ? (int)$record['uid'] : (int)$record['pid'];
                        // Nested TYPO3 sites belong to their own configuration.
                        if (GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId($pageId)->getIdentifier() !== $siteId) continue;
                        foreach ($names as $field) {
                            $this->access->record($table, (int)$record['uid'], $field);
                            $value = (string)$record[$field];
                            $targets = $this->access->replaceable($table, $field, $record) ? LinkField::targets($value, $this->access->richText($table, $field, $record)) : [];
                            $nativeRows = $byField[$table . ':' . $record['uid'] . ':' . $field] ?? [];
                            $matchedNative = [];
                            foreach ($targets as $target) {
                                $type = LinkField::classify($target);
                                $problem = null;
                                foreach ($nativeRows as $index => $broken) {
                                    if ($this->matches($target, (string)$broken['url'], (string)$broken['link_type'])) {
                                        $problem ??= ['state' => 'broken', 'reason' => $this->nativeReason($type, $broken), 'handler' => null, 'detailPageId' => null, 'resolvedUrl' => null];
                                        $matchedNative[$index] = true;
                                        // Older Linkvalidator versions keep one row per
                                        // occurrence. Every matching row belongs to this
                                        // destination, not to an extra unmapped finding.
                                    }
                                }
                                if ($type === 'record') $problem = $this->resolver->check($site, $pageId, $table, $record, $field, $target);
                                elseif ($type === 'email') {
                                    $email = explode('?', preg_replace('/^mailto:/i', '', $target))[0];
                                    if (!filter_var(rawurldecode($email), FILTER_VALIDATE_EMAIL)) $problem = ['state' => 'broken', 'reason' => 'This email address has invalid syntax. No email was sent.'];
                                } elseif ($type === 'telephone' && !preg_match('/^tel:\+?[0-9(). -]{3,}(?:;ext=\d+)?$/i', $target)) $problem = ['state' => 'broken', 'reason' => 'This telephone link has invalid syntax. No call was made.'];
                                elseif (in_array($type, ['folder', 'unknown'], true) && !$problem) $problem = ['state' => 'review', 'reason' => 'This link type has no confirmed check in this installation. Open it in TYPO3 to verify the destination.'];
                                if ($problem) $findings[] = $this->finding($site, $table, $record, $field, $target, $type, $problem);
                            }
                            // Native findings that could not be mapped to an exact token remain
                            // visible, but are deliberately excluded from automated replacement.
                            foreach ($nativeRows as $index => $broken) if (!isset($matchedNative[$index])) {
                                $finding = $this->finding($site, $table, $record, $field, (string)$broken['url'], $broken['link_type'] === 'db' ? 'page' : ($broken['link_type'] === 'file' ? 'file' : 'external'), ['state' => 'broken', 'reason' => $this->nativeReason($broken['link_type'], $broken)]);
                                $finding['replaceable'] = false; $findings[] = $finding;
                            }
                            if (count($findings) > 20000) throw new \RuntimeException('More than 20,000 findings. Split the configured site scope before checking again.');
                        }
                    }
                }
            }
            $scope = $siteId . ': visible live-workspace content; ' . implode(', ', array_map(static fn($table, $names) => $table . ' (' . implode(', ', $names) . ')', array_keys($fields), $fields)) . '. Native checkers: ' . implode(', ', $types) . '. Configured language IDs: ' . implode(', ', $languageIds) . '; shared records are included.';
            if ($unconfiguredLanguages) $scope .= ' ' . $unconfiguredLanguages . ' records use a language that is not configured here. Restore that language in site settings or review the records in TYPO3 before checking it.';
            if ($unavailableFields) $scope .= ' Fields from unavailable extensions or older configuration are outside the installed content schema and were excluded: ' . implode(', ', $unavailableFields) . '.';
            $coverage[] = $scope;
        }
        $coverage[] = 'Record links use the original page, site, language and handler through TYPO3’s frontend link builder. Unresolved routes remain Needs review.';
        $coverage[] = 'Email and telephone syntax only; no mailbox delivery or telephone reachability test. Unsupported fields and folders need manual review.';
        $deduplicated = []; foreach ($findings as $finding) $deduplicated[$finding['id']] = $finding;
        return ['schemaVersion' => 1, 'requestId' => $requestId, 'complete' => true, 'checkedAt' => gmdate('c'), 'sites' => $sites, 'coverage' => $coverage, 'findings' => array_values($deduplicated)];
    }

    private function pageIds(int $root, string $siteId): array
    {
        $ids = []; $queue = [$root];
        while ($queue) {
            $id = array_shift($queue); if (isset($ids[$id])) continue;
            $page = BackendUtility::getRecord('pages', $id);
            if (!$page || !empty($page['hidden'])) continue;
            if (GeneralUtility::makeInstance(SiteFinder::class)->getSiteByPageId($id)->getIdentifier() !== $siteId) continue;
            if (!$GLOBALS['BE_USER']->isInWebMount($id) || !$GLOBALS['BE_USER']->doesUserHaveAccess($page, 1)) throw new \RuntimeException('The service user cannot read the whole configured site.');
            $ids[$id] = $id;
            if (count($ids) > 50000) throw new \RuntimeException('Site exceeds the 50,000-page scan bound.');
            $qb = $this->pool->getQueryBuilderForTable('pages');
            $children = $qb->select('uid')->from('pages')->where($qb->expr()->eq('pid', $qb->createNamedParameter($id)))->executeQuery()->fetchFirstColumn();
            array_push($queue, ...array_map('intval', $children));
        }
        return array_values($ids);
    }

    private function matches(string $target, string $native, string $nativeType): bool
    {
        $native = html_entity_decode($native, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($target === $native) return true;
        if (str_starts_with($target, 't3://')) {
            $expected = match (LinkField::classify($target)) { 'page' => 'db', 'file' => 'file', default => null };
            if ($expected !== $nativeType) return false;
            parse_str(parse_url($target, PHP_URL_QUERY) ?? '', $query);
            if ($expected === 'file' && isset($query['uid'])) return 'file:' . $query['uid'] === $native || (string)$query['uid'] === $native;
            return isset($query['uid']) && ((string)$query['uid'] . (parse_url($target, PHP_URL_FRAGMENT) ? '#' . parse_url($target, PHP_URL_FRAGMENT) : '')) === $native;
        }
        return false;
    }

    private function nativeFindings(array $pageIds, array $types): array
    {
        // The backend repository filters findings by *edit* permission. A
        // read-only scan must not silently lose broken links through that
        // filter. Read native results, then apply Access to every source field.
        $rows = [];
        foreach (array_chunk($pageIds, 500) as $chunk) {
            $query = $this->pool->getQueryBuilderForTable('tx_linkvalidator_link');
            $rows = array_merge($rows, $query->select('*')->from('tx_linkvalidator_link')->where(
                $query->expr()->in('link_type', $query->createNamedParameter($types, \Doctrine\DBAL\ArrayParameterType::STRING)),
                $query->expr()->or(
                    $query->expr()->in('record_pid', $query->createNamedParameter($chunk, \Doctrine\DBAL\ArrayParameterType::INTEGER)),
                    $query->expr()->and($query->expr()->eq('table_name', $query->createNamedParameter('pages')), $query->expr()->in('record_uid', $query->createNamedParameter($chunk, \Doctrine\DBAL\ArrayParameterType::INTEGER)))
                )
            )->executeQuery()->fetchAllAssociative());
        }
        return $rows;
    }

    private function nativeReason(string $type, array $broken): string
    {
        $response = is_array($broken['url_response']) ? $broken['url_response'] : (json_decode((string)$broken['url_response'], true) ?: []);
        $error = $response['errorParams'] ?? [];
        $reason = match ($type) {
            'page', 'db' => 'The page or content anchor is missing, hidden or unavailable.',
            'file' => 'The file is missing or cannot be accessed.',
            default => 'The destination failed TYPO3’s link check. It may be unavailable or blocking automated requests.',
        };
        return $reason . (($error['errorType'] ?? '') === 'httpStatusCode' && is_numeric($error['errno'] ?? null) ? ' HTTP ' . (int)$error['errno'] . '.' : '');
    }

    private function finding($site, string $table, array $record, string $field, string $target, string $type, array $problem): array
    {
        $pageId = $table === 'pages' ? (int)$record['uid'] : (int)$record['pid'];
        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';
        $language = $languageField ? (int)($record[$languageField] ?? 0) : -1;
        $handler = $problem['handler'] ?? null; $detail = $problem['detailPageId'] ?? null;
        $label = (string)BackendUtility::getRecordTitle($table, $record);
        // A site base may contain a language or site subpath. The backend has
        // its own configured base, including customized entry points.
        $backend = (string)($this->access->config()['backendUrl'] ?? '');
        $parts = parse_url($backend);
        $edit = $parts && ($parts['scheme'] ?? '') === 'https' && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment'])
            ? rtrim($backend, '/') . '/record/edit?' . http_build_query(['edit' => [$table => [$record['uid'] => 'edit']]]) : null;
        return [
            'id' => hash('sha256', json_encode([$site->getIdentifier(), $language, $table, $record['uid'], $field, $target, $handler, $detail, $pageId], JSON_THROW_ON_ERROR)),
            'site' => $site->getIdentifier(), 'siteTitle' => $site->getConfiguration()['websiteTitle'] ?? $site->getIdentifier(), 'language' => $language,
            'type' => $type, 'state' => $problem['state'], 'target' => $target, 'title' => '', 'reason' => $problem['reason'],
            'suggestions' => ['Choose a replacement destination.', 'Open the record in TYPO3 and correct or remove the link.', 'If the destination works in your browser, run the check again.'],
            'source' => ['table' => $table, 'uid' => (int)$record['uid'], 'field' => $field, 'pageId' => $pageId, 'label' => $label ?: $table . ' #' . $record['uid'], 'fingerprint' => hash('sha256', (string)$record[$field]), 'editUrl' => $edit],
            'handler' => $handler, 'detailPageId' => $detail, 'resolvedUrl' => $problem['resolvedUrl'] ?? null,
            'replaceable' => $this->access->replaceable($table, $field, $record) && in_array($type, ['page', 'file', 'external', 'email', 'telephone', 'record'], true),
        ];
    }
}
