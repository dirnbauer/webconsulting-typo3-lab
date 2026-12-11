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

    $t3monitoringClient = [
        'secret' => trim((string)getenv('TYPO3_T3MONITORING_SECRET')),
        'allowedIps' => trim((string)getenv('TYPO3_T3MONITORING_ALLOWED_IPS')),
        'enableDebugForErrors' => filter_var(getenv('TYPO3_T3MONITORING_ENABLE_DEBUG'), FILTER_VALIDATE_BOOL) ? '1' : '0',
    ];

    $t3opsLinkchecker = [
        'secret' => trim((string)getenv('T3OPS_LINKS_SECRET')),
        'backendUser' => max(0, (int)getenv('T3OPS_LINKS_BACKEND_USER')),
        'sites' => trim((string)getenv('T3OPS_LINKS_SITES')),
        'backendUrl' => trim((string)getenv('T3OPS_LINKS_BACKEND_URL')),
    ];
    $t3opsLinksSelfAuthUsername = trim((string)getenv('T3OPS_LINKS_SELF_AUTH_USERNAME'));
    $t3opsLinksSelfAuthPassword = (string)getenv('T3OPS_LINKS_SELF_AUTH_PASSWORD');
    if ($t3opsLinksSelfAuthUsername !== '' && $t3opsLinksSelfAuthPassword !== '') {
        $t3opsLinkchecker['selfAuthUsername'] = $t3opsLinksSelfAuthUsername;
        $t3opsLinkchecker['selfAuthPassword'] = $t3opsLinksSelfAuthPassword;
    }

    $trustedHostsPattern = '^typo3-lab\\.webconsulting\\.at$';
    $applicationContext = trim((string)getenv('TYPO3_CONTEXT'));
    if ($applicationContext === 'Production/Staging' || str_starts_with($applicationContext, 'Production/Staging/')) {
        $stagingHost = strtolower((string)parse_url(trim((string)getenv('TYPO3_STAGING_BASE_URL')), PHP_URL_HOST));
        if ($stagingHost !== '' && preg_match('/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+\z/', $stagingHost) === 1) {
            $trustedHostsPattern = '^' . str_replace('.', '\\.', $stagingHost) . '$';
        }
    }

    $GLOBALS['TYPO3_CONF_VARS'] = array_replace_recursive(
        $GLOBALS['TYPO3_CONF_VARS'],
        [
            'BE' => [
                'debug' => false,
                'installToolPassword' => $installToolPassword,
                'lockSSL' => true,
                // Classic administrator logins require TYPO3 MFA. WorkOS
                // sessions use the explicit extension policy below.
                'requireMfa' => 3,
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
                't3monitoring_client' => $t3monitoringClient,
                't3ops_linkchecker' => $t3opsLinkchecker,
                'workos_auth' => [
                    // WorkOS owns authentication for its sessions, including
                    // email-code sign-in. Classic administrator logins keep
                    // the TYPO3 MFA requirement above.
                    'backendRequireMfa' => false,
                ],
            ],
            'GFX' => [
                'processor' => 'GraphicsMagick',
                'processor_enabled' => true,
                'processor_path' => '/usr/bin/',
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
                'trustedHostsPattern' => $trustedHostsPattern,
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

    // WorkOS keys from Coolify's variables, shared with the DDEV checkout
    // (additional.php.example). settings.php.example reads them too, but
    // TYPO3 bakes literals into settings.php whenever it saves configuration;
    // this keeps the environment in charge after such a save.
    require __DIR__ . '/secrets-from-environment.php';
}
