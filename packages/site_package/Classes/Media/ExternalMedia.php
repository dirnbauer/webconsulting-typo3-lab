<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Media;

use Dom\HTMLDocument;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;

/** Let the visitor decide when a third-party player or map may connect. */
final readonly class ExternalMedia
{
    public function __construct(private ViewFactoryInterface $views) {}

    /** @param array<string, mixed> $conf */
    #[AsAllowedCallable]
    public function defer(string $content, array $conf, ServerRequestInterface $request): string
    {
        if (!str_contains($content, '<iframe')) {
            return $content;
        }
        // Keep the surrounding Fluid component, including the native file
        // player and its captions, byte-for-byte unchanged.
        return preg_replace_callback('~<iframe\b[^>]*>\s*</iframe>~i', function (array $match) use ($request): string {
            $frame = HTMLDocument::createFromString($match[0], LIBXML_NOERROR, 'UTF-8')->querySelector('iframe');
            $url = $frame?->getAttribute('src') ?? '';
            $provider = self::provider($url);
            if ($provider === null) {
                return $match[0];
            }
            $view = $this->views->create(new ViewFactoryData(
                templateRootPaths: ['EXT:site_package/Resources/Private/Templates/'],
                request: $request,
            ));
            $view->assignMultiple([
                'url' => $url,
                'provider' => $provider,
                'title' => trim($frame?->getAttribute('title') ?? '') ?: $provider,
            ]);
            return $view->render('Media/External');
        }, $content) ?? $content;
    }

    public static function provider(string $url): ?string
    {
        return match (true) {
            str_starts_with($url, 'https://www.youtube-nocookie.com/embed/'),
            str_starts_with($url, 'https://www.youtube.com/embed/') => 'YouTube',
            str_starts_with($url, 'https://www.openstreetmap.org/export/embed.html') => 'OpenStreetMap',
            default => null,
        };
    }
}
