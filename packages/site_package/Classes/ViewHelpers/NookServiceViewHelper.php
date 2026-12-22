<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use WapplerSystems\Commerce\Checkout\CheckoutSummary;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\DemoDocuments;
use Webconsulting\SitePackage\Features\Shop\DemoOrders;

final class NookServiceViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly DemoOrders $orders, private readonly DemoDocuments $documents) {}

    public function initializeArguments(): void
    {
        $this->registerArgument('summary', CheckoutSummary::class, 'Reviewed checkout');
    }

    /** @return array<string, mixed> */
    public function render(): array
    {
        $owner = $this->request()?->getCookieParams()[DemoOrders::COOKIE] ?? null;
        if (!is_string($owner) || $owner === '') {
            return [];
        }
        $summary = $this->arguments['summary'];
        if ($summary instanceof CheckoutSummary) {
            return ['token' => $this->orders->token($owner, 'place', 0, $summary)];
        }
        $history = $this->orders->history($owner);
        foreach ($history as &$order) {
            foreach (['cash', 'withdraw', 'refund', ...DemoDocuments::TYPES] as $action) {
                if (!in_array($action, DemoDocuments::TYPES, true) || $this->documents->available($order, $action)) {
                    $order['tokens'][$action] = $this->orders->token($owner, $action, (int)$order['uid']);
                }
            }
            foreach (['crdate', 'paid_at', 'canceled_at'] as $field) {
                if ($order[$field]) {
                    $order['date'][$field] = DemoDocuments::date((int)$order[$field]);
                }
            }
            if ($order['paid_at']) {
                $order['date']['until'] = DemoDocuments::date((int)$order['paid_at'], true);
            }
        }
        return ['orders' => $history];
    }
}
