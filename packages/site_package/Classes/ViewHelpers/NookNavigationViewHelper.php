<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WapplerSystems\Commerce\Cart\CartSummaryResponder;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\Nook;

/**
 * The menu can be cached on product pages. The cart count must always come
 * from the visitor's own private CartSummaryResponder response.
 */
final class NookNavigationViewHelper extends AbstractRequestAwareViewHelper
{
    /**
     * @return array{shopPid: int, cartPid: int, checkoutPid: int, summaryUrl: string, currentPid: int, categories: list<array{pid: int, title: string, active: bool}>}
     */
    public function render(): array
    {
        $request = $this->request();
        $site = $request?->getAttribute('site');
        $language = $request?->getAttribute('language');
        $routing = $request?->getAttribute('routing');
        $current = $routing instanceof PageArguments ? $routing->getPageId() : 0;
        $categories = [];
        if ($site instanceof Site) {
            $request?->getAttribute('frontend.cache.collector')?->addCacheTags(new CacheTag('pageId_' . Nook::SHOP));
            $pages = GeneralUtility::makeInstance(PageRepository::class)->getMenu(Nook::SHOP);
            foreach (array_keys(Nook::CATEGORIES) as $pid) {
                if (isset($pages[$pid])) {
                    $categories[] = [
                        'pid' => $pid,
                        'title' => $pages[$pid]['nav_title'] ?: $pages[$pid]['title'],
                        'active' => $current === $pid,
                    ];
                }
            }
        }

        return [
            'shopPid' => Nook::SHOP,
            'cartPid' => Nook::CART,
            'checkoutPid' => Nook::CHECKOUT,
            'summaryUrl' => $site instanceof Site ? CartSummaryResponder::path($site)
                . ($language instanceof SiteLanguage ? '?language=' . $language->getLanguageId() : '') : '',
            'currentPid' => $current,
            'categories' => $categories,
        ];
    }
}
