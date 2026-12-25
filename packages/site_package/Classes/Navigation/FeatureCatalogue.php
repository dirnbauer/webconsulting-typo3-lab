<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Navigation;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The features the lab shows with a screenshot. Order and pictures come from
 * the navigation plan, names and hints from the pages themselves. A page that
 * is hidden or not translated is neither shown nor counted.
 */
final readonly class FeatureCatalogue
{
    public function __construct(private ConnectionPool $connections, private SiteFinder $sites) {}

    /**
     * @return array{count: int, sections: list<array{title: string, features: list<array{uid: int, title: string, hint: string, image: string}>}>}
     */
    public function forSite(Site $site): array
    {
        $sections = [];
        foreach (NavigationPlan::fromFile()->features() as $group) {
            foreach ($group['features'] as $feature) {
                $sections[$group['section']][$feature['page']] = $feature['image'];
            }
        }
        $slugs = array_keys($sections);
        foreach ($sections as $features) {
            array_push($slugs, ...array_keys($features));
        }
        $pages = $this->pages($site, $slugs);

        $result = ['count' => 0, 'sections' => []];
        foreach ($sections as $section => $features) {
            $cards = [];
            foreach ($features as $slug => $image) {
                if (isset($pages[$slug])) {
                    $cards[] = $pages[$slug] + ['image' => $image];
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
