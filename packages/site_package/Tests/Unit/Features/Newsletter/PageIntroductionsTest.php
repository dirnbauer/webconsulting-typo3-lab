<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Newsletter;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Features\Newsletter\PageIntroductions;
use Webconsulting\SitePackage\Features\Newsletter\PinnedPageUids;
use Webconsulting\SitePackage\Translation\TranslationMemory;

final class PageIntroductionsTest extends TestCase
{
    private const string RESOURCES = __DIR__ . '/../../../../Resources/Private/Data';

    public function testEveryPageOfASignUpHasATranslatedIntroduction(): void
    {
        $texts = PageIntroductions::texts(self::RESOURCES . '/Newsletter/introductions.yaml');
        self::assertEqualsCanonicalizing(array_values(array_diff(array_keys(PinnedPageUids::PAGES), ['/newsletter'])), array_keys($texts));
        foreach (DeveloperToolsPayload::LANGUAGES as $language) {
            $memory = TranslationMemory::fromFiles(self::RESOURCES . '/Translations/desiderio/' . $language . '.json', $language);
            foreach ($texts as $slug => $text) {
                self::assertNotNull($memory->translate($text), $language . ' ' . $slug);
            }
        }
    }

    public function testPagesWithAFormAskForInventedData(): void
    {
        $texts = PageIntroductions::texts(self::RESOURCES . '/Newsletter/introductions.yaml');
        foreach (['/newsletter/sign-up', '/newsletter/link-expired', '/newsletter/unsubscribed'] as $slug) {
            self::assertStringContainsString('This is a demo', $texts[$slug]);
            self::assertStringContainsString('invented address', $texts[$slug]);
        }
    }
}
