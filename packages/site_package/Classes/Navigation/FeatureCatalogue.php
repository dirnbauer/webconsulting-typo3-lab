<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Navigation;

use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The features the lab shows with a screenshot. Order, pictures and creator
 * credits come from the navigation plan, names and hints from the pages
 * themselves. A page that is hidden or not translated is neither shown nor
 * counted.
 */
final readonly class FeatureCatalogue
{
    public const string LABELS_FILE = __DIR__ . '/../../ContentBlocks/ContentElements/feature-catalogue/labels.yaml';

    public function __construct(private ConnectionPool $connections, private SiteFinder $sites) {}

    /**
     * @return array<string, array{by: string, contribution: array<string, string>}>
     */
    public static function labels(string $file = self::LABELS_FILE): array
    {
        /** @var array<string, array{by: string, contribution: array<string, string>}> $labels */
        $labels = Yaml::parseFile($file);

        return $labels;
    }

    /**
     * @return array{creator: string, creatorLabel: string, contribution: string, contributionLabel: string}
     */
    public static function formatAttribution(string $creator, ?string $contribution, string $languageCode = 'en', string $labelsFile = self::LABELS_FILE): array
    {
        $allLabels = self::labels($labelsFile);
        $copy = $allLabels[$languageCode] ?? $allLabels['en'];

        return [
            'creator' => $creator,
            'creatorLabel' => $creator !== '' ? str_replace('{creator}', $creator, $copy['by']) : '',
            'contribution' => $contribution ?? '',
            'contributionLabel' => $contribution !== null ? ($copy['contribution'][$contribution] ?? '') : '',
        ];
    }

    /**
     * @return array{count: int, sections: list<array{title: string, features: list<array{uid: int, title: string, hint: string, image: string, creator: string, creatorLabel: string, contribution: string, contributionLabel: string}>}>}
     */
    public function forSite(Site $site, ?SiteLanguage $language = null): array
    {
        $sections = [];
        foreach (NavigationPlan::fromFile()->features() as $group) {
            foreach ($group['features'] as $feature) {
                $sections[$group['section']][$feature['page']] = $feature;
            }
        }
        $slugs = array_keys($sections);
        foreach ($sections as $features) {
            array_push($slugs, ...array_keys($features));
        }
        $pages = $this->pages($site, $slugs);
        $languageCode = ($language ?? $site->getDefaultLanguage())->getLocale()->getLanguageCode();

        $result = ['count' => 0, 'sections' => []];
        foreach ($sections as $section => $features) {
            $cards = [];
            foreach ($features as $slug => $feature) {
                if (isset($pages[$slug])) {
                    $cards[] = $pages[$slug]
                        + ['image' => $feature['image']]
                        + self::formatAttribution($feature['creator'], $feature['contribution'], $languageCode);
                }
            }
            if ($cards !== []) {
                $result['sections'][] = ['title' => $pages[$section]['title'] ?? '', 'features' => $cards];
                $result['count'] += count($cards);
            }
        }

        return $result;
    }

    /**
     * @param list<string> $slugs
     * @return array<string, array{uid: int, title: string, hint: string}>
     */
    private function pages(Site $site, array $slugs): array
    {
        $repository = GeneralUtility::makeInstance(PageRepository::class);
        $query = $this->connections->getQueryBuilderForTable('pages');
        $rows = $query->select('*')->from('pages')->where(
            $query->expr()->in('slug', $query->createNamedParameter($slugs, Connection::PARAM_STR_ARRAY)),
            $query->expr()->eq('sys_language_uid', 0),
            $query->expr()->eq('t3ver_wsid', 0),
        )->executeQuery()->fetchAllAssociative();
        $pages = [];
        foreach ($rows as $row) {
            try {
                if ($this->sites->getSiteByPageId((int)$row['uid'])->getIdentifier() !== $site->getIdentifier()) {
                    continue;
                }
            } catch (SiteNotFoundException) {
                continue;
            }
            $page = $repository->getPageOverlay($row);
            $pages[(string)$row['slug']] = [
                'uid' => (int)$row['uid'],
                'title' => (string)($page['nav_title'] ?: $page['title']),
                'hint' => (string)$page['subtitle'],
            ];
        }

        return $pages;
    }
}
