<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use Dompdf\Dompdf;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\JsonResponse;

/** Keep billing outside the shopping agent, its model prompts and protocol traces. */
final readonly class AgentInvoice
{
    public function __construct(private DemoDelivery $delivery, private ConnectionPool $pool) {}

    /** @param array<string,mixed> $post */
    public function handle(ServerRequestInterface $request, array $post): JsonResponse
    {
        $id = $post['reference'] ?? null;
        $nonce = $post['browser'] ?? null;
        $billing = DemoBilling::validate($post);
        if ($request->getHeaderLine('Sec-Fetch-Site') !== 'same-origin'
            || $request->getHeaderLine('X-Demo-Invoice') !== 'ucp'
            || !is_string($id) || !preg_match('/^[A-F0-9]{8}$/D', $id)
            || !is_string($nonce) || !preg_match('/^[a-f0-9-]{36}$/D', $nonce)
            || !$billing) {
            return new JsonResponse(['status' => 'invalid'], 400);
        }

        // Resolve only the referring sandbox order. Never accept prices, email content
        // or attachment bytes from a client. No buyer or transcript is returned.
        $db = $this->pool->getConnectionForTable('tx_agentnexus_object');
        $rows = $db->fetchAllAssociative(
            "SELECT payload, tstamp FROM tx_agentnexus_object WHERE protocol='ucp' AND kind='checkout' AND state='completed'
             AND source='agent' AND tstamp >= ? AND object_id LIKE ? LIMIT 2",
            [time() - 3600, '%' . strtolower($id)],
        );
        if (count($rows) !== 1) {
            return new JsonResponse(['status' => 'unavailable'], 404);
        }
        $checkout = json_decode($rows[0]['payload'], true, flags: JSON_THROW_ON_ERROR);
        if (($checkout['order']['label'] ?? '') !== 'Sandbox order ' . $id || ($checkout['currency'] ?? '') !== 'EUR') {
            return new JsonResponse(['status' => 'unavailable'], 404);
        }
        $scope = 'ucp:' . $nonce . ':' . $checkout['id'];
        $status = match ($post['demoInvoice']) {
            'request' => $this->delivery->challenge($request, $scope, $billing['email']),
            'verify' => $this->delivery->confirm(
                $scope, $billing['email'], is_string($post['code'] ?? null) ? $post['code'] : '',
                fn(): Email => $this->invoice($checkout, $billing, $id, (int)$rows[0]['tstamp']),
            ),
            default => 'invalid',
        };
        return new JsonResponse(['status' => $status]);
    }

    /** @param array<string,mixed> $checkout
     * @param array<string,string> $billing
     */
    private function invoice(array $checkout, array $billing, string $id, int $time): Email
    {
        $number = 'DEMO-UCP-' . $id;
        $warning = 'DEMO · No payment, delivery or fiscal value';
        $body = ['Agent Nexus · UCP demo store', 'Sample invoice ' . $number, DemoDocuments::date($time),
            $billing['name'], $billing['street'], $billing['zip'] . ' ' . $billing['city'] . ' · AT', $billing['email'], ''];
        $amount = static function (array $totals): string {
            $cents = array_column($totals, 'amount', 'type')['total'] ?? throw new \UnexpectedValueException('Missing sandbox total.');
            return 'EUR ' . number_format((int)$cents / 100, 2, '.', ',');
        };
        foreach ($checkout['line_items'] as $line) {
            $body[] = (int)$line['quantity'] . ' × ' . $line['item']['title'] . ' · ' . $amount($line['totals']);
        }
        $body[] = 'Total · ' . $amount($checkout['totals']);
        $pdf = new Dompdf();
        $pdf->setPaper('A4');
        $pdf->loadHtml('<meta charset="UTF-8"><style>body{font:12pt/1.7 "DejaVu Sans";overflow-wrap:anywhere}b{color:#972e14}</style>'
            . '<b>' . $warning . '</b><h1>' . $number . '</h1>' . nl2br(htmlspecialchars(implode("\n", $body))), 'UTF-8');
        $pdf->render();
        return (new Email())->subject('[DEMO] Agent Nexus · ' . $number)
            ->text($warning . "\n\nYour requested sample invoice is attached.")
            ->attach((string)$pdf->output(), $number . '.pdf', 'application/pdf');
    }
}
