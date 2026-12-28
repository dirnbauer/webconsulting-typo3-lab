# Navigation of the Desiderio site

The menu has seven entries. Each opens one panel, and there is no third level. A
panel with many pages is sorted into groups with headings, so all 30 extensions
are visible at once. The Design system panel links directly to the ten content
element categories and to the overview with all 244 elements.

## One file describes the menu

[`desiderio.yaml`](../packages/site_package/Resources/Private/Data/Navigation/desiderio.yaml)
holds four things:

| Part | Purpose |
|---|---|
| `moves` | Old path to new path. TYPO3 writes the 301 redirects. |
| `replaced` | Overview pages that another page replaces. They are hidden, and their path redirects. |
| `menu` | Order, groups, labels and the short hint below each label. |
| `image` on a page | Makes the page a feature. It then appears in the feature list with this screenshot. |
| `creator`, `contribution` | Names who built the extension or feature (`webconsulting` for own work) and, where applicable, whether webconsulting added templates, styling or an extension. |

Preview a change, then apply it:

```sh
ddev exec vendor/bin/typo3 sitepackage:desiderio-navigation
ddev exec vendor/bin/typo3 sitepackage:desiderio-navigation --apply
```

A second run with `--apply` reports 0 changes. The command uses the DataHandler
to move pages, change paths and add the headings. Translations and subpages
follow their page, page IDs stay the same, and EXT:redirects records each old
address. `redirects.httpStatusCode: 301` in the site settings makes them
permanent. Labels and hints need an entry in
`Translations/desiderio/{de,zh,hu}.d/menu.json`.

The two category groups have `parent: /desiderio/content-elements`. This keeps
the categories under their overview in the page tree and breadcrumbs.
`OverviewGroupsProcessor` loads the visible children through the TYPO3 menu
processor. The overview link heads both category groups in the Design system
panel, followed by the other groups. When a category is current, only that
category is highlighted in the panel. The overview path is configured in
[the site setup](../config/sites/desiderio/setup.typoscript).

In the page tree, a group heading is a page of the type **Menu separator**. The
hint is the **Subtitle** of a page. Editors can change both in TYPO3, but the
next `--apply` writes the values from the file again.

## Rules we follow

- Show each page once, in the group where people would look for it.
- Name a page after what it does. Keep the product name if people search for it.
- Up to eight links per group, with a hint of two to five words.
- Open with a click, tap or the Enter key. Escape closes the panel and returns
  the focus to the button.

The sources are Nielsen Norman Group on
[mega menus](https://www.nngroup.com/articles/mega-menus-work-well/) and
[menu design](https://www.nngroup.com/articles/menu-design/), the W3C
[disclosure navigation pattern](https://www.w3.org/WAI/ARIA/apg/patterns/disclosure/examples/disclosure-navigation-hybrid/)
and WCAG 2.2 on [target size](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html)
and [consistent navigation](https://www.w3.org/WAI/WCAG22/Understanding/consistent-navigation.html).
None of them sets a number of links per group. The limit of eight is our choice.

## The feature list

The homepage and `/extensions` show every page with an `image`. The element
counts them itself. To add a feature, save a WebP screenshot in
`Resources/Public/Features/`, name it in `desiderio.yaml` and apply the
navigation. `sitepackage:seed-feature-catalogue` places the element and hides
the blocks it replaces. Editors can show those again in the page module.

## Production

Take a database backup first. Then run these in the web container, in this order:

```sh
vendor/bin/typo3 sitepackage:desiderio-navigation
vendor/bin/typo3 sitepackage:desiderio-navigation --apply --allow-production
vendor/bin/typo3 sitepackage:seed-developer-tools --allow-production
vendor/bin/typo3 sitepackage:seed-developer-tools --feature=all --allow-production
vendor/bin/typo3 sitepackage:seed-shop --allow-production
vendor/bin/typo3 sitepackage:apply-lab-highlights --allow-production
vendor/bin/typo3 sitepackage:seed-feature-catalogue --allow-production
vendor/bin/typo3 sitepackage:films:seed --allow-production
vendor/bin/typo3 sitepackage:content:translate --site=desiderio --allow-production
vendor/bin/typo3 sitepackage:desiderio-navigation --apply --allow-production
vendor/bin/typo3 cache:flush
vendor/bin/typo3 sitepackage:solr:reindex --index
```

The [lab update](../.ddev/commands/host/lab-update) runs the same order locally.
The menu groups need the Desiderio release that contains `MenuGroupsProcessor`.
Until the search index is rebuilt, its results use the old addresses and
redirect.
