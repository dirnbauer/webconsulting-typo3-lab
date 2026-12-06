<?php

declare(strict_types=1);

/*
 * Secrets that every installation of the lab reads from its environment.
 *
 * Required at the end of config/system/additional.php on both sides: the
 * production image copies additional.coolify.php there, a DDEV checkout copies
 * additional.php.example. Coolify is the one place these values are kept;
 * production gets them as container variables, the local lab gets them from
 * .ddev/config.secrets.local.yaml, which Build/Scripts/pull-secrets-from-production.sh
 * writes from production's environment (docs/coolify-deployment.md, "Secrets:
 * where they live").
 *
 * A variable that is unset or empty changes nothing, so a checkout without
 * access to production still boots with whatever settings.php holds.
 *
 * TYPO3 rewrites settings.php whenever it saves configuration and keeps no
 * getenv() calls there, so this is the place that stays in charge.
 */
(static function (): void {
    $fromEnvironment = [
        'TYPO3_WORKOS_API_KEY' => 'apiKey',
        'TYPO3_WORKOS_CLIENT_ID' => 'clientId',
        'TYPO3_WORKOS_COOKIE_PASSWORD' => 'cookiePassword',
    ];
    foreach ($fromEnvironment as $variable => $setting) {
        $value = getenv($variable);
        if (is_string($value) && trim($value) !== '') {
            $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['workos_auth'][$setting] = $value;
        }
    }
})();
