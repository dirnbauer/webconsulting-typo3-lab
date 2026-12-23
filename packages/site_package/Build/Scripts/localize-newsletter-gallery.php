<?php

declare(strict_types=1);

/**
 * After content:translate, point the four sets of gallery references at their
 * own screenshots. Run inside TYPO3 with --apply, without it this is a dry run.
 * Existing localized reference IDs, descriptions and gallery ordering survive.
 */

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

$loader = require dirname(__DIR__, 4) . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(1, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
$container = Bootstrap::init($loader);
$apply = in_array('--apply', $argv, true);
if ($apply && Environment::getContext()->isProduction() && !in_array('--allow-production', $argv, true)) {
    throw new RuntimeException('Production publishing requires --allow-production.');
}
$directory = '/user_upload/developer-tools/newsletter/';
$source = dirname(__DIR__, 2) . '/Resources/Public/Images/DeveloperTools/newsletter/';
$languages = ['en', 'de', 'zh', 'hu'];
$page = Yaml::parseFile(dirname(__DIR__, 2) . '/Resources/Private/Data/Content/features/newsletter/10-newsletter.yaml');
$gallery = array_column($page['blocks'], null, 'id')['gallery'];
$alts = array_column($gallery['items'], 'alt', 'file');
$db = $container->get(ConnectionPool::class)->getConnectionForTable('sys_file_reference');
$rows = $db->fetchAllAssociative(<<<'SQL'
    SELECT r.uid, r.sys_language_uid, r.uid_local, r.alternative, f.identifier
    FROM sys_file_reference r
    INNER JOIN sys_file_reference original
        ON original.uid = CASE WHEN r.sys_language_uid = 0 THEN r.uid ELSE r.l10n_parent END
    INNER JOIN sys_file f ON f.uid = original.uid_local
    WHERE r.pid = 12160 AND r.tablenames = 'gallery_items' AND r.fieldname = 'image'
        AND r.deleted = 0 AND r.t3ver_wsid = 0 AND original.deleted = 0 AND f.storage = 1
    SQL);

$plan = [];
foreach ($rows as $row) {
    $lang = $languages[(int)$row['sys_language_uid']] ?? null;
    $name = basename($row['identifier']);
    if ($lang === null || $row['identifier'] !== $directory . $name || !isset($alts['newsletter/' . $name][$lang])) {
        continue;
    }
    $path = ($lang === 'en' ? '' : $lang . '/') . $name;
    if (isset($plan[$path]) || !is_file($source . $path)) {
        throw new RuntimeException('Missing or duplicate newsletter screenshot: ' . $path);
    }
    $plan[$path] = $row + ['alt' => $alts['newsletter/' . $name][$lang]];
}
if (count($plan) !== count($alts) * count($languages)) {
    throw new RuntimeException('Incomplete newsletter gallery. Seed and translate page 12160 first.');
}

if ($apply) {
    Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
    $GLOBALS['LANG'] = $container->get(LanguageServiceFactory::class)->createFromUserPreferences($GLOBALS['BE_USER']);
    Bootstrap::initializeBackendAuthentication();
    $GLOBALS['BE_USER']->setTemporaryWorkspace(0);
}
$storage = $container->get(StorageRepository::class)->findByUid(1);
$folder = $storage->getFolder($directory);
$files = 0;
$changes = [];
foreach ($plan as $path => $row) {
    $file = $storage->hasFile($directory . $path) ? $storage->getFile($directory . $path) : null;
    if ($file === null || $file->getSha1() !== sha1_file($source . $path)) {
        ++$files;
        if ($apply) {
            if ($file === null) {
                $language = dirname($path);
                $target = $language === '.' ? $folder : ($folder->hasFolder($language) ? $folder->getSubfolder($language) : $folder->createFolder($language));
                $file = $storage->addFile($source . $path, $target, basename($path), DuplicationBehavior::CANCEL, false);
            } else {
                $file->setContents((string)file_get_contents($source . $path));
            }
        }
    }
    if ($file === null || $file->getUid() !== (int)$row['uid_local']) {
        $changes[(int)$row['uid']]['uid_local'] = $file?->getUid();
    }
    if ($row['alt'] !== $row['alternative']) {
        $changes[(int)$row['uid']]['alternative'] = $row['alt'];
    }
}
if ($apply && $changes !== []) {
    $handler = GeneralUtility::makeInstance(DataHandler::class);
    $handler->start(['sys_file_reference' => $changes], []);
    $handler->process_datamap();
    if ($handler->errorLog !== []) {
        throw new RuntimeException(implode("\n", $handler->errorLog));
    }
}
printf("%s: %d screenshots checked, %d files and %d references changed.\n", $apply ? 'Applied' : 'Dry run', count($plan), $files, count($changes));
