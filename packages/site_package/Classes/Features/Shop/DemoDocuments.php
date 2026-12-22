<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use Dompdf\Dompdf;
use Dompdf\Options;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** Build a private, printable copy from the stored order, never from submitted amounts. */
final readonly class DemoDocuments
{
    public const TYPES = ['invoice', 'contract', 'receipt', 'ack', 'credit'];

    public function __construct(private LanguageServiceFactory $languages) {}

    public static function date(int $timestamp, bool $day14 = false): string
    {
        $date = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone('Europe/Vienna'));
        return $day14 ? $date->modify('+14 days')->format('d.m.Y') : $date->format('d.m.Y H:i:s T');
    }

    /** @param array<string, mixed> $row */
    public function available(array $row, string $type): bool
    {
        return match ($type) {
            'invoice', 'contract' => true,
            'receipt' => isset($row['demo']['receipt']),
            'ack' => (int)$row['canceled_at'] > 0,
            'credit' => isset($row['demo']['credit']),
            default => false,
        };
    }

    /** @param array<string, mixed> $row */
    public function download(array $row, SiteLanguage $language, string $type): ResponseInterface
    {
        $locale = $language->getLocale()->getLanguageCode();
        $lang = $this->languages->createFromSiteLanguage($language);
        $t = static fn(string $key): string => htmlspecialchars($lang->sL('LLL:EXT:site_package/Resources/Private/Language/nook.xlf:' . $key));
        $money = static fn(float $amount): string => 'EUR ' . number_format($amount, 2, '.', ',');
        $demo = $row['demo'] ?? [];
        [$number, $at] = match ($type) {
            'receipt' => [$demo['receipt'], $row['paid_at']],
            'credit' => [$demo['credit'], $demo['refunded']],
            'ack' => [$row['order_number'], $row['canceled_at']],
            'contract' => [$row['order_number'], $row['crdate']],
            default => [$row['invoice_number'], $row['crdate']],
        };
        $html = <<<'HTML'
<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
@page { margin: 82pt 46pt 60pt; }
body { color: #242721; font: 10pt/1.5 "DejaVu Sans"; }
header { position: fixed; top: -50pt; left: 0; right: 0; border-top: 3pt solid #ca4120; padding: 8pt 0; color: #963014; font-size: 9pt; }
h1 { font-size: 20pt; line-height: 1.3; margin: 12pt 0; }
small { color: #51554d; font-size: 9pt; }
table { margin: 14pt 0; border-collapse: collapse; width: 100%; }
td { padding: 8pt 4pt; border-bottom: 1px solid #ccc; }
td:nth-child(2) { white-space: nowrap; }
td:last-child { text-align: right; white-space: nowrap; }
tr.total { background: #f2ebe1; font-weight: bold; }
p { margin: 10pt 0; }
</style></head><body>
HTML;
        $html .= '<header>' . $t('service.stamp') . '</header><b>Nook Demo</b> · Musterweg 1 · 1010 Wien · AT · studio@nook.invalid'
            . '<h1>' . $t('service.' . $type) . '<br>' . htmlspecialchars($number) . '</h1>'
            . self::date((int)$at) . ' · ' . htmlspecialchars($row['order_number']) . ' · ' . htmlspecialchars($row['invoice_number'])
            . '<p>Alex Muster · Beispielgasse 2 · 1010 Wien · AT · alex@example.invalid</p>';
        if ($type === 'ack') {
            $html .= '<p><b>' . $t('service.statement') . '</b> ' . htmlspecialchars($row['order_number']) . '</p>';
        }
        $catalogue = NookTranslations::read($locale) ?: NookCatalogue::read();
        $html .= '<table>';
        foreach ($row['lines'] as $line) {
            $item = $catalogue[$line['sku']] ?? [];
            $html .= '<tr><td>' . htmlspecialchars($line['sku'] . ' · ' . ($item['name'] ?? $line['title']))
                . '<br><small>' . htmlspecialchars(implode(' · ', array_intersect_key($item, array_flip(['dimensions', 'material', 'color']))))
                . '</small></td><td>' . (int)$line['quantity'] . ' × ' . $money((float)$line['unit_price'])
                . '</td><td>' . $money((float)$line['row_total']) . '</td></tr>';
        }
        $gross = (float)$row['grand_total'];
        $tax = (float)$row['tax_total'];
        foreach (['collectionPoint' => 0, 'service.net' => $gross - $tax, 'service.tax' => $tax, 'total' => $gross] as $key => $value) {
            $html .= '<tr class="' . $key . '"><td colspan="2">' . $t($key) . '</td><td>' . $money($value) . '</td></tr>';
        }
        $html .= '</table>' . $t('service.payment');
        if ($type === 'receipt' || $type === 'credit') {
            $html .= '<p><b>' . $t($type === 'receipt' ? 'service.paid' : 'service.credit') . ' · ' . $money($gross) . '</b></p>';
        }
        if ($type === 'contract') {
            foreach (['order', 'conditions', 'support', 'privacy', 'right', 'returnPolicy', 'model', 'rights', 'mediation'] as $key) {
                $html .= '<p>' . $t('service.' . $key) . '</p>';
            }
            $html .= 'Internet Ombudsstelle · www.ombudsstelle.at · kontakt@ombudsstelle.at';
        }
        $options = new Options();
        if ($locale === 'zh') {
            $fonts = GeneralUtility::getFileAbsFileName('EXT:site_package/Resources/Private/Fonts');
            $cache = Environment::getVarPath() . '/cache/nook-fonts';
            GeneralUtility::mkdir_deep($cache);
            $options->setChroot([$fonts])->setFontDir($cache)->setFontCache($cache);
            $pdf = new Dompdf($options);
            $pdf->getFontMetrics()->registerFont(['family' => 'NookSC', 'weight' => 'normal', 'style' => 'normal'], 'file://' . $fonts . '/NookSC.ttf');
            $html = str_replace(['DejaVu Sans', '</style>'], ['NookSC', 'b,h1,tr.total{font-weight:normal}body{overflow-wrap:anywhere}</style>'], $html);
        } else {
            $pdf = new Dompdf($options);
        }
        $pdf->setPaper('A4');
        $pdf->loadHtml($html . '</body></html>', 'UTF-8');
        $pdf->render();
        $response = new Response();
        $response->getBody()->write((string)$pdf->output());
        return $response->withHeader('Content-Type', 'application/pdf')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $number . '-' . $type . '.pdf"');
    }
}
