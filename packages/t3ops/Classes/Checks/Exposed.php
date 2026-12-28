<?php
declare(strict_types=1);
namespace Webconsulting\T3ops\Checks;

use TYPO3\CMS\Core\Core\Environment;
use Webconsulting\T3ops\Check\{Area, AsCheck, Check, NextStep, Result, State};

#[AsCheck('security.exposed', Area::Security, 3600, ['security.files'])]
final class Exposed implements Check
{
    public function run(): Result
    {
        return self::search(Environment::getPublicPath());
    }

    public static function search(string $root): Result
    {
        $dumpFiles = $logFiles = $entries = 0;
        $partial = false;
        $visited = [];
        $stack = [[$root, 0]];
        while ($stack) {
            [$directory, $depth] = array_pop($stack);
            // The web server follows symbolic links (a release links its upload folder), so the search does too, each folder once.
            $real = realpath($directory);
            if ($real !== false && isset($visited[$real])) {
                continue;
            }
            if ($real === false || $depth > 20 || !is_readable($real)) {
                $partial = true;
                continue;
            }
            $visited[$real] = true;
            try {
                foreach (new \FilesystemIterator($real) as $file) {
                    if (++$entries > 100000) {
                        $partial = true;
                        break 2;
                    }
                    $name = $file->getFilename();
                    if ($file->isDir()) {
                        // TYPO3 writes scaled images here, often tens of thousands.
                        if ($name !== '_processed_') {
                            $stack[] = [$file->getPathname(), $depth + 1];
                        }
                    } elseif ($file->isFile()) {
                        $dumpFiles += preg_match('/\.(?:sql|dump|sqlite3?)(?:\.(?:gz|bz2|zip|xz|zst))?$/iD', $name);
                        $logFiles += preg_match('/(?:\.log|^error_log)(?:\.\d+)?(?:\.gz)?$/iD', $name);
                    }
                }
            } catch (\UnexpectedValueException) {
                $partial = true;
            }
        }
        $state = $dumpFiles || $logFiles ? State::Fail : ($partial ? State::Unknown : State::Ok);
        return new Result($state, $partial ? 'partialFiles' : 'exposed', [$dumpFiles, $logFiles],
            compact('dumpFiles', 'logFiles', 'partial'), $state === State::Ok ? null : new NextStep('exposed'));
    }
}
