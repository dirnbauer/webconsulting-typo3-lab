<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Seo;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Attribute\AsAllowedCallable;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Set\SetDefinition;
use TYPO3\CMS\Core\Site\Set\SetRegistry;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * The sitemaps of every site on the host, for the host's robots.txt.
 *
 * The lab runs nineteen sites on one host, each below a path (/blog/,
 * /mtug-camp-munich-2026/, /templates/…). Crawlers read robots.txt only at
 * the root of a host (RFC 9309), so a robots.txt below a path is never seen,
 * and the root one named only the Desiderio sitemap (QA crawl 2026-12-05).
 * The root robots.txt (Desiderio's page type 201) now lists the sitemap of
 * every enabled language of each site on the host with TYPO3's XML sitemap
 * (typo3/seo-sitemap); the template sites do not include it, they are not
 * meant for search engines.
 *
 *     desiderioRobotsTxt.20 = USER
 *     desiderioRobotsTxt.20.userFunc = Webconsulting\SitePackage\Seo\HostSitemaps->render
 */
final class HostSitemaps
{
    private const SITEMAP_SET = 'typo3/seo-sitemap';

    public function __construct(
        private readonly SiteFinder $siteFinder,
        private readonly SetRegistry $setRegistry,
    ) {}

    /**
     * @param array<string, mixed> $conf
     */
    #[AsAllowedCallable]
    public function render(string $content, array $conf, ServerRequestInterface $request): string
    {
        $current = $request->getAttribute('site');
        if (!$current instanceof Site) {
            return '';
        }
        $candidates = [];
        foreach ($this->siteFinder->getAllSites() as $site) {
            $sets = array_map(static fn(SetDefinition $set): string => $set->name, $this->setRegistry->getSets(...$site->getSets()));
            if (!in_array(self::SITEMAP_SET, $sets, true)) {
                continue;
            }
            // Each language index contains only its own translated pages.
            foreach ($site->getLanguages() as $language) {
                $candidates[] = ['base' => (string)$language->getBase(), 'sitemap' => true];
            }
        }

        return self::lines((string)$current->getBase(), $candidates);
    }

    /**
     * "Sitemap: …" lines for the other sites below the same host, sorted.
     *
     * @param list<array{base: string, sitemap: bool}> $sites
     */
    public static function lines(string $currentBase, array $sites): string
    {
        $host = static fn(string $url): string => strtolower((string)parse_url($url, PHP_URL_SCHEME) . '://' . (string)parse_url($url, PHP_URL_HOST) . (parse_url($url, PHP_URL_PORT) !== null ? ':' . parse_url($url, PHP_URL_PORT) : ''));
        $current = rtrim($currentBase, '/') . '/';
        $urls = [];
        foreach ($sites as $site) {
            $base = rtrim($site['base'], '/') . '/';
            if (!$site['sitemap'] || $base === $current || $host($base) !== $host($current) || parse_url($base, PHP_URL_HOST) === null) {
                continue;
            }
            $urls[$base . 'sitemap.xml'] = true;
        }
        $urls = array_keys($urls);
        sort($urls);

        return implode('', array_map(static fn(string $url): string => "\nSitemap: " . $url, $urls));
    }
}
