# Styled extensions in Desiderio

Open [Styled extensions](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/) and choose an extension name to read about its features. The links underneath open its examples directly. The cards and the navigation both use the public TYPO3 page tree. For example, [Address directory](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/addresses/) offers a search and a directory.

Try [Blog posts](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/blog/posts/), the [News list](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/news/list/) or a [Solr search](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/solr/search/). The lists link to the original articles. The Solr overview also links to the searchable address list and jobs demo. Editors maintain records in TYPO3. Published changes appear in search results and exports when indexing finishes.

## Local setup

Install the locked Composer dependencies and run TYPO3 extension setup first. The examples build on the lab's existing Desiderio navigation, member accounts, FAL storage and Solr cores. The regular DDEV lab update includes these seeds. To refresh just these examples, run the following from the lab root.

```sh
ddev exec vendor/bin/typo3 sitepackage:desiderio-navigation --apply
for topic in autotranslate blog kuma-health login news open-data page-password shop solr; do
  ddev exec vendor/bin/typo3 sitepackage:seed-developer-tools --feature="$topic"
done
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio
ddev exec vendor/bin/typo3 sitepackage:seed-open-data
ddev exec vendor/bin/typo3 sitepackage:seed-solr-content
ddev exec vendor/bin/typo3 sitepackage:seed-page-password
ddev exec vendor/bin/typo3 sitepackage:seed-shop
ddev exec vendor/bin/typo3 sitepackage:seed-autotranslate --translate-de-local
ddev exec vendor/bin/typo3 sitepackage:seed-kuma-health
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --pages=12300 --recursive --tables=pages,tt_content
```

To preview changes, omit `--apply` on the navigation command and use `--dry-run` on the seed and translation commands. On existing installations the topic seeds move the original examples and their translations under the new overviews. Links to the original page IDs continue to open the examples. The previous URLs now explain the extensions. The examples do not configure external service accounts.

## Furniture for real rooms

[Nook](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/shop/catalogue/) is a fictional Vienna furniture shop. The [research notes](shop-catalogue.md) connect the collection to questions about tight spaces, storage, rental homes and awkward layouts. The catalogue has 20 pieces in each of ten categories. Choose **In rooms** to compare furnished settings.

Open **Search** and try `shoes` or `oak`. Combine a search with a maximum width and a budget, or use the limits alone. Width is the first measurement per piece, the diameter for round objects and the narrowest setting for adjustable pieces. Check the full dimensions in the results for clearance when open. Products with unknown dimensions are excluded when a width is specified. The finder uses Commerce's visible products, display prices and ratings. Results can be sorted by name, price or rating.

Try the [Cove Reading Chair](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/shop/product/cove-reading-chair/). Enlarge a photo and swipe, use the arrows or press Escape to return. The rating beside the price links to a breakdown and individual comments. Each piece has two to five fictional reviews and four related products. The [review fixtures](../packages/site_package/Resources/Private/Data/Shop/reviews.json) include 604 reviews and 35 shop replies. The importer refreshes unchanged sample texts for revised products and preserves moderation edits and removals.

The [German](https://webconsulting-typo3-lab.ddev.site/de/desiderio/extensions/shop/catalogue/), [Hungarian](https://webconsulting-typo3-lab.ddev.site/hu/desiderio/extensions/shop/catalogue/) and [Simplified Chinese](https://webconsulting-typo3-lab.ddev.site/zh/desiderio/extensions/shop/catalogue/) storefronts use the same SKUs and photos as the English original. Try searching for `Eiche`, `tölgy` or `橡木`. The shop seeder imports translated product names, problems, descriptions, specifications and image alternatives on page 12304. The separate Desiderio translation command handles pages, menus and breadcrumbs. The [translation files](../packages/site_package/Resources/Private/Data/Shop/) also provide the visible text of approved sample reviews and replies. The number of votes stays the same when you switch language. A page-level TYPO3 listener keeps the sample prices and ratings out of structured product offers while preserving Desiderio's website metadata.

The lab installs Sven Wappler’s upstream `wapplersystems/commerce` package. The package requires `wapplersystems/form`, which provides TYPO3's Form extension. Webcon Templates 1.0.9 understands its additional storage method and also supports the standard TYPO3 Form package. No Composer patches or modified vendor sources are needed.

The storefront is scoped to the shop subtree in [TypoScript](../packages/site_package/Configuration/TypoScript/Nook/storefront.typoscript). It uses the original Product, Cart and Checkout controllers. The [Fluid overrides](../packages/site_package/Resources/Private/Extensions/Commerce/) combine Desiderio components with reusable product cards, quantity controls, a gallery and a rating display. The CSS consumes the site's theme variables. No Bootstrap assets or sample shop theme are loaded.

### Guest checkout and documents

Try a [product type](shop-catalogue.md#product-types) or add a piece directly from the catalogue. Open the bag, check quantities and choose **Demo checkout**. Review the total and choose **Place demo order**. No account is needed. Leave the sample identity Alex Muster selected or enter your own name, Austrian billing address and email. Physical items use free pickup in Vienna. Orders containing only services or downloads skip pickup and shipping.

The server checks prices, Austrian tax, choices and quantities against the reviewed cart, then saves the order and items in one transaction. Each purchase keeps the selected options and product specifications in all four languages. All document numbers start with `DEMO-`. No inventory is booked, money collected or fulfilment event dispatched. Personal billing details are encrypted using a key derived from the browser cookie. Standard Commerce contact fields retain the sample identity. Only the original browser can access the history through a 30-day HttpOnly cookie. Save your documents before clearing cookies.

The [document templates](../packages/site_package/Resources/Private/Templates/Nook/) adapt [PDFcn Invoice Modern](https://github.com/shadcn-labs/pdfcn/blob/b91cd4bb8b4cc3e5b8fce872c4d82c0db591f571/apps/web/registry/bases/forme/blocks/invoice-modern/invoice-modern.tsx) to Fluid and Dompdf. The invoice repeats the header, column titles, outlined watermark, footer and page count. The totals stay together. The address, company details and fictional bank account come from the WS Commerce `commerce.invoice.*` and `commerce.bankDetails` [site settings](../config/sites/desiderio/settings.yaml). Commercial invoicing is disabled.

To receive the demo invoice and contract as PDFs, select email delivery at checkout or request a code from a personalized order. Enter the six-digit code in the original browser within ten minutes. Five incorrect guesses invalidate it. Each address can request three codes per hour and each IP twelve. The code message has no order details or attachments. The invoice goes only to that verified address. Sample orders send no mail.

DDEV uses Mailpit on port 1025. Production uses the Lab SMTP account from the vault with required TLS for these messages only. The global mail capture stays in place. Run the [Mailpit tests](../Tests/E2E/nook-mail.spec.js) locally. Set `AGENT_NEXUS_LIVE=1` to include the UCP model call.

Open the email section on a saved order to preview or download a sample message. The newsletter components use the selected Desiderio preset and light or dark mode with a site default. The `.eml` file includes plain text, HTML, an embedded logo and the relevant PDFs. The confirmation includes both the invoice and contract. The message links back to the private order history. It contains no personal download token.

**Simulate cash payment at pickup** records one handover and issues a separately numbered sample receipt. The date shown is day 14 after handover in Vienna. The withdrawal control stays available in the demo. Choose **Withdraw from contract**, review the sample identity, order and electronic address, then choose **Confirm withdrawal**. A timestamped acknowledgement is immediately available as a PDF. For an order already collected, simulate a return to issue a full cash refund credit note. Each transition checks ownership and locks the order against duplicate submissions.

The [Austrian withdrawal function](https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20008847&Paragraf=13a) and [cash receipt requirements](https://www.usp.gv.at/services/suchen-und-finden/lexikon/belegpflicht.html) inform these examples. Before any real sale, arrange verified seller and buyer data, delivery of confirmations on a durable medium, access throughout the withdrawal period, fiscal records and any required cash-register integration. Obtain a separate legal and tax review. No seal or certification is claimed.

The separate Agent Nexus UCP sandbox on the UCP and Playground pages offers a printable HTML sample invoice after approval. Its digital licence checkout remains a sandbox and has no physical pickup. The download includes the order reference, lines and total. It excludes the licence email and chat. An optional form on the approved receipt sends a demo PDF after email verification. Complete verification within an hour of approval. Billing details are handled separately from the agent and its trace.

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
- The [studio invitation](https://webconsulting-typo3-lab.ddev.site/desiderio/extensions/page-password/preview/) demonstrates Page Password. The public example password is `Studio-27`. A separate browser session must unlock the page again. Use only sample material on this page.
- [Autotranslate](autotranslate.md) processes one illustrated story in English and German, including image alternatives.
- [Kuma Health](kuma-health.md) explains the private CLI checks and the optional Uptime Kuma heartbeat. The public demonstration uses a fictional theatre scenario and displays no live infrastructure data.
