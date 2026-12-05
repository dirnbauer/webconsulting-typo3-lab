<?php
// Read-only go-live check after the typo3-security skill's checklist (references/checklists.md).
// Boots TYPO3 14.3 and prints the effective values; changes nothing.
declare(strict_types=1);
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
$root = getcwd();
$loader = require $root . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(0, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
Bootstrap::init($loader);
$c = $GLOBALS['TYPO3_CONF_VARS'];
$f = $c['SYS']['features'] ?? [];
$checks = [
  ['SYS.trustedHostsPattern', $c['SYS']['trustedHostsPattern'], !in_array($c['SYS']['trustedHostsPattern'], ['.*', '.*.*'], true)],
  ['SYS.displayErrors', $c['SYS']['displayErrors'], (int)$c['SYS']['displayErrors'] === 0],
  ['SYS.devIPmask', $c['SYS']['devIPmask'], $c['SYS']['devIPmask'] === ''],
  ['BE.debug', var_export($c['BE']['debug'], true), $c['BE']['debug'] === false],
  ['FE.debug', var_export($c['FE']['debug'], true), $c['FE']['debug'] === false],
  ['BE.lockSSL', var_export($c['BE']['lockSSL'], true), (bool)$c['BE']['lockSSL'] === true],
  ['BE.requireMfa', $c['BE']['requireMfa'], (int)$c['BE']['requireMfa'] > 0],
  ['BE.installToolPassword set', $c['BE']['installToolPassword'] !== '' ? 'yes' : 'no', $c['BE']['installToolPassword'] !== ''],
  ['var/transient/ENABLE_INSTALL_TOOL', is_file($root . '/var/transient/ENABLE_INSTALL_TOOL') ? 'present' : 'absent', !is_file($root . '/var/transient/ENABLE_INSTALL_TOOL')],
  ['feature security.frontend.enforceContentSecurityPolicy', var_export($f['security.frontend.enforceContentSecurityPolicy'] ?? false, true), ($f['security.frontend.enforceContentSecurityPolicy'] ?? false) === true],
  ['feature security.system.enforceAllowedFileExtensions', var_export($f['security.system.enforceAllowedFileExtensions'] ?? false, true), ($f['security.system.enforceAllowedFileExtensions'] ?? false) === true],
  ['feature security.backend.enforceReferrer', var_export($f['security.backend.enforceReferrer'] ?? false, true), ($f['security.backend.enforceReferrer'] ?? false) === true],
  ['BE.passwordPolicy', $c['BE']['passwordPolicy'] ?? '', ($c['BE']['passwordPolicy'] ?? '') !== ''],
];
$fail = 0;
foreach ($checks as [$name, $value, $ok]) {
  printf("%-4s %-56s %s\n", $ok ? 'ok' : 'FIX', $name, (string)$value);
  $fail += $ok ? 0 : 1;
}
printf("\n%d of %d checks need a fix\n", $fail, count($checks));
