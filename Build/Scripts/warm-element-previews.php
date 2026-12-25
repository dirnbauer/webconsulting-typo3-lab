<?php

// Compatibility entry point for the public element library warmer.
// php -d memory_limit=3G Build/Scripts/warm-element-previews.php --site=desiderio

declare(strict_types=1);

use TYPO3\CMS\Core\Console\CommandApplication;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;

$projectRoot = dirname(__DIR__, 2);
$classLoader = require $projectRoot . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(1, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
$container = Bootstrap::init($classLoader, true);

$_SERVER['argv'] = array_merge(['typo3', 'desiderio:library:warm'], array_slice($_SERVER['argv'] ?? [], 1));
$_SERVER['argc'] = count($_SERVER['argv']);
$container->get(CommandApplication::class)->run();
