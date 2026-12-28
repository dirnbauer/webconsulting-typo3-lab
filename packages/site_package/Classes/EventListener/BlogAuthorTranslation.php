<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\EventListener;

use Psr\Http\Message\ServerRequestInterface;
use T3G\AgencyPack\Blog\Domain\Model\Author;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Extbase\Event\Persistence\AfterObjectThawedEvent;
use Webconsulting\SitePackage\Translation\TranslationMemory;

/**
 * EXT:blog copies the post relations to every localized author record.
 * Translate the shared profile at read time so each post keeps one byline.
 */
#[AsEventListener('site-package/blog-author-translation')]
final class BlogAuthorTranslation
{
    private ?TranslationMemory $profiles = null;

    public function __invoke(AfterObjectThawedEvent $event): void
    {
        $author = $event->getObject();
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$author instanceof Author || !$request instanceof ServerRequestInterface) {
            return;
        }
        $site = $request->getAttribute('site');
        $language = $request->getAttribute('language');
        if (!$site instanceof Site || $site->getRootPageId() !== 15
            || !$language instanceof SiteLanguage || $language->getLocale()->getLanguageCode() !== 'hu'
        ) {
            return;
        }

        $this->profiles ??= TranslationMemory::fromFile(
            __DIR__ . '/../../Resources/Private/Data/Translations/blog-classico/authors/hu.json',
            'hu',
        );
        $bio = $this->profiles->translate($author->getBio());
        $title = $this->profiles->translate($author->getTitle());
        $location = $this->profiles->translate($author->getLocation());
        if ($bio === null || $title === null || $location === null) {
            return;
        }

        $author->setBio($bio)->setTitle($title)->setLocation($location);
        // Desiderio uses the record language for the profile's lang attribute.
        $author->_setProperty(Author::PROPERTY_LANGUAGE_UID, $language->getLanguageId());
    }
}
