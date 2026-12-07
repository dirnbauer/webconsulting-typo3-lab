<?php
declare(strict_types=1);
defined('TYPO3') or die();
$GLOBALS['TYPO3_CONF_VARS']['FE']['eID_include']['t3ops_links'] = \Webconsulting\T3opsLinkchecker\Endpoint::class . '::handle';
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addTypoScriptSetup('
t3opsLinkResolver = PAGE
t3opsLinkResolver {
  typeNum = 1977060326
  config {
    disableAllHeaderCode = 1
    no_cache = 1
    additionalHeaders.10.header = Content-Type: application/json
    additionalHeaders.20.header = Cache-Control: no-store
    additionalHeaders.30.header = X-Robots-Tag: noindex
  }
  10 = USER_INT
  10.userFunc = Webconsulting\\T3opsLinkchecker\\ResolveContent->render
}
');
