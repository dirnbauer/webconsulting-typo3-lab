<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DeveloperTools;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;

final class ScormTest extends TestCase
{
    public function testTheSixPlayersUseTheirOwnSingleUnitPackages(): void
    {
        $section = DeveloperToolsPayload::feature('scorm');
        $records = array_column($section->payload(1068)['records'], null, 'key');
        $uids = array_combine(array_keys($records), range(100, 99 + count($records)));
        $links = array_column($section->linkPayload($uids)['records'], 'set', 'uid');
        $pages = [];
        foreach ($records as $key => $record) {
            if (($record['set']['CType'] ?? '') !== 'lms3scormplayer_scormplayeriframe') {
                continue;
            }
            $pages[] = $record['pid'];
            $package = $records[$key . '_package'];
            self::assertSame($record['pid'], $package['pid']);
            $form = simplexml_load_string($links[$uids[$key]]['pi_flexform']);
            self::assertNotFalse($form);
            self::assertSame((string)$uids[$key . '_package'], (string)$form->xpath('//field[@index="settings.scrompackage"]/value')[0]);
            self::assertSame('all', (string)$form->xpath('//field[@index="settings.runtimemode"]/value')[0]);

            $folder = dirname(__DIR__, 3) . '/Resources/Private/Fixtures/Scorm/';
            $name = basename($package['files']['zip_file'][0]['source']);
            $zip = new \ZipArchive();
            self::assertTrue($zip->open($folder . $name));
            $manifest = simplexml_load_string((string)$zip->getFromName('imsmanifest.xml'));
            self::assertNotFalse($manifest);
            $units = $manifest->xpath('//*[local-name()="resource"][@adlcp:scormType="sco" or @adlcp:scormtype="sco"]');
            self::assertCount(1, $units);
            self::assertNotFalse($zip->locateName((string)$units[0]['href']));
            if (str_starts_with($name, 'family-')) {
                foreach (glob($folder . 'family/*') ?: [] as $source) {
                    self::assertSame(file_get_contents($source), $zip->getFromName(basename($source)));
                }
            }
            $slug = explode('-v', $name)[0];
            if (in_array($slug, ['klassenchat', 'eltern', 'unterricht'], true)) {
                $assets = $folder . 'medien/';
                $data = json_decode((string)file_get_contents($assets . $slug . '.json'), true, flags: JSON_THROW_ON_ERROR);
                self::assertSame($package['set']['name'], $data['title']);
                self::assertCount(6, $data['steps']);
                foreach ($data['steps'] as $step) {
                    self::assertCount(3, $step['options']);
                    self::assertArrayHasKey($step['answer'], $step['options']);
                }
                $script = (string)$zip->getFromName('data.js');
                self::assertSame($data + ['id' => $slug], json_decode(substr(trim($script), strlen('const course = '), -1), true, flags: JSON_THROW_ON_ERROR));
                foreach (['index.html', 'course.css', 'course.js', 'sponsor.js', 'sponsor.svg'] as $asset) {
                    self::assertSame(file_get_contents($assets . $asset), $zip->getFromName($asset));
                }
            }
            $zip->close();
        }
        self::assertCount(6, $pages);
        self::assertCount(6, array_unique($pages));
    }
}
