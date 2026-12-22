# Styled extensions in Desiderio

All five new examples are ordinary TYPO3 pages under [Styled extensions](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/). The Solr page also links to the searchable address list and jobs demo. Solr is the shared source for published search results and exports. TYPO3 remains the place where editors maintain the records. An edit becomes visible to these readers when indexing finishes.

## Local setup

Install the locked Composer dependencies and run TYPO3 extension setup first. The examples build on the lab's existing Desiderio navigation, member accounts, FAL storage and Solr cores. The regular DDEV lab update includes these seeds. To refresh just these examples, run the following from the lab root.

```sh
ddev exec vendor/bin/typo3 sitepackage:seed-open-data
ddev exec vendor/bin/typo3 sitepackage:seed-solr-content
ddev exec vendor/bin/typo3 sitepackage:seed-page-password
ddev exec vendor/bin/typo3 sitepackage:seed-shop
ddev exec vendor/bin/typo3 sitepackage:seed-autotranslate --translate-de-local
ddev exec vendor/bin/typo3 sitepackage:seed-kuma-health
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=12300 --recursive --tables=pages,tt_content
```

All commands support `--dry-run`. The commands target the Desiderio site and require an explicit production flag in Production. The examples do not configure external service accounts.

## Furniture for real rooms

[Nook](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/shop/) is a fictional Vienna furniture shop. The [research notes](shop-catalogue.md) connect the collection to questions about tight spaces, storage, rental homes and awkward layouts. The catalogue has 20 pieces in each of ten categories. Choose **In rooms** to compare furnished settings.

Open **Search** and try `shoes` or `oak`. Combine a search with a maximum width and a budget, or use the limits alone. Width is the first measurement per piece, the diameter for round objects and the narrowest setting for adjustable pieces. Check the full dimensions in the results for clearance when open. Products with unknown dimensions are excluded when a width is specified. The finder uses Commerce's visible products, display prices and ratings. Results can be sorted by name, price or rating.

Try the [Cove Reading Chair](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/shop/product/cove-reading-chair/). Enlarge a photo and swipe, use the arrows or press Escape to return. The rating beside the price links to a breakdown and individual comments. Each piece has two to five fictional reviews and four related products. The [review fixtures](../packages/site_package/Resources/Private/Data/Shop/reviews.json) include 604 reviews and 35 shop replies. On repeat runs, the importer skips existing demo bylines, including entries edited or removed by a moderator.

The controls and field labels use the site's English, German, Hungarian and Chinese locales. The last command localizes the storefront pages, menu names and breadcrumbs through the existing Desiderio translation memories. It skips product storage (page 12304). The sample catalogue and fictional reviews are in English. A page-level TYPO3 listener keeps the sample prices and ratings out of structured product offers while preserving Desiderio's website metadata.

The lab installs the upstream `wapplersystems/commerce` package. The package requires `wapplersystems/form`, which provides TYPO3's Form extension. Webcon Templates 1.0.9 understands its additional storage method and also supports the standard TYPO3 Form package. No Composer patches or modified vendor sources are needed.

The storefront is scoped to the shop subtree in [TypoScript](../packages/site_package/Configuration/TypoScript/Nook/storefront.typoscript). It uses the original Product, Cart and Checkout controllers. The [Fluid overrides](../packages/site_package/Resources/Private/Extensions/Commerce/) combine Desiderio components with reusable product cards, quantity controls, a gallery and a rating display. The CSS consumes the site's theme variables. No Bootstrap assets or sample shop theme are loaded.

Checkout is a simulation. The native summary calculates totals, pickup and tax. The template omits the address and payment forms. Finishing the demo submits zero quantities for the displayed lines to the normal cart update action. No order is placed. A site-specific event listener also refuses orders containing Nook SKUs. The demonstration pages are marked noindex. Fictional feedback is stored as unverified, approved WS Commerce review records, identified by reserved demo bylines and excluded from buyer verification. No names or accounts from Reddit are used.

### Recreate or check the images

The photo series were designed for Nano Banana 3 in Google Flow. Each request describes a 2 × 2 sheet with one product and consistent lighting. The importer takes the studio, material and in-room frames and discards the spare angle. The resulting 1,000 × 1,000 WebPs live in the [private content images](../packages/site_package/Resources/Private/ContentImages/nook/). The seeder publishes missing files to FAL storage 1 under `/nook/NK-001/1.webp` through `/nook/NK-200/3.webp`. Existing files in fileadmin are preserved.

```sh
node Build/Scripts/nook-images.mjs prompts
node Build/Scripts/nook-images.mjs import var/nook/masters
node Build/Scripts/nook-images.mjs check
ddev exec vendor/bin/typo3 sitepackage:seed-shop --require-images
```

The optional import requires ImageMagick and 2,048 × 2,048 JPEG originals named by SKU. It skips existing complete sets. The prompt and import commands do not call an image service or use an API key. The check rejects missing, duplicate and incorrectly sized images. The normal seeder can also work with a partially populated image folder.

### Other examples

- [Open Data](../packages/webcon_open_data/README.md) lists the available schemas, member tokens, formats and request limits. The API and the request builder use one allowlist.
- [Page Password](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/page-password/) demonstrates a hidden studio preview. The public example password is `Studio-27`. A separate browser session must unlock the page again. Use only sample material on this page.
- [Autotranslate](autotranslate.md) processes one illustrated story in English and German, including image alternatives.
- [Kuma Health](kuma-health.md) explains the private CLI checks and the optional Uptime Kuma heartbeat. The public demonstration uses a fictional theatre scenario and displays no live infrastructure data.
