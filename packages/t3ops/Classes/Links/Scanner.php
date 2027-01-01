<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Links;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\TypoScript\PageTsConfigFactory;
use TYPO3\CMS\Linkvalidator\LinkAnalyzer;
use TYPO3\CMS\Linkvalidator\Linktype\LinktypeRegistry;
use Webconsulting\T3ops\{Pairing, Worker};

final readonly class Scanner
{
    public function __construct(
        private Access $access,
        private RecordResolver $resolver,
        private Visibility $visibility,
        private VisibleFields $visible,
        private LinkAnalyzer $analyzer,
        private LinktypeRegistry $types,
        private LanguageServiceFactory $languages,
        private Pairing $pairing,
        private PageTsConfigFactory $config,
    ) {}

    public function scan(string $requestId): array
    {
        $GLOBALS['LANG'] ??= $this->languages->create('en');
        $sites = $coverage = $findings = [];
        $excludedFields = $excludedRecords = $closedSites = 0;
        foreach ($this->access->sites() as $site) {
            $id = $site->getIdentifier();
            $languages = array_map(static fn($language) => $language->getLanguageId(), $site->getLanguages());
            $pages = $this->visibility->pageIds($site);
            if (!$pages) {
                // The other sites still need their check.
                $coverage[] = $id . ': not checked, because none of its pages is public.';
                ++$closedSites;
                continue;
            }
            $sites[] = ['id' => $id, 'title' => mb_substr($site->getConfiguration()['websiteTitle'] ?? $id, 0, 255)];
            $ts = $this->pageConfig($site, $site->getRootPageId())['mod.']['linkvalidator.'] ?? [];
            $fields = $missing = [];
            foreach ($ts['searchFields.'] ?? [] as $table => $names) {
                if (!isset($GLOBALS['TCA'][$table])) {
                    // Linkvalidator lists redirects by default, also on a site without that extension.
                    continue;
                }
                foreach (GeneralUtility::trimExplode(',', $names, true) as $name) {
                    if (!isset($GLOBALS['TCA'][$table]['columns'][$name])) {
                        $missing[] = $table . '.' . $name;
                    } else {
                        $fields[$table][] = $name;
                    }
                }
            }
            $types = array_intersect(GeneralUtility::trimExplode(',', $ts['linktypes'] ?? '', true), $this->types->getIdentifiers());
            if (!$fields || !$types || count($sites) > 500) {
                throw new \RuntimeException('Cannot establish the site scope.', 422);
            }
            $this->analyzer->init($fields, $pages, $ts);
            $this->resolver->start($site);
            $excludedFields += count($missing);
            $excluded = $unopened = 0;
            foreach ($fields as $table => $names) {
                $language = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';
                foreach ($this->visibility->records($table, $pages) as $record) {
                    if ($language && (int)$record[$language] >= 0 && !in_array((int)$record[$language], $languages, true)) {
                        ++$excluded;
                        continue;
                    }
                    $shown = null;
                    foreach ($this->inspect($site, $table, $names, $record, $types) as $finding) {
                        if (!($shown ??= $this->visibility->shown($table, $record))) {
                            continue 2;
                        }
                        if ($finding['state'] === 'unopened') {
                            ++$unopened;
                            continue;
                        }
                        $findings[$finding['id']] = $finding;
                        if (count($findings) > 20000 || mb_strlen($finding['target']) > 4000) {
                            throw new \RuntimeException('Findings exceed snapshot limits.');
                        }
                    }
                }
            }
            $excludedRecords += $excluded;
            $scope = $id . ': visible public live records. Fields: ' . implode(', ', array_map(
                static fn($table, $names) => $table . ' (' . implode(', ', $names) . ')', array_keys($fields), $fields));
            $scope .= '. Link and rich text fields use exact tokens. Other fields require a configured TYPO3 parser.';
            $scope .= ' Native checks: ' . implode(', ', $types) . '. Languages: ' . implode(', ', $languages) . ' and shared records.';
            $scope .= ' Records in other languages: ' . $excluded . '.';
            if (!in_array('external', $types, true)) {
                $scope .= ' Links to other websites are not checked.';
            }
            if ($unopened) {
                $scope .= ' Record links with an existing record that could not be opened, because the website refuses its own server: ' . $unopened . '.';
            }
            if ($missing) {
                $scope .= ' Fields outside the installed schema: ' . implode(', ', $missing) . '.';
            }
            if (mb_strlen($scope) > 4000) {
                throw new \RuntimeException('Coverage exceeds snapshot limits.');
            }
            $coverage[] = $scope;
        }
        if (!$sites) {
            throw new \RuntimeException('No site is public.', 422);
        }
        $coverage[] = 'Record links use the source page configuration. Unverified detail routes and unsupported destinations need review.';
        $coverage[] = 'Email and telephone syntax only. No delivery test or call. No backend account or editor permissions used.';
        return ['schemaVersion' => 1, 'requestId' => $requestId, 'complete' => true, 'checkedAt' => gmdate('c'),
            'sites' => $sites, 'coverage' => $coverage, 'findings' => array_values($findings),
            'excludedFields' => $excludedFields, 'excludedRecords' => $excludedRecords, 'closedSites' => $closedSites];
    }

    private function pageConfig(Site $site, int $page): array
    {
        // We know the site already. Resolving it again writes the persistent rootline cache.
        $root = BackendUtility::BEgetRootLine($page);
        ksort($root);
        return $this->config->create($root, $site)->getPageTsConfigArray();
    }

    private function inspect(Site $site, string $table, array $names, array $record, array $types): iterable
    {
        // Only parse. getLinkStatistics() would delete and insert Linkvalidator rows.
        $links = [];
        // Core reads a key that a plain web address in a text does not have (LinkAnalyzer::analyzeTypoLinks) and
        // warns once per address: hundreds of log lines a night, and in Development the end of the scan.
        set_error_handler(static fn() => true, E_WARNING);
        try {
            $this->analyzer->analyzeRecord($links, $table, $names, $record);
        } finally {
            restore_error_handler();
        }
        $visible = $this->visible->getFields($table, $record);
        foreach ($names as $field) {
            if (!isset($visible[$field]) || empty($record[$field])) {
                continue;
            }
            $targets = $this->access->replaceable($table, $field, $record)
                ? LinkField::targets((string)$record[$field], $this->access->richText($table, $field, $record)) : [];
            $checked = [];
            foreach ($types as $key) {
                foreach ($links[$key] ?? [] as $entry) {
                    if ($entry['field'] !== $field) {
                        continue;
                    }
                    $url = (string)(($entry['pageAndAnchor'] ?? '') ?: $entry['substr']['tokenValue']);
                    if ($key === 'db' && ctype_digit($url) && preg_match('~^(?:t3://page\?uid=current\b[^#]*)?#~', (string)$record[$field])) {
                        // For a link within the page, TYPO3 reports the content element alone.
                        $url = 'current#c' . $url;
                    }
                    // Record handlers can point to pages too. The raw record URI is not a numeric page target.
                    if (LinkField::classify($url) === 'record') {
                        continue;
                    }
                    $matched = array_filter($targets, fn($target) => $this->matches($target, $url, $key));
                    $target = reset($matched) ?: $url;
                    $type = match ($key) { 'db' => 'page', 'file' => 'file', 'external' => 'external', default => 'unknown' };
                    $problem = $this->native($key, $url, $entry);
                    foreach ($matched ?: [$target] as $token) {
                        $checked[$token] = true;
                        if ($problem) {
                            $finding = $this->finding($site, $table, $record, $field, $token, $type, $problem);
                            $finding['replaceable'] = $finding['replaceable'] && (bool)$matched;
                            yield $finding;
                        }
                    }
                }
            }
            foreach ($targets as $target) {
                if (!$target || isset($checked[$target])) {
                    continue;
                }
                $type = LinkField::classify($target);
                $problem = $this->unmatched($site, $type, $target, $table, $record, $field, $types);
                if ($problem) {
                    yield $this->finding($site, $table, $record, $field, $target, $type, $problem);
                }
            }
        }
    }

    private function native(string $key, string $url, array $entry): ?array
    {
        if ($key === 'external' && preg_match(Worker::RELEASE_HOSTS, rtrim((string)parse_url($url, PHP_URL_HOST), '.'))) {
            return ['state' => 'review', 'reason' => 'Requests to this destination are disabled.'];
        }
        if ($key === 'db' && ($url === 'current' || str_starts_with($url, 'current#'))) {
            // TYPO3's own check would look for a page 0.
            $row = $entry['row'];
            $page = match ($entry['table']) { 'pages' => $row['l10n_parent'] ?: $row['uid'], 'tt_content' => $row['pid'], default => 0 };
            if (!$page) {
                // For example a news text: any detail page can show it, and the link stays on that page.
                return null;
            }
            $url = $page . substr($url, strlen('current'));
        }
        $validator = $this->types->getLinktype($key);
        if ($validator->checkLink($url, $entry, $this->analyzer)) {
            return null;
        }
        $reason = $this->nativeReason($key, $validator->getErrorParams() ?: []);
        return ['state' => 'broken', 'reason' => $reason];
    }

    private function unmatched(Site $site, string $type, string $target, string $table, array $record, string $field, array $types): ?array
    {
        if ($type === 'email') {
            $email = explode('?', preg_replace('/^mailto:/i', '', $target))[0];
            return filter_var(rawurldecode($email), FILTER_VALIDATE_EMAIL) ? null : ['state' => 'broken', 'reason' => 'Invalid email address.'];
        }
        if ($type === 'telephone') {
            return preg_match('/^tel:\+?[0-9(). -]{3,}(?:;ext=\d+)?$/iD', $target) ? null : ['state' => 'broken', 'reason' => 'Invalid telephone number.'];
        }
        $check = ['page' => 'db', 'file' => 'file', 'external' => 'external'][$type] ?? null;
        if ($check && !in_array($check, $types, true)) {
            // Not a finding: this site does not check that kind of link, and the coverage says so.
            return null;
        }
        parse_str((string)parse_url($target, PHP_URL_QUERY), $params);
        $uid = is_string($params['uid'] ?? null) ? $params['uid'] : '';
        $entry = ['table' => $table, 'row' => $record, 'field' => $field, 'substr' => ['recordRef' => 'pages:' . $uid]];
        if ($type === 'page') {
            return $this->native('db', $this->pageTarget($target), $entry);
        }
        if ($type === 'file' && $uid) {
            return $this->native('file', $target, $entry);
        }
        if ($type === 'external') {
            return $this->native('external', $target, $entry);
        }
        if ($type === 'record') {
            $handler = $params['identifier'] ?? '';
            if (!is_string($handler) || !preg_match('/^[\w.-]{1,255}$/D', $handler) || !ctype_digit($uid)) {
                return ['state' => 'broken', 'reason' => 'Missing handler or record identifier.'];
            }
            $page = $table === 'pages' ? ($record['l10n_parent'] ?: $record['uid']) : $record['pid'];
            $dest = $this->pageConfig($site, (int)$page)['TCEMAIN.']['linkHandler.'][$handler . '.']['configuration.']['table'] ?? '';
            if (isset($GLOBALS['TCA'][$dest]) && !$this->visibility->destination($dest, (int)$uid)) {
                return ['state' => 'broken', 'reason' => 'The destination record is unavailable.', 'handler' => $handler];
            }
            return $this->resolver->check($site, $table, $record, $handler, $target);
        }
        if ($type === 'file' && !str_starts_with($target, 't3://')) {
            // An old link such as "fileadmin/prices.pdf". TYPO3's own check skips it, and looking it up by path could write a file record.
            $path = rawurldecode((string)parse_url($target, PHP_URL_PATH));
            return file_exists(Environment::getPublicPath() . '/' . ltrim($path, '/')) ? null
                : ['state' => 'broken', 'reason' => $this->nativeReason('file', [])];
        }
        return ['state' => 'review', 'reason' => 'This destination has no enabled automatic check.'];
    }

    private function matches(string $target, string $native, string $nativeType): bool
    {
        $native = html_entity_decode($native, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($target === $native) return true;
        $type = LinkField::classify($target);
        if ($type === 'page') return $nativeType === 'db' && $this->pageTarget($target) === $native;
        if ($type === 'file' && $nativeType === 'file' && str_starts_with($target, 't3://')) {
            parse_str(parse_url($target, PHP_URL_QUERY) ?? '', $query);
            return is_string($query['uid'] ?? null) && in_array($native, [$query['uid'], 'file:' . $query['uid']], true);
        }
        return false;
    }

    /** Page and content element as TYPO3's check reads them. "12" and "c12" name an element; any other anchor is part of the text. */
    private function pageTarget(string $target): string
    {
        parse_str((string)parse_url($target, PHP_URL_QUERY), $query);
        $page = is_string($query['uid'] ?? null) && $query['uid'] !== '' ? $query['uid'] : (explode('#', $target)[0] ?: 'current');
        return $page . (preg_match('/^c?(\d+)$/D', (string)parse_url($target, PHP_URL_FRAGMENT), $anchor) ? '#c' . $anchor[1] : '');
    }

    private function nativeReason(string $type, array $error): string
    {
        $reason = match ($type) {
            'page', 'db' => 'The page or content anchor is missing, hidden or unavailable.',
            'file' => 'The file is missing or cannot be accessed.',
            default => 'The destination failed TYPO3’s link check. It may be unavailable or blocking automated requests.',
        };
        return $reason . (($error['errorType'] ?? '') === 'httpStatusCode' && is_numeric($error['errno'] ?? null) ? ' HTTP ' . (int)$error['errno'] . '.' : '');
    }

    private function finding(Site $site, string $table, array $record, string $field, string $target, string $type, array $problem): array
    {
        $pageId = $table === 'pages' ? (int)($record['l10n_parent'] ?: $record['uid']) : (int)$record['pid'];
        $languageField = $GLOBALS['TCA'][$table]['ctrl']['languageField'] ?? '';
        $language = $languageField ? (int)($record[$languageField] ?? 0) : -1;
        $handler = $problem['handler'] ?? null; $detail = $problem['detailPageId'] ?? null;
        $label = $table . ' #' . $record['uid'] . ' · Page ' . $pageId;
        // A site base may contain a language or site subpath. The backend has
        // its own configured base, including customized entry points.
        $backend = $this->pairing->backendUrl();
        $parts = parse_url($backend);
        $edit = $parts && ($parts['scheme'] ?? '') === 'https' && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment'])
            ? rtrim($backend, '/') . '/record/edit?' . http_build_query(['edit' => [$table => [$record['uid'] => 'edit']]]) : null;
        return [
            'id' => hash('sha256', json_encode([$site->getIdentifier(), $language, $table, $record['uid'], $field, $target, $handler, $detail, $pageId], JSON_THROW_ON_ERROR)),
            'site' => $site->getIdentifier(), 'siteTitle' => mb_substr($site->getConfiguration()['websiteTitle'] ?? $site->getIdentifier(), 0, 255), 'language' => $language,
            'type' => $type, 'state' => $problem['state'], 'target' => $target, 'title' => '', 'reason' => $problem['reason'],
            'suggestions' => ['Choose a replacement destination.', 'Open the record in TYPO3 and correct or remove the link.', 'If the destination works in your browser, run the check again.'],
            'source' => ['table' => $table, 'uid' => (int)$record['uid'], 'field' => $field, 'pageId' => $pageId, 'label' => $label, 'fingerprint' => hash('sha256', (string)$record[$field]), 'editUrl' => $edit],
            'handler' => $handler, 'detailPageId' => $detail, 'resolvedUrl' => $problem['resolvedUrl'] ?? null,
            'replaceable' => $this->access->replaceable($table, $field, $record) && in_array($type, ['page', 'file', 'external', 'email', 'telephone', 'record'], true),
        ];
    }
}
