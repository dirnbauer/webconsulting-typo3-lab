# Nook and the Austrian E-Commerce-Gütezeichen

Reviewed 25 December 2026 against the issuer’s [22 B2C criteria](https://www.guetezeichen.at/unternehmen/kriterien-1/) and Webconsulting’s [Austrian website law FAQ, especially sections 1–6](https://www.webconsulting.at/blog/recht-fuer-websites-faq#3-agb-onlineshop-und-verbraucherrecht). The published criteria date from June 2014. For current consumer information, checkout and withdrawal requirements see the [consolidated FAGG](https://ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20008847), including [§ 13a](https://ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20008847&Paragraf=13a).

**Nook is a prepared demonstration. It has no certificate.** A demo finding describes the implemented example. An open item requires a real merchant, operational evidence or a decision by the issuer. No goods are sold, card details collected or shipments made. The fictional studio must never be presented as the legal operator.

## Checklist

| No. | Subject | Demo evidence and remaining work before a live application |
| --- | --- | --- |
| 1 | Identity | The [Lab imprint](https://webconsulting-typo3-lab.ddev.site/de/imprint/#nook-operator) and shop link identify the operator and complaints contact. Checked name, address, phone, email, company register, VAT number, trade, authority and chamber against [Webconsulting’s imprint](https://www.webconsulting.at/impressum). The mock seller and documents need the real merchant’s details for live use. |
| 2 | Terms | Dated terms on every store page, separate print/save action, review and correction steps, languages, access period, payment and fulfilment. Checkout binds the review to the current language and terms. New orders preserve the text in all offered languages for the contract PDF. Older demo records without a snapshot fall back to current text. |
| 3 | Products | Product pages, choices and review lines show features and dimensions. The terms address the guarantee, downloadable file and consultation. No subscriptions. Verify actual safety information, manufacturer, warnings, compatibility, updates and guarantees for real products. |
| 4 | Prices | Gross euros, 20% example VAT, quantities, optional extras, totals and zero pickup cost. No customs, recurring charges or delivery zones. Verify live tax, shipping, minimum-price history and unit pricing where applicable. |
| 5 | Order | Guest review, printable summary, bag corrections, server-side price and revision check, withdrawal notice. The demo button saves a test order only. A paid checkout needs a separate binding action labelled “zahlungspflichtig bestellen” and a final review of the mandatory information immediately above it. |
| 6 | Payment | Cash at simulated handover and simulated online payment for digital orders. No payment gateway. Validate accepted providers, transport security and settlement before taking payments. |
| 7 | Confirmation | Order and contract PDFs, message preview and MIME download. Optional verified email includes both PDFs. A live store must immediately acknowledge every order by email and provide the contract confirmation within the required period. Test delivery and failure handling. |
| 8 | Withdrawal | Persistent two-step withdrawal for the complete order, dated receipt with identity and order, PDF and email copy, optional delivery to the verified address, free returns, model form, refund simulation and revoked downloads. The demo grants withdrawal even for personalised and downloaded items. Live work includes partial returns, a route independent of browser cookies, automatic durable acknowledgements, reimbursement deadlines and validation of any exceptions. |
| 9 | Delivery | Vienna studio only, within two working days, free, risk passes on handover. The same rules appear in the contract. Confirm actual logistics and maximum delivery times. |
| 10 | Charging | No money moves. Pickup and simulated cash payment coincide. The file is released with simulated payment. Confirm live inventory, availability and settlement sequencing. |
| 11 | Privacy | [Shop supplement](https://webconsulting-typo3-lab.ddev.site/de/privacy/#nook-privacy) covers purposes, legal bases, essential cookies, billing consent, recipients, retention, rights and a working contact. Sample billing is the default. The demo does not enrol customers in marketing. Confirm controller decisions, signed processor agreements, hosting, email and backup retention, logged-in carts, deletion requests and international transfers for the deployment. |
| 12 | Complaints | The sample service process specifies a substantive reply in the order language within two working days excluding Saturday. Real coverage, escalation and response logs are operational requirements. |
| 13 | Language | English, German, Hungarian and Simplified Chinese storefronts, legal notices and documents. Arrange support in every language offered. |
| 14 | Mediation | Terms explain escalation and provide [Internet Ombudsstelle contact details](https://www.ombudsstelle.at/impressum/). Webconsulting’s current imprint disclaims voluntary participation. The applicant must formally accept the required mediation, recommendations and publication terms before claiming participation. |
| 15 | Jurisdiction | Sample terms preserve the consumer’s home forum and mandatory protections. Review the final merchant terms in every market. |
| 16 | Advertising | The separate Webconsulting promotion offers a 10% certification discount enquiry using **ecg2027**. The issuer confirms it in the quotation. It has no effect on the bag. Webconsulting confirmed permission to display the logo with the certification disclaimer on the public Lab. |
| 17 | Other law | Reviewed the FAQ and relevant shop flows. Obtain a current legal review including ECG, FAGG, KSchG, VGG, GDPR, TKG, UWG, product safety, pricing and accessibility. Mobile, keyboard and zoom tests alone cannot establish accessibility compliance. |
| 18 | Award | Open. Only the issuer can grant the mark. The stated validity period is one year. No guarantee that the applicant needs no changes. |
| 19 | Verification | Open. Submit the production domain and test order evidence for the initial review. Assign an owner for annual reviews and spot checks. |
| 20 | Withdrawal of mark | Open for a future licence. Remove licensed displays immediately upon expiry or withdrawal. If permission for the promotional artwork ends, disable `showLogo` in the shared Nook TypoScript. |
| 21 | Changes | Assign a compliance owner to check notices, update the shop promptly and repeat the tests when criteria change. |
| 22 | Agreements | Open. Obtain the signed usage agreement for the correct domain and accept the dispute-resolution procedure. Verify scope and dates before enabling any certificate link. |

## Operations and verification

The shared [offer](../packages/site_package/Resources/Private/Templates/Nook/Certification.html) appears on the shop overview, Gütezeichen case study and all Nook layouts. Its mail link opens a draft addressed to the [published contact](https://www.guetezeichen.at/kontakt/). It never submits an application. The [issuer’s quote page](https://www.guetezeichen.at/registrieren/) describes individual pricing. The campaign code comes from the project brief.

Coolify runs `sitepackage:nook:cleanup` at startup. For long-running installations schedule the same command daily. Review counts with `--dry-run`. Only guest carts on the Desiderio site and orders marked as simulations in the Nook folder qualify after 30 days without a record update. Clearing cookies is separate from deletion. Local development uses Mailpit. Keep simulated customer data out of shared database exports.

Run the following checks from the Lab root with DDEV running.

```sh
ddev exec vendor/bin/typo3 sitepackage:seed-shop --require-images --dry-run
ddev exec vendor/bin/typo3 sitepackage:nook:cleanup --dry-run
ddev exec vendor/bin/phpunit -c Build/UnitTests.xml packages/site_package/Tests/Unit/Features/Shop
ddev exec env FUNCTIONAL_FILTER=NookRetentionTest bash Build/Scripts/runTests.sh -s functional
node_modules/.bin/playwright test Tests/E2E/nook*.spec.js --workers=3 --timeout=100000
```

Check the German and Chinese printouts for readable glyphs and page breaks after changing the terms. Ensure that the sample order remains free, the discount appears only in the certification advertisement, and no promo or personal billing data appears on the standalone printed terms.
