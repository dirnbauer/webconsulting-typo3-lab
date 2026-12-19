<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Downloads;

use Symfony\Component\Yaml\Yaml;

/**
 * The sample files of /features/downloads: Resources/Private/Data/Content/
 * downloads/files.yaml describes them, downloads/files/ holds them.
 */
final class SampleFiles
{
    private const string DIRECTORY = '/Resources/Private/Data/Content/downloads';

    /**
     * @return list<array{folder: 'public'|'members'|'team', file: string, path: string, title: array<string, string>, description: array<string, string>}>
     */
    public static function all(): array
    {
        $directory = dirname(__DIR__, 3) . self::DIRECTORY;
        $source = Yaml::parseFile($directory . '/files.yaml');
        $files = [];
        foreach (is_array($source) && is_array($source['files'] ?? null) ? $source['files'] : [] as $file) {
            $folder = is_array($file) ? ($file['folder'] ?? null) : null;
            $name = is_array($file) ? ($file['file'] ?? null) : null;
            if (!in_array($folder, ['public', 'members', 'team'], true) || !is_string($name) || basename($name) !== $name) {
                throw new \RuntimeException('Every sample file needs a name and the folder public, members or team.', 1797760011);
            }
            $path = $directory . '/files/' . $name;
            if (!is_file($path)) {
                throw new \RuntimeException(sprintf('The sample file %s is missing.', $name), 1797760012);
            }
            $files[] = [
                'folder' => $folder,
                'file' => $name,
                'path' => $path,
                'title' => self::texts($file['title'] ?? null, $name),
                'description' => self::texts($file['description'] ?? null, $name),
            ];
        }

        return $files;
    }

    /**
     * @return array<string, string> Language code => text
     */
    private static function texts(mixed $texts, string $name): array
    {
        $result = [];
        foreach (['en', 'de', 'zh', 'hu'] as $language) {
            $text = is_array($texts) ? ($texts[$language] ?? null) : null;
            if (!is_string($text) || $text === '') {
                throw new \RuntimeException(sprintf('%s needs a title and a description in %s.', $name, $language), 1797760013);
            }
            $result[$language] = $text;
        }

        return $result;
    }
}
