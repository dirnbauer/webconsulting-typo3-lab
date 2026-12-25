<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\ViewHelpers;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\ViewHelpers\TranscriptViewHelper;

final class TranscriptViewHelperTest extends TestCase
{
    public function testTheFirstTimestampIsShownOnlyOnce(): void
    {
        $helper = new TranscriptViewHelper();
        $helper->setArguments(['content' => '<p><strong>0:00</strong> Bild &amp; Ton.</p>'
            . '<p><strong>0:07</strong> 第二段。</p><p><strong>10:23</strong> Vége.</p>']);
        self::assertSame([
            'lead' => ['time' => '0:00', 'content' => 'Bild & Ton.'],
            'rest' => [
                ['time' => '0:07', 'content' => '第二段。'],
                ['time' => '10:23', 'content' => 'Vége.'],
            ],
        ], $helper->render());
    }

    public function testMixedRichTextKeepsItsMarkup(): void
    {
        $lead = '<p><strong>0:00</strong> Erste Zeile.</p>';
        $rest = '<p class="note"><a href="t3://page?uid=1">第二段。</a></p><p>Vége.</p>';
        $helper = new TranscriptViewHelper();
        $helper->setArguments(['content' => $lead . "\n" . $rest]);
        self::assertSame([
            'lead' => ['time' => '', 'content' => $lead],
            'rest' => [['time' => '', 'content' => $rest]],
        ], $helper->render());
    }

    public function testSingleParagraphHasNothingToExpand(): void
    {
        $helper = new TranscriptViewHelper();
        $helper->setArguments(['content' => '<p>One line.</p>']);
        self::assertSame(['lead' => ['time' => '', 'content' => '<p>One line.</p>'], 'rest' => []], $helper->render());
    }
}
