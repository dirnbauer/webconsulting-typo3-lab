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
    public function __construct(
        private ConnectionPool $pool,
        private ReviewRepository $reviews,
        private ShopRecords $records,
    ) {}

    /**
     * @param list<string> $skus
     * @return array<string, list<Review>>
     */
    public static function read(array $skus): array
    {
        $file = __DIR__ . '/../../../Resources/Private/Data/Shop/reviews.json';
        $groups = json_decode((string)file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($groups) || count($groups) !== count($skus)) {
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
        $answers = [];
        foreach ($products as $sku => $product) {
            foreach ($groups[$sku] as $position => $entry) {
                $author = sprintf('Nook Demo %03d', (((int)substr($sku, 3) * 17 + $position * 37) % 211) + 1);
                if (isset($byProduct[$product][$author])) {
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
                    $answers[ReviewRepository::TABLE][$uid] = ['answer' => $entry['answer']];
                }
                ++$added;
            }
        }
        // Replies are editorial fields. Write them only on first import.
        $this->records->write($answers);
        return $added;
    }
}
