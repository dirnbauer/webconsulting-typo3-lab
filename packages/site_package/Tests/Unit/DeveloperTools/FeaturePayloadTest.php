<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DeveloperTools;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Translation\TranslationMemory;

/**
 * The pages below /features that show an extension, and the plugin block they
 * place on their live pages.
 */
final class FeaturePayloadTest extends TestCase
{
    public function testAPluginGetsItsFolderAndTheUidsInItsFlexForm(): void
    {
        $section = new DeveloperToolsPayload([
            ['key' => 'demo', 'parent' => 'root', 'slug' => '/features/demo', 'title' => 'Demo', 'blocks' => [
                ['id' => 'hero', 'type' => 'hero', 'header' => 'Demo'],
            ]],
            ['key' => 'demofolder', 'parent' => 'demo', 'slug' => '/features/demo/records', 'title' => 'Records', 'doktype' => 254, 'uid' => 77],
            ['key' => 'demolist', 'parent' => 'demo', 'slug' => '/features/demo/list', 'title' => 'List', 'plain' => true, 'fe_group' => '-2', 'blocks' => [
                ['id' => 'list', 'type' => 'plugin', 'ctype' => 'demo_list', 'pages' => 'demofolder', 'flexform' => ['sDEF' => ['settings.detailPid' => '@page:demo', 'settings.note' => 'A & B', 'settings.on' => true]]],
            ]],
        ]);
        self::assertSame([], $section->problems(null, '/features/demo'));

        $records = array_column($section->payload(1068)['records'], null, 'key');
        self::assertSame(1068, $records['NEW_devtools_page_demo']['pid']);
        self::assertSame(254, $records['NEW_devtools_page_demofolder']['set']['doktype']);
        self::assertSame(77, $records['NEW_devtools_page_demofolder']['uid']);
        self::assertArrayNotHasKey('uid', $records['NEW_devtools_page_demo']);
        self::assertSame(0, $records['NEW_devtools_page_demolist']['set']['tx_desiderio_h1_sronly']);
        self::assertSame('-2', $records['NEW_devtools_page_demolist']['set']['fe_group']);
        $plugin = $records['NEW_devtools_demolist_list']['set'];
        self::assertSame('demo_list', $plugin['CType']);
        self::assertSame('@NEW_devtools_page_demofolder', $plugin['pages']);

        $links = $section->linkPayload(['NEW_devtools_page_demo' => 12, 'NEW_devtools_demolist_list' => 34])['records'];
        self::assertSame(34, $links[0]['uid']);
        $flexForm = simplexml_load_string((string)$links[0]['set']['pi_flexform']);
        self::assertNotFalse($flexForm);
        self::assertSame(['12', 'A & B', '1'], array_map(strval(...), $flexForm->xpath('//value') ?: []));
    }

    public function testAPluginMustNameAPageOfItsTopic(): void
    {
        $section = new DeveloperToolsPayload([
            ['key' => 'demo', 'parent' => 'root', 'slug' => '/features/demo', 'title' => 'Demo', 'plain' => true, 'blocks' => [
                ['id' => 'list', 'type' => 'plugin', 'ctype' => 'demo_list', 'pages' => 'elsewhere'],
            ]],
        ]);
        self::assertSame(['demo:list: the plugin names the unknown page "elsewhere".'], $section->problems(null, '/features/demo'));
    }

    public function testAGalleryAndASignUpFormBecomeDesiderioElements(): void
    {
        $page = ['key' => 'demo', 'parent' => 'root', 'slug' => '/features/demo', 'title' => 'Demo', 'blocks' => [
            ['id' => 'hero', 'type' => 'hero', 'header' => 'Demo'],
            ['id' => 'pictures', 'type' => 'gallery', 'header' => 'Themes', 'items' => [
                ['file' => 'demo/one.webp', 'title' => 'One', 'alt' => 'The first theme'],
            ]],
            ['id' => 'form', 'type' => 'signup', 'header' => 'Subscribe', 'privacy' => 'Use an invented address.', 'items' => [['title' => 'Short']]],
        ]];
        $section = new DeveloperToolsPayload([$page]);
        self::assertSame([], $section->problems(null, '/features/demo'));

        $records = array_column($section->payload(1068)['records'], null, 'key');
        self::assertSame('desiderio_gallery', $records['NEW_devtools_demo_pictures']['set']['CType']);
        $picture = $records['NEW_devtools_demo_pictures_1'];
        self::assertSame('One', $picture['set']['title']);
        self::assertSame('The first theme', $picture['files']['image'][0]['alternative']);
        self::assertStringEndsWith('demo/one.webp', $picture['files']['image'][0]['source']);
        self::assertSame('desiderio_newslettersignup', $records['NEW_devtools_demo_form']['set']['CType']);
        self::assertSame('Use an invented address.', $records['NEW_devtools_demo_form']['set']['privacy_text']);
        self::assertSame('Short', $records['NEW_devtools_demo_form_1']['set']['text']);

        unset($page['blocks'][1]['items'][0]['alt']);
        self::assertSame(['demo:pictures: gallery image demo/one.webp has no alternative text.'], (new DeveloperToolsPayload([$page]))->problems(null, '/features/demo'));
    }

    public function testEveryTopicIsConsistentAndTranslated(): void
    {
        $resources = dirname(__DIR__, 3) . '/Resources';
        $memories = [];
        foreach (DeveloperToolsPayload::LANGUAGES as $language) {
            $memories[$language] = TranslationMemory::fromFiles($resources . '/Private/Data/Translations/desiderio/' . $language . '.json', $language);
        }
        $problems = [];
        foreach (DeveloperToolsPayload::featureTopics() as $topic) {
            $section = DeveloperToolsPayload::feature($topic);
            array_push($problems, ...$section->problems($resources . '/Public/Images/DeveloperTools', DeveloperToolsPayload::FEATURES_SLUG . '/' . $topic));
            foreach ($memories as $language => $memory) {
                foreach ($section->memory($language) as $source => $translation) {
                    if ($memory->translate($source) !== $translation) {
                        $problems[] = sprintf('%s: "%s"; run Build/Scripts/build-developer-tools-memory.php --feature=%s', $language, $source, $topic);
                    }
                }
            }
        }
        self::assertSame([], $problems);
    }
}
