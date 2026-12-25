<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use WapplerSystems\Commerce\Checkout\CheckoutSummary;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\Features\Shop\DemoDelivery;
use Webconsulting\SitePackage\Features\Shop\DemoDocuments;
use Webconsulting\SitePackage\Features\Shop\DemoOrders;

final class NookServiceViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly DemoOrders $orders, private readonly DemoDocuments $documents, private readonly DemoDelivery $delivery) {}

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
        $language = $this->request()?->getAttribute('language');
        if ($summary instanceof CheckoutSummary && $language instanceof SiteLanguage) {
            return ['token' => $this->orders->reviewToken($owner, $summary, $language)];
        }
        $locale = $language instanceof SiteLanguage ? $language->getLocale()->getLanguageCode() : 'en';
        $history = $this->orders->history($owner, 0, $locale);
        $format = new \IntlDateFormatter(
            $language instanceof SiteLanguage ? (string)$language->getLocale() : 'en',
            \IntlDateFormatter::MEDIUM,
            \IntlDateFormatter::SHORT,
            'Europe/Vienna',
        );
        foreach ($history as &$order) {
            $order['placed'] = $format->format((int)$order['crdate']);
            $order['paymentLabels'] = $order['digitalOnly'] ? 'digital' : 'service';
            $order['hasFiles'] = !$order['canceled_at'] && in_array('downloadable', array_column($order['lines'], 'product_type'), true);
            foreach ($order['downloads'] as &$file) {
                $file['until'] = DemoDocuments::date($file['expires_at']);
            }
            unset($file);
            $order['state'] = match (true) {
                isset($order['demo']['credit']) => 'refunded',
                $order['canceled_at'] && $order['payment_status'] === 'paid' => 'refunding',
                (bool)$order['canceled_at'] => 'withdrawn',
                (bool)$order['paid_at'] => $order['digitalOnly'] ? 'settled' : 'paid',
                $order['digitalOnly'] => 'payment',
                default => 'pending',
            };
            foreach ($order['lines'] as &$line) {
                // Reuse the 128 px thumbnail prepared for the product finder.
                $path = '/nook/' . $line['catalogueSku'] . '/1.webp';
                if (preg_match('/^NK-[0-9]{3}$/D', $line['catalogueSku']) && is_file(Environment::getPublicPath() . '/fileadmin' . $path)) {
                    $line['image'] = '1:' . $path;
                }
            }
            unset($line);
            $order['additionalLines'] = array_splice($order['lines'], 3);
            foreach (['cash', 'withdraw', 'refund', ...DemoDocuments::TYPES] as $action) {
                if (!in_array($action, DemoDocuments::TYPES, true) || $this->documents->available($order, $action)) {
                    $order['tokens'][$action] = $this->orders->token($owner, $action, (int)$order['uid']);
                }
            }
            if (!empty($order['billing'])) {
                $order['tokens']['verify'] = $this->orders->token($owner, 'verify', (int)$order['uid']);
                $order['tokens']['requestCode'] = $this->orders->token($owner, 'requestCode', (int)$order['uid']);
                $order['delivery'] = $order['invoice_sent_at'] ? 'sent'
                    : $this->delivery->status($order['tokens']['verify'], $order['billing']['email']);
            } else {
                $order['billing'] = ['name' => 'Alex Muster', 'email' => 'alex@example.invalid'];
            }
            foreach (['paid_at', 'canceled_at'] as $field) {
                if ($order[$field]) {
                    $order['date'][$field] = DemoDocuments::date((int)$order[$field]);
                }
            }
            if ($order['paid_at']) {
                $order['date']['until'] = DemoDocuments::date((int)($order['digitalOnly'] ? $order['crdate'] : $order['paid_at']), true);
            }
        }
        return ['orders' => $history];
    }
}
