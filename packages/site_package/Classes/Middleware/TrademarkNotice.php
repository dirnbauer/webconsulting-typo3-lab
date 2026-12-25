<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\SystemResource\Publishing\SystemResourcePublisherInterface;
use TYPO3\CMS\Core\SystemResource\Publishing\UriGenerationOptions;
use TYPO3\CMS\Core\SystemResource\SystemResourceFactory;

/**
 * The TYPO3 trademark notice on every HTML page of the lab, in the page's
 * language: "TYPO3 is a registered trademark of the TYPO3 Association …".
 *
 * Themes that print it in their own footer (Desiderio's
 * `desiderio.footer.trademarkNotice`) mark it with `data-trademark-notice`;
 * such pages are left alone, so the notice never appears twice. Every other
 * theme gets one small line before `</body>`. Runs inside
 * content-length-headers, so the length header counts the line; the page
 * cache keeps the page without it.
 */
final readonly class TrademarkNotice implements MiddlewareInterface
{
    public const MARKER = 'data-trademark-notice';
    private const LABEL = 'LLL:EXT:site_package/Resources/Private/Language/trademark.xlf:notice';

    public function __construct(
        private LanguageServiceFactory $languageServiceFactory,
        private SystemResourceFactory $resourceFactory,
        private SystemResourcePublisherInterface $publisher,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $language = $request->getAttribute('language');
        if (!$language instanceof SiteLanguage
            || !str_starts_with(strtolower($response->getHeaderLine('Content-Type')), 'text/html')
            || (int)($request->getQueryParams()['type'] ?? 0) !== 0
            || isset($request->getQueryParams()['elPreview'])
        ) {
            return $response;
        }
        $source = (string)$response->getBody();
        if (str_contains($source, self::MARKER)) {
            return $response;
        }
        $text = $this->languageServiceFactory->createFromSiteLanguage($language)->sL(self::LABEL);
        // Keep the notice compatible with both cached and dynamic pages,
        // including sites whose CSP does not use per-request nonces.
        $styleUrl = (string)$this->publisher->generateUri(
            $this->resourceFactory->createPublicResource('EXT:site_package/Resources/Public/Css/trademark-notice.css'),
            $request,
            new UriGenerationOptions(cacheBusting: true),
        );
        $html = self::withNotice($source, $text, $language->getLocale()->getLanguageCode(), $styleUrl);
        if ($html === null) {
            return $response;
        }
        $body = new Stream('php://temp', 'rw');
        $body->write($html);
        return $response->withBody($body)->withoutHeader('Content-Length');
    }

    /**
     * The page with the notice before its last `</body>`, or null when the
     * page has no body end, already shows the notice, or the text is empty.
     */
    public static function withNotice(string $html, string $text, string $lang, string $styleUrl = ''): ?string
    {
        $end = strripos($html, '</body>');
        if ($text === '' || $end === false || str_contains($html, self::MARKER)) {
            return null;
        }
        $notice = '<p class="site-trademark-notice" ' . self::MARKER . ' lang="' . htmlspecialchars($lang) . '">'
            . htmlspecialchars($text) . '</p>';
        $html = substr_replace($html, $notice, $end, 0);
        $head = stripos($html, '</head>');
        if ($head === false || $styleUrl === '') {
            return $html;
        }
        $link = '<link rel="stylesheet" href="' . htmlspecialchars($styleUrl) . '">';
        return substr_replace($html, $link, $head, 0);
    }
}
