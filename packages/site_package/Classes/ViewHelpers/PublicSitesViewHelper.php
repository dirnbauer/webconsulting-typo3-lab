<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\ViewHelpers;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Core\PageTitle\RecordTitleProvider;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Webconsulting\Desiderio\ViewHelpers\AbstractRequestAwareViewHelper;
use Webconsulting\SitePackage\PublicSites\Directory;

final class PublicSitesViewHelper extends AbstractRequestAwareViewHelper
{
    public function __construct(private readonly Directory $directory) {}

    /** @return array<string, mixed> */
    public function render(): array
    {
        $request = $this->request();
        $locale = $request?->getAttribute('language');
        $language = $locale instanceof SiteLanguage ? $locale->getLocale()->getLanguageCode() : 'en';
        if (!isset(Directory::LANGUAGES[$language])) {
            $language = 'en';
        }
        $routing = $request?->getAttribute('routing');
        $id = $routing instanceof PageArguments ? (int)($routing->getRouteArguments()['publicSite'] ?? 0) : 0;
        $labels = Yaml::parseFile(dirname(__DIR__, 2) . '/ContentBlocks/ContentElements/public-sites/labels.yaml');
        $data = ['labels' => $labels[$language], 'language' => $language, 'base' => Directory::base($language)];
        if ($id > 0) {
            $profile = $this->directory->profile($id, $language);
            if ($profile !== []) {
                GeneralUtility::makeInstance(RecordTitleProvider::class)->setTitle($profile['title']);
                $meta = GeneralUtility::makeInstance(MetaTagManagerRegistry::class);
                $description = mb_strimwidth($profile['summary'] . ' ' . $profile['feature'], 0, 170, '…');
                foreach (['description', 'og:description', 'twitter:description'] as $property) {
                    $meta->getManagerForProperty($property)->addProperty($property, $description, [], true);
                }
                $meta->getManagerForProperty('og:title')->addProperty('og:title', $profile['title'], [], true);
                $url = (string)$request->getUri()->withQuery('')->withFragment('');
                $meta->getManagerForProperty('og:url')->addProperty('og:url', $url, [], true);
                return $data + ['profile' => $profile];
            }
        }
        $numbers = new \NumberFormatter($language, \NumberFormatter::DECIMAL);
        $stats = array_map(static fn(int $value): string => (string)$numbers->format($value), $this->directory->stats());
        return $data + [
            'categories' => Directory::copy($language)['categories'], 'regions' => Directory::REGIONS,
            'stats' => $stats, 'results' => $this->directory->search($language),
        ];
    }
}
