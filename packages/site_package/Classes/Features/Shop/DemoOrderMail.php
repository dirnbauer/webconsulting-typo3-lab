<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Fluid\View\FluidViewAdapter;
use Webconsulting\WebconNewsletter\Email\EmailRenderer;
use Webconsulting\WebconNewsletter\Email\TokenRepository;

/** Render the same MIME document for download and verified delivery. */
final readonly class DemoOrderMail
{
    public function __construct(
        private DemoDocuments $documents,
        private ViewFactoryInterface $views,
        private LanguageServiceFactory $languages,
        private TokenRepository $tokens,
    ) {}

    /** @param array<string, mixed> $row */
    public function render(array $row, ServerRequestInterface $request, string $type, string $orderUrl, bool $download): ResponseInterface
    {
        $message = $this->compose($row, $request, $type, $orderUrl, $download);
        if (!$message instanceof Email) {
            return $message;
        }
        $response = new Response();
        $response->getBody()->write($message->toString());
        return $response->withHeader('Content-Type', 'message/rfc822')
            ->withHeader('Content-Disposition', 'attachment; filename="' . $row['order_number'] . '-' . $type . '.eml"');
    }

    /**
     * @param array<string,mixed> $row
     * @return ($download is true ? Email : HtmlResponse)
     */
    public function compose(array $row, ServerRequestInterface $request, string $type, string $orderUrl, bool $download = true): Email|HtmlResponse
    {
        /** @var SiteLanguage $language */
        $language = $request->getAttribute('language');
        /** @var Site $site */
        $site = $request->getAttribute('site');
        $post = (array)$request->getParsedBody();
        $preset = is_string($post['preset'] ?? null) ? $post['preset'] : (string)$site->getSettings()->get('desiderio.shadcn.preset', 'b0');
        $theme = $this->tokens->forPreset($preset);
        if (($post['scheme'] ?? '') === 'dark') {
            $theme['light'] = $theme['dark'];
        }

        $data = $this->documents->data($row, $request, $type);
        $lang = $this->languages->createFromSiteLanguage($language);
        $label = $lang->sL('LLL:EXT:site_package/Resources/Private/Language/nook.xlf:mail.' . $type);
        $copyKey = match (true) {
            $row['digitalOnly'] && $type === 'invoice' => 'digital.invoice',
            $row['digitalOnly'] && $type === 'receipt' => $row['downloads'] ? 'digital.confirmation' : 'digital.serviceReceipt',
            $row['digitalOnly'] && $type === 'credit' => 'digital.credit',
            default => 'mail.copy.' . $type,
        };
        $subject = '[DEMO] Nook · ' . $label . ' · ' . $row['order_number'];
        $mark = (string)file_get_contents(__DIR__ . '/../../../Resources/Private/Templates/Nook/Mark.png');
        $view = $this->views->create(new ViewFactoryData(
            templateRootPaths: ['EXT:site_package/Resources/Private/Templates/'],
            request: $request,
        ));
        if ($view instanceof FluidViewAdapter) {
            // The newsletter document uses Outlook's Office and VML elements.
            $resolver = $view->getRenderingContext()->getViewHelperResolver();
            $resolver->addNamespace('o', null);
            $resolver->addNamespace('v', null);
        }
        $view->assignMultiple($data + [
            'settings' => EmailRenderer::theme($theme, false, false, []),
            'subject' => $subject,
            'copyKey' => $copyKey,
            'heading' => $label,
            'orderUrl' => $orderUrl,
            'mark' => $download ? 'cid:mark@nook.invalid' : 'data:image/png;base64,' . base64_encode($mark),
        ]);
        $html = $view->render('Nook/OrderEmail');
        if (!$download) {
            return (new HtmlResponse($html))
                ->withHeader('Content-Security-Policy', "default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
        }

        $email = (new Email())
            ->from(new Address('studio@nook.invalid', 'Nook Demo'))
            ->to(new Address($data['billing']['email'], $data['billing']['name']))
            ->subject($subject)
            ->date(new \DateTimeImmutable('@' . $data['timestamp']))
            ->html($html)
            ->text(html_entity_decode(trim($view->render('Nook/OrderText')), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            ->addPart((new DataPart($mark, 'mark.png', 'image/png'))->asInline()->setContentId('mark@nook.invalid'));
        foreach ($type === 'invoice' ? ['invoice', 'contract'] : [$type] as $document) {
            $attachment = $document === $type ? $data : $this->documents->data($row, $request, $document);
            $email->attach($this->documents->pdf($attachment, $request), $attachment['filename'], 'application/pdf');
        }

        return $email;
    }
}
