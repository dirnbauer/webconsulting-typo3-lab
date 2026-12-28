<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\DeveloperTools;

use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/** Keep the original demo IDs used by the login handler, catalogue, shop and translation tools. */
final readonly class ExtensionExamples
{
    private const LIVE = ['deleted' => 0, 't3ver_wsid' => 0];

    public function __construct(
        private ConnectionPool $pool,
        private SiteFinder $sites,
        private CacheManager $cache,
    ) {}

    /**
     * The old URL becomes the overview. Move the original and its overlays together,
     * without TYPO3 redirecting the overview or changing routes below the demo.
     *
     * @param array<string, mixed> $page
     * @param \Closure(): array<string, int|string> $publish
     * @return array<string, int|string>
     */
    public function publishOverview(int $parent, array $page, bool $dryRun, OutputInterface $output, \Closure $publish): array
    {
        $db = $this->pool->getConnectionForTable('pages');
        $example = $page['example'];
        $slug = $page['slug'];
        $destination = $slug . '/' . $example['path'];
        $uid = $example['uid'];
        $source = $db->select(['uid', 'sorting'], 'pages', self::LIVE + [
            'pid' => $parent, 'slug' => $slug, 'sys_language_uid' => 0,
        ])->fetchAssociative();
        if (!$source || (int)$source['uid'] !== $uid) {
            // On a fresh install the dedicated demo seeder runs after this one.
            $existing = $db->select(['pid', 'slug'], 'pages', self::LIVE + ['uid' => $uid])->fetchAssociative();
            if ($existing && (!$source || (int)$existing['pid'] !== (int)$source['uid'] || $existing['slug'] !== $destination)) {
                throw new \RuntimeException('Unexpected location for demo page ' . $uid);
            }
            return $publish();
        }
        if ($db->count('*', 'pages', self::LIVE + ['slug' => $destination])
            || !$db->count('*', 'tt_content', self::LIVE + ['pid' => $uid, 'CType' => $example['ctype'], 'sys_language_uid' => 0])) {
            throw new \RuntimeException('Cannot move the original demo to ' . $destination);
        }
        $output->writeln(sprintf('Move demo %d and its translations to %s', $uid, $destination));
        if ($dryRun) {
            return [];
        }

        $keys = $db->transactional(function () use ($db, $uid, $destination, $example, $publish, $page, $source): array {
            $rows = $db->executeQuery(
                'SELECT uid, sys_language_uid FROM pages WHERE (uid = ? OR l10n_parent = ?) AND deleted = 0 AND t3ver_wsid = 0',
                [$uid, $uid],
            )->fetchAllAssociative();
            $site = $this->sites->getSiteByIdentifier('desiderio');
            foreach ($rows as $row) {
                $language = $site->getLanguageById((int)$row['sys_language_uid'])->getLocale()->getLanguageCode();
                $db->update('pages', [
                    'slug' => $destination,
                    'nav_title' => DeveloperToolsPayload::text($example['label'], $language),
                    'tstamp' => time(),
                ], ['uid' => $row['uid']]);
            }
            $keys = $publish();
            $overview = (int)$keys[DeveloperToolsPayload::pageKey($page['key'])];
            if (!$overview || $overview === $uid) {
                throw new \RuntimeException('Could not create the overview for ' . $destination);
            }
            $db->update('pages', ['sorting' => $source['sorting']], ['uid' => $overview]);
            foreach ($rows as $row) {
                $db->update('pages', ['pid' => $overview, 'sorting' => 128], ['uid' => $row['uid']]);
            }
            return $keys;
        });
        $this->cache->flushCachesInGroup('pages');
        // The demo moved outside DataHandler. Its indexed URL still belongs to the overview.
        GeneralUtility::makeInstance(Queue::class)->updateItem('pages', $uid, time());
        return $keys;
    }

    /**
     * Replace only the original showcase links. Keep custom buttons and the links to the source code.
     *
     * @param 'blog'|'news'|'solr' $topic
     */
    public function linkFromHero(int $parent, int $demo, string $topic): void
    {
        $old = match ($topic) {
            'blog' => 't3://page?uid=69',
            'news' => 't3://page?uid=992',
            'solr' => 't3://page?uid=738&tx_solr%5Bq%5D=Desiderio',
        };
        $links = [$old];
        $target = $demo;
        if ($topic === 'blog') {
            // The screenshots show Blog classico. Also migrate buttons that
            // an earlier seed pointed at the local list of example posts.
            $links[] = 't3://page?uid=' . $demo;
            $target = $this->sites->getSiteByIdentifier('blog')->getRootPageId();
        }
        $db = $this->pool->getConnectionForTable('tt_content');
        $heroes = [];
        foreach ($links as $link) {
            $heroes = array_merge($heroes, $db->select(['uid'], 'tt_content', self::LIVE + [
                'pid' => $parent, 'CType' => 'desiderio_herosaas', 'secondary_button_link' => $link,
            ])->fetchFirstColumn());
        }
        $data = array_fill_keys($heroes, ['secondary_button_link' => 't3://page?uid=' . $target]);
        if ($topic === 'blog') {
            // The menu stops at /extensions/blog, so the page itself has to lead to the example posts.
            foreach ($db->select(['uid', 'sys_language_uid'], 'tt_content', self::LIVE + [
                'pid' => $parent, 'CType' => 'desiderio_ctabanner', 'cta_link' => 'https://github.com/TYPO3GmbH/blog',
            ])->fetchAllAssociative() as $banner) {
                $data[(int)$banner['uid']] = ['cta_link' => 't3://page?uid=' . $demo]
                    + ((int)$banner['sys_language_uid'] === 0 ? ['cta_text' => 'Read example posts'] : []);
            }
        }
        if ($data === []) {
            return;
        }
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start(['tt_content' => $data], []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode("\n", $handler->errorLog));
        }
    }
}
