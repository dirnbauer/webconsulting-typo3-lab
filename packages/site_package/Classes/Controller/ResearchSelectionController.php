<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Controller;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use Webconsulting\SitePackage\Research\Catalog;
use Webconsulting\SitePackage\Research\Labels;
use Webconsulting\SitePackage\Research\Search;

final class ResearchSelectionController extends ActionController
{
    public function __construct(
        private readonly Catalog $catalog,
        private readonly Search $search,
        private readonly LanguageServiceFactory $languages,
    ) {}

    public function listAction(): ResponseInterface
    {
        $ids = GeneralUtility::intExplode(',', (string)($this->settings['entries'] ?? ''), true);
        $pid = $this->catalog->pid();
        $language = $this->request->getAttribute('language');
        if (!$ids || !$pid || !$language) {
            return $this->htmlResponse('');
        }

        // Entries and their topics live on the atlas page. Invalidate embedding pages on edits there.
        $this->request->getAttribute('frontend.cache.collector')?->addCacheTags(new CacheTag('pageId_' . $pid));
        $labels = new Labels($this->languages->createFromSiteLanguage($language));
        $this->view->assignMultiple([
            'atlasPid' => $pid,
            'items' => $this->search->selection($ids, $labels),
        ]);
        return $this->htmlResponse();
    }
}
