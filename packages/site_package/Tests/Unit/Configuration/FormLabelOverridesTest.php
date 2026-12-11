<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Configuration;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Forms built on EXT:form (the blog comment form, Desiderio's form elements)
 * showed English validation messages on Chinese and Hungarian pages: TYPO3
 * has no zh/hu language pack in the lab (QA crawl of 2026-12-05).
 */
final class FormLabelOverridesTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function languages(): array
    {
        return ['zh' => ['zh'], 'hu' => ['hu']];
    }

    #[DataProvider('languages')]
    public function testTheValidationMessagesAreTranslated(string $language): void
    {
        $root = dirname(__DIR__, 3);
        $localconf = (string)file_get_contents($root . '/ext_localconf.php');
        self::assertMatchesRegularExpression("/'" . $language . "' => \\[[^\\]]*'form'[^\\]]*\\]/", $localconf);

        $xml = simplexml_load_file($root . '/Resources/Private/Language/Overrides/' . $language . '.form.xlf');
        self::assertNotFalse($xml);
        $xml->registerXPathNamespace('x', 'urn:oasis:names:tc:xliff:document:2.0');
        $units = [];
        foreach ($xml->xpath('//x:unit') ?: [] as $unit) {
            $source = (string)$unit->segment->source;
            $target = (string)$unit->segment->target;
            self::assertNotSame('', trim($target));
            self::assertNotSame($source, $target);
            self::assertSame(substr_count($source, '%s'), substr_count($target, '%s'), (string)$unit['id']);
            self::assertSame('final', (string)$unit->segment['state']);
            $units[] = (string)$unit['id'];
        }
        // "This field is mandatory." (NotEmpty) and the e-mail message, which the comment form shows.
        self::assertContains('validation.error.1221560910', $units);
        self::assertContains('validation.error.1221559976', $units);
    }
}
