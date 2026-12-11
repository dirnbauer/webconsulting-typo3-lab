<?php

declare(strict_types=1);

/*
 * Prints, for each secret the lab's checks know, where the value TYPO3 uses
 * comes from, its length and its SHA-256 - never the value:
 *
 *   NAME<TAB>SOURCE<TAB>LENGTH<TAB>SHA256
 *
 * Runs inside a web container, from /var/www/html: in DDEV as
 * `ddev exec php Build/Scripts/lib/secret-fingerprints.php`, on production as
 * `docker exec -i -w /var/www/html <web> php < this-file` (the image need not
 * carry it). Used by pull-secrets-from-production.sh --check and by
 * check-published-secrets.sh.
 *
 * The sources mirror the configuration files instead of booting TYPO3:
 * the WorkOS values as config/system/secrets-from-environment.php resolves
 * them (environment first, then settings.php); the encryption key and the
 * install tool hash as additional.coolify.php resolves them on production
 * (file in the secrets volume, then environment) and from settings.php in DDEV.
 * An empty value is reported with length 0 and an empty fingerprint.
 */

$root = getcwd();
$settingsFile = $root . '/config/system/settings.php';
$settings = is_readable($settingsFile) ? (static fn (string $f) => require $f)($settingsFile) : [];
$settings = is_array($settings) ? $settings : [];
$isDdev = getenv('IS_DDEV_PROJECT') === 'true';

$env = static function (string $name): ?string {
    $value = getenv($name);
    return is_string($value) && trim($value) !== '' ? $value : null;
};

$rows = [];
foreach ([
    'TYPO3_WORKOS_API_KEY' => 'apiKey',
    'TYPO3_WORKOS_CLIENT_ID' => 'clientId',
    'TYPO3_WORKOS_COOKIE_PASSWORD' => 'cookiePassword',
] as $name => $setting) {
    $value = $env($name);
    $rows[$name] = $value !== null
        ? ['env', $value]
        : ['settings.php', (string)($settings['EXTENSIONS']['workos_auth'][$setting] ?? '')];
}

foreach ([
    'TYPO3_ENCRYPTION_KEY' => ['/run/typo3-secrets/encryption-key', ['SYS', 'encryptionKey']],
    'TYPO3_INSTALL_TOOL_PASSWORD_HASH' => ['/run/typo3-secrets/install-tool-password', ['BE', 'installToolPassword']],
] as $name => [$file, [$section, $key]]) {
    if ($isDdev) {
        $rows[$name] = ['settings.php', (string)($settings[$section][$key] ?? '')];
    } elseif (is_readable($file)) {
        $rows[$name] = ['file', trim((string)file_get_contents($file))];
    } else {
        $rows[$name] = ['env', trim((string)getenv($name))];
    }
}

// Published once, used by nothing in this checkout any more: only its
// presence in an environment matters.
foreach (['BAD_SHOP_WATCH_FIRECRAWL_API_KEY'] as $name) {
    $rows[$name] = ['env', (string)getenv($name)];
}

foreach ($rows as $name => [$source, $value]) {
    printf(
        "%s\t%s\t%d\t%s\n",
        $name,
        $value === '' ? 'unset' : $source,
        strlen($value),
        $value === '' ? '' : hash('sha256', $value)
    );
}
