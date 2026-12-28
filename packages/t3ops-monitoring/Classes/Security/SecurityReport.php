<?php
declare(strict_types=1);

namespace Webconsulting\T3opsMonitoring\Security;

final class SecurityReport
{
    /**
     * @param array<string, mixed> $report
     * @return array<string, list<array{label: string, status: string}>>
     */
    public static function sections(array $report): array
    {
        $backend = $report['backend'] ?? [];
        $frontend = $report['frontend'] ?? [];
        $system = $report['system'] ?? [];
        $features = $system['features'] ?? [];
        $install = $report['installTool'] ?? [];
        $files = $report['files'] ?? [];
        $users = $report['users'] ?? [];
        $webRoot = $report['webRoot'] ?? [];
        $production = in_array($report['context'] ?? null, ['Production', 'Production/Staging'], true);

        return [
            'Configuration and trusted hosts' => [
                self::check('Application context uses a fleet name', $report['context'] ?? null, ['Development/DDEV', 'Production/Staging', 'Production']),
                self::check('Debug display disabled in production contexts', $production ? ($system['displayErrors'] ?? null) : null, [0]),
                self::check('Backend debug disabled', $backend['debug'] ?? null, [false]),
                self::check('Frontend debug disabled', $frontend['debug'] ?? null, [false]),
                self::check('Developer IP mask empty in production contexts', $production ? ($system['devIpMask'] ?? null) : null, ['empty']),
                self::check('Trusted host pattern rejects unrelated hosts', $system['trustedHostsAcceptsForeign'] ?? null, [false]),
                self::check('Trusted host policy is explicit', $system['trustedHosts'] ?? null, ['pattern']),
                self::check('Production exception handler', $system['productionExceptionHandler'] ?? null, ['core']),
                self::atLeast('Encryption key length', $system['encryptionKeyLength'] ?? null, 64),
                self::check('Reverse-proxy trust excludes wildcards', $system['reverseProxy'] ?? null, ['none', 'list']),
                self::review('Confirm the context matches the served environment, the key is unique, and proxy trust and log delivery agree with hosting configuration.'),
            ],
            'Filesystem and upload policy' => [
                self::check('Executable upload extensions denied', $backend['fileDenyPatternComplete'] ?? null, [true]),
                self::check('Upload extensions are restricted', $features['security.system.enforceAllowedFileExtensions'] ?? null, [true]),
                self::check('File extensions and MIME types must agree', $features['security.system.enforceFileExtensionMimeTypeConsistency'] ?? null, [true]),
                self::check('Separate public web root', $webRoot['separate'] ?? null, [true]),
                self::check('Environment and Composer files outside web root', self::allFalse($webRoot, ['envFile', 'composerFiles', 'vendorDirectory']), [true]),
                self::check('Version control outside web root', $webRoot['vcs'] ?? null, [false]),
                self::check('No database dumps or archives at web root', self::allFalse($webRoot, ['dumpFiles', 'archiveFiles']), [true]),
                self::check('No extra PHP scripts at web root', $webRoot['otherPhpFiles'] ?? null, [[]]),
                self::check('PHP cannot write checked application code', ($files['codeChecked'] ?? 0) > 0 ? ($files['codeWritable'] ?? null) : null, [[]]),
                self::check('Runtime directories are writable', $files['runtimeWritable'] ?? null, [true]),
                self::review('Verify hosting-level access rules for sensitive paths and PHP execution in uploads.'),
            ],
            'Install Tool and backend accounts' => [
                self::check('Install Tool enable file absent', $install['enableFile'] ?? null, [false]),
                self::check('First install file absent', $install['firstInstallFile'] ?? null, [false]),
                self::check('Install Tool password stored as a hash', $install['password'] ?? null, ['hashed']),
                self::check('Backend HTTPS required', $backend['lockSSL'] ?? null, [true]),
                self::check('Global backend MFA policy covers administrators', $backend['requireMfa'] ?? null, [1, 3]),
                self::check('Administrators have enrolled MFA', $users['adminsWithoutMfa'] ?? null, [0]),
                self::atLeast('Explicit Install Tool maintainers configured', $system['systemMaintainers'] ?? null, 1),
                self::check('No legacy password residue in user settings', $users['credentialResidue'] ?? null, [0]),
                self::check('No enabled account with the default admin name', $users['defaultAdminName'] ?? null, [false]),
                self::check('No active accounts unused for 180 days', $users['inactive180Days'] ?? null, [0]),
                self::atLeast('Backend login rate limit enabled', $backend['loginRateLimit'] ?? null, 1),
                self::atLeast('Frontend login rate limit enabled', $frontend['loginRateLimit'] ?? null, 1),
                self::atLeast('Backend password policy minimum length', $backend['passwordMinimumLength'] ?? null, 12),
                self::check('Backend password hashing uses Argon2id', $backend['passwordHashing'] ?? null, ['Argon2idPasswordHash']),
                self::check('Frontend password hashing uses Argon2id', $frontend['passwordHashing'] ?? null, ['Argon2idPasswordHash']),
                self::check('Backend uses strict SameSite cookies', $backend['cookieSameSite'] ?? null, ['strict']),
                self::review('Verify least privilege, delegated roles, rate-limit intervals, passkey recovery, expiry and IP binding against the actual proxy and sign-in flows.'),
                self::review('Verify Install Tool access rules, backend authentication logging, and any v14 install-session, HMAC or encryption migration requirements.'),
            ],
            'CSP and request protection' => [
                self::check('Frontend CSP enforcement enabled', $features['security.frontend.enforceContentSecurityPolicy'] ?? null, [true]),
                self::check('Backend referrer protection enabled', $features['security.backend.enforceReferrer'] ?? null, [true]),
                self::check('Insecure site resolution by query parameters disabled', $features['security.frontend.allowInsecureSiteResolutionByQueryParameters'] ?? null, [false]),
                self::check('Insecure image popup frame option disabled', $features['security.frontend.allowInsecureFrameOptionInShowImageController'] ?? null, [false]),
                self::review('Inspect the effective CSP and HTTPS, framing, cookie and browser headers at the edge. Test representative visitor and editor flows.'),
                self::review('Review Dashboard RSS widget usage and the outbound feed host policy where the widget is enabled.'),
            ],
            'Code review and operating evidence' => [
                self::review('SQL safety requires source review of bound parameters and repository query usage.'),
                self::review('Output escaping requires source review of Fluid, raw HTML and editor content rendering.'),
                self::review('CSRF protection requires review of custom backend actions and frontend form token validation.'),
                self::review('Check installed-version advisories, credential migration evidence, backups and tested restores, uptime, logs and alerting in T3 Ops or the hosting records.'),
            ],
        ];
    }

    /**
     * @param list<mixed> $accepted
     * @return array{label: string, status: string}
     */
    private static function check(string $label, mixed $actual, array $accepted): array
    {
        return [
            'label' => $label,
            'status' => $actual === null ? 'Unverified' : (in_array($actual, $accepted, true) ? 'Pass' : 'Review'),
        ];
    }

    /** @return array{label: string, status: string} */
    private static function atLeast(string $label, ?int $actual, int $minimum): array
    {
        return self::check($label, $actual === null ? null : $actual >= $minimum, [true]);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $keys
     */
    private static function allFalse(array $data, array $keys): ?bool
    {
        $complete = true;
        foreach ($keys as $key) {
            $complete = $complete && isset($data[$key]);
            if (!empty($data[$key])) {
                return false;
            }
        }
        return $complete ? true : null;
    }

    /** @return array{label: string, status: string} */
    private static function review(string $label): array
    {
        return ['label' => $label, 'status' => 'External evidence'];
    }
}
