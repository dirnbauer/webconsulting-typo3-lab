<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use WapplerSystems\Commerce\Order\Event\BeforeOrderPlacedEvent;

/** A second checkout element placed elsewhere must not sell sample furniture. */
#[AsEventListener('site-package/refuse-nook-orders')]
final class RefuseDemoOrders
{
    public function __invoke(BeforeOrderPlacedEvent $event): void
    {
        if ($event->site !== 'desiderio') {
            return;
        }
        foreach ($event->summary->cart->lines as $line) {
            if (Nook::isDemoSku($line->sku)) {
                $event->refuse('Nook is a demonstration shop. No order has been placed.');
                return;
            }
        }
    }
}
