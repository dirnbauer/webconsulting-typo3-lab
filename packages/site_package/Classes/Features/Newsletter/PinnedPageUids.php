<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Newsletter;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;

/**
 * The uids of the newsletter pages. The site settings and the links of the demo
 * name these pages by uid, so every installation has to give them the same ones.
 *
 * The seed commands of webcon_newsletter let the database choose. While
 * sitepackage:seed-newsletter runs them, it registers this class as a hook of
 * the DataHandler: a new page with one of these slugs gets its uid here.
 */
#[Autoconfigure(public: true)]
final readonly class PinnedPageUids
{
    /** @var array<string, int> */
    public const array PAGES = [
        '/newsletter' => 11060,
        '/newsletter/check-your-inbox' => 11061,
        '/newsletter/confirmed' => 11062,
        '/newsletter/already-subscribed' => 11063,
        '/newsletter/link-expired' => 11064,
        '/newsletter/unsubscribed' => 11065,
        '/newsletter/preferences' => 11066,
        '/newsletter/error' => 11067,
        '/newsletter/sign-up' => 11100,
    ];

    public function __construct(private ConnectionPool $pool) {}

    public function processDatamap_beforeStart(DataHandler $dataHandler): void
    {
        foreach ($dataHandler->datamap['pages'] ?? [] as $id => $fields) {
            $uid = self::uidFor($id, $fields);
            if ($uid === null) {
                continue;
            }
            $dataHandler->datamap['pages'][$id]['uid'] = $uid;
            $dataHandler->suggestedInsertUids['pages:' . $uid] = true;
        }
    }

    /** The uid of a new page in the default language, null for every other record. */
    public static function uidFor(int|string $id, mixed $fields): ?int
    {
        if (!is_string($id) || !str_starts_with($id, 'NEW') || !is_array($fields) || (int)($fields['sys_language_uid'] ?? 0) !== 0) {
            return null;
        }
        $slug = $fields['slug'] ?? null;

        return is_string($slug) ? self::PAGES[$slug] ?? null : null;
    }

    /**
     * Pages that stand in the way: another page has the uid, or the page exists
     * with another uid than the settings name.
     *
     * @return list<string>
     */
    public function conflicts(): array
    {
        $query = $this->pool->getQueryBuilderForTable('pages');
        $query->getRestrictions()->removeAll();
        $rows = $query->select('uid', 'slug', 'deleted', 'sys_language_uid')->from('pages')->where(
            $query->expr()->or(
                $query->expr()->in('uid', array_values(self::PAGES)),
                $query->expr()->and(
                    $query->expr()->eq('deleted', 0),
                    $query->expr()->eq('sys_language_uid', 0),
                    $query->expr()->in('slug', $query->quoteArrayBasedValueListToStringList(array_keys(self::PAGES))),
                ),
            ),
        )->orderBy('uid')->executeQuery()->fetchAllAssociative();

        return self::conflictsIn($rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<string>
     */
    public static function conflictsIn(array $rows): array
    {
        $conflicts = [];
        foreach ($rows as $row) {
            $uid = is_numeric($row['uid'] ?? null) ? (int)$row['uid'] : 0;
            $slug = is_scalar($row['slug'] ?? null) ? (string)$row['slug'] : '';
            $live = (int)(bool)($row['deleted'] ?? 0) === 0 && (int)(bool)($row['sys_language_uid'] ?? 0) === 0;
            if ($live && (self::PAGES[$slug] ?? null) === $uid) {
                continue;
            }
            $conflicts[] = $live && isset(self::PAGES[$slug])
                ? sprintf('The page %s has uid %d, the settings name %d.', $slug, $uid, self::PAGES[$slug])
                : sprintf('Uid %d is taken by the page %s.', $uid, $slug === '' ? '(without a slug)' : $slug);
        }

        return $conflicts;
    }
}
