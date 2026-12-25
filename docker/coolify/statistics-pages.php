<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

// Only published page paths may reach Matomo. Never derive new reporting
// dimensions from arbitrary request paths, record details or search terms.
$loader = require dirname(__DIR__, 2) . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($loader);
$sites = [];
foreach (GeneralUtility::makeInstance(SiteFinder::class)->getAllSites() as $site) {
    if (in_array('webconsulting/lab-statistics', $site->getConfiguration()['dependencies'] ?? [], true)) {
        $sites[$site->getRootPageId()] = $site;
    }
}
$db = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('pages');
$rows = $db->fetchAllAssociativeIndexed('SELECT uid, pid, l10n_parent, sys_language_uid, slug, doktype
    FROM pages WHERE deleted=0 AND hidden=0 AND t3ver_wsid=0 AND fe_group IN (\'\', \'0\')
    AND starttime<=? AND (endtime=0 OR endtime>?)', [time(), time()]);
$paths = [];
foreach ($rows as $uid => $row) {
    if ((int)$row['doktype'] !== 1) {
        continue;
    }
    $root = (int)$row['l10n_parent'] ?: (int)$uid;
    $seen = [];
    while (isset($rows[$root]) && !isset($sites[$root]) && !isset($seen[$root])) {
        $seen[$root] = true;
        $root = (int)$rows[$root]['pid'];
    }
    if (!isset($sites[$root], $rows[$root])) {
        continue;
    }
    foreach ($sites[$root]->getLanguages() as $language) {
        if ($language->getLanguageId() !== (int)$row['sys_language_uid']) {
            continue;
        }
        $path = rtrim($language->getBase()->getPath(), '/') . '/' . trim($row['slug'], '/');
        $path = rtrim($path, '/') . '/';
        if (preg_match('~^/(?:[a-z0-9_-]+/)*$~D', $path)
            && !preg_match('~/(?:typo3|login|logout|account|profile|workos|oauth|callback|reset-password|search|suche|find|privacy|404)/~', $path)) {
            $paths[$path] = true;
        }
    }
}
echo json_encode($paths, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
