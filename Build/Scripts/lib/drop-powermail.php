<?php

declare(strict_types=1);

/*
 * install.sh uses the same public dependencies as CI when there is no
 * in2code Early Access token. Also remove site sets requiring those packages
 * so TYPO3 can render the sites in this copy.
 *
 * Usage: php Build/Scripts/lib/drop-powermail.php [<checkout root>]
 */

namespace Webconsulting\Lab\Build;

require_once dirname(__DIR__) . '/ci-drop-private-packages.php';

const PRIVATE_SETS = [
    'webconsulting/desiderio-powermail',
    'webconsulting/desiderio-conditions',
    'webconsulting/powermail-studio',
    'webconsulting/desiderio-members',
    'webconsulting/site-package-members',
    'webconsulting/site-package-newsletter',
    'in2code/femanager',
];

$root = rtrim($argv[1] ?? (getcwd() ?: '.'), '/');
$result = CiDropPrivatePackages::drop(
    (string)file_get_contents($root . '/composer.json'),
    (string)file_get_contents($root . '/composer.lock'),
);
file_put_contents($root . '/composer.json', $result['composerJson']);
file_put_contents($root . '/composer.lock', $result['composerLock']);

foreach (glob($root . '/config/sites/*/config.yaml') ?: [] as $siteConfig) {
    $lines = file($siteConfig);
    if ($lines === false) {
        continue;
    }
    $kept = [];
    foreach ($lines as $line) {
        if (preg_match('~^\s*-\s*[\'"]?([\w/-]+)[\'"]?\s*$~', $line, $match) === 1
            && (in_array($match[1], PRIVATE_SETS, true) || str_starts_with($match[1], 'in2code/powermail'))
        ) {
            $previous = end($kept);
            while (is_string($previous) && preg_match('/^\s*#/', $previous) === 1) {
                array_pop($kept);
                $previous = end($kept);
            }
            continue;
        }
        $kept[] = $line;
    }
    if (count($kept) !== count($lines)) {
        file_put_contents($siteConfig, implode('', $kept));
        // The database still holds form elements; they show a notice instead.
        file_put_contents(dirname($siteConfig) . '/setup.typoscript', (string)file_get_contents(__DIR__ . '/without-powermail.typoscript'), \FILE_APPEND);
        echo 'Private package dependencies removed from ' . substr($siteConfig, strlen($root) + 1) . ".\n";
    }
}

echo "Private packages removed from composer.json and composer.lock.\n";
