<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\StartPage;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Page\PageInformation;

final class SectionLevel
{
    /** @param array<string, mixed> $conf */
    #[AsAllowedCallable]
    public function bodyAttribute(string $content, array $conf, ServerRequestInterface $request): string
    {
        $page = $request->getAttribute('frontend.page.information');
        $site = $request->getAttribute('site');
        if (!$page instanceof PageInformation || !$site instanceof Site || $page->getId() === $site->getRootPageId()) {
            return '';
        }
        // The catalogue has its own count headline and a film with the same title as the page.
        if (rtrim((string)$page->getPageRecord()['slug'], '/') === '/desiderio/content-elements') {
            return ' data-lab-level="overview" data-lab-catalog';
        }
        // Use the page tree, since slugs such as /desiderio/content-elements/ omit their parent.
        if ((int)$page->getPageRecord()['pid'] === $site->getRootPageId()) {
            return ' data-lab-level="section"';
        }
        $pages = GeneralUtility::makeInstance(PageRepository::class);
        $children = $pages->getMenu($page->getId(), '*', 'sorting', 'AND nav_hide=0 AND doktype=1');
        return $children === [] ? ' data-lab-level="detail"' : ' data-lab-level="overview"';
    }
}
