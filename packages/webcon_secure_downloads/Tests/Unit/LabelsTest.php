<?php

declare(strict_types=1);

namespace Webconsulting\WebconSecureDownloads\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class LabelsTest extends TestCase
{
    public function testInventoryAndLogLabelsInAllBackendLanguages(): void
    {
        $root = dirname(__DIR__, 2) . '/Resources/Private/';
        $english = [];
        foreach (['en', 'de', 'hu', 'zh'] as $language) {
            $prefix = $language === 'en' ? '' : $language . '.';
            $xml = simplexml_load_file($root . 'Language/' . $prefix . 'locallang.xlf');
            self::assertInstanceOf(\SimpleXMLElement::class, $xml);
            $labels = [];
            foreach ($xml->file->body->{'trans-unit'} as $unit) {
                $key = (string)$unit['id'];
                $labels[$key] = trim((string)($prefix === '' ? $unit->source : $unit->target));
                self::assertNotSame('', $labels[$key], $language . ' ' . $key);
                if ($prefix !== '') {
                    self::assertSame($english[$key], (string)$unit->source);
                }
            }
            if ($language === 'en') {
                $english = $labels;
            }
            self::assertSame(array_keys($english), array_keys($labels));
            $message = \MessageFormatter::formatMessage($language, $labels['confirmPage'], ['pageId' => 10995]);
            self::assertIsString($message);
            self::assertStringContainsString('10995', $message);
            foreach ([1, 25] as $total) {
                $status = \MessageFormatter::formatMessage($language, $labels['matches'], ['shown' => '__shown__', 'total' => $total]);
                self::assertIsString($status);
                self::assertSame(1, substr_count($status, '__shown__'));
                self::assertStringContainsString((string)$total, $status);
            }
        }
        self::assertStringContainsString('arguments="{pageId: id}"', (string)file_get_contents($root . 'Partials/Log.fluid.html'));
    }
}
