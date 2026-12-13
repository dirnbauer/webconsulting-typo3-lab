<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Unit\EventListener;

use PHPUnit\Framework\TestCase;
use Webconsulting\DocxEditor\PageSync\Document\Paragraph;
use Webconsulting\DocxEditor\PageSync\Document\Text;
use Webconsulting\DocxEditor\PageSync\Matching\Event\ModifyContentTypeProposalsEvent;
use Webconsulting\DocxEditor\PageSync\Matching\FieldMapping;
use Webconsulting\DocxEditor\PageSync\Matching\MatchContext;
use Webconsulting\DocxEditor\PageSync\Matching\Placement;
use Webconsulting\DocxEditor\PageSync\Matching\Proposal;
use Webconsulting\DocxEditor\PageSync\Segmentation\Part;
use Webconsulting\DocxEditor\PageSync\Segmentation\PartShape;
use Webconsulting\SitePackage\EventListener\PreferWordParagraphs;

final class PreferWordParagraphsTest extends TestCase
{
    public function testShortParagraphOutranksDividerWithoutInflatingItsFit(): void
    {
        $p = new Paragraph([new Text('The gate opens at nine on Saturday.')]);
        $placement = new Placement(new FieldMapping(), 1, 0);
        $divider = new Proposal('desiderio_contentdivider', 1, $placement, 'label');
        $text = new Proposal('text', 0.94, $placement, 'body');
        $part = new Part('one', [$p], new PartShape(body: [$p]));
        $event = new ModifyContentTypeProposalsEvent($part, [$divider, $text], [], new MatchContext(1));
        $listener = new PreferWordParagraphs();
        $listener($event);
        $preferred = $event->getProposals()[1];
        self::assertGreaterThan($divider->rank(), $preferred->rank());
        self::assertSame($text->score, $preferred->score);
        self::assertSame($placement, $preferred->placement);

        foreach ([[$divider], [$text->withScore(0.5, 'weak')]] as $proposals) {
            $event = new ModifyContentTypeProposalsEvent($part, $proposals, [], new MatchContext(1));
            $listener($event);
            self::assertSame($proposals, $event->getProposals());
        }
    }
}
