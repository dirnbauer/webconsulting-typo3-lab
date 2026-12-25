<?php

declare(strict_types=1);

namespace Webconsulting\Lab\Build;

/** Runs before public CI drops the private packages. No vendor autoloader needed. */
final class PatchDeclarations
{
    /** @return list<string> */
    public static function check(string $root): array
    {
        $manifest = json_decode((string)file_get_contents($root . '/composer.json'), true, 512, \JSON_THROW_ON_ERROR);
        $lock = json_decode((string)file_get_contents($root . '/composer.lock'), true, 512, \JSON_THROW_ON_ERROR);
        $problems = [];
        foreach (['patches', 'patches-file', 'composer-patches'] as $key) {
            if (isset($manifest['extra'][$key])) {
                $problems[] = 'Remove extra.' . $key . ' and use a site integration or upstream release.';
            }
        }
        foreach (['cweagans/composer-patches', 'vaimo/composer-patches'] as $plugin) {
            if (isset($manifest['require'][$plugin]) || isset($manifest['require-dev'][$plugin])
                || ($manifest['config']['allow-plugins'][$plugin] ?? false)
                || in_array($plugin, array_column(array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []), 'name'), true)
            ) {
                $problems[] = 'Remove the dependency patch plugin ' . $plugin . '.';
            }
        }
        if (is_file($root . '/patches.lock.json') || glob($root . '/patches/*.patch')) {
            $problems[] = 'Remove the patch lock and local dependency patches.';
        }
        return $problems;
    }

    /** @param list<string> $arguments */
    public static function main(array $arguments, string $defaultRoot): int
    {
        $root = $defaultRoot;
        foreach ($arguments as $argument) {
            if (str_starts_with($argument, '--root=')) {
                $root = substr($argument, 7);
            } else {
                fwrite(\STDERR, "Usage: php Build/Scripts/check-patch-declarations.php [--root=<dir>]\n");

                return 2;
            }
        }
        try {
            $problems = self::check($root);
        } catch (\JsonException $exception) {
            $problems = ['Invalid JSON: ' . $exception->getMessage()];
        }
        if ($problems !== []) {
            foreach ($problems as $problem) {
                fwrite(\STDERR, '::error::' . $problem . "\n");
            }
            fwrite(\STDERR, "Dependency patch check failed.\n");

            return 1;
        }
        fwrite(\STDOUT, "No Composer dependency patches found.\n");

        return 0;
    }
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    /** @var list<string> $arguments */
    $arguments = array_values(array_slice($_SERVER['argv'] ?? [], 1));
    exit(PatchDeclarations::main($arguments, dirname(__DIR__, 2)));
}
