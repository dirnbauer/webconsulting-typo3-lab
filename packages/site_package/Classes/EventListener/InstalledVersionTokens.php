<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use Composer\InstalledVersions;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Frontend\Event\AfterCacheableContentIsGeneratedEvent;

/**
 * `{{installed:vendor/package}}` in page content becomes the version Composer
 * installed, for example "In this lab it runs with Visual Editor
 * {{installed:friendsoftypo3/visual-editor}}." renders "… Visual Editor 1.12.0.".
 *
 * Pages that say which version of a package the lab runs had typed numbers
 * (1.10.3 in one text, 1.10.4 in another, while 1.12.0 was installed). The
 * token keeps one source, the lock file, and the same text in every language,
 * so the translation memories need no new entry when a package is updated.
 * The page cache holds the rendered number; a Composer update flushes it.
 *
 * A token for a package that is not installed stays as it is, so the page
 * crawl finds it.
 */
#[AsEventListener('site-package/installed-version-tokens')]
final readonly class InstalledVersionTokens
{
    private const string TOKEN = '/\{\{installed:([a-z0-9][a-z0-9_.-]*\/[a-z0-9][a-z0-9_.-]*)\}\}/';

    public function __invoke(AfterCacheableContentIsGeneratedEvent $event): void
    {
        $content = $event->getContent();
        if (!str_contains($content, '{{installed:')) {
            return;
        }
        $event->setContent(self::replace($content, self::installedVersion(...)));
    }

    /**
     * @param callable(string): ?string $version the version of a package, null when it is not installed
     */
    public static function replace(string $content, callable $version): string
    {
        return (string)preg_replace_callback(
            self::TOKEN,
            static fn(array $match): string => $version($match[1]) ?? $match[0],
            $content,
        );
    }

    public static function installedVersion(string $package): ?string
    {
        if (!InstalledVersions::isInstalled($package)) {
            return null;
        }
        $version = InstalledVersions::getPrettyVersion($package);

        return $version === null || $version === '' ? null : ltrim($version, 'v');
    }
}
