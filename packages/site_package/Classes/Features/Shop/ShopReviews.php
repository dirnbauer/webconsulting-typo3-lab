<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Features\Shop;

use TYPO3\CMS\Core\Database\ConnectionPool;
use WapplerSystems\Commerce\Review\ReviewRepository;

/**
 * Fictional entries in Commerce's own review store. A stable demo byline
 * identifies each entry, including ones an editor hid, edited or deleted.
 *
 * @phpstan-type Review array{title: string, body: string, rating: int, answer?: string}
 */
final readonly class ShopReviews
{
    // Original title + LF + body, in fixture order. These two SKUs used
    // to ship furniture. Only replace their untouched physical-item reviews.
    private const array PHYSICAL_REVIEWS = [
        'NK-093' => [
            '1681bb647fb4eb09b629e81cabcd6c5812dfbd0294da3e313eb6c81af0f70a82',
            '2ffadedb423f975e01d52a4915e238e874fded1a0be121b5cc80681402483c3b',
            'b7fb35d50316529c32b2784e3226eb48ea03cf7837e0412fb4452d40dab898db',
        ],
        'NK-176' => [
            '6ce4ffa03fe6ee33f4ded139de767d02d2c5fd09ee08e774dbb93372722856d3',
            '9a4311359281e1b67e02efb5bb52b8fb230bbb15f0e203f75a4999cd8c96aa38',
            '0f01b0ef661b3130580c587058fbfaa4bc85b7b9272d18650ab2b261b16f322f',
            'f29e71e067e86ad3fdaadea8f6a4ff5264508e7b9213feb87e6a703aae2db327',
        ],
    ];

    public function __construct(
        private ConnectionPool $pool,
        private ReviewRepository $reviews,
        private ShopRecords $records,
    ) {}

    /** @return array<string, list<Review>> */
    private static function originals(): array
    {
        $file = __DIR__ . '/../../../Resources/Private/Data/Shop/reviews.json';
        static $originals;
        return $originals ??= json_decode((string)file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<string> $skus
     * @return array<string, list<Review>>
     */
    public static function read(array $skus): array
    {
        $groups = self::originals();
        if (count($groups) !== count($skus)) {
            throw new \UnexpectedValueException('Expected one review group per product.');
        }
        foreach ($skus as $sku) {
            $items = $groups[$sku] ?? null;
            if (!is_array($items) || !array_is_list($items) || $items === []) {
                throw new \UnexpectedValueException('Missing demo reviews for ' . $sku);
            }
            foreach ($items as $item) {
                if (!is_array($item) || !is_int($item['rating'] ?? null) || $item['rating'] < 1 || $item['rating'] > 5
                    || !is_string($item['title'] ?? null) || trim($item['title']) === '' || mb_strlen($item['title']) > 120
                    || (array_key_exists('answer', $item) && (!is_string($item['answer']) || trim($item['answer']) === '' || mb_strlen($item['answer']) > 2000))
                    || !is_string($item['body'] ?? null) || trim($item['body']) === '' || mb_strlen($item['body']) > 5000) {
                    throw new \UnexpectedValueException('Invalid demo review for ' . $sku);
                }
            }
        }
        return $groups;
    }

    private static function byline(string $sku, int $position): string
    {
        return sprintf('Nook Demo %03d', (((int)substr($sku, 3) * 17 + $position * 37) % 211) + 1);
    }

    /**
     * Commerce counts each review row as a vote. Translate the approved result
     * in place, keeping its order, rating and any moderation changes intact.
     *
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    public static function translate(array $items, string $sku, string $language): array
    {
        if (!Nook::isDemoSku($sku) || $items === [] || !in_array($language, NookTranslations::LANGUAGES, true)) {
            return $items;
        }
        static $catalogues = [];
        $catalogues[$language] ??= NookTranslations::read($language);
        $translations = $catalogues[$language][$sku]['reviews'] ?? [];
        $originals = self::originals()[$sku] ?? [];
        $positions = [];
        foreach (array_keys($originals) as $position) {
            $positions[self::byline($sku, $position)] = $position;
        }
        foreach ($items as $index => $item) {
            $position = $positions[$item['author']] ?? null;
            if ($position === null || (int)$item['language'] !== 0 || $item['verified'] || !isset($translations[$position])) {
                continue;
            }
            $source = $originals[$position];
            $copy = $translations[$position];
            if ($item['title'] === $source['title'] && $item['text'] === $source['body']) {
                $items[$index]['title'] = $copy['title'];
                $items[$index]['text'] = $copy['body'];
            }
            if (isset($source['answer'], $copy['answer']) && $item['answer'] === $source['answer']) {
                $items[$index]['answer'] = $copy['answer'];
            }
        }

        return $items;
    }

    /**
     * @param array<string, int> $products
     * @param array<string, list<Review>> $groups
     */
    public function seed(array $products, array $groups): int
    {
        $query = $this->pool->getQueryBuilderForTable(ReviewRepository::TABLE);
        // A moderator can hide or soft-delete a demo entry. Keep its identity
        // reserved so a later import cannot republish that feedback.
        $query->getRestrictions()->removeAll();
        $existing = $query->select('product', 'author')->from(ReviewRepository::TABLE)
            ->where($query->expr()->eq('pid', Nook::RECORDS), $query->expr()->eq('fe_user', 0))
            ->executeQuery()->fetchAllAssociative();
        $byProduct = [];
        foreach ($existing as $row) {
            $byProduct[(int)$row['product']][$row['author']] = true;
        }
        $added = 0;
        $changes = [];
        foreach ($products as $sku => $product) {
            foreach ($groups[$sku] as $position => $entry) {
                $author = self::byline($sku, $position);
                if (isset($byProduct[$product][$author])) {
                    $original = self::PHYSICAL_REVIEWS[$sku][$position] ?? null;
                    if ($original !== null) {
                        $row = $this->records->find(ReviewRepository::TABLE, [
                            'pid' => Nook::RECORDS, 'product' => $product, 'author' => $author, 'rating' => $entry['rating'],
                            'fe_user' => 0, 'language' => 0, 'verified' => 0, 'hidden' => 0, 'deleted' => 0,
                        ]);
                        if ($row !== null && $row['crdate'] === $row['tstamp'] && empty($row['answer'])
                            && hash('sha256', $row['title'] . "\n" . $row['text']) === $original) {
                            $changes[ReviewRepository::TABLE][$row['uid']] = ['title' => $entry['title'], 'text' => $entry['body']];
                        }
                    }
                    continue;
                }
                // Commerce maintains the average, rating count and cache tags.
                $uid = $this->reviews->create($product, Nook::RECORDS, [
                    'rating' => $entry['rating'],
                    'title' => $entry['title'],
                    'text' => $entry['body'],
                    'author' => $author,
                    'language' => 0,
                    'fe_user' => 0,
                    'verified' => false,
                    'hidden' => false,
                ]);
                if (isset($entry['answer'])) {
                    $changes[ReviewRepository::TABLE][$uid] = ['answer' => $entry['answer']];
                }
                ++$added;
            }
        }
        // Replies are editorial fields. Write them only on first import.
        $this->records->write($changes);
        return $added;
    }
}
