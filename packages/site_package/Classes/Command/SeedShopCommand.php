<?php

declare(strict_types=1);

namespace Webconsulting\SitePackage\Command;

use ApacheSolrForTypo3\Solr\IndexQueue\Queue;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use WapplerSystems\Commerce\Product\ProductRowRepository;
use WapplerSystems\Commerce\Product\Visibility;
use Webconsulting\SitePackage\Features\Shop\Nook;
use Webconsulting\SitePackage\Features\Shop\NookCatalogue;
use Webconsulting\SitePackage\Features\Shop\NookTranslations;
use Webconsulting\SitePackage\Features\Shop\ShopDownloadFile;
use Webconsulting\SitePackage\Features\Shop\ShopProducts;
use Webconsulting\SitePackage\Features\Shop\ShopRecords;
use Webconsulting\SitePackage\Features\Shop\ShopReviews;

/**
 * Images can arrive after the initial catalogue import. Run the same command
 * again to publish the bundled WebPs to fileadmin/nook and index them in FAL.
 *
 *     ddev exec vendor/bin/typo3 sitepackage:seed-shop --dry-run
 *     ddev exec vendor/bin/typo3 sitepackage:seed-shop --require-images
 */
#[AsCommand(name: 'sitepackage:seed-shop', description: 'Create or update the Nook shop and its ws_commerce catalogue in Desiderio.')]
final class SeedShopCommand extends Command
{
    private const string INTRO = 'Find furniture for tight corners and small rooms. Browse 200 pieces and try the basket and demo checkout with ws_commerce and Desiderio.';

    public function __construct(
        private readonly ConnectionPool $pool,
        private readonly SiteFinder $sites,
        private readonly ShopRecords $records,
        private readonly ShopProducts $products,
        private readonly CacheManager $caches,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Validate the catalogue and page ids and count available images without writing.')
            ->addOption('require-images', null, InputOption::VALUE_NONE, 'Stop before writing if a product has fewer than three images.')
            ->addOption('allow-production', null, InputOption::VALUE_NONE, 'Publish in a Production context.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool)$input->getOption('dry-run');
        if (!$dryRun && Environment::getContext()->isProduction() && !$input->getOption('allow-production')) {
            $io->error('Production publishing requires --allow-production.');
            return Command::FAILURE;
        }
        $pages = $this->pages();
        $products = NookCatalogue::read();
        $reviews = ShopReviews::read(array_keys($products));
        ShopDownloadFile::check();
        $translations = $locales = [];
        foreach ($this->sites->getSiteByIdentifier('desiderio')->getLanguages() as $language) {
            if ($language->getLanguageId() !== 0) {
                $locale = $language->getLocale()->getLanguageCode();
                $locales[$language->getLanguageId()] = $locale;
                $translations[$language->getLanguageId()] = NookTranslations::catalogue($locale, $products, $reviews);
            }
        }
        $images = $this->products->images($products);
        $files = array_sum(array_map(count(...), $images));
        $existing = $this->pool->getConnectionForTable(ProductRowRepository::TABLE)->count(
            '*', ProductRowRepository::TABLE, [
                'pid' => Nook::RECORDS, 'sys_language_uid' => 0, 'deleted' => 0, 'visibility' => Visibility::CATALOG_AND_SEARCH,
            ],
        );
        $io->writeln(sprintf('%d products in the catalogue, %d in the shop folder. %d of %d images available.', count($products), $existing, $files, 3 * count($products)));
        if ($files < 3 * count($products)) {
            if ($input->getOption('require-images')) {
                $io->error('Some product images in Resources/Private/ContentImages/nook/ are missing or unreadable.');
                return Command::FAILURE;
            }
            $io->note('Rerun the command when more images are available. Existing references are preserved.');
        }
        if ($dryRun) {
            $io->success('Catalogue and page ids checked. No records written.');
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        foreach ($pages as $uid => $fields) {
            $pid = $fields['pid'];
            unset($fields['pid']);
            if ($uid === Nook::SHOP) {
                $fields['abstract'] = $fields['description'] = self::INTRO;
            }
            $last = $this->pool->getConnectionForTable('pages')->select(
                ['uid'], 'pages', ['pid' => $pid, 'sys_language_uid' => 0, 'deleted' => 0], [], ['sorting' => 'desc'], 1,
            )->fetchOne();
            $this->records->ensure('pages', $pid, ['uid' => $uid], $fields, (int)$last);
        }
        $categories = [];
        foreach (Nook::CATEGORIES as $pid => $category) {
            $categories[$category] = $this->records->ensure('sys_category', Nook::RECORDS, ['title' => $category]);
            $this->listing($pid, $categories[$category]);
        }
        $this->listing(Nook::SHOP);
        foreach ([Nook::PRODUCT => 'productdetail', Nook::CART => 'cart', Nook::CHECKOUT => 'checkout'] as $pid => $plugin) {
            $this->content($pid, $plugin);
        }
        $this->checkout();
        $changed = $this->products->seed($products, $categories, $images, $reviews, $translations, $locales);
        if ($changed + $this->records->writes > 0) {
            // An image replaced in fileadmin can change a whole listing
            // without a change to the page or the product's file reference.
            // The public shop page also carries the Open Data collections.
            GeneralUtility::makeInstance(Queue::class)->updateItem('pages', Nook::SHOP, time());
            $ids = [...array_keys($pages), $pages[Nook::SHOP]['pid']];
            $this->caches->flushCachesInGroupByTags('pages', array_map(static fn(int $id): string => 'pageId_' . $id, $ids));
        }
        $io->success(sprintf('Nook at %s/catalogue/ — %d record writes, %d products with changed attributes or image data.', Nook::PATH, $this->records->writes, $changed));

        return Command::SUCCESS;
    }

    /**
     * @return array<int, array{pid: int, title: string, nav_title: string, slug: string, doktype: int, hidden: int, nav_hide: int, no_index: int, no_search: int, tx_desiderio_h1_sronly: int}>
     */
    private function pages(): array
    {
        $pid = $this->sites->getSiteByIdentifier('desiderio')->getRootPageId();
        foreach (['/desiderio', '/desiderio/extensions', Nook::PATH] as $path) {
            $parent = $this->records->find('pages', ['slug' => $path, 'pid' => $pid, 'sys_language_uid' => 0, 'deleted' => 0]);
            if ($parent === null) {
                throw new \RuntimeException('Expected Desiderio page missing at ' . $path);
            }
            $pid = (int)$parent['uid'];
        }
        $definitions = [
            Nook::SHOP => ['/catalogue', 'Nook — furniture for real rooms', 'Furniture catalogue'],
            Nook::PRODUCT => ['/product', 'Product details', 'Product'],
            Nook::CART => ['/cart', 'Your shopping bag', 'Shopping bag'],
            Nook::CHECKOUT => ['/checkout', 'Demo checkout', 'Checkout'],
            Nook::RECORDS => ['/records', 'Nook catalogue', 'Catalogue'],
        ];
        foreach (Nook::CATEGORIES as $id => $title) {
            $definitions[$id] = ['/' . strtolower($title), $title . ' from Nook', $title];
        }
        $pages = [];
        foreach ($definitions as $uid => [$suffix, $title, $label]) {
            $parent = $uid === Nook::SHOP ? $pid : Nook::SHOP;
            $slug = Nook::PATH . $suffix;
            $row = $this->records->find('pages', ['uid' => $uid]);
            $bySlug = $this->records->find('pages', ['slug' => $slug, 'pid' => $parent, 'sys_language_uid' => 0, 'deleted' => 0]);
            if (($row !== null && ($row['slug'] !== $slug || (int)$row['pid'] !== $parent || (int)$row['sys_language_uid'] !== 0 || (int)$row['deleted'] !== 0))
                || ($bySlug !== null && (int)$bySlug['uid'] !== $uid)) {
                throw new \RuntimeException(sprintf('Page id %d or path %s is already in use. No records written.', $uid, $slug));
            }
            $pages[$uid] = [
                'pid' => $parent,
                'title' => $title,
                'nav_title' => $label,
                'slug' => $slug,
                'doktype' => $uid === Nook::RECORDS ? 254 : 1,
                'hidden' => 0,
                'nav_hide' => (int)($uid !== Nook::SHOP),
                'no_index' => 1,
                'no_search' => (int)($uid !== Nook::SHOP),
                'tx_desiderio_h1_sronly' => 1,
            ];
        }

        return $pages;
    }

    private function listing(int $pid, ?int $category = null): void
    {
        $settings = ['settings.orderBy' => 'manual', 'settings.pagination' => '1'];
        if ($category !== null) {
            $settings['settings.categories'] = (string)$category;
        }
        $this->content($pid, 'productlist', [
            'pages' => (string)Nook::RECORDS,
            'pi_flexform' => ['data' => ['sDEF' => ['lDEF' => array_map(static fn(string $v): array => ['vDEF' => $v], $settings)]]],
        ]);
    }

    /** @param array<string, mixed> $fields */
    private function content(int $pid, string $plugin, array $fields = []): void
    {
        $this->records->ensure('tt_content', $pid, ['rowDescription' => 'nook:' . $plugin], [
            'CType' => 'wscommerce_' . $plugin,
            'header_layout' => 100,
            'colPos' => 0,
            'hidden' => 0,
        ] + $fields);
    }

    private function checkout(): void
    {
        $this->records->ensure('tx_wscommerce_domain_model_shippingmethod', Nook::RECORDS, ['title' => 'Studio pickup in Vienna'], [
            'pickup' => 1, 'price' => '0.0000', 'countries' => 'AT', 'hidden' => 0,
        ]);
        $this->records->ensure('tx_wscommerce_domain_model_paymentmethod', Nook::RECORDS, ['title' => 'Pay at pickup (demo)'], [
            'provider' => 'cash', 'countries' => 'AT', 'hidden' => 0,
        ]);
        $this->records->ensure('tx_wscommerce_domain_model_taxrate', Nook::RECORDS, ['title' => 'Nook sample VAT'], [
            'tax_class' => 'standard', 'country' => 'AT', 'rate' => '20.0000',
        ]);
    }
}
