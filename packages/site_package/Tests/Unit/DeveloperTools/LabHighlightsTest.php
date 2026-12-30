<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\DeveloperTools;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Command\ApplyLabHighlightsCommand;
use Webconsulting\SitePackage\DeveloperTools\DeveloperToolsPayload;
use Webconsulting\SitePackage\Translation\TranslationMemory;

final class LabHighlightsTest extends TestCase
{
    private const RESOURCES = __DIR__ . '/../../../Resources/';

    public function testHostingIsASinglePageWithThreeIllustrationsAndTheKanikoWorkflow(): void
    {
        $section = DeveloperToolsPayload::hosting();
        self::assertSame([], $section->problems(self::RESOURCES . 'Public/Images/DeveloperTools', DeveloperToolsPayload::HOSTING_SLUG));
        self::assertCount(1, $section->pages());
        $records = $section->payload(123)['records'];
        self::assertSame(123, $records[0]['pid']);
        self::assertSame('/developers/hosting-with-coolify', $records[0]['set']['slug']);
        self::assertCount(3, array_filter($records, static fn (array $record): bool => isset($record['files']['media'][0])));
        $workflow = array_column($records, 'set', 'key')[DeveloperToolsPayload::elementKey('hosting', 'kaniko')];
        self::assertSame('sitepackage_upgradeworkflow', $workflow['CType']);
        self::assertSame('kaniko', $workflow['variant']);
    }

    #[DataProvider('languages')]
    public function testHostingScheduleLinksToTheLocalT3OpsPage(string $language): void
    {
        $records = DeveloperToolsPayload::hosting()->payload(123, static function (string $slug): int {
            self::assertSame('/software/t3-ops', $slug);
            return 987;
        })['records'];
        $schedule = array_column($records, 'set', 'key')[DeveloperToolsPayload::elementKey('hosting', 'renovate')]['content'];
        $memory = TranslationMemory::fromFiles(self::RESOURCES . 'Private/Data/Translations/desiderio/' . $language . '.json', $language);
        $translated = $memory->translate($schedule);
        self::assertNotNull($translated);
        foreach ([$schedule, $translated] as $copy) {
            self::assertStringContainsString('href="t3://page?uid=987"', $copy);
            self::assertStringContainsString('02:15', $copy);
        }
    }

    #[DataProvider('languages')]
    public function testDebuggingResourceSummarisesAllFivePromptsBeforeTheOriginalThread(string $language): void
    {
        $section = DeveloperToolsPayload::debugging();
        self::assertSame([], $section->problems(self::RESOURCES . 'Public/Images/DeveloperTools', DeveloperToolsPayload::DEBUGGING_SLUG));
        $records = $section->payload(123)['records'];
        self::assertCount(4, $records);
        self::assertSame(123, $records[0]['pid']);
        self::assertSame(0, $records[0]['set']['nav_hide']);
        self::assertNotEmpty($records[1]['files']['hero_image']);
        $summary = $records[2]['set'];
        self::assertSame('desiderio_textmedia', $summary['CType']);
        self::assertSame(5, substr_count($summary['content'], '<li>'));
        $post = $records[3]['set'];
        self::assertSame('sitepackage_xpost', $post['CType']);
        self::assertSame('thread', $post['tx_desiderio_anchor']);
        self::assertSame('t3://page?uid=current#thread', $records[1]['set']['primary_button_link']);
        self::assertSame('https://x.com/LDT0545/status/2131534063345291743', $post['tx_sitepackage_x_url']);
        self::assertSame(1, $post['tx_sitepackage_xthread']);
        $memory = TranslationMemory::fromFiles(self::RESOURCES . 'Private/Data/Translations/desiderio/' . $language . '.json', $language);
        foreach ([$records[1]['set']['subheadline'], $summary['header']] as $source) {
            $translated = $memory->translate($source);
            self::assertNotEmpty($translated);
            self::assertNotSame($source, $translated);
        }
        $translatedSummary = $memory->translate($summary['content']);
        self::assertNotNull($translatedSummary);
        self::assertNotSame($summary['content'], $translatedSummary);
        self::assertSame(5, substr_count($translatedSummary, '<li>'));
    }

    public function testSectionOpeningsHaveOnePictureAndLocalisedActions(): void
    {
        $pages = DeveloperToolsPayload::openings()->pages();
        foreach ([DeveloperToolsPayload::hosting(), DeveloperToolsPayload::debugging(), DeveloperToolsPayload::predictions(), DeveloperToolsPayload::styleguide()] as $guide) {
            $pages[] = $guide->pages()[0];
        }
        self::assertCount(14, array_unique(array_column($pages, 'slug')));
        foreach ($pages as $page) {
            $block = $page['blocks'][0];
            self::assertSame('hero', $block['type']);
            self::assertSame('split', $block['layout']);
            self::assertNotEmpty($block['image']['file']);
            foreach (['eyebrow', 'header', 'text', 'link_text', 'link2_text'] as $field) {
                foreach (['en', 'de', 'hu', 'zh'] as $language) {
                    self::assertNotEmpty($block[$field][$language], $page['slug'] . ' ' . $field . ' ' . $language);
                }
            }
        }
    }

    public static function languages(): iterable
    {
        foreach (DeveloperToolsPayload::LANGUAGES as $language) {
            yield $language => [$language];
        }
    }

    #[DataProvider('languages')]
    public function testHomepageAndExtensionsCopyIsTranslatedAndNamesNoNumber(string $language): void
    {
        $memory = TranslationMemory::fromFiles(self::RESOURCES . 'Private/Data/Translations/desiderio/' . $language . '.json', $language);
        foreach (DeveloperToolsPayload::hosting()->memory($language) as $source => $translation) {
            self::assertSame($translation, $memory->translate($source), $source);
        }
        $home = json_decode((string)file_get_contents(self::RESOURCES . 'Private/Data/Content/desiderio/lab-home.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ([$home['catalogue'], $home['extensions']['hero'], $home['extensions']['page']] as $copy) {
            foreach ($copy as $source) {
                self::assertNotNull($memory->translate($source), $source);
                self::assertDoesNotMatchRegularExpression('/\b\d+ (?:website )?(?:tools|extensions|features)/i', $source, 'The feature list counts, the copy does not.');
            }
        }
    }

    #[DataProvider('languages')]
    public function testEasyWorkspaceExplainsAutomaticPublicationInEveryLanguage(string $language): void
    {
        $copy = json_decode((string)file_get_contents(self::RESOURCES . 'Private/Data/Content/desiderio/easy-workspace.json'), true, 512, JSON_THROW_ON_ERROR);
        $memory = TranslationMemory::fromFiles(self::RESOURCES . 'Private/Data/Translations/desiderio/' . $language . '.json', $language);
        foreach ($copy as $fields) {
            foreach ($fields as $source) {
                $translation = $memory->translate($source);
                self::assertNotEmpty($translation, $source);
                self::assertNotSame($source, $translation);
            }
        }
        $notice = $memory->translate($copy['desiderio_contenthighlight']['content']);
        self::assertNotNull($notice);
        self::assertStringContainsString('Autotranslate', $notice);
        self::assertSame(2, substr_count($notice, '<strong>'));
    }

    public function testBothGenerationsOfCreditsLinkToLufoxAndMendel(): void
    {
        foreach (['Netresearch DTT GmbH', 'Netresearch DTT GmbH (now Lufox Digital GmbH)'] as $name) {
            $copy = ApplyLabHighlightsCommand::credit('<p><a href="https://github.com/netresearch/t3x-nr-llm">nr-llm</a> by ' . $name . '. Thank you.</p>');
            foreach (['github.com/CybotTM', 'www.lufox.de/', 'github.com/lufox-digital/t3x-nr-llm'] as $url) {
                self::assertStringContainsString($url, $copy);
            }
            self::assertSame($copy, ApplyLabHighlightsCommand::credit($copy));
        }
        self::assertSame('composer require netresearch/nr-llm', ApplyLabHighlightsCommand::credit('composer require netresearch/nr-llm'));
    }
}
