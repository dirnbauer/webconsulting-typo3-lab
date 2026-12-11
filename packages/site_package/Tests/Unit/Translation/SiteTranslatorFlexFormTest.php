<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Translation;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Translation\SiteTranslator;
use Webconsulting\SitePackage\Translation\TranslationScope;

/**
 * A translated Powermail plugin is a copy of the English one: localize copies
 * its FlexForm, so the sender's mail had an English subject and text on every
 * German, Chinese and Hungarian page (QA crawl of 2026-12-05). The listed
 * settings are translated, everything else stays as it is.
 */
final class SiteTranslatorFlexFormTest extends TestCase
{
    private const SOURCE = '<?xml version="1.0" encoding="utf-8" standalone="yes" ?><T3FlexForms><data>'
        . '<sheet index="sender"><language index="lDEF">'
        . '<field index="settings.flexform.sender.subject"><value index="vDEF">Thank you for your request</value></field>'
        . '<field index="settings.flexform.sender.email"><value index="vDEF">office@example.org</value></field>'
        . '</language></sheet>'
        . '<sheet index="thx"><language index="lDEF">'
        . '<field index="settings.flexform.thx.body"><value index="vDEF">Thank you for your submission.</value></field>'
        . '<field index="settings.flexform.thx.redirect"><value index="vDEF">42</value></field>'
        . '</language></sheet></data></T3FlexForms>';

    private const KEYS = ['settings.flexform.sender.subject', 'settings.flexform.thx.body'];

    public function testListedSettingsAreTranslatedAndTheRestKept(): void
    {
        $memory = ['Thank you for your request' => 'Vielen Dank für Ihre Anfrage', 'Thank you for your submission.' => 'Vielen Dank für Ihre Nachricht.'];
        $result = SiteTranslator::translateFlexFormValues(self::SOURCE, self::SOURCE, self::KEYS, static fn(string $text): string => $memory[$text] ?? $text);

        self::assertIsArray($result);
        self::assertSame('Vielen Dank für Ihre Anfrage', $result['data']['sender']['lDEF']['settings.flexform.sender.subject']['vDEF']);
        self::assertSame('office@example.org', $result['data']['sender']['lDEF']['settings.flexform.sender.email']['vDEF']);
        self::assertSame('Vielen Dank für Ihre Nachricht.', $result['data']['thx']['lDEF']['settings.flexform.thx.body']['vDEF']);
        self::assertSame('42', $result['data']['thx']['lDEF']['settings.flexform.thx.redirect']['vDEF']);
    }

    public function testNothingToWriteWithoutAMemoryEntryOrWhenAlreadyTranslated(): void
    {
        self::assertNull(SiteTranslator::translateFlexFormValues(self::SOURCE, '', self::KEYS, static fn(string $text): string => $text));
        self::assertNull(SiteTranslator::translateFlexFormValues(self::SOURCE, '', [], static fn(string $text): string => 'x'));
        self::assertNull(SiteTranslator::translateFlexFormValues('', '', self::KEYS, static fn(string $text): string => 'x'));

        $translatedXml = str_replace(['Thank you for your request', 'Thank you for your submission.'], ['Danke', 'Gesendet'], self::SOURCE);
        $memory = ['Thank you for your request' => 'Danke', 'Thank you for your submission.' => 'Gesendet'];
        self::assertNull(SiteTranslator::translateFlexFormValues(self::SOURCE, $translatedXml, self::KEYS, static fn(string $text): string => $memory[$text] ?? $text));
    }

    public function testTheScopeNamesFlexFormSettings(): void
    {
        $scope = TranslationScope::fromArray(['flexFormFields' => ['tt_content' => ['pi_flexform' => ['settings.flexform.sender.subject']]]]);

        self::assertSame(['settings.flexform.sender.subject'], $scope->flexFormKeys('tt_content', 'pi_flexform'));
        self::assertSame([], $scope->flexFormKeys('tt_content', 'bodytext'));
    }

    public function testTheDesiderioScopeTranslatesThePowermailMails(): void
    {
        $scope = TranslationScope::fromFile(dirname(__DIR__, 3) . '/Resources/Private/Data/Translations/desiderio/scope.json');

        self::assertContains('settings.flexform.sender.subject', $scope->flexFormKeys('tt_content', 'pi_flexform'));
        self::assertContains('settings.flexform.sender.body', $scope->flexFormKeys('tt_content', 'pi_flexform'));
    }
}
