<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Translation;

use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use ThieleUndKlose\Autotranslate\Translation\TranslatedText;
use Webconsulting\SitePackage\Translation\RiverStoryProvider;

#[BackupGlobals(true)]
final class RiverStoryProviderTest extends TestCase
{
    private const ORIGINAL = ['translationProviderClass' => 'previous', 'caching' => true];

    protected function setUp(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate'] = self::ORIGINAL;
    }

    public function testMemoryCoversTheConfiguredFieldsAndPreservesMarkupAndOrder(): void
    {
        $config = Yaml::parseFile(__DIR__ . '/../../../Configuration/Autotranslate/Demo.yaml');
        self::assertSame('', $config['autotranslatePagesLanguages']);
        self::assertSame('', $config['autotranslateTtContentLanguages']);
        self::assertSame('media', $config['autotranslateTtContentFileReferences']);
        self::assertSame('alternative', $config['autotranslateSysFileReferenceTextfields']);

        $source = Yaml::parseFile(RiverStoryProvider::SOURCE);
        $german = Yaml::parseFile(dirname(RiverStoryProvider::SOURCE) . '/autotranslate.de.yaml');
        $provider = new RiverStoryProvider();
        $provider->withMemory(static function () use ($provider, $config, $source, $german): void {
            $active = $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate'];
            self::assertSame(RiverStoryProvider::class, $active['translationProviderClass']);
            self::assertFalse($active['caching']);

            $references = 0;
            foreach (['page' => $source['page']] + $source['elements'] as $name => $record) {
                $page = $name === 'page';
                $fields = explode(',', $config[$page ? 'autotranslatePagesTextfields' : 'autotranslateTtContentTextfields']);
                $expected = $page ? $german['page'] : $german['elements'][$name];
                if (isset($record['image'])) {
                    ++$references;
                    $fields[] = 'alternative';
                    self::assertNotEmpty($record['alternative']);
                    self::assertNotEmpty($expected['alternative']);
                }
                $input = array_intersect_key($record, array_flip($fields));
                $texts = array_map(static fn(string $text): string => str_replace("\n", "\r\n", $text), array_values($input));
                $results = $provider->translate($texts, 'EN', 'DE', isset($input['content']));
                self::assertCount(count($texts), $results);
                foreach (array_keys($input) as $index => $field) {
                    $result = $results[$index];
                    self::assertInstanceOf(TranslatedText::class, $result);
                    self::assertSame($expected[$field], $result->text);
                    self::assertNotSame($input[$field], $result->text);
                    preg_match_all('/<[^>]+>/', $input[$field], $before);
                    preg_match_all('/<[^>]+>/', $result->text, $after);
                    self::assertSame($before, $after);
                }
            }
            self::assertSame(4, $references);
        });
        self::assertSame(self::ORIGINAL, $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate']);
    }

    public function testAnUnrelatedTextAbortsAndRestoresTheProvider(): void
    {
        $provider = new RiverStoryProvider();
        try {
            $provider->withMemory(static fn() => $provider->translate(['Unrelated article'], 'EN', 'DE'));
            self::fail('An unknown passage must fail.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('outside the river story', $exception->getMessage());
        }
        self::assertSame(self::ORIGINAL, $GLOBALS['TYPO3_CONF_VARS']['EXTENSIONS']['autotranslate']);
        $this->expectException(\LogicException::class);
        $provider->translate(['Which side is left?'], 'EN', 'DE');
    }

    public function testAnotherLanguageIsRejectedEvenForKnownText(): void
    {
        $provider = new RiverStoryProvider();
        $this->expectException(\LogicException::class);
        $provider->withMemory(static fn() => $provider->translate(['Which side is left?'], 'EN', 'HU'));
    }
}
