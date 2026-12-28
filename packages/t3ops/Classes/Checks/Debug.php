<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('security.debug', Area::Security, 300, ['security.configuration'])]
final class Debug implements Check
{
    public function run(): Result
    {
        $conf = $GLOBALS['TYPO3_CONF_VARS'];
        // -1 is TYPO3's default and leaves the decision to PHP. "security.configuration" lists it for review.
        $debug = !empty($conf['BE']['debug']) || !empty($conf['FE']['debug']) || (int)$conf['SYS']['displayErrors'] === 1;
        $installTool = false;
        foreach ([Environment::getVarPath() . '/transient', Environment::getConfigPath(), Environment::getLegacyConfigPath()] as $path) {
            $file = $path . '/ENABLE_INSTALL_TOOL';
            if (is_file($file) && (filemtime($file) >= time() - 3600 || str_contains(file_get_contents($file, false, null, 0, 4096), 'KEEP_FILE'))) {
                $installTool = true;
            }
        }
        $issue = $debug || $installTool;
        return new Result($issue ? State::Fail : State::Ok, $issue ? 'debug' : 'safeDebug',
            evidence: compact('debug', 'installTool'), next: $issue ? new NextStep('debug', 'system_settings') : null);
    }
}
