# One design for lists, details and search

Approved and implemented locally, 20 December 2026. Package: `packages/desiderio`.

Lists, detail pages and search of every extension look like one product. They
use the same components, and the same fact always has the same icon. The
components serve EXT:solr as well as any Extbase extension.

## Scope

**In:** the extension templates in `Resources/Private/Extensions` and
`Resources/Private/Solr`.

| Released | Templates |
|---|---|
| 4.45.0 | events, jobs, addresses, glossary, member area, search for all record types |
| 4.44.0 | News, Blog and Solr |

**Out:** content elements. Nothing in `ContentBlocks/` changes, and no existing
component changes its look, because content elements use them too. Also out:
forms and choice cards (under way for 4.45.1), mails, the text in running
glossary explanations.

## Baseline before the changes

Measured on the German pages at 1280 px, and read from the templates.

| | Events | Jobs | Addresses | Members | News | Solr |
|---|---|---|---|---|---|---|
| Columns | 3 | 2 | 2 | 3 | 3 | 1 |
| Gap between cards | 24 px | 24 px | 16 px | 16 px | 24 px | 16 px |
| Whole card is a link | yes | yes | yes | own rule | no, "Read more" | no, title only |
| Facts on the card | icon and value | icon, label, value | icon and value | text only | icon in a badge | text with dots |
| Icon size | 16 px | 16 px | 16 px | none | 12 px | none |
| Search and filters | fields, rows of buttons | select fields | Solr page | one field | card with fields | field, sidebar with facets |
| Entries per page | no | no | menu | no | no | select field |
| Pager | shared | shared | shared | shared | shared | own copy |
| Detail page | text and fact box | text and fact box | two cards | description list | article | – |

The causes:

1. **Facts are drawn in at least six ways.** `Event/Fact`, `Posting/Fact`, the
   lists in `Event/ListItem` and `UserRegistration/ListItem`, a line in
   `TtAddress/ListItem`, badges in News, and text in `Solr/Result/Facts`. Two of
   them carry the comment "the same look as" the other.
2. **Icons have no fixed meaning.** A closing date is a clock for an event and a
   calendar for a job. The clock also stands for working hours and opening hours.
3. **Every template builds its own frame:** grid, count, empty message, back
   link, detail columns.
4. **Solr is a separate design.** It has its own panel, card classes, pager and
   menus.

Found on the way, to be fixed with the News package: on German pages the news
list says "Read more" and writes dates as 12/03/2026.

## The rule that makes it reusable

**A component gets finished values: text, addresses and slots. It never gets a
record, and it never calls a ViewHelper of another extension.**

The extension's partial stays as a thin adapter. It reads the record, builds the
link and calls the component.

```
Extbase record ─ Event/ListItem, Posting/ListItem, … ─┐
                                                      ├─ d:molecule.recordCard
Solr document ── Result/Document ─────────────────────┘
```

This is why Solr can take part. Its pager is a copy today only because its page
addresses come from `s:uri.paginate`. Split into frame and link, the component
no longer needs to know who built the address.

## Components

Ten new components. They are composed of existing atoms and molecules.

| Component | What it does | Replaces |
|---|---|---|
| `d:molecule.fact` | One fact: `kind`, `label`, value. Variants below | the markup in `Event/Fact` and `Posting/Fact`, and the hand-made lists |
| `d:molecule.factList` | The `dl` around facts: `row`, `grid` or `stack` | own grids |
| `d:molecule.recordCard` | Slots `media`, `badges`, `title`, `text`, `facts`, `actions`; `layout` is `card` or `row` | the list items of events, registrations, jobs, addresses, members and News; the Solr result card |
| `d:layout.recordGrid` | The `ul` with columns and gap | one grid per template |
| `d:molecule.resultBar` | Count on the left, sorting and entries per page on the right | one count line per template, Solr toolbar |
| `d:molecule.linkMenu` | Button that opens a menu of links | Solr sorting, address page size, Solr select field |
| `d:molecule.filterRow` | A label and its choices as buttons | event filters |
| `d:molecule.emptyState` | Icon, sentence, hint and "Reset" | one message per template |
| `d:layout.recordDetail` | Slots `header`, `aside`, `main`; the box stands beside the text, above it on a phone | event and job pages |
| `d:molecule.paginationItem` | One page link, with a given address | second pager in Solr |

`d:molecule.pagination` keeps its arguments and uses `paginationItem` inside.
Every search form keeps its own form tag, because each extension binds its
fields differently. Inside, it uses the existing field components and one
layout: search field, further fields, button.

### A fact has three variants

| Variant | Look | Used for |
|---|---|---|
| `line` | 16 px icon, value; the label is read out only | cards, search results |
| `labelled` | 16 px icon, small label above the value | cards whose values need a name, such as jobs |
| `boxed` | icon in a 36 px box, label above the value | "At a glance" on detail pages |

```html
<d:molecule.factList layout="row">
    <d:molecule.fact kind="date" label="{f:translate(key: 'facts.date', domain: 'desiderio.events')}">
        <f:render partial="Event/DateRange" arguments="{event: event}" />
    </d:molecule.fact>
</d:molecule.factList>
```

An empty value renders nothing. Every variant is a valid `dt` and `dd` pair.

### One icon per meaning

Templates name the meaning (`kind`), never the icon. The list lives in one file
and is documented.

| `kind` | Icon | Examples |
|---|---|---|
| `date` | calendar | date of an event, published, start of a job |
| `deadline` | calendar-clock (new) | register by, apply by, cancel until |
| `time` | clock | opening hours, working hours |
| `place` | map-pin | venue, city, address |
| `online` | globe | remote, online event, website |
| `price` | tag | ticket, salary |
| `person` | user | author, contact, participant |
| `people` | users | size of an event or a company |
| `organisation` | building | employer, organiser, company |
| `level` | briefcase | career level, position |
| `category` | folder | topic, industry |
| `document` | file | contract, downloads |
| `mail`, `phone` | mail, phone | contact |
| `language` | languages (new) | spoken languages |

Two icons are missing in the registry: `calendar-clock` and `languages`. They
have to exist in all five icon libraries.

## The three page types

**List.** Search or filters, result bar, records, pager. Always in this order,
with the same gaps.

- Records with a picture stand in three columns, records without one in two.
- The whole card is the link. There is no "Read more". Buttons inside a card,
  such as "Cancel registration", stay separate.
- The order inside a card is fixed: picture, badges, title, text, line, facts.
- Badges show a state or a category. They are not links and do not look like one.

**Search.** The same page, with Solr's facets as a sidebar.

- The grey panel around the Solr search goes; the search stands on the page like
  every list.
- Results use `recordCard` as a `row`: the same title, facts and badges as the
  card of the same record, in one column because the excerpt needs the width.
- Solr facts get icons. The index stores the kind with the value
  (`place|New York`). Values without a kind show without an icon, so an old index
  keeps working until it is rebuilt.
- The page address shows only in the search across all content. Inside one type
  it tells visitors nothing.

**Detail.** Badges, title, lead; then the text with the box "At a glance"
beside it; then the way back.

- Addresses move to this layout: contact and opening hours go into the box.
- "My registrations" already follows it and takes the components.
- Articles and glossary terms keep their reading layout. They share header,
  facts and back link.
- Blog keeps its two own card designs, Classic and Modern. It takes facts, empty
  message and pager.

## How it stays that way

- **A test:** `ComponentReuseTest` fails when an extension template draws an
  icon beside a value, a record grid, a menu or a pager by hand, or names an
  icon where a `kind` exists. Exceptions need a reason, as in the allowlist.
- **A measurement:** a browser script opens every list, search and detail page
  at 390, 850 and 1280 px. It compares title size, gap, icon size and pager
  height, and reports every page that differs. It also runs axe.
- **A page for developers:** `Documentation/Developer/RecordViews.rst` shows
  how a new extension gets the design, with one adapter as the example.

## Packages

| # | Content | Result |
|---|---|---|
| 1 | The ten components, the list of kinds, two icons, rendering tests, documentation | nothing changes on any page |
| 2 | Events and jobs; "My registrations" | `Event/Fact` and `Posting/Fact` only pass values on |
| 3 | Addresses, members, glossary | addresses have the new detail page |
| 4 | Solr: results, pager, menus, kinds in the index | one search design, index rebuilt |
| 5 | News; facts, empty message and pager in Blog | no "Read more", dates in the page's language |
| 6 | The test, the measurement, screenshots of all pages | the state is protected |

Package 1 comes first. Packages 2 to 5 do not depend on each other, but share
the changelog and the built CSS, so they run one after the other.

## Approved decisions and implementation notes

- The Solr search has no outer grey panel. The address search omits the
  repeated result type and URL. Sorting and page size sit beside the count.
  Solr page size keeps the native POST with a submit button per option.
- At desktop width a grid with media has three columns. A text grid has two.
  Avatars do not turn a member directory into a media grid. Registration and
  search rows keep the full width.
- News uses one title link across each card and a locale-aware date. Both
  blog layouts remain available.
- Embedded addresses keep their original layout. Standalone addresses use
  the detail panel for contact and opening hours.
- The extension adapters retain their names and arguments. The migration
  notes and developer example are in
  [Record views](../../packages/desiderio/Documentation/Developer/RecordViews.rst).
  Run the [browser check](../../packages/desiderio/Tests/JavaScript/RecordViews.browser.mjs)
  after building the package CSS and the lab Vite bundle.
