# The Lufox talk on the Desiderio site

Sebastian Mendel (Lufox Digital GmbH, then Netresearch DTT GmbH) gave **KI in TYPO3 – Probleme, Fragen und
Anforderungen** at the **MTUG – TYPO3 User Group München** on 9 November 2026. The
Lab adapts the talk as one page at `/ai/netresearch-talk/` in English, German,
Chinese and Hungarian.

- [Original slides](https://lufox-digital.github.io/modularer-ki-stack-page/vortraege/mtug-2026-11-09/)
- [Slides as PDF](https://lufox-digital.github.io/modularer-ki-stack-page/vortraege/mtug-2026-11-09/MTUG-KI-in-TYPO3.pdf)
- [Source repository](https://github.com/lufox-digital/modularer-ki-stack-page)
- [Modular AI stack](https://lufox-digital.github.io/modularer-ki-stack-page/)

## Page and former URLs

The page credits the speaker and links all four sources immediately below the
hero. An on-page table of contents links the use cases, project questions,
nr-llm, agent access, pilot takeaways, the modular stack and sources.

The old `/ai/netresearch-talk/<section>/` URLs now return 301 to the same
section on the single page. This applies to the 8 former sections in each
configured site language. The `technical-details` redirect lands on a link to
the original backup slides starting at slide 38. The seeder soft-deletes the
old pages and five superseded hub elements through TYPO3 DataHandler. It
matches the old pages by slug below the talk, and the hub elements by their
`nrtalk:hub:*` markers. The redirects are scoped to the configured site hosts.

The English payload lives in
`packages/site_package/Resources/Private/Data/Content/netresearch-talk/00-hub.payload.json`.
`09-hub-cards.payload.json` keeps entry points on `/ai/` and `/resources/`.
Translation fragments are in `Resources/Private/Data/Translations/desiderio/<lang>.d/netresearch-talk.json`.
A translation key is the exact stored English text. The memory ignores the
numeric UID inside a link such as `t3://page?uid=0`. Run
`packages/site_package/Build/Scripts/netresearch-talk-rte-form.py <worktree> --apply`
if an edit adds rich text with line breaks. Collection items match by
`_position` because TYPO3 renumbers sorting during translation.

Editorial summaries and layout are by webconsulting. Keep verbatim quotes as
given in the talk and distinguish them from editorial copy. The slide
repository declares no licence. The original publication decision still
requires written consent from Lufox before public rollout.

## Screenshots

`image-slots.json` lists the six screenshots used by the page. They were
captured in the Lab and show Cowriter, the backend agent, nr-llm
configurations and usage, an approval card and a tool trace. The section
"From briefing to page draft" (slide 8, nr-landingpage) was removed with the
extension on 2026-12-05; its module stays in the talk's text and sources.
Source images live at
`packages/site_package/Resources/Public/Images/NetresearchTalk/`. Keep the
file name when replacing a screenshot. The seeder compares the file with its
copy in `1:/user_upload/netresearch-talk/`. It preserves the existing FAL
reference and flushes caches for pages using the updated image.

## Reseed in the Lab

Run the talk seeder after a Desiderio styleguide or film reseed to restore the
cards and their order. Use one writing command at a time.

```bash
ddev exec vendor/bin/typo3 sitepackage:seed-netresearch-talk --dry-run
ddev exec vendor/bin/typo3 sitepackage:seed-netresearch-talk

HUB=$(ddev mysql -N -e "SELECT p.uid FROM pages p JOIN pages a ON a.uid=p.pid WHERE p.slug='/ai/netresearch-talk' AND a.slug='/ai' AND a.pid=505 AND p.sys_language_uid=0 AND p.deleted=0 AND p.t3ver_wsid=0")
CARDS=$(ddev mysql -N -e "SELECT GROUP_CONCAT(DISTINCT pid) FROM tt_content WHERE rowDescription IN ('nrtalk:hub-ai','nrtalk:hub-resources') AND sys_language_uid=0 AND deleted=0 AND t3ver_wsid=0")
ddev exec vendor/bin/typo3 sitepackage:content:translate --site=desiderio --languages=de,zh,hu --pages="$HUB,$CARDS" --fail-on-missing
ddev exec vendor/bin/typo3 sitepackage:seed-netresearch-talk
```

A second seed should report zero record, redirect, placement and collection
changes. The Playwright spec `Tests/E2E/netresearch-talk.spec.js` checks desktop
and mobile rendering, language versions, section anchors and redirect
destinations.

For a production release, take a data backup of the affected tables before
the seeder runs. Use the production runner described in
[Content seeding](content/seeding.md) and pass `--allow-production` to the seed
and translation commands. The snapshot and prior source revision allow
restoring the old pages and routes together.
