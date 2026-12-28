<?php
declare(strict_types=1);

namespace Webconsulting\T3ops\Inventory;

/** Every row has a key. Its words are "setting.<key>" in locallang_checks.xlf. */
final class SecurityReport
{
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
                self::check('context', $report['context'] ?? null, ['Development/DDEV', 'Production/Staging', 'Production']),
                self::check('displayErrors', $production ? ($system['displayErrors'] ?? null) : null, [0]),
                self::check('backendDebug', $backend['debug'] ?? null, [false]),
                self::check('frontendDebug', $frontend['debug'] ?? null, [false]),
                self::check('devIpMask', $production ? ($system['devIpMask'] ?? null) : null, ['empty']),
                self::check('foreignHosts', $system['trustedHostsAcceptsForeign'] ?? null, [false]),
                self::check('trustedHosts', $system['trustedHosts'] ?? null, ['pattern']),
                self::check('exceptionHandler', $system['productionExceptionHandler'] ?? null, ['core']),
                self::atLeast('encryptionKey', $system['encryptionKeyLength'] ?? null, 64),
                self::check('reverseProxy', $system['reverseProxy'] ?? null, ['none', 'list']),
            ],
            'Filesystem and upload policy' => [
                self::check('executableUploads', $backend['fileDenyPatternComplete'] ?? null, [true]),
                self::check('uploadExtensions', $features['security.system.enforceAllowedFileExtensions'] ?? null, [true]),
                self::check('mimeTypes', $features['security.system.enforceFileExtensionMimeTypeConsistency'] ?? null, [true]),
                self::check('separateWebRoot', $webRoot['separate'] ?? null, [true]),
                self::check('projectFiles', self::allFalse($webRoot, ['envFile', 'composerFiles', 'vendorDirectory']), [true]),
                self::check('versionControl', $webRoot['vcs'] ?? null, [false]),
                self::check('dumps', self::allFalse($webRoot, ['dumpFiles', 'archiveFiles']), [true]),
                self::check('extraScripts', $webRoot['otherPhpFiles'] ?? null, [[]]),
                self::check('writableCode', ($files['codeChecked'] ?? 0) > 0 ? ($files['codeWritable'] ?? null) : null, [[]]),
                self::check('runtimeFolders', $files['runtimeWritable'] ?? null, [true]),
            ],
            'Install Tool and backend accounts' => [
                self::check('installToolFile', $install['enableFile'] ?? null, [false]),
                self::check('firstInstall', $install['firstInstallFile'] ?? null, [false]),
                self::check('installToolPassword', $install['password'] ?? null, ['hashed']),
                self::check('backendHttps', $backend['lockSSL'] ?? null, [true]),
                self::check('requireMfa', $backend['requireMfa'] ?? null, [1, 3]),
                self::check('adminsWithoutMfa', $users['adminsWithoutMfa'] ?? null, [0]),
                self::atLeast('maintainers', $system['systemMaintainers'] ?? null, 1),
                self::check('oldPasswords', $users['credentialResidue'] ?? null, [0]),
                self::check('adminName', $users['defaultAdminName'] ?? null, [false]),
                self::check('unusedAccounts', $users['inactive180Days'] ?? null, [0]),
                self::atLeast('backendRateLimit', $backend['loginRateLimit'] ?? null, 1),
                self::atLeast('frontendRateLimit', $frontend['loginRateLimit'] ?? null, 1),
                self::atLeast('passwordLength', $backend['passwordMinimumLength'] ?? null, 12),
                self::check('backendHashing', $backend['passwordHashing'] ?? null, ['Argon2idPasswordHash']),
                self::check('frontendHashing', $frontend['passwordHashing'] ?? null, ['Argon2idPasswordHash']),
                self::check('sameSite', $backend['cookieSameSite'] ?? null, ['strict']),
            ],
            'CSP and request protection' => [
                self::check('frontendCsp', $features['security.frontend.enforceContentSecurityPolicy'] ?? null, [true]),
                self::check('referrer', $features['security.backend.enforceReferrer'] ?? null, [true]),
                self::check('siteByParameter', $features['security.frontend.allowInsecureSiteResolutionByQueryParameters'] ?? null, [false]),
                self::check('imagePopup', $features['security.frontend.allowInsecureFrameOptionInShowImageController'] ?? null, [false]),
            ],
        ];
    }

    private static function check(string $key, mixed $actual, array $accepted): array
    {
        return [
            'key' => $key,
            'status' => $actual === null ? 'Unverified' : (in_array($actual, $accepted, true) ? 'Pass' : 'Review'),
        ];
    }

    private static function atLeast(string $key, ?int $actual, int $minimum): array
    {
        return self::check($key, $actual === null ? null : $actual >= $minimum, [true]);
    }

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
}
