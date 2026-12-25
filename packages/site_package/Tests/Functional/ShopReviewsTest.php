<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Tests\Functional;

use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use WapplerSystems\Commerce\Product\ProductRowRepository;
use WapplerSystems\Commerce\Review\ReviewRepository;
use Webconsulting\SitePackage\Features\Shop\Nook;
use Webconsulting\SitePackage\Features\Shop\ShopRecords;
use Webconsulting\SitePackage\Features\Shop\ShopReviews;

final class ShopReviewsTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['backend', 'frontend', 'filelist', 'extbase', 'fluid', 'scheduler'];
    protected array $testExtensionsToLoad = ['wapplersystems/form', 'wapplersystems/commerce'];

    public function testCommerceCalculatesScoresAndTheImporterRespectsModeration(): void
    {
        $pool = $this->getConnectionPool();
        $db = $pool->getConnectionForTable(ReviewRepository::TABLE);
        $db->insert('be_users', ['uid' => 1, 'username' => 'editor', 'admin' => 1]);
        $this->setUpBackendUser(1);
        $db->insert('pages', ['uid' => Nook::RECORDS, 'title' => 'Shop records', 'doktype' => 254]);
        $db->insert(ProductRowRepository::TABLE, ['uid' => 12, 'pid' => Nook::RECORDS, 'sku' => 'NK-012', 'title' => 'Apron']);
        $repo = new ReviewRepository($pool, $this->get(Context::class), $this->get(CacheManager::class));
        $importer = new ShopReviews($pool, $repo, new ShopRecords($pool));
        $group = ['NK-012' => [
            ['rating' => 2, 'title' => 'Plinth', 'body' => 'No gap for the feet.', 'answer' => 'Check under the sofa.'],
            ['rating' => 4, 'title' => 'Fit', 'body' => 'Fits well.'],
            ['rating' => 5, 'title' => 'Colour', 'body' => 'I like the blue feet.'],
        ]];
        self::assertSame(3, $importer->seed(['NK-012' => 12], $group));
        $rows = array_column($repo->findApproved(12), null, 'title');
        self::assertCount(3, $rows);
        self::assertSame('Check under the sofa.', $rows['Plinth']['answer']);
        self::assertSame(0, array_sum(array_column($rows, 'verified')));
        $product = $db->select(['rating_average', 'rating_count'], ProductRowRepository::TABLE, ['uid' => 12])->fetchAssociative();
        self::assertSame(3, (int)$product['rating_count']);
        self::assertSame(3.67, (float)$product['rating_average']);

        $db->update(ReviewRepository::TABLE, ['hidden' => 1], ['uid' => $rows['Fit']['uid']]);
        $db->update(ReviewRepository::TABLE, ['deleted' => 1], ['uid' => $rows['Colour']['uid']]);
        $db->update(ReviewRepository::TABLE, ['answer' => 'Updated by an editor.'], ['uid' => $rows['Plinth']['uid']]);
        $repo->recalculate(12);
        self::assertSame(0, $importer->seed(['NK-012' => 12], $group));
        self::assertCount(1, $repo->findApproved(12));
        self::assertSame('Updated by an editor.', $repo->findApproved(12)[0]['answer']);
        $all = $pool->getQueryBuilderForTable(ReviewRepository::TABLE);
        $all->getRestrictions()->removeAll();
        self::assertSame(3, (int)$all->count('uid')->from(ReviewRepository::TABLE)->executeQuery()->fetchOne());
    }
}
