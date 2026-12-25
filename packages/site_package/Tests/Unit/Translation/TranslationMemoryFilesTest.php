<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Translation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Command\ContentTranslateCommand;
use Webconsulting\SitePackage\ContentAudit\Canon;
use Webconsulting\SitePackage\Translation\TranslationMemory;
use Webconsulting\SitePackage\Translation\TranslationScope;

/**
 * The shipped translation memories and their fragments (`<lang>.d/*.json`):
 * every translation keeps the markup, the code, the links and the
 * placeholders of its source, the German ones address the reader with "Sie",
 * and a fragment never contradicts the memory it extends.
 *
 * A third-party quotation may keep the original form of address in a
 * fragment when the canon grants the exact German text an address waiver.
 * The shared memories always use the formal address.
 */
final class TranslationMemoryFilesTest extends TestCase
{
    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function memoryFiles(): iterable
    {
        foreach (glob(ContentTranslateCommand::MEMORY_DIRECTORY . '/*/*.json') ?: [] as $path) {
            if (basename($path) !== 'scope.json') {
                yield basename(dirname($path)) . '/' . basename($path) => [$path, basename($path, '.json')];
            }
        }
        foreach (glob(ContentTranslateCommand::MEMORY_DIRECTORY . '/*/*.d/*.json') ?: [] as $path) {
            yield basename(dirname($path, 2)) . '/' . basename(dirname($path)) . '/' . basename($path) => [$path, basename(dirname($path), '.d')];
        }
    }

    public function testFragmentsExtendTheirMemoryWithoutContradictingIt(): void
    {
        $memories = 0;
        foreach (iterator_to_array(self::memoryFiles()) as [$path, $language]) {
            if (str_ends_with(basename(dirname($path)), '.d')) {
                continue;
            }
            $memories++;
            // Throws on a fragment that translates a source differently.
            $memory = TranslationMemory::fromFiles($path, $language);
            self::assertGreaterThanOrEqual(TranslationMemory::fromFile($path, $language)->count(), $memory->count());
        }
        self::assertGreaterThan(0, $memories);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function scopeFiles(): iterable
    {
        foreach (glob(ContentTranslateCommand::MEMORY_DIRECTORY . '/*/scope.json') ?: [] as $path) {
            yield basename(dirname($path)) => [$path];
        }
    }

    public function testEverySiteHasAScopeAndAMemory(): void
    {
        $siteDirectories = glob(ContentTranslateCommand::MEMORY_DIRECTORY . '/*', GLOB_ONLYDIR) ?: [];
        self::assertNotEmpty($siteDirectories);
        foreach ($siteDirectories as $directory) {
            self::assertFileExists($directory . '/scope.json');
            $baseMemories = array_filter(
                glob($directory . '/*.json') ?: [],
                static fn (string $file): bool => basename($file) !== 'scope.json'
            );
            self::assertNotEmpty($baseMemories, basename($directory) . ' must have at least one base translation memory');
        }
    }

    public function testLocalizedRecordFoldersHavePageTranslations(): void
    {
        $directory = ContentTranslateCommand::MEMORY_DIRECTORY . '/desiderio';
        $scope = TranslationScope::fromFile($directory . '/scope.json');
        foreach (['events', 'glossary', 'jobs'] as $feature) {
            $folder = \Symfony\Component\Yaml\Yaml::parseFile($directory . '/../../Content/features/' . $feature . '/90-records.yaml');
            self::assertContains($folder['slug'], $scope->recordFolders);
            foreach (['de', 'zh', 'hu'] as $language) {
                $memory = TranslationMemory::fromFile($directory . '/' . $language . '.d/feature-' . $feature . '.json', $language);
                self::assertSame($folder['title'][$language], $memory->entry($folder['title']['en']));
            }
        }
    }

    #[DataProvider('scopeFiles')]
    public function testScopeFileIsReadable(string $path): void
    {
        $scope = TranslationScope::fromFile($path);
        $data = json_decode((string)file_get_contents($path), true);

        // The memory directory is the canon site key the command resolves --site to.
        self::assertIsArray($data);
        self::assertSame(basename(dirname($path)), $data['site'] ?? null);
        foreach ($scope->recordTables as $table) {
            self::assertMatchesRegularExpression('/^[a-z0-9_]+$/', $table);
        }
        foreach ($scope->skip as $rule) {
            self::assertGreaterThan(0, $rule['page']);
        }
    }

    #[DataProvider('memoryFiles')]
    public function testTranslationsKeepMarkupCodeAndLinks(string $path, string $language): void
    {
        $strings = $this->strings($path, $language);
        $problems = [];
        foreach ($strings as $source => $translation) {
            if (trim($translation) === '' && trim($source) !== '') {
                $problems[] = 'empty translation for: ' . mb_strimwidth($source, 0, 80, '…');
                continue;
            }
            foreach (['tags' => $this->tags(...), 'code' => $this->code(...), 'links' => $this->links(...)] as $what => $extract) {
                if ($extract($source) !== $extract($translation)) {
                    $problems[] = sprintf('%s differ in: %s', $what, mb_strimwidth($source, 0, 80, '…'));
                }
            }
        }

        self::assertSame([], $problems);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function germanMemoryFiles(): iterable
    {
        foreach (self::memoryFiles() as $label => [$path, $language]) {
            if ($language === 'de') {
                yield $label => [$path];
            }
        }
    }

    #[DataProvider('germanMemoryFiles')]
    public function testGermanAddressesTheReaderWithSie(string $path): void
    {
        $canon = Canon::fromFile();
        $pattern = $canon->address['sie'] ?? '';
        self::assertNotSame('', $pattern);
        $fragment = str_ends_with(basename(dirname($path)), '.d');
        $informal = [];
        foreach ($this->strings($path, 'de') as $translation) {
            if ($fragment && in_array('address', $canon->quotedRules($translation, 'de'), true)) {
                continue;
            }
            if (preg_match('/' . $pattern . '/u', strip_tags($translation), $match) === 1) {
                $informal[] = $match[0] . ' in: ' . mb_strimwidth(strip_tags($translation), 0, 80, '…');
            }
        }

        self::assertSame([], $informal);
    }

    /**
     * @return array<string, string>
     */
    private function strings(string $path, string $language): array
    {
        $data = json_decode((string)file_get_contents($path), true);
        self::assertIsArray($data, $path . ' is valid JSON');
        self::assertSame($language, $data['language'] ?? null, 'the file name is the language');
        self::assertIsArray($data['strings'] ?? null);
        self::assertSame(count($data['strings']), TranslationMemory::fromFile($path, $language)->count(), 'no two sources differ only in whitespace or link targets');
        $strings = [];
        foreach ($data['strings'] as $source => $translation) {
            self::assertIsString($translation);
            $strings[(string)$source] = $translation;
        }

        return $strings;
    }

    /**
     * Tags with their attributes, except those that hold text.
     *
     * @return list<string>
     */
    private function tags(string $html): array
    {
        preg_match_all('/<\s*(\/?)\s*([a-zA-Z][a-zA-Z0-9]*)([^>]*)>/', $html, $matches, PREG_SET_ORDER);
        $tags = [];
        foreach ($matches as $match) {
            preg_match_all('/([a-zA-Z-]+)\s*=\s*("[^"]*"|\'[^\']*\')/', $match[3], $attributes, PREG_SET_ORDER);
            $kept = [];
            foreach ($attributes as $attribute) {
                if (!in_array(strtolower($attribute[1]), ['title', 'alt', 'aria-label'], true)) {
                    $kept[] = $attribute[1] . '=' . $attribute[2];
                }
            }
            sort($kept);
            $tags[] = $match[1] . strtolower($match[2]) . ' ' . implode(' ', $kept);
        }
        sort($tags);

        return $tags;
    }

    /**
     * @return list<string>
     */
    private function code(string $html): array
    {
        preg_match_all('/<code[^>]*>(.*?)<\/code>/is', $html, $matches);
        $code = $matches[1];
        sort($code);

        return $code;
    }

    /**
     * @return list<string>
     */
    private function links(string $html): array
    {
        preg_match_all('#(?:https?|t3|mailto):[^\s"<>)]+#', $html, $matches);
        $links = $matches[0];
        sort($links);

        return $links;
    }
}
