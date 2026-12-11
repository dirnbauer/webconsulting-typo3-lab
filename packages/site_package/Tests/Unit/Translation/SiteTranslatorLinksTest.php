<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Translation;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Translation\SiteTranslator;
use Webconsulting\SitePackage\Translation\TranslationMemory;

/**
 * A translation's link targets follow its original's, unless the memory names
 * a different target for that language. Localize copies a link once; before
 * this, a link changed on the original stayed old in every translation
 * (/de|zh|hu/ai/netresearch-talk/ kept netresearch.github.io, QA of 2026-12-05).
 */
final class SiteTranslatorLinksTest extends TestCase
{
    private const string OLD = 'https://netresearch.github.io/modularer-ki-stack-page/';
    private const string NEW = 'https://lufox-digital.github.io/modularer-ki-stack-page/';

    /** @return array<string, array<string, mixed>> */
    private static function columns(): array
    {
        return [
            'title' => ['config' => ['type' => 'input']],
            'link' => ['config' => ['type' => 'link']],
            'button_link' => ['l10n_mode' => 'exclude', 'config' => ['type' => 'link']],
        ];
    }

    private static function entry(TranslationMemory $memory): callable
    {
        return static fn(string $link): ?string => $memory->entry($link);
    }

    public function testALinkChangedOnTheOriginalReachesTheTranslation(): void
    {
        $memory = new TranslationMemory('de', ['Slides' => 'Folien']);
        $changes = SiteTranslator::linkChanges(self::columns(), ['title' => 'Slides', 'link' => self::NEW], ['title' => 'Folien', 'link' => self::OLD], self::entry($memory));

        self::assertSame(['link' => self::NEW], $changes);
    }

    public function testADeliberateTargetForTheLanguageStays(): void
    {
        $german = 'https://lufox-digital.github.io/modularer-ki-stack-page/de/';
        $memory = new TranslationMemory('de', [self::NEW => $german]);

        // Already the deliberate target: nothing to do.
        self::assertSame([], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], ['link' => $german], self::entry($memory)));
        // A translation that still holds the original's target gets the language's own.
        self::assertSame(['link' => $german], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], ['link' => self::NEW], self::entry($memory)));
        // The memory names a target for another original only: the changed original wins.
        $other = new TranslationMemory('de', [self::OLD => $german]);
        self::assertSame(['link' => self::NEW], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], ['link' => $german], self::entry($other)));
    }

    public function testALinkAddedToTheOriginalIsAddedToTheTranslation(): void
    {
        $memory = new TranslationMemory('hu', []);

        self::assertSame(['link' => self::NEW], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], ['link' => ''], self::entry($memory)));
    }

    public function testALinkRemovedFromTheOriginalIsRemovedFromTheTranslation(): void
    {
        $memory = new TranslationMemory('zh', [self::OLD => 'https://example.com/zh/']);

        self::assertSame(['link' => ''], SiteTranslator::linkChanges(self::columns(), ['link' => ''], ['link' => self::OLD], self::entry($memory)));
        self::assertSame(['link' => ''], SiteTranslator::linkChanges(self::columns(), ['link' => '  '], ['link' => 'https://example.com/zh/'], self::entry($memory)));
    }

    public function testEqualLinksOtherFieldsAndMissingTranslationsChangeNothing(): void
    {
        $memory = new TranslationMemory('de', []);

        self::assertSame([], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], ['link' => self::NEW . ' '], self::entry($memory)));
        // "exclude" links are DataHandler's to synchronise, text fields the memory's.
        self::assertSame([], SiteTranslator::linkChanges(self::columns(), ['title' => 'A', 'button_link' => self::NEW], ['title' => 'B', 'button_link' => self::OLD], self::entry($memory)));
        self::assertSame([], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], null, self::entry($memory)));
        self::assertSame([], SiteTranslator::linkChanges(self::columns(), ['link' => self::NEW], ['title' => 'no link column read'], self::entry($memory)));
    }

    public function testTheMemoryEntryIsOnlyAnExplicitEntry(): void
    {
        $memory = new TranslationMemory('de', [self::NEW => 'https://example.com/de/', '<p>Hello</p>' => '<p>Hallo</p>']);

        self::assertSame('https://example.com/de/', $memory->entry(self::NEW));
        // translate() treats a bare address as language neutral; entry() does not invent one.
        self::assertNull($memory->entry(self::OLD));
        self::assertNull($memory->entry('Hello'));
        self::assertNull($memory->entry(''));
    }
}
