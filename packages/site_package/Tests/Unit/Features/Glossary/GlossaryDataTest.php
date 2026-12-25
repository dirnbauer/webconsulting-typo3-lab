<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\Features\Glossary;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\Features\Glossary\GlossaryData;

final class GlossaryDataTest extends TestCase
{
    #[Test]
    public function theSampleGlossaryIsConsistent(): void
    {
        $data = GlossaryData::fromDirectory();

        self::assertCount(80, $data->terms);
        self::assertSame([], $data->problems());
    }

    #[Test]
    public function noWordingIsLeftInEnglish(): void
    {
        foreach (GlossaryData::fromDirectory()->terms as $term) {
            foreach (['de', 'zh', 'hu'] as $language) {
                self::assertNotSame($term['en']['short'], $term[$language]['short'], $term['key']);
                self::assertNotSame($term['en']['text'], $term[$language]['text'], $term['key']);
            }
            self::assertMatchesRegularExpression('/\p{Han}/u', $term['zh']['short'], $term['key']);
        }
    }

    #[Test]
    public function textBecomesEscapedParagraphsWithCode(): void
    {
        self::assertSame(
            '<p>Use <code>&lt;f:for&gt;</code> &amp; more.</p><p>Second "one".</p>',
            GlossaryData::html("Use `<f:for>` & more.\n\nSecond \"one\".\n"),
        );
    }

    #[Test]
    public function relatedTermsAreLinkedByTheirRecord(): void
    {
        $data = GlossaryData::fromDirectory();
        $term = $data->terms[0];
        $uids = array_flip(array_column($data->terms, 'key'));

        $descriptions = $data->descriptions($term, 'de', $uids);

        self::assertSame(['Erklärung', 'Weitere Begriffe zum Thema'], array_column($descriptions, 'meaning'));
        self::assertSame(count($term['related']), substr_count($descriptions[1]['text'], 't3://record?identifier=glossary&amp;uid='));
        $related = $data->terms[$uids[$term['related'][0]]]['de'];
        self::assertStringContainsString('>' . $related['name'] . '</a>: ' . $related['short'] . '</li>', html_entity_decode($descriptions[1]['text']));
    }
}
