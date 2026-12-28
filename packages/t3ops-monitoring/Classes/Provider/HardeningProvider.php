<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Provider;

use T3Monitor\T3monitoringClient\Provider\DataProviderInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Middleware\VerifyHostHeader;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Reports the security configuration T3 Ops checks for its hardening checklist.
 *
 * Booleans, numbers and categories only: never a key, password, hash, pattern,
 * IP address or user name. Runs inside the existing authenticated provider
 * chain and must never break it, so every failure is reported, not thrown.
 * Keys verified against TYPO3 14.3 (DefaultConfiguration.php); 12.4 and 13.4
 * report null for settings they do not have.
 */
final class HardeningProvider implements DataProviderInterface
{
    public const SCHEMA = 1;

    /** Files Core's default fileDenyPattern refuses; a custom pattern must refuse them too. */
    private const DENIED_SAMPLES = ['x.php', 'x.php5', 'x.phtml', 'x.pht', 'x.phar', 'x.phpsh', 'x.shtml', 'x.cgi', 'x.pl', '.htaccess', 'x.php.jpg'];

    private const FEATURES = [
        'security.backend.enforceReferrer',
        'security.frontend.enforceContentSecurityPolicy',
        'security.frontend.reportContentSecurityPolicy',
        'security.frontend.allowInsecureSiteResolutionByQueryParameters',
        'security.frontend.allowInsecureFrameOptionInShowImageController',
        'security.system.enforceAllowedFileExtensions',
        'security.system.enforceFileExtensionMimeTypeConsistency',
    ];

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function get(array $data): array
    {
        try {
            $conf = $GLOBALS['TYPO3_CONF_VARS'] ?? [];
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
            $server = $_SERVER;
            $data['systemInfo']['hardening'] = self::summarize($conf, [
                'context' => (string)Environment::getContext(),
                'enableInstallToolFile' => self::installToolEnabled(),
                'firstInstallFile' => (bool)glob(Environment::getPublicPath() . '/FIRST_INSTALL*'),
                'webRoot' => self::webRoot(Environment::getPublicPath(), Environment::getProjectPath()),
                'files' => self::files(Environment::getProjectPath(), Environment::getPublicPath(), Environment::getVarPath()),
                'uploads' => self::uploads(Environment::getPublicPath(), (string)($_SERVER['SERVER_SOFTWARE'] ?? '')),
                'users' => self::backendUsers($conf),
                'hostTrusted' => static function (string $candidate) use ($conf, $server): bool {
                    $pattern = (string)($conf['SYS']['trustedHostsPattern'] ?? '');
                    return (new VerifyHostHeader($pattern))->isAllowedHostHeaderValue($candidate, $server);
                },
                'host' => $host,
            ]);
        } catch (\Throwable $error) {
            $data['systemInfo']['hardening'] = ['schema' => self::SCHEMA, 'error' => (new \ReflectionClass($error))->getShortName()];
        }
        return $data;
    }

    /**
     * Pure: the report from configuration values and runtime facts.
     *
     * @param array<string, mixed> $conf TYPO3_CONF_VARS
     * @param array{context: string, enableInstallToolFile: bool, firstInstallFile: bool, webRoot?: ?array<string, mixed>, files?: ?array<string, mixed>, uploads?: ?array<string, mixed>, users: ?array<string, int|bool|null>, hostTrusted: callable(string): bool, host: string} $facts
     * @return array<string, mixed>
     */
    public static function summarize(array $conf, array $facts): array
    {
        $be = is_array($conf['BE'] ?? null) ? $conf['BE'] : [];
        $fe = is_array($conf['FE'] ?? null) ? $conf['FE'] : [];
        $sys = is_array($conf['SYS'] ?? null) ? $conf['SYS'] : [];
        $features = is_array($sys['features'] ?? null) ? $sys['features'] : [];
        $pattern = (string)($sys['trustedHostsPattern'] ?? '');
        $hostTrusted = $facts['hostTrusted'];
        $foreign = ['attacker.invalid'];
        if ($facts['host'] !== '') {
            // Catches a pattern without a dot or anchor before the registrable domain (`.*example\.com`).
            $foreign[] = 'attacker' . strtolower($facts['host']);
        }
        $acceptsForeign = false;
        foreach ($foreign as $candidate) {
            if ($hostTrusted($candidate)) {
                $acceptsForeign = true;
            }
        }
        $maintainers = $sys['systemMaintainers'] ?? null;
        $handler = (string)($sys['productionExceptionHandler'] ?? '');

        return [
            'schema' => self::SCHEMA,
            'context' => $facts['context'],
            'backend' => [
                'debug' => (bool)($be['debug'] ?? false),
                'lockSSL' => (bool)($be['lockSSL'] ?? false),
                'lockIP' => (int)($be['lockIP'] ?? 0),
                'lockIPv6' => (int)($be['lockIPv6'] ?? 0),
                'sessionTimeout' => (int)($be['sessionTimeout'] ?? 0),
                'requireMfa' => (int)($be['requireMfa'] ?? 0),
                'loginRateLimit' => (int)($be['loginRateLimit'] ?? 0),
                'cookieSameSite' => strtolower((string)($be['cookieSameSite'] ?? '')),
                'passwordHashing' => self::shortClass($be['passwordHashing']['className'] ?? null),
                'passwordMinimumLength' => self::policyMinimumLength($sys, (string)($be['passwordPolicy'] ?? '')),
                'warningMode' => (int)($be['warning_mode'] ?? 0),
                'warningEmail' => trim((string)($be['warning_email_addr'] ?? '')) !== '',
                'fileDenyPatternComplete' => self::denies((string)($be['fileDenyPattern'] ?? '')),
            ],
            'frontend' => [
                'debug' => (bool)($fe['debug'] ?? false),
                'loginRateLimit' => (int)($fe['loginRateLimit'] ?? 0),
                'cookieSameSite' => strtolower((string)($fe['cookieSameSite'] ?? '')),
                'passwordHashing' => self::shortClass($fe['passwordHashing']['className'] ?? null),
                'passwordMinimumLength' => self::policyMinimumLength($sys, (string)($fe['passwordPolicy'] ?? '')),
            ],
            'system' => [
                'displayErrors' => (int)($sys['displayErrors'] ?? -1),
                'devIpMask' => self::ipMaskKind((string)($sys['devIPmask'] ?? '')),
                'trustedHosts' => match (true) {
                    $pattern === '' => 'empty',
                    $pattern === '.*' => 'allow-all',
                    $pattern === 'SERVER_NAME' => 'server-name',
                    default => 'pattern',
                },
                'trustedHostsAcceptsForeign' => $acceptsForeign,
                'encryptionKeyLength' => strlen((string)($sys['encryptionKey'] ?? '')),
                'systemMaintainers' => is_array($maintainers) ? count($maintainers) : null,
                'productionExceptionHandler' => match (true) {
                    $handler === '' || is_a($handler, 'TYPO3\\CMS\\Core\\Error\\ProductionExceptionHandler', true) => 'core',
                    is_a($handler, 'TYPO3\\CMS\\Core\\Error\\DebugExceptionHandler', true) => 'debug',
                    default => 'custom',
                },
                'reverseProxy' => match (trim((string)($sys['reverseProxyIP'] ?? ''))) {
                    '' => 'none',
                    '*' => 'wildcard',
                    default => 'list',
                },
                'features' => array_combine(self::FEATURES, array_map(
                    static fn(string $name): ?bool => array_key_exists($name, $features) ? (bool)$features[$name] : null,
                    self::FEATURES,
                )),
            ],
            'installTool' => [
                'enableFile' => $facts['enableInstallToolFile'],
                'firstInstallFile' => $facts['firstInstallFile'],
                'password' => self::passwordKind((string)($be['installToolPassword'] ?? '')),
            ],
            'webRoot' => $facts['webRoot'] ?? null,
            'files' => $facts['files'] ?? null,
            'uploads' => $facts['uploads'] ?? null,
            'users' => $facts['users'],
        ];
    }

    /**
     * What lies in the public web root that a visitor might download: checked on
     * disk, so T3 Ops never has to probe the site like a scanner. Top level only;
     * names are reported for stray PHP files (never contents).
     *
     * @return array<string, mixed>
     */
    public static function webRoot(string $public, string $project): array
    {
        $public = rtrim($public, '/');
        $exists = static fn(string $name): bool => file_exists($public . '/' . $name);
        $count = static function (array $patterns) use ($public): int {
            $files = [];
            foreach ($patterns as $pattern) {
                foreach (glob($public . '/' . $pattern, GLOB_NOSORT) ?: [] as $file) {
                    if (is_file($file)) {
                        $files[$file] = true;
                    }
                }
            }
            return count($files);
        };
        $php = [];
        foreach (glob($public . '/*.php', GLOB_NOSORT) ?: [] as $file) {
            $name = basename($file);
            if (is_file($file) && $name !== 'index.php') {
                $php[] = $name;
            }
        }
        sort($php);
        return [
            'separate' => rtrim($project, '/') !== $public,
            'vcs' => $exists('.git') || $exists('.svn') || $exists('.hg'),
            'envFile' => $exists('.env') || $exists('.env.local'),
            'composerFiles' => $exists('composer.json') || $exists('composer.lock') || $exists('auth.json'),
            'vendorDirectory' => is_dir($public . '/vendor'),
            'dumpFiles' => $count(['*.sql', '*.sql.gz', '*.sql.bz2', '*.sql.zip', '*.dump']),
            'archiveFiles' => $count(['*.zip', '*.tar', '*.tar.gz', '*.tgz', '*.bak', '*.old', '*.orig', '*.swp', '*~']),
            'otherPhpFiles' => array_slice($php, 0, 20),
        ];
    }

    /** Code PHP can modify, by fixed label (never a path), checked as the PHP process. */
    private const CODE_FILES = [
        'composer.json' => 'composer.json',
        'composer.lock' => 'composer.lock',
        'vendor' => 'vendor',
        'vendor/autoload.php' => 'vendor/autoload.php',
        'config/system/additional.php' => 'config/system/additional.php',
        'packages' => 'packages',
    ];

    /**
     * Which code the PHP process may change, and whether its runtime folders are
     * writable. A writable code file turns an upload or injection flaw into a
     * persistent backdoor; settings.php is excluded because TYPO3 writes it.
     *
     * @return array{codeChecked: int, codeWritable: list<string>, runtimeWritable: bool}
     */
    public static function files(string $project, string $public, string $var): array
    {
        $project = rtrim($project, '/');
        $public = rtrim($public, '/');
        $paths = [];
        foreach (self::CODE_FILES as $label => $relative) {
            $paths[$label] = $project . '/' . $relative;
        }
        $paths['index.php'] = $public . '/index.php';
        $checked = 0;
        $writable = [];
        foreach ($paths as $label => $path) {
            if (!file_exists($path) || is_link($path)) {
                continue;
            }
            $checked++;
            if (is_writable($path)) {
                $writable[] = $label;
            }
        }
        $runtime = true;
        foreach ([rtrim($var, '/'), $public . '/fileadmin', $public . '/typo3temp'] as $directory) {
            if (!is_dir($directory) || !is_writable($directory)) {
                $runtime = false;
            }
        }
        return ['codeChecked' => $checked, 'codeWritable' => $writable, 'runtimeWritable' => $runtime];
    }

    /**
     * Whether a web server rule stops PHP in the upload folders: the folder's own
     * .htaccess or a rewrite rule in the web root. Only .htaccess is readable
     * from here, so Nginx reports no rules; T3 Ops treats that as unknown.
     *
     * @return array{server: string, fileadmin: string, typo3temp: string}
     */
    public static function uploads(string $public, string $serverSoftware): array
    {
        $public = rtrim($public, '/');
        $read = static function (string $file): string {
            $text = is_file($file) && filesize($file) < 262144 ? (string)@file_get_contents($file) : '';
            return (string)preg_replace('/^\s*#.*$/m', '', $text);
        };
        $root = $read($public . '/.htaccess');
        $result = ['server' => match (true) {
            stripos($serverSoftware, 'apache') !== false => 'apache',
            stripos($serverSoftware, 'litespeed') !== false => 'litespeed',
            stripos($serverSoftware, 'nginx') !== false => 'nginx',
            $serverSoftware === '' => 'unknown',
            default => 'other',
        }];
        foreach (['fileadmin', 'typo3temp'] as $folder) {
            $own = $read($public . '/' . $folder . '/.htaccess');
            $result[$folder] = self::deniesPhp($own) || self::rewriteForbids($root, $folder) ? 'denied' : 'none';
        }
        return $result;
    }

    /** A folder .htaccess that turns PHP off or refuses *.php. */
    private static function deniesPhp(string $htaccess): bool
    {
        foreach ([
            '/php_(?:admin_)?flag\s+engine\s+(?:off|0)\b/i',
            '/(?:RemoveHandler|RemoveType)\s+[^\n]*\.ph(?:p|tml|ar)/i',
            '/SetHandler\s+(?:none|default-handler)\b/i',
            '/<FilesMatch\s+"[^"]*ph[^"]*"\s*>\s*(?:Require\s+all\s+denied|(?:Order\s+[^\n]*\n\s*)?Deny\s+from\s+all)/i',
        ] as $pattern) {
            if (preg_match($pattern, $htaccess) === 1) {
                return true;
            }
        }
        return self::rewriteForbids($htaccess, null);
    }

    /** RewriteRule <pattern with .ph…> - [F]; in the web root the pattern must name the folder. */
    private static function rewriteForbids(string $htaccess, ?string $folder): bool
    {
        preg_match_all('/RewriteRule\s+(\S+)\s+-\s+\[([^\]]*)\]/i', $htaccess, $rules, PREG_SET_ORDER);
        foreach ($rules as [, $pattern, $flags]) {
            if (preg_match('/(?:^|,)\s*F\s*(?:,|$)/i', $flags) === 1 && preg_match('/\\\\?\.ph/i', $pattern) === 1
                && ($folder === null || stripos($pattern, $folder) !== false)) {
                return true;
            }
        }
        return false;
    }

    private static function shortClass(mixed $class): ?string
    {
        if (!is_string($class) || $class === '') {
            return null;
        }
        $position = strrpos($class, '\\');
        return $position === false ? $class : substr($class, $position + 1);
    }

    /** @param array<string, mixed> $sys */
    private static function policyMinimumLength(array $sys, string $policy): ?int
    {
        $validators = $sys['passwordPolicies'][$policy]['validators'] ?? null;
        if ($policy === '' || !is_array($validators)) {
            return null;
        }
        $options = $validators['TYPO3\\CMS\\Core\\PasswordPolicy\\Validator\\CorePasswordValidator']['options'] ?? null;
        return is_array($options) && isset($options['minimumLength']) ? (int)$options['minimumLength'] : 0;
    }

    private static function denies(string $pattern): bool
    {
        if ($pattern === '') {
            return false;
        }
        foreach (self::DENIED_SAMPLES as $sample) {
            // Core matches the pattern case-insensitively against the file name.
            if (@preg_match('/' . $pattern . '/i', $sample) !== 1) {
                return false;
            }
        }
        return true;
    }

    private static function ipMaskKind(string $mask): string
    {
        $entries = array_values(array_filter(array_map('trim', explode(',', $mask)), static fn(string $v): bool => $v !== ''));
        if ($entries === []) {
            return 'empty';
        }
        if (in_array('*', $entries, true)) {
            return 'wildcard';
        }
        return array_diff($entries, ['127.0.0.1', '::1']) === [] ? 'local' : 'custom';
    }

    private static function passwordKind(string $value): string
    {
        if ($value === '') {
            return 'empty';
        }
        return preg_match('/^\$(argon2id?|2[aby]|pbkdf2-sha256)\$/', $value) === 1 ? 'hashed' : 'plain';
    }

    private static function installToolEnabled(): bool
    {
        foreach ([Environment::getVarPath() . '/transient/ENABLE_INSTALL_TOOL', Environment::getConfigPath() . '/ENABLE_INSTALL_TOOL'] as $file) {
            if (@is_file($file)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Counts over active backend users; never a name or value.
     *
     * @param array<string, mixed> $conf
     * @return array<string, int|bool>
     */
    private static function backendUsers(array $conf): array
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('be_users');
        $columns = array_map('strtolower', array_keys($connection->createSchemaManager()->listTableColumns('be_users')));
        $select = array_values(array_intersect(['uid', 'username', 'admin', 'lastlogin', 'mfa', 'uc', 'user_settings'], $columns));
        $query = $connection->createQueryBuilder();
        // Default restrictions: no deleted, disabled or expired accounts.
        $rows = $query->select(...$select)->from('be_users')->executeQuery()->fetchAllAssociative();
        $maintainers = $conf['SYS']['systemMaintainers'] ?? null;
        $cutoff = time() - 180 * 86400;
        $summary = ['active' => 0, 'admins' => 0, 'adminsWithoutMfa' => 0, 'maintainersWithoutMfa' => 0,
            'inactive180Days' => 0, 'defaultAdminName' => false, 'credentialResidue' => 0];
        foreach ($rows as $row) {
            if (str_starts_with((string)($row['username'] ?? ''), '_cli_')) {
                continue;
            }
            $summary['active']++;
            $admin = (bool)($row['admin'] ?? false);
            $mfa = self::hasMfa($row['mfa'] ?? null);
            if ($admin) {
                $summary['admins']++;
                if (!$mfa) {
                    $summary['adminsWithoutMfa']++;
                }
                $maintainer = !is_array($maintainers) || in_array((int)$row['uid'], array_map('intval', $maintainers), true);
                if ($maintainer && !$mfa) {
                    $summary['maintainersWithoutMfa']++;
                }
            }
            if ((int)($row['lastlogin'] ?? 0) < $cutoff) {
                $summary['inactive180Days']++;
            }
            if (strtolower((string)($row['username'] ?? '')) === 'admin') {
                $summary['defaultAdminName'] = true;
            }
            if (self::hasCredentialResidue($row['uc'] ?? null, $row['user_settings'] ?? null)) {
                $summary['credentialResidue']++;
            }
        }
        return $summary;
    }

    private static function hasMfa(mixed $value): bool
    {
        $providers = is_string($value) && $value !== '' ? json_decode($value, true) : null;
        if (!is_array($providers)) {
            return false;
        }
        foreach ($providers as $provider) {
            if (is_array($provider) && ($provider['active'] ?? false) === true) {
                return true;
            }
        }
        return false;
    }

    /** TYPO3 14.2 stored the submitted password in the user settings (#109585); an empty key is harmless. */
    private static function hasCredentialResidue(mixed $uc, mixed $settings): bool
    {
        $documents = [];
        if (is_string($uc) && $uc !== '') {
            $documents[] = @unserialize($uc, ['allowed_classes' => false]);
        }
        if (is_string($settings) && $settings !== '') {
            $documents[] = json_decode($settings, true);
        }
        foreach ($documents as $document) {
            if (!is_array($document)) {
                continue;
            }
            foreach (['password', 'password2'] as $key) {
                if (is_string($document[$key] ?? null) && $document[$key] !== '') {
                    return true;
                }
            }
        }
        return false;
    }
}
