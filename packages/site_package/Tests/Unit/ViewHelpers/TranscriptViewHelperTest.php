<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\ViewHelpers;

use PHPUnit\Framework\TestCase;
use Webconsulting\SitePackage\ViewHelpers\TranscriptViewHelper;

final class TranscriptViewHelperTest extends TestCase
{
    public function testTheFirstTimestampIsShownOnlyOnce(): void
    {
        $lead = '<p><strong>0:00</strong> Erste Zeile.</p>';
        $rest = '<p class="note">第二段。</p><p>Vége.</p>';
        $helper = new TranscriptViewHelper();
        $helper->setArguments(['content' => $lead . "\n" . $rest]);
        self::assertSame(['lead' => $lead, 'rest' => $rest], $helper->render());
    }

    public function testSingleParagraphHasNothingToExpand(): void
    {
        $helper = new TranscriptViewHelper();
        $helper->setArguments(['content' => '<p>One line.</p>']);
        self::assertSame(['lead' => '<p>One line.</p>', 'rest' => ''], $helper->render());
    }
}
