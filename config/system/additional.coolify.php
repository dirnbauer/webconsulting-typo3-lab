<?php

declare(strict_types=1);

if (getenv('IS_DDEV_PROJECT') !== 'true') {
    $encryptionKeyFile = '/run/typo3-secrets/encryption-key';
    $encryptionKey = is_readable($encryptionKeyFile)
        ? trim((string)file_get_contents($encryptionKeyFile))
        : trim((string)getenv('TYPO3_ENCRYPTION_KEY'));

    if ($encryptionKey === '') {
        throw new RuntimeException('TYPO3 encryption key is not configured.');
    }

    // Unset keeps the standalone Install Tool locked; system maintainers still
    // reach the Admin Tools through the backend.
    $installToolPasswordFile = '/run/typo3-secrets/install-tool-password';
    $installToolPassword = is_readable($installToolPasswordFile)
        ? trim((string)file_get_contents($installToolPasswordFile))
        : trim((string)getenv('TYPO3_INSTALL_TOOL_PASSWORD_HASH'));

    // Mail leaves the server only through SMTP. The account comes from Coolify's
    // variables, never from this repository. Without a server, mail is written to
    // var/log/mail.mbox: forms still save their submissions, but nobody gets an email.
    $mailTransport = trim((string)getenv('TYPO3_MAIL_TRANSPORT')) ?: 'mbox';
    $smtpServer = trim((string)getenv('TYPO3_MAIL_SMTP_SERVER'));
    if ($mailTransport === 'smtp' && $smtpServer === '') {
        $mailTransport = 'mbox';
    }
    $mail = [
        'transport' => $mailTransport,
        'transport_mbox_file' => '/var/www/html/var/log/mail.mbox',
    ];
    if ($mailTransport === 'smtp') {
        $mail['transport_smtp_server'] = $smtpServer;
        // true = implicit TLS (smtps, usually port 465); false still upgrades a
        // plain connection with STARTTLS when the server offers it (port 587).
        $mail['transport_smtp_encrypt'] = filter_var(getenv('TYPO3_MAIL_SMTP_ENCRYPT'), FILTER_VALIDATE_BOOL);
        $mail['transport_smtp_username'] = (string)getenv('TYPO3_MAIL_SMTP_USERNAME');
        $mail['transport_smtp_password'] = (string)getenv('TYPO3_MAIL_SMTP_PASSWORD');
    }
    $mailFromAddress = trim((string)getenv('TYPO3_MAIL_FROM_ADDRESS'));
    if ($mailFromAddress !== '') {
        $mail['defaultMailFromAddress'] = $mailFromAddress;
        $mail['defaultMailFromName'] = trim((string)getenv('TYPO3_MAIL_FROM_NAME')) ?: 'webconsulting';
    }

    // The pairing with T3 Ops (site ID and public key, no secret) lives beside
    // the secrets of one environment, so live and staging never share it and
    // the website and its command line always read the same one.
    $t3opsPairing = is_readable('/run/typo3-secrets/t3ops.json')
        ? json_decode((string)file_get_contents('/run/typo3-secrets/t3ops.json'), true)
        : null;
    if (is_array($t3opsPairing)) {
        foreach (['T3OPS_SITE_ID' => 'id', 'T3OPS_PUBLIC_KEY' => 'key', 'T3OPS_SCOPES' => 'scopes'] as $name => $field) {
            putenv($name . '=' . (string)($t3opsPairing[$field] ?? ''));
        }
    }

    $GLOBALS['TYPO3_CONF_VARS'] = array_replace_recursive(
        $GLOBALS['TYPO3_CONF_VARS'],
        [
            'BE' => [
                'debug' => false,
                'installToolPassword' => $installToolPassword,
                'lockSSL' => true,
                // MFA is optional for every backend login for now. Set to 3
                // to require it again for administrators who sign in with a
                // password. Accounts with an authenticator still use it.
                'requireMfa' => 0,
                'passwordHashing' => [
                    'className' => \TYPO3\CMS\Core\Crypto\PasswordHashing\Argon2idPasswordHash::class,
                    'options' => [],
                ],
            ],
            'DB' => [
                'Connections' => [
                    'Default' => [
                        'charset' => 'utf8mb4',
                        'dbname' => (string)getenv('TYPO3_DB_DATABASE'),
                        'defaultTableOptions' => [
                            'charset' => 'utf8mb4',
                            'collation' => 'utf8mb4_unicode_ci',
                        ],
                        'driver' => 'mysqli',
                        'host' => (string)getenv('TYPO3_DB_HOST'),
                        'password' => (string)getenv('TYPO3_DB_PASSWORD'),
                        'port' => (int)(getenv('TYPO3_DB_PORT') ?: 3306),
                        'user' => (string)getenv('TYPO3_DB_USER'),
                    ],
                ],
            ],
            'FE' => [
                'debug' => false,
                'passwordHashing' => [
                    'className' => \TYPO3\CMS\Core\Crypto\PasswordHashing\Argon2idPasswordHash::class,
                    'options' => [],
                ],
            ],
            'EXTENSIONS' => [
                // Each environment owns its monitoring secret outside the image and starter download.
                't3monitoring_client' => [
                    'secret' => is_readable('/run/typo3-secrets/t3monitoring')
                        ? trim((string)file_get_contents('/run/typo3-secrets/t3monitoring'))
                        : '',
                    // The client rejects an empty allowlist. Keep each stack's
                    // ingress addresses with its credentials, outside the image.
                    'allowedIps' => is_readable('/run/typo3-secrets/t3monitoring-ips')
                        ? trim((string)file_get_contents('/run/typo3-secrets/t3monitoring-ips'))
                        : '127.0.0.1',
                    'enableDebugForErrors' => '0',
                ],
                'workos_auth' => [
                    // WorkOS owns authentication for its sessions, including
                    // email-code sign-in, whatever requireMfa says above.
                    'backendRequireMfa' => false,
                ],
            ],
            'GFX' => [
                'processor' => 'GraphicsMagick',
                'processor_enabled' => true,
                'processor_path' => '/usr/bin/',
            ],
            // One deprecation line per Solr facet option filled the disk: 18 GB in
            // five days. Deprecations are read on DDEV, never here.
            'LOG' => [
                'TYPO3' => [
                    'CMS' => [
                        'deprecations' => [
                            'writerConfiguration' => [
                                'notice' => [
                                    \TYPO3\CMS\Core\Log\Writer\FileWriter::class => ['disabled' => true],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'MAIL' => $mail,
            'SYS' => [
                'devIPmask' => '',
                'displayErrors' => 0,
                'encryptionKey' => $encryptionKey,
                // Report-only until the reports (Admin Tools > Content Security
                // Policy) show which inline scripts and sources need a policy.
                'features' => [
                    'security.frontend.reportContentSecurityPolicy' => true,
                ],
                'reverseProxyHeaderMultiValue' => 'first',
                'reverseProxyIP' => '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16',
                'reverseProxySSL' => '10.0.0.0/8,172.16.0.0/12,192.168.0.0/16',
                // SYS.sitename ("webconsulting TYPO3 Lab · Live") comes from
                // packages/site_package/ext_localconf.php, the same on DDEV and here.
                'trustedHostsPattern' => getenv('TYPO3_CONTEXT') === 'Production/Staging'
                    ? '^staging\\.typo3-lab\\.webconsulting\\.at$'
                    : '^typo3-lab\\.webconsulting\\.at$',
            ],
        ]
    );

    // Skillflow refuses to run outside a local DDEV install in Development
    // context. This lab instance is allowed to run skills anyway, but only
    // through the API runner: the CLI runner would start Claude Code with tool
    // access on this server. Local installs keep the guard.
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['skillflow']['requireLocalEnvironment'] = '0';
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['skillflow']['runner'] = 'api';

    // The demo APIs publish every content element's bodytext without
    // authentication, paywalled pages included. The public API and its docs
    // stay registered without them.
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['sg_apicore']['activateDemoApis'] = '0';
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['extensionmanager']['automaticInstallation'] = '0';

    // Empty keeps the configured provider unchanged. An explicit file is
    // validated on every bootstrap, before the native provider can fall back
    // to an auto-key. Provisioning/copying the exact current Vault master key
    // and rotating SYS.encryptionKey are separate, approved operations.
    $configureVaultFile = require __DIR__ . '/vault-file-provider.php';
    $GLOBALS['TYPO3_CONF_VARS'] = $configureVaultFile(
        $GLOBALS['TYPO3_CONF_VARS'],
        (string)getenv('TYPO3_VAULT_MASTER_KEY_FILE'),
        dirname(__DIR__, 2) . '/public'
    );

    require __DIR__ . '/secure-downloads.php';

    // WorkOS keys from Coolify's variables, shared with the DDEV checkout
    // (additional.php.example). settings.php.example reads them too, but
    // TYPO3 bakes literals into settings.php whenever it saves configuration;
    // this keeps the environment in charge after such a save.
    require __DIR__ . '/secrets-from-environment.php';
}
