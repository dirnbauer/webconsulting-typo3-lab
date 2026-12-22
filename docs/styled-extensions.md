# Styled extensions in Desiderio

The examples are ordinary TYPO3 pages under [Styled extensions](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/). The Solr page also links to the searchable address list and jobs demo. Solr is the shared source for published search results and exports. TYPO3 remains the place where editors maintain the records. An edit becomes visible to these readers when indexing finishes.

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

The [German](https://webconsulting-typo3-lab.ddev.site/de/desiderio/extensions/shop/), [Hungarian](https://webconsulting-typo3-lab.ddev.site/hu/desiderio/extensions/shop/) and [Simplified Chinese](https://webconsulting-typo3-lab.ddev.site/zh/desiderio/extensions/shop/) storefronts use the same SKUs and photos as the English original. Try searching for `Eiche`, `tölgy` or `橡木`. The shop seeder imports translated product names, problems, descriptions, specifications and image alternatives on page 12304. The separate Desiderio translation command handles pages, menus and breadcrumbs. The [translation files](../packages/site_package/Resources/Private/Data/Shop/) also provide the visible text of approved sample reviews and replies. The number of votes stays the same when you switch language. A page-level TYPO3 listener keeps the sample prices and ratings out of structured product offers while preserving Desiderio's website metadata.

The lab installs Sven Wappler’s upstream `wapplersystems/commerce` package. The package requires `wapplersystems/form`, which provides TYPO3's Form extension. Webcon Templates 1.0.9 understands its additional storage method and also supports the standard TYPO3 Form package. No Composer patches or modified vendor sources are needed.

The storefront is scoped to the shop subtree in [TypoScript](../packages/site_package/Configuration/TypoScript/Nook/storefront.typoscript). It uses the original Product, Cart and Checkout controllers. The [Fluid overrides](../packages/site_package/Resources/Private/Extensions/Commerce/) combine Desiderio components with reusable product cards, quantity controls, a gallery and a rating display. The CSS consumes the site's theme variables. No Bootstrap assets or sample shop theme are loaded.

Choose **Place demo order** to save an order and its lines in WS Commerce. The private bag shows the order number and offers a numbered PDF invoice and contract confirmation. The customer is always Alex Muster. The server recalculates the reviewed cart and accepts only demo products with Austrian tax and free cash pickup. It writes the records in one transaction on hold, without booking inventory, contacting a payment provider, sending mail or firing fulfilment events. All number ranges start with `DEMO-`. The commercial checkout and invoice delivery remain disabled for Nook. The browser has private access through a 30-day HttpOnly cookie. Download copies before clearing cookies. Clearing the cookie removes access and leaves the fictional records in Commerce.

**Simulate cash payment at pickup** records one handover and issues a separately numbered sample receipt. The date shown is day 14 after handover in Vienna. The withdrawal control stays available in the demo. Choose **Withdraw from contract**, review the sample identity, order and electronic address, then choose **Confirm withdrawal**. A timestamped acknowledgement is immediately available as a PDF. For an order already collected, simulate a return to issue a full cash refund credit note. Each transition checks ownership and locks the order against duplicate submissions.

The [Austrian withdrawal function](https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20008847&Paragraf=13a) and [cash receipt requirements](https://www.usp.gv.at/services/suchen-und-finden/lexikon/belegpflicht.html) inform these examples. Before any real sale, arrange verified seller and buyer data, delivery of confirmations on a durable medium, access throughout the withdrawal period, fiscal records and any required cash-register integration. Obtain a separate legal and tax review. No seal or certification is claimed.

The separate Agent Nexus UCP sandbox on the UCP and Playground pages offers a printable HTML sample invoice after approval. Its digital licence checkout remains a sandbox and has no physical pickup. The download includes the order reference, lines and total. It excludes the licence email and chat.

The demonstration pages are marked noindex. Fictional feedback is stored as unverified, approved WS Commerce review records, identified by reserved demo bylines and excluded from buyer verification. No names or accounts from Reddit are used.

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

- [SCORM](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/scorm/) includes six interactive lessons. Run `ddev exec vendor/bin/typo3 sitepackage:desiderio-navigation --apply` before reseeding an existing installation. The existing page IDs, translations and course links are preserved.
- [Open Data](../packages/webcon_open_data/README.md) offers one complete file or a ZIP with all twelve datasets in the current language. In the profile, the shared demo login can create a 15-minute test token. Personal tokens require a confirmed registration. The ten-row example and pagination script are available under **For developers**. Run `ddev exec vendor/bin/typo3 sitepackage:solr:reindex --site=505 --only=pages --index --verify` to refresh public pages, the blog, content elements, Nook products and demo feedback after installing the page indexer.
- [Page Password](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/page-password/) demonstrates a hidden studio preview. The public example password is `Studio-27`. A separate browser session must unlock the page again. Use only sample material on this page.
- [Autotranslate](autotranslate.md) processes one illustrated story in English and German, including image alternatives.
- [Kuma Health](kuma-health.md) explains the private CLI checks and the optional Uptime Kuma heartbeat. The public demonstration uses a fictional theatre scenario and displays no live infrastructure data.
