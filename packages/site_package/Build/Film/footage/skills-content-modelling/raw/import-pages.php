<?php
// Imports cities.csv as a page tree (country > region > city) through DataHandler,
// as the typo3-datahandler skill prescribes: datamap with NEW ids, a real CLI backend user,
// errorLog checked, substNEWwithIDs mapped. One DataHandler instance per country.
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

[$script, $file, $parent] = $argv + [null, 'cities.csv', '1'];
$handle = fopen($file, 'r');
$header = fgetcsv($handle, escape: '');
$tree = [];
$rows = 0;
while (($line = fgetcsv($handle, escape: '')) !== false) {
    $row = array_combine($header, $line);
    $tree[$row['country']][$row['region'] !== '' ? $row['region'] : '(no region)'][] = $row;
    $rows++;
}
printf("read %d rows from %s\n", $rows, $file);

$created = ['pages' => 0];
$errors = 0;
foreach ($tree as $country => $regions) {
    $data = ['pages' => []];
    $c = 'NEW_c_' . md5($country);
    $data['pages'][$c] = ['pid' => (int)$parent, 'title' => $country, 'hidden' => 0];
    foreach ($regions as $region => $cities) {
        $r = 'NEW_r_' . md5($country . $region);
        $data['pages'][$r] = ['pid' => $c, 'title' => $region, 'hidden' => 0];
        foreach ($cities as $city) {
            $data['pages']['NEW_p_' . $city['geonameid']] = [
                'pid' => $r,
                'title' => $city['city'],
                'abstract' => sprintf('%s, %s (GeoNames %s)', $region, $country, $city['geonameid']),
                'hidden' => 0,
            ];
        }
    }
    $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
    $dataHandler->start($data, []);
    $dataHandler->process_datamap();
    $errors += count($dataHandler->errorLog);
    foreach ($dataHandler->errorLog as $message) {
        echo "  error: $message\n";
    }
    $new = count(array_filter($dataHandler->substNEWwithIDs, 'is_int'));
    $created['pages'] += $new;
    printf("%-12s %3d pages (country uid %d)\n", $country, $new, $dataHandler->substNEWwithIDs[$c] ?? 0);
}
printf("created %d pages, DataHandler errors: %d\n", $created['pages'], $errors);
