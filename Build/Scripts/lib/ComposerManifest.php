<?php

declare(strict_types=1);

namespace Webconsulting\Lab\Build;

/**
 * Dependency-free Composer manifest helpers shared by standalone Build/Scripts
 * utilities that run before vendor/ exists.
 */
final class ComposerManifest
{
    private const JSON_FLAGS = \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE;

    /**
     * Exact Composer\Package\Locker::getContentHash() algorithm: MD5 of the
     * relevant composer.json keys decoded as arrays, sorted, encoded with flags 0.
     */
    public static function contentHash(string $composerJson, int $errorCode = 1790200001): string
    {
        $content = json_decode($composerJson, true, 512, \JSON_THROW_ON_ERROR);
        if (!is_array($content)) {
            throw new \RuntimeException('composer.json is not a JSON object.', $errorCode);
        }
        $relevantKeys = [
            'name', 'version', 'require', 'require-dev', 'conflict', 'replace', 'provide',
            'minimum-stability', 'prefer-stable', 'repositories', 'extra',
        ];
        $relevant = [];
        foreach (array_intersect($relevantKeys, array_keys($content)) as $key) {
            $relevant[$key] = $content[$key];
        }
        if (is_array($content['config'] ?? null) && isset($content['config']['platform'])) {
            $relevant['config']['platform'] = $content['config']['platform'];
        }
        if (is_array($content['config'] ?? null) && isset($content['config']['policy'])) {
            $relevant['config']['policy'] = $content['config']['policy'];
        }
        ksort($relevant);

        return hash('md5', (string)json_encode($relevant, 0));
    }

    /** Composer's JsonFile::write(): pretty, unescaped, with trailing newline. */
    public static function encode(mixed $data, string $indent = '    '): string
    {
        $json = json_encode($data, self::JSON_FLAGS | \JSON_THROW_ON_ERROR);
        if ($indent !== '    ') {
            $json = (string)preg_replace_callback(
                '#^ {4,}#m',
                static fn(array $match): string => str_repeat($indent, intdiv(strlen($match[0]), 4)),
                $json,
            );
        }

        return $json . "\n";
    }
}
