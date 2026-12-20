<?php

declare(strict_types=1);

// Load from additional.php. Secure Downloads can read its settings before
// ext_localconf.php runs. Only the sdl storage in var/member-downloads needs
// signed links. Public media in fileadmin and typo3temp keep their direct URLs.
// Keep member links tied to the individual user and preserve local log settings.
$GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['secure_downloads'] = array_replace(
    $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['secure_downloads'] ?? [],
    [
        'securedDirs' => '',
        'enableGroupCheck' => '0',
        'groupCheckDirs' => '',
        'allowPublicAccess' => '0',
    ],
);
