<?php
// Imports changelog-news.json (TYPO3 Core changelog 12.0-14.3, one entry = one news) through DataHandler
// into a new storage folder. Batches of 100, errorLog checked.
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
$entries = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$dh = GeneralUtility::makeInstance(DataHandler::class);
$dh->start(['pages' => ['NEW_folder' => ['pid' => 1, 'title' => 'News archive', 'doktype' => 254]]], []);
$dh->process_datamap();
$folder = (int)$dh->substNEWwithIDs['NEW_folder'];
printf("storage folder uid %d\n", $folder);
$created = 0; $errors = 0;
foreach (array_chunk($entries, 100) as $chunkNo => $chunk) {
    $data = ['tx_news_domain_model_news' => []];
    foreach ($chunk as $i => $e) {
        $data['tx_news_domain_model_news']['NEW_' . $chunkNo . '_' . $i] = [
            'pid' => $folder, 'title' => $e['title'], 'teaser' => $e['teaser'],
            'bodytext' => '<p>' . htmlspecialchars($e['body']) . '</p>', 'datetime' => time(),
            'author' => 'TYPO3 Core changelog ' . $e['version'],
        ];
    }
    $dh = GeneralUtility::makeInstance(DataHandler::class);
    $dh->start($data, []);
    $dh->process_datamap();
    $errors += count($dh->errorLog);
    $created += count(array_filter($dh->substNEWwithIDs, 'is_int'));
}
printf("created %d news, DataHandler errors: %d\n", $created, $errors);
