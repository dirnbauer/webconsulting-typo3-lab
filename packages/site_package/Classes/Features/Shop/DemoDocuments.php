<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Options;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use WapplerSystems\Commerce\Invoice\InvoiceSettings;
use WapplerSystems\Commerce\Store\StoreSettings;

/** Build a private, printable copy from the stored order, never from submitted amounts. */
final readonly class DemoDocuments
{
    public const TYPES = ['invoice', 'contract', 'receipt', 'ack', 'credit'];

    public function __construct(private ViewFactoryInterface $views, private DemoTerms $terms) {}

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
    public function download(array $row, ServerRequestInterface $request, string $type): ResponseInterface
    {
        $data = $this->data($row, $request, $type);
        $response = new Response();
        $response->getBody()->write($this->pdf($data, $request));
        return $response->withHeader('Content-Type', 'application/pdf')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $data['filename'] . '"');
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function data(array $row, ServerRequestInterface $request, string $type): array
    {
        /** @var SiteLanguage $language */
        $language = $request->getAttribute('language');
        /** @var Site $site */
        $site = $request->getAttribute('site');
        $invoice = InvoiceSettings::fromSite($site, $language->getLanguageId());
        $store = StoreSettings::of($site, $language->getLanguageId());
        $locale = $language->getLocale()->getLanguageCode();
        $demo = $row['demo'] ?? [];
        [$number, $at] = match ($type) {
            'receipt' => [$demo['receipt'], $row['paid_at']],
            'credit' => [$demo['credit'], $demo['refunded']],
            'ack' => [$row['order_number'], $row['canceled_at']],
            'contract' => [$row['order_number'], $row['crdate']],
            default => [$row['invoice_number'], $row['crdate']],
        };
        $items = [];
        foreach ($row['lines'] as $line) {
            $items[] = [
                'sku' => $line['sku'],
                'description' => $line['title'],
                'choices' => $line['details'],
                'specs' => implode(' · ', array_filter([$line['dimensions'], $line['material'], $line['color']])),
                'quantity' => (int)$line['quantity'],
                'unitPrice' => $line['unit_price'],
                'amount' => $line['row_total'],
            ];
        }
        return [
            'billing' => $row['billing'] ?? [
                'name' => 'Alex Muster', 'street' => 'Beispielgasse 2', 'zip' => '1010',
                'city' => 'Wien', 'email' => 'alex@example.invalid',
            ],
            'filename' => $number . '-' . $type . '.pdf',
            'timestamp' => $at,
            'locale' => $locale,
            // Older demo orders predate the per-language snapshot.
            'terms' => $type === 'contract' ? explode("\n\n", $demo['terms_' . $locale] ?? $this->terms->text($language)) : [],
            'seller' => $invoice,
            'bank' => (string)$store->get('commerce.bankDetails', ''),
            'iban' => implode(' ', str_split($invoice->iban, 4)),
            'logo' => base64_encode((string)file_get_contents(__DIR__ . '/../../../Resources/Private/Templates/Nook/Mark.svg')),
            'issued' => (new \DateTimeImmutable('@' . $at))->setTimezone(new \DateTimeZone('Europe/Vienna'))->format('d.m.Y'),
            'digitalOnly' => $row['digitalOnly'],
            'titleKey' => $row['digitalOnly'] && $type === 'receipt' ? 'digital.receipt' : 'document.' . $type,
            'type' => $type,
            'number' => $number,
            'date' => self::date((int)$at),
            'orderNumber' => $row['order_number'],
            'invoiceNumber' => $row['invoice_number'],
            'items' => $items,
            'net' => (float)$row['grand_total'] - (float)$row['tax_total'],
            'tax' => $row['tax_total'],
            'total' => $row['grand_total'],
        ];
    }

    /** @param array<string, mixed> $data */
    public function pdf(array $data, ServerRequestInterface $request): string
    {
        $view = $this->views->create(new ViewFactoryData(
            templateRootPaths: ['EXT:site_package/Resources/Private/Templates/'],
            request: $request,
        ));
        $view->assignMultiple($data);
        $pdf = $this->renderer($data['locale']);
        $pdf->setPaper('A4');
        $pdf->loadHtml($view->render('Nook/InvoiceModern'), 'UTF-8');
        $pdf->render();
        $pdf->getCanvas()->page_script(self::markPage(...));

        return (string)$pdf->output();
    }

    private function renderer(string $locale): Dompdf
    {
        $options = new Options();
        $options->setIsJavascriptEnabled(false);
        $fonts = GeneralUtility::getFileAbsFileName('EXT:site_package/Resources/Private/Fonts');
        // Dompdf keys registered fonts by source path, even when a subset gains glyphs.
        $revision = hash_file('xxh3', $fonts . '/NookSC.ttf');
        $cache = Environment::getVarPath() . '/cache/nook-fonts/' . $revision;
        GeneralUtility::mkdir_deep($cache);
        $options->setChroot([$fonts])->setFontDir($cache)->setFontCache($cache);
        $pdf = new Dompdf($options);
        $metrics = $pdf->getFontMetrics();
        foreach (['normal' => 'NookSans-400', 'bold' => 'NookSans-650'] as $weight => $name) {
            $metrics->registerFont(['family' => 'Nook Sans', 'weight' => $weight, 'style' => 'normal'], 'file://' . $fonts . '/' . $name . '.ttf');
        }
        if ($locale === 'zh') {
            $metrics->registerFont(['family' => 'NookSC', 'weight' => 'normal', 'style' => 'normal'], 'file://' . $fonts . '/NookSC.ttf');
        }
        return $pdf;
    }

    /** Apply after pagination, including continuation pages and the contract appendix. */
    private static function markPage(int $page, int $count, Canvas $canvas, FontMetrics $fonts): void
    {
        $width = $canvas->get_width();
        $height = $canvas->get_height();
        $font = $fonts->getFont('Nook Sans', 'bold') ?? throw new \RuntimeException('Missing Nook document font.');
        $canvas->save();
        $canvas->set_opacity(0.62);
        $canvas->image(__DIR__ . '/../../../Resources/Private/Templates/Nook/Demo.svg', ($width - 540) / 2, ($height - 360) / 2, 540, 360);
        $canvas->restore();
        $canvas->set_opacity(1);
        $folio = $page . ' / ' . $count;
        $canvas->text($width - 44 - $fonts->getTextWidth($folio, $font, 8.5), $height - 42, $folio, $font, 8.5);
    }
}
