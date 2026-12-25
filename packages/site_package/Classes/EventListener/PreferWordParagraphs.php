<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use Webconsulting\DocxEditor\PageSync\Document\Paragraph;
use Webconsulting\DocxEditor\PageSync\Matching\Event\ModifyContentTypeProposalsEvent;

#[AsEventListener(identifier: 'site-package/word-paragraphs')]
final class PreferWordParagraphs
{
    public function __invoke(ModifyContentTypeProposalsEvent $event): void
    {
        $shape = $event->part->shape;
        if ($shape->body === [] || $shape->images || $shape->items || $shape->links
            || $shape->subtitle || $shape->quote || $shape->table || $shape->code) {
            return;
        }
        foreach ($shape->body as $block) {
            if (!$block instanceof Paragraph) {
                return;
            }
        }

        // A short sentence also fits a divider label. Keep prose in the body field.
        $proposals = $event->getProposals();
        foreach ($proposals as $key => $proposal) {
            if ($proposal->cType === 'text' && $proposal->score >= 0.9) {
                $proposals[$key] = $proposal->withScore($proposal->score, $proposal->rule, 0.2);
                $event->setProposals($proposals);
                return;
            }
        }
    }
}
