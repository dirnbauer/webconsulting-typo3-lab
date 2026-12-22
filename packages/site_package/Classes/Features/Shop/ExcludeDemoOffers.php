<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

/** Keep fictional prices, stock and ratings out of machine-readable offers. */
#[AsEventListener('site-package/exclude-nook-offers')]
final class ExcludeDemoOffers
{
    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $request = $event->getRequest();
        $routing = $request->getAttribute('routing');
        if (!$routing instanceof PageArguments || $routing->getPageId() !== Nook::PRODUCT
            || $request->getAttribute('site')?->getIdentifier() !== 'desiderio') {
            return;
        }

        // Commerce adds the Product script directly to the document head,
        // outside Fluid. Leave the site's other structured data intact.
        $content = preg_replace_callback(
            '~<script type="application/ld\+json">([^<]+)</script>~',
            static function (array $match): string {
                $data = json_decode($match[1], true);
                return ($data['@type'] ?? null) === 'Product' && Nook::isDemoSku($data['sku'] ?? '')
                    ? '' : $match[0];
            },
            $event->getContent(),
        );
        if ($content !== null) {
            $event->setContent($content);
        }
    }
}
