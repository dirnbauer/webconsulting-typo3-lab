# Events, glossary, addresses, members, jobs and protected downloads

Date: 2026-12-20. Scope: six extensions get Desiderio templates, sample records, pages of their
own, search facets, structured data and a film. Releases: Desiderio 4.45.0, then the lab.

## Extensions

| Topic | Package | Why this one |
| --- | --- | --- |
| Events | `derhansen/sf_event_mgt` ^9.0.7, `derhansen/sf-event-mgt-contentelements` ^4.0 | Torben Hansen's event extension; the second package, also his, lets an event carry content elements |
| Glossary | `featdd/dpn-glossary` ^7.0.3 | Maintained for TYPO3 14, links terms in running text, has detail pages |
| Addresses | `friendsoftypo3/tt-address` ^10.0.1 | Already installed |
| Members | `in2code/femanager` ^14.1 | From in2code's private Packagist, with the token `lab-update` already uses |
| Jobs | `itx/jobapplications` ^5.1.2 | Maintained for TYPO3 14 |
| Protected downloads | `leuchtfeuer/secure-downloads` ^14.1.1 | Maintained for TYPO3 14, links expire and check the member's groups |

All are required in the lab's `composer.json`. In Desiderio they are suggestions only: the base
set has to work without them.

Left out on purpose: `b13/container` (columns, grids, tabs and accordions are Desiderio content
elements already; the architecture page says so), maps with radius search (`jweiland/maps2`, later;
addresses link to a map for now), and a shop. The newsletter has a plan of its own:
`2026-12-20-newsletter-brevo.md`.

## Rules for every package

1. **No stunts.** Use what the extension offers. If a feature is missing, extend it the way its
   author documents. If that does not work either, leave the feature out and say so.
2. **Templates derive from the components.** Where a component can render the element, it does.
   Where the plugin ViewHelper must own the tag, its classes come from `d:atom.controlClass`.
   CSS for an extension arranges parts; colour, height and focus belong to the atom. No raw
   `<button>`, `<input>`, `<table>` or card markup.
3. **Labels.** Every visible or screen-reader text is a label in English, German, Chinese and
   Hungarian. Counts use ICU plural forms. One term has one translation: username, password,
   registration, event, speaker. Reuse `locallang.xlf` before adding a unit.
4. **Visual Editor.** Editable text goes through the slot, row markers through `attributes`. A
   plugin view that shows extension records without editable fields needs no marker.
5. **Structured data** follows schema.org and describes only what the page shows. No ratings,
   offers or dates that a visitor cannot see.
6. **Sample data is fictional and says so.** City, airport and railway facts are real. Event
   names, venues, hotels, people, companies and prices are invented. Telephone numbers come from
   ranges reserved for fiction, e-mail addresses use `example.org` names.
7. **A public demo must not become an open relay or a file drop.** Forms state that this is a
   demo. Nothing is mailed to an address a visitor types in unless the lab's mail transport keeps
   it local. Visitors cannot upload files that the web server then serves. Personal data from
   demo forms is deleted on a schedule.
8. Seeders write through DataHandler, can run twice, and refuse production without
   `--allow-production`.

## What each topic delivers

### Events (`webconsulting/desiderio-events`)

- List with filters, detail page, search, month calendar, registration, confirmation,
  cancellation, "my registrations" for members, notification mails.
- 24 AI conferences across 2027, at least one in every month: ten in Europe, seven in the United
  States, seven in China. They differ in topic, size, format and price.
- Prices cover three cases: early bird with an end date, a permanent discount (students, public
  sector), and one price without a discount. As soon as one price option is active the base
  price is no longer offered, so every priced event also has a "Regular" option.
- Some events allow several registrations at once, most do not. One is fully booked with a
  waiting list, one is free, one needs no registration, one is cancelled.
- Location with full address and coordinates, organiser, speakers, programme.
- Travel, hotels and food as content elements inside the event, so editors work with the elements
  they know. No extra database fields.
- 60 or more sample registrations, spread over the events: confirmed, unconfirmed, waiting list,
  with several participants.
- schema.org `Event` with `Offer`, `Place`, `Organization`, `eventStatus` and
  `eventAttendanceMode`.

### Glossary (`webconsulting/desiderio-glossary`)

- A to Z list, term page with synonyms and related terms, tooltip for terms in running text that
  also works with the keyboard and a screen reader.
- 80 terms from TYPO3, AI, accessibility and web development, in four languages.
- schema.org `DefinedTermSet` and `DefinedTerm`.

### Addresses (`webconsulting/desiderio-addresses`)

- Search and filters run through Solr. There is no second search in PHP.
- Detail page per address, map link instead of an embedded map.
- The folder "Address" (299 records) gets complete master data plus a few extra fields that help
  a visitor choose: industry, services, languages spoken, company size, opening hours.
- Facets: country, city, industry, services, languages, size.
- schema.org `Person` or `LocalBusiness`/`Organization`, depending on the record.

### Members (`webconsulting/desiderio-members`)

- Registration, profile, password change, member list and member detail with femanager. Login and
  logout stay with the TYPO3 Frontend Login that 4.44.0 already styles.
- Sample members in a folder of their own, none with a usable password.

### Jobs (`webconsulting/desiderio-jobs`)

- List with filters, detail page, application form.
- 40 sample jobs in several locations with contract type, working time and salary range.
- schema.org `JobPosting` with `validThrough`, `jobLocation` or `TELECOMMUTE`, `baseSalary`.

### Protected downloads (`webconsulting/desiderio-downloads`)

- A download list in the member area, rendered with existing Desiderio elements. Files live in a
  storage the web server does not serve directly.
- Three cases to try: a public file, a file for every member, a file for one group. A visitor
  without access sees the login, not an error page.
- The films and images of the public pages stay on their normal URLs.

### Search

- Index configurations for events, glossary terms, addresses and jobs, plus facets that fit each
  type. News and blog keep theirs, completed by category, tag, author and year where missing.
- Facets appear only when they have more than one option. Labels in four languages.

## Pages in the lab

Every topic gets a feature page under `/features/`, like the existing ones: hero, film with
transcript, what it does, how it is set up, live demo, sources and thanks. The live pages sit
below it.

| Feature page | Live pages below |
| --- | --- |
| `/features/events` | list, calendar, detail, registration, my registrations |
| `/features/glossary` | A to Z, term |
| `/features/addresses` | search, detail |
| `/features/members` | registration, profile, member list |
| `/features/jobs` | list, detail, application |
| `/features/downloads` | public list, member list |

## Films

Six films of 45 to 60 seconds, in the style of 2026-12-05 (`Build/Film/films/remake/`), narrated
by the local Kokoro voice, with music from the lab's own code, captions in four languages and a
poster. No paid narration.

## Order

1. Publish Desiderio 4.44.0 and the architecture page.
2. Require the packages, run `extension:setup`.
3. One work package per topic, in parallel, each with its own files.
4. Search, shared labels, documentation and changelog in one hand.
5. Feature pages and translations, then the films, which need finished pages as footage.
6. Tests, review, release 4.45.0, deploy, seed production, reindex, check all pages live in four
   languages.
