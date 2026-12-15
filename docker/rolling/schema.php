<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;

// Compare required DDL on both web versions without applying it to the live database.
$loader = require getcwd() . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
$container = Bootstrap::init($loader);
$reader = $container->get(SqlReader::class);
$sql = $reader->getCreateTableStatementArray($reader->getTablesDefinitionString());
$changes = $container->get(SchemaMigrator::class)->getUpdateSuggestions($sql);
$checks = [];
foreach ($changes as $connection => $groups) {
    foreach ($groups as $kind => $statements) {
        foreach ($statements as $statement) {
            $checks[] = hash('sha256', $connection . ':' . $kind . ':' . $statement);
        }
    }
}
sort($checks);
echo json_encode($checks, JSON_THROW_ON_ERROR) . PHP_EOL;
