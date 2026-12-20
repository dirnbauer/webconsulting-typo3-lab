<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Newsletter;

use PHPUnit\Framework\TestCase;

final class PresetLabelsTest extends TestCase
{
    public function testEveryWizardPresetReferencesAnApprovedLabelInEachLanguage(): void
    {
        $root = dirname(__DIR__, 4);
        $setup = (string)file_get_contents($root . '/Configuration/Sets/Newsletter/setup.typoscript');
        preg_match_all('/^\s*label\s*=\s*(.+)$/m', $setup, $matches);
        self::assertCount(3, $matches[1]);
        foreach (['', 'de.', 'hu.', 'zh.'] as $prefix) {
            $file = 'Resources/Private/Language/newsletter.xlf';
            $xml = simplexml_load_file($root . '/Resources/Private/Language/' . $prefix . 'newsletter.xlf');
            self::assertInstanceOf(\SimpleXMLElement::class, $xml);
            $labels = [];
            foreach ($xml->file->unit as $unit) {
                $segment = $unit->segment;
                if ($prefix !== '') {
                    self::assertSame('final', (string)$segment['state']);
                    self::assertNotSame((string)$segment->source, (string)$segment->target);
                }
                $labels['LLL:EXT:site_package/' . $file . ':' . $unit['id']] = trim((string)($prefix === '' ? $segment->source : $segment->target));
            }
            foreach ($matches[1] as $reference) {
                self::assertNotEmpty($labels[$reference] ?? '', $prefix . $reference);
            }
        }
    }
}
