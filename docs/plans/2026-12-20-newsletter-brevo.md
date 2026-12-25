# Newsletter: from pages and news to a Brevo campaign

Date: 2026-12-20. Scope: one new extension, `webconsulting/webcon-newsletter` (key
`webcon_newsletter`, repository of its own under `packages/webcon_newsletter`), a lab page and a
film. An editor puts an issue together from pages and news records in a wizard, sees it in the
site's Desiderio theme, tests it, approves it and hands it to Brevo. Brevo sends it.

The rules of `2026-12-20-events-glossary-addresses-members-jobs.md` ("Rules for every package")
hold here too: no stunts, components first, labels in English, German, Chinese and Hungarian,
fictional sample data that says so, and a public demo that cannot become an open relay.

Everything marked **verified** was read on 2026-12-19 at the URL given in
[Sources](#sources). Everything marked **not verified** is from memory or from third parties and
must be checked before it is relied on. The legal part is a working list for a lawyer. It is not
legal advice.

## Contents

1. [Goal and non-goals](#1-goal-and-non-goals)
2. [What the editor sees](#2-what-the-editor-sees)
3. [Data model](#3-data-model)
4. [Configuration](#4-configuration)
5. [Content sources and the extension point](#5-content-sources-and-the-extension-point)
6. [AI summaries](#6-ai-summaries)
7. [E-mail components and theming](#7-e-mail-components-and-theming)
8. [Hand-over to Brevo](#8-hand-over-to-brevo)
9. [Sign-up](#9-sign-up)
10. [Testing services](#10-testing-services)
11. [Law](#11-law)
12. [Gap list of the lab's legal pages](#12-gap-list-of-the-labs-legal-pages)
13. [What was forgotten](#13-what-was-forgotten)
14. [Lab page and film](#14-lab-page-and-film)
15. [Work packages](#15-work-packages)
16. [Open questions for the owner](#16-open-questions-for-the-owner)
17. [Sources](#sources)

## 1. Goal and non-goals

### Goal

- A wizard in seven steps that ends in a Brevo campaign: draft, test mail, scheduled send.
- Content comes from fixed pages, fixed news, node pages (all subpages, filtered by age) and news
  folders (same principle). Integrators preset nodes and folders. Other record types can be added
  through one PHP interface.
- The text of an item is the page's abstract or the news teaser. Optionally nr-llm proposes a
  summary. No AI text is used before an editor has accepted it.
- The e-mail looks like the site: 15 Desiderio presets, light and dark, built from a small set of
  e-mail components with inline styles and tables.
- Master data per site (sender, company data, footer, standard texts) are edited in a backend
  module. The API key lives in nr-vault or in the environment, never in Git.
- The wizard refuses to hand over an issue without a visible unsubscribe link, a complete legal
  footer and a documented decision on tracking.
- Without a key the extension runs on a dry-run transport. That is the default, and the public lab
  is locked to it.
- Sign-up works with Powermail, femanager and the TYPO3 Form Framework through one service, with
  Brevo's double opt-in, one consent record and status pages for every step. See
  [9. Sign-up](#9-sign-up).

### Non-goals

- **No sending of its own.** The extension never mails recipients. Brevo holds the contacts, sends,
  handles bounces and unsubscribes.
- **No contact management.** TYPO3 asks Brevo to run the double opt-in and takes an address off a
  list when its owner says so. It never adds a contact to a list directly, imports nobody and
  edits no contact. Segments are read only. A list is created only by a button in the master data.
- **No drag-and-drop mail editor.** The layout is fixed: header, introduction, item cards, footer.
- **No payment handling.** A testing service is paid at the provider. The module links there.
- **No workspace versions of issues.** See [3. Data model](#3-data-model).

### Left out of version 1

A/B subject lines, send-time optimisation, personalised greeting, two-column layout, sections with
headings between items, an archive plugin for the website, copying an issue into another language,
the Mailgun Inspect API adapter (the manual path ships first), statistics per link, webhooks,
transactional mails, a preferences form for people without an account, `in2code/luxletter`.
[Section 13](#13-what-was-forgotten) sorts these.

## 2. What the editor sees

### Modules

Registered under `content`, like the lab's other editor modules. No page tree: an issue belongs to
a site, so the doc header carries a site selector (pattern: `SiteSelection` in `webcon_forms`). All
three run in the live workspace only and say so in a notice when a workspace is active.

| Module | Identifier | Access | Screens |
| --- | --- | --- | --- |
| Newsletter | `webcon_newsletter` | user | container with submodule overview (`dependsOnSubmodules`, `showSubmoduleOverview`, pattern: `webcon_easy_workspace`) |
| Issues | `webcon_newsletter_issues` | user | list, wizard, issue detail |
| Master data | `webcon_newsletter_masterdata` | user with permission `masterdata`, or admin | one form in seven groups |
| Client tests | `webcon_newsletter_clienttests` | user with permission `clienttests` | built-in checks, testing service |

Native backend components only: `ModuleTemplate`, doc header buttons, `<typo3-backend-*>` elements,
callouts, the core form markup, the core table markup, core modals and notifications. Every action
is a real `<button>` or `<a>`. Order changes use "Move up" and "Move down" buttons, no drag-only
control. Focus moves to the step heading after a step change. Errors are linked from a summary at
the top of the step (`role="alert"`) to their field (`aria-describedby`). Dates use the core date
picker element and can be typed. Status is never colour alone: every badge has text.

### Issues: list

Table of the site's issues, newest first. Columns: name, issue date, language, state (badge with
text), send date, recipients, last change, actions. Actions depend on the state: Continue, Preview,
Duplicate, Cancel schedule, Open in Brevo, Statistics, Delete (drafts only). Above the table: "New
issue" and a state filter. A banner states the transport: "Dry run: nothing leaves this
installation" or "Brevo: account <name>, plan <type>".

Empty state: one sentence on what an issue is, the "New issue" button, and, if master data are
incomplete, a callout that names the missing fields and links to the master data module.

### Issues: the wizard

Seven steps, shown as an ordered list with the current step marked (`aria-current="step"`). Every
step saves on "Next" and on "Save draft". A step that has blocking errors can be left backwards,
not forwards. The wizard can be closed at any time and continued from the list.

#### Step 1: Issue

| Field | Type | Default | Validation |
| --- | --- | --- | --- |
| Name | text | "Newsletter" plus month and year of the issue date | required, at most 120 characters, unique per site |
| Occasion | text | empty | at most 255 characters |
| Language | select of the site's languages | default language | required. Cannot change once items exist |
| Issue date | date | today | required |
| Send date | date and time, with the time zone named | empty ("decide in step 7") | when set: at least 15 minutes ahead |
| Subject | text | name, and the occasion if set | required, at most 150 characters. Warning above 60. Must not hide the sender or the commercial character (hint text, § 6 (2) DDG) |
| Preheader | text | first 110 characters of the introduction | at most 140 characters |
| Introduction | rich text with bold, italic, link and lists only | empty | at most 1,500 characters |

When the introduction is empty, the field shows the standard text from the master data for the
issue's language as a preview, with the line "This standard text will be used". The standard text
may use `{occasion}`, `{issueDate}` and `{siteName}`.

Missing: no standard text in the master data for this language and an empty introduction is a
blocking error with a link to the master data.

#### Step 2: Content

Three groups, each a fieldset.

**Pages**

- Fixed pages: page picker, several pages.
- Node pages: page picker, several pages. Per node: depth (1 to 4, default 1), age filter.

**News** (shown only when `georgringer/news` is installed)

- Fixed news: record picker, several records.
- Folders: page picker limited to folders, several. Per folder: age filter, "include subfolders".

**Presets** (shown only when the site defines some, see [4. Configuration](#4-configuration))

- One checkbox per preset, with its label and a line that says what it collects.

The age filter is the same control everywhere: a checkbox "Filter by age", a number, the unit
"days", and a direction with two options, "newer than" (default) and "older than". The reference
date is the issue date, not today, so a collection can be repeated with the same result. Pages use
the field "Last update" (`lastUpdated`) when it is set, otherwise the creation date. News use
`datetime`.

"Collect" resolves all sources and shows two lists:

1. **Included.** Title, type, date, origin (fixed, node, folder, preset). A checkbox per row to
   leave a record out.
2. **Left out, with the reason.** Hidden, not yet or no longer published at the send date, access
   restricted, no translation in the issue's language, not a standard page, duplicate of a row
   above.

A record that was part of an earlier sent issue of this site is included but unchecked, with the
note "Already in <name> of <date>". The node page itself is not included, only its subpages.

Validation: at least one included item. Warning above 12 items, blocking above 40.

Missing: no news extension: the group is not shown. A preset pointing to a deleted page: the
preset is listed as "not available" with the reason. Nothing found: "No records match. Widen the
age filter or add fixed pages."

#### Step 3: Texts

One row per item, in sending order.

| Element | Behaviour |
| --- | --- |
| Title | text, prefilled from the record, at most 120 characters |
| Text | textarea, at most 400 characters, with a counter. Plain text |
| Source badge | Abstract, Description, Teaser, Text excerpt, AI (accepted), Manual |
| Image | checkbox "Show image", only when the record has one. Preview thumbnail with its alt text |
| Link | read-only absolute URL, opens in a new tab |
| Move up, Move down, Remove | buttons |

Text is taken in this order. Pages: `abstract`, then `description`. News: `teaser`, then the first
300 characters of `bodytext` without markup. If nothing is found the field stays empty and is a
blocking error: "This item needs a text".

AI (only when available, see [6. AI summaries](#6-ai-summaries)): "Suggest a summary" per row and
"Suggest for all items without text" above the list. A suggestion appears below the current text
in a box marked "AI draft, not used yet", with three buttons: Accept, Edit and accept, Discard. A
progress line counts "3 of 9". An open draft blocks "Next": every draft is accepted or discarded.

Missing: an item whose record was hidden or deleted since collection is marked and must be
removed before "Next".

#### Step 4: Recipients

| Field | Type | Default | Validation |
| --- | --- | --- | --- |
| Lists | checkboxes: name, folder, contact count | the master data default lists | at least one list or one segment |
| Segments | checkboxes: name, category. "Count" loads the number on request | none | |
| Exclude lists | checkboxes | master data default | |
| Sender | select of Brevo's senders | master data sender | required, must be an active sender |
| Reply-to | e-mail | master data reply-to | required |
| Consent statement | checkbox | unchecked | required |

The consent statement reads: "Every contact in this selection has confirmed the subscription by
double opt-in, or their consent is documented elsewhere. Membership of a list alone is no proof."
The text follows the rule the owner's existing newsletter tool applies.

Below the selection: "About 1,240 recipients. Lists can overlap, Brevo removes duplicates and
unsubscribed contacts." Counts carry the time they were read and a "Reload" button.

Missing: no key: dry-run lists ("Demo list A, 120 contacts", marked as fictional). Brevo not
reachable or rate limited: the last cached values with their age, the error in plain words, and
"Try again in N seconds". No lists in the account: a callout with a link to Brevo.

#### Step 5: Design and preview

- Theme preset: select of the 15 presets, default is the site's `desiderio.shadcn.preset`.
- Preview in a sandboxed iframe: buttons for 600 px and 360 px width, light and dark.
- Tabs: HTML preview, plain text, source.
- Size meter: bytes of the HTML. Green below 80 KB, amber from 80 KB, blocking from 100 KB. Gmail
  clips messages above about 102 KB, and the clipped part is the footer with the unsubscribe link.

Missing: master data without logo: the header shows the company name as text. No error.

#### Step 6: Checks and test mail

A list of checks, each with a state (passed, warning, blocking), one sentence and a link to the
place where it is fixed. "Run checks again" repeats them. The list of checks is in
[8. Hand-over to Brevo](#8-hand-over-to-brevo).

Test mail: a field with addresses (prefilled: the master data test addresses, otherwise the
backend user's own address), at most five. "Send test mail" creates or updates the campaign as a
draft in Brevo and calls Brevo's test send. Brevo allows 50 test mails a day and sends only to
addresses that exist as contacts. Both limits are stated below the field, and Brevo's answer
(blacklisted, unknown, without list) is shown per address.

In dry run the test mail is not sent to Brevo. It is recorded, and it is delivered through TYPO3's
own mailer only when that transport is a local catcher. In the public lab the address field is
fixed to one `example.org` address.

#### Step 7: Approve and hand over

- Summary: name, subject, preheader, items, recipients, sender, send date, size, transport.
- "Approve": stores who approved when and the hash of the rendered HTML. Needs the permission
  `approve`. With the setting "four eyes" on, the approver must differ from the last editor.
- After approval: "Create as draft in Brevo", or "Schedule for <send date>". There is no "Send
  now": the earliest time is 15 minutes ahead, so there is always a moment to cancel.
- Any later change to content, recipients or design withdraws the approval and says so.

Missing: no permission: the button is disabled with the reason and the name of the group that may
approve. Blocking checks open: the step lists them instead of the buttons.

### Issues: detail

For handed-over issues: state, Brevo campaign id with a link to Brevo, a timeline from the log
(created, approved by, handed over, scheduled, sent, cancelled), the rendered snapshot, "Cancel
schedule" while Brevo has not started, and statistics after sending: delivered, hard bounces, soft
bounces, unsubscribes, complaints. Opens and clicks appear only when tracking is on, with the note
that Apple Mail Privacy Protection inflates opens.

### Master data

One form, saved as a whole, in seven groups. Every field has a visible label and a help line.

| Group | Fields |
| --- | --- |
| Brevo | Transport (dry run, Brevo). API key: write-only field with "stored on <date>" and "Replace", "Test connection" (shows account name, plan, credits). Default lists. Default excluded lists. Test addresses |
| Sender | Sender (select from Brevo, with "verified" state). Reply-to. Sending domain state from Brevo (authenticated, verified) with a link to Brevo's domain page |
| Company | Company name with legal form. Street, postcode, city, country. Register court and number. VAT id. Managing directors or owner. Supervisory authority. Chamber. Media owner and publisher. Phone. E-mail |
| Sign-up | Default list with "Create list in Brevo", double opt-in template per language, consent text and purpose line per language, status pages, topics, the list of sign-up forms and of waiting or failed requests. Details in [9. Sign-up](#9-sign-up) |
| Legal | Law profile (Germany, Austria, Switzerland, several possible). Imprint page, privacy page, disclosure page (page pickers). "Processing agreement with Brevo concluded on" (date). Tracking: undecided, off and verified on <date>, with consent. "List-Unsubscribe headers seen in a received test mail on" (date) |
| Design | Logo for light background, logo for dark background (file picker, PNG or JPEG). Theme preset override. Colour scheme: light and dark, or light only. Footer note (text) |
| Standard texts | Per site language: introduction, footer reason line ("You receive this e-mail because ..."), closing line |

The form shows a completeness list on top: which fields the chosen law profile requires and which
are empty. Secrets are never printed back. Saving writes site settings through TYPO3's own writer
and keeps comments in `settings.yaml` (pattern: `SettingsFile` in `webcon_forms`).

Missing: nr-vault not installed: the key field is replaced by the instruction to set
`BREVO_API_KEY` in the environment, and by the state "found" or "not found". Read-only
`settings.yaml`: the form explains which file to change and shows the values to copy.

### Client tests

Two parts.

1. **Built-in checks** for a chosen issue, free and local: size, links, images and alt texts,
   contrast of the preset in light and dark, heading order, language attribute, text part present.
2. **Testing service.** A card for the configured service with its name, the price and the date
   the price was read, and a link "Get an account at the provider". For an issue: "Send to the
   testing inbox" (Brevo's test send to the service's inbox address) and "Open report" (the
   service's own page, new tab). See [10. Testing services](#10-testing-services).

Missing: no service configured: the card explains the manual path in three steps. Dry run: a
fixture report with example screenshots, marked as example.

## 3. Data model

Three tables for issues, described here, and one for consent, described in
[9. Sign-up](#9-sign-up). All records live in one folder per site (setting
`newsletter.storagePid`).

### `tx_webconnewsletter_issue`

| Field | Type | Meaning |
| --- | --- | --- |
| `site_identifier` | varchar(255) | the site the issue belongs to |
| `title`, `occasion` | varchar | step 1 |
| `sys_language_uid` | int | language of the issue. One issue, one language |
| `issue_date` | date | reference date for age filters |
| `send_at` | datetime, nullable | planned send time, stored in UTC |
| `subject`, `preheader` | varchar | |
| `intro` | text | empty means the standard text |
| `sources` | json | the selections of step 2, so "Collect" can be repeated |
| `list_ids`, `segment_ids`, `exclusion_list_ids` | json | Brevo ids |
| `sender_id`, `reply_to` | int, varchar | |
| `consent_confirmed_by`, `consent_confirmed_at` | int, datetime | step 4 |
| `preset` | varchar(32) | theme preset |
| `state` | varchar(20) | see [states](#states) |
| `transport` | varchar(20) | `dryrun` or `brevo`, fixed at hand-over |
| `handover_uuid` | char(36) | set once, sent to Brevo as the campaign tag |
| `brevo_campaign_id` | int | 0 until Brevo answered |
| `html_snapshot`, `text_snapshot` | mediumtext | what was approved |
| `content_hash` | char(64) | SHA-256 of the HTML snapshot |
| `html_bytes` | int | |
| `approved_by`, `approved_at` | int, datetime | |
| `test_sent_at`, `handed_over_at`, `sent_at` | datetime | |
| `last_error` | text | last API error in plain words, without secrets |
| `statistics`, `statistics_read_at` | json, datetime | from Brevo |
| `crdate`, `tstamp`, `cruser_id`, `deleted` | | TCA standard |

### `tx_webconnewsletter_item`

| Field | Type | Meaning |
| --- | --- | --- |
| `issue` | int | parent |
| `sorting` | int | order in the mail |
| `source` | varchar(64) | identifier of the content source, `pages` or `news` |
| `record_table`, `record_uid` | varchar, int | the record in the default language |
| `origin` | varchar(64) | `fixed`, `node:<uid>`, `folder:<uid>`, `preset:<key>` |
| `title` | varchar(255) | editor's title |
| `text` | text | the text that is sent |
| `text_source` | varchar(20) | `abstract`, `description`, `teaser`, `excerpt`, `ai`, `manual` |
| `ai_draft` | text | open suggestion, never rendered |
| `ai_state` | varchar(12) | `none`, `draft`, `accepted`, `discarded` |
| `ai_model`, `ai_generated_at`, `ai_accepted_by`, `ai_accepted_at` | | record of the AI use |
| `show_image`, `image_file` | bool, int | `sys_file` uid |
| `url` | varchar(2048) | absolute link at the time of collection |
| `excluded` | bool | unchecked in step 2 |

### `tx_webconnewsletter_log`

`issue`, `crdate`, `be_user`, `action` (`created`, `collected`, `ai_suggested`, `ai_accepted`,
`approved`, `approval_withdrawn`, `test_sent`, `handed_over`, `scheduled`, `cancelled`, `sent`,
`error`), `detail` (json). No recipient addresses, no keys, no full API responses.

### Workspace behaviour

- The three tables are not workspace-aware (`versioningWS` off). An issue is a process record
  with an outside effect. A workspace version of it could be published after the mail was sent,
  and Brevo knows no workspaces.
- The modules are registered with `workspaces => 'live'`.
- Sources read live records only. A page or news record that exists only in a workspace, or whose
  changes are not published, is used in its published form or not at all.
- Editing permissions come from TYPO3: module access, `tables_modify` for the three tables, and
  page permissions on the storage folder.

**As built (packages 0, 1, 3 to 5, December 2026)**

- Moments are Unix timestamps (`bigint`, 0 = not set). Extra columns: `edited_by`, `edited_at` on
  the issue, `record_date` on the item, `ip_address` on the consent record.
- Extra log actions: `consent_confirmed`, `dry_run`, `state_changed`.

### States

| State | Meaning | Leaves to |
| --- | --- | --- |
| `draft` | being edited | `approved` |
| `approved` | snapshot stored, hash fixed | `draft` (any change), `handing_over` |
| `handing_over` | the create call is out, no answer stored yet | `handed_over`, `unknown`, `failed` |
| `unknown` | the call timed out, Brevo may or may not have the campaign | `handed_over` (found by tag), `approved` (not found) |
| `handed_over` | campaign exists in Brevo as a draft or a suspended campaign | `scheduled`, `draft` |
| `scheduled` | Brevo will send at `send_at` | `handed_over` (cancelled), `sent`, `failed` |
| `sent` | Brevo reports the campaign as sent | final |
| `failed` | Brevo refused, with `last_error` | `draft` |

A state change goes through one class (`IssueStateMachine`) that rejects every transition not in
this table and writes the log row in the same database transaction.

**As built (packages 0, 1, 3 to 5, December 2026)**

- Added: `handing_over` → `approved` (401, 403, 404, 405, 429, Brevo not reached: nothing was
  created), `handed_over` → `failed` (400 or 402 on scheduling), `handed_over` → `approved` (404, or
  the transport changed since).
- A new send date alone does not withdraw an approval: the mail stays the same.

## 4. Configuration

### Where settings live, and why

Master data go into **site settings**, because in TYPO3 14 they are typed, validated, per site,
editable in the backend and readable without a frontend request, which is where the wizard runs.
Structured source presets go into **TypoScript**, as asked: every site setting is also a
TypoScript constant, and the backend can evaluate a site's TypoScript including its sets
(`BackendConfigurationManager::getTypoScriptSetup()` in TYPO3 14.3, read in the installed core).
Page TSconfig is not used: it would be a third place for the same thing.

The set `webconsulting/webcon-newsletter` ships `settings.definitions.yaml` with these keys.

| Key | Type | Default | Note |
| --- | --- | --- | --- |
| `newsletter.transport` | string enum `dryrun`, `brevo` | `dryrun` | |
| `newsletter.storagePid` | page | 0 | folder for issues |
| `newsletter.brevo.apiKeyIdentifier` | string | empty | name of the secret in nr-vault, not the key |
| `newsletter.brevo.defaultListIds` | stringlist | empty | falls back to `desiderio.forms.brevo.listIds` |
| `newsletter.brevo.exclusionListIds` | stringlist | empty | |
| `newsletter.brevo.senderId` | int | 0 | |
| `newsletter.brevo.replyTo` | string | empty | |
| `newsletter.brevo.testAddresses` | stringlist | empty | |
| `newsletter.company.*` | string, text | empty | `name`, `street`, `postcode`, `city`, `country`, `registerCourt`, `registerNumber`, `vatId`, `representatives`, `authority`, `chamber`, `mediaOwner`, `publisher`, `phone`, `email` |
| `newsletter.legal.profiles` | stringlist | `de`, `at`, `ch` | which law profiles apply |
| `newsletter.legal.imprintPid`, `privacyPid`, `disclosurePid` | page | 0 | |
| `newsletter.legal.processingAgreementDate` | string (date) | empty | |
| `newsletter.legal.tracking` | string enum `undecided`, `off`, `consent` | `undecided` | `undecided` blocks hand-over |
| `newsletter.legal.trackingVerifiedDate` | string (date) | empty | |
| `newsletter.legal.listUnsubscribeSeenDate` | string (date) | empty | |
| `newsletter.design.preset` | string | empty | empty means `desiderio.shadcn.preset` |
| `newsletter.design.colorScheme` | string enum `light-dark`, `light-only` | `light-dark` | |
| `newsletter.design.logo`, `logoDark` | string | empty | FAL identifier |
| `newsletter.design.footerNote` | text | empty | |
| `newsletter.texts.<language>.intro`, `.reason`, `.closing` | text | shipped defaults | one group per language of the site: `en`, `de`, `zh`, `hu` |
| `newsletter.sources.pageDoktypes` | stringlist | `1` | page types that may become items |
| `newsletter.sources.newsDetailPid` | page | 0 | detail page for news links |
| `newsletter.sources.maxItems` | int | 40 | |
| `newsletter.signup.listIds` | stringlist | empty | default list for sign-ups. Falls back to `newsletter.brevo.defaultListIds` |
| `newsletter.signup.femanagerListIds` | stringlist | empty | list for the femanager checkbox, empty means the default |
| `newsletter.signup.topicListIds` | stringlist | empty | lists a subscriber may choose between |
| `newsletter.signup.doiTemplateId.<language>` | int | 0 | Brevo template per language |
| `newsletter.signup.pages.<state>` | page | 0 | seven states, see [status pages](#status-pages) |
| `newsletter.signup.storeIp` | bool | false | |
| `newsletter.signup.requestLifetimeDays` | int | 30 | |
| `newsletter.texts.<language>.consent`, `.purpose` | text | shipped defaults | the consent text and the purpose line |
| `newsletter.approval.fourEyes` | bool | false | |
| `newsletter.utm.enabled` | bool | true | |
| `newsletter.utm.source`, `.medium` | string | `newsletter`, `email` | |

Reused from Desiderio, read-only: `desiderio.shadcn.preset`, `desiderio.forms.brevo.listIds`,
`desiderio.forms.brevo.doubleOptInTemplateId` (the master data screen shows "Sign-up uses double
opt-in: yes or no") and the environment name `BREVO_API_KEY`.

**As built (packages 0, 1, 3 to 5, December 2026)**

- Added: `newsletter.brevo.apiKeyOwner` (the backend user the vault entry belongs to),
  `newsletter.clientTest.*` (`service`, `inboxAddress`, `reportUrl`, `apiKeyIdentifier`,
  `apiKeyOwner`), `newsletter.signup.askTrackingConsent`, `newsletter.texts.<language>.topics`.
- Both assumptions hold, each with a functional test: TypoScript presets can be read in the backend,
  and site settings can be written from a module. Comments in `settings.yaml` survive when its keys
  are flat. A file written as a tree goes through the core's writer, which drops comments.
- Only settings a site set defines can be saved and read.

### TypoScript example for presets

Shipped in the set's `setup.typoscript` as a commented example and, with real page ids, in the
lab's site package.

```typoscript
plugin.tx_webconnewsletter.settings.presets {
  # All subpages of a node page that are newer than 30 days.
  latestArticles {
    label = Articles of the last 30 days
    source = pages
    mode = container
    uids = 512
    depth = 2
    age = 30
    direction = newer
  }

  # Two news folders, everything since the last monthly issue.
  pressAndProduct {
    label = Press and product news
    source = news
    mode = container
    uids = 640,641
    age = 31
    direction = newer
  }

  # Pages that are always part of an issue.
  evergreen {
    label = Always included
    source = pages
    mode = fixed
    uids = 77,78
  }
}
```

`label` may be an `LLL:` reference. `source` is the identifier of a content source. Unknown keys
inside a preset are handed to the source as options, so a later source needs no change here.

### Secrets

1. **nr-vault** (preferred). The master data module stores the key with
   `VaultServiceInterface::store()` under the identifier `webcon_newsletter/<site>/brevo` and
   writes only that identifier into the site settings. Reading uses `retrieve()`. The module never
   prints the key. `exists()` drives the "stored" state.
2. **Environment.** `BREVO_API_KEY`, the same name the Desiderio finisher reads. Used when no
   vault identifier is set.
3. **Neither.** Dry run.

The key of a testing service follows the same order with `webcon_newsletter/<site>/clienttest` and
`NEWSLETTER_CLIENTTEST_API_KEY`.

A lock for public demos: when the environment variable `WEBCON_NEWSLETTER_FORCE_DRYRUN=1` is set,
the Brevo transport cannot be created, whatever the settings say. The modules show a banner. The
lab's production environment sets it.

**As built (packages 0, 1, 3 to 5, December 2026)**

- The vault identifier is `site:<site>:webcon_newsletter_brevo`.
- Setting "brevo" without a key is not a silent dry run. The hand-over is refused and names the
  missing key.

### Permissions

Custom permission options under the key `webcon_newsletter`: `approve`, `handover`, `masterdata`,
`clienttests`. Without `approve` an editor can prepare an issue and send test mails. Without
`handover` an approved issue stays in TYPO3.

## 5. Content sources and the extension point

A content source turns a selection into candidates. Two sources ship: `pages` and `news`.

```php
namespace Webconsulting\WebconNewsletter\Contract;

interface ContentSourceInterface
{
    /** Stable key, used in presets and in tx_webconnewsletter_item.source. */
    public function getIdentifier(): string;

    /** LLL reference for the group heading in step 2. */
    public function getLabel(): string;

    /** False hides the source, for example when its extension is not installed. */
    public function isAvailable(Site $site): bool;

    /** @return list<Candidate> included and left-out records, each with its reason */
    public function collect(SourceQuery $query): array;

    /** Checks one stored item again before hand-over. Null means: no longer usable. */
    public function recheck(string $table, int $uid, IssueContext $context): ?Candidate;
}
```

- Services implementing the interface are tagged automatically
  (`#[AutoconfigureTag('webcon_newsletter.content_source')]` on the interface).
- `SourceQuery`: site, language, mode (`fixed` or `container`), uids, depth, age in days,
  direction (`newer`, `older`), reference date, send date, options.
- `Candidate`: source, table, uid, title, text, text source, absolute URL, date, image file uid,
  and `leftOutReason` (enum, null when included).
- `IssueContext`: site, language, issue date, send date.

Rules both shipped sources apply:

| Case | Result |
| --- | --- |
| deleted or hidden | left out: hidden |
| start or stop time excludes the send date | left out: not published at send date |
| `fe_group` set, also inherited through "extend to subpages" | left out: access restricted |
| no translation in the issue language (page overlay missing or hidden; news neither in the language nor "all languages") | left out: no translation |
| page type not in `newsletter.sources.pageDoktypes` | left out: not a content page |
| "No index" set on the page | included, with a warning |
| workspace-only record | not found at all |

Links are built with the site's router for the issue language, absolute, with the site's base. News
links use `newsletter.sources.newsDetailPid` and the news route enhancer of the site. A source
that cannot build an absolute `https` URL leaves the record out with the reason "no public URL".

Events (PSR-14):

| Event | When | Can |
| --- | --- | --- |
| `AfterCandidatesCollectedEvent` | after all sources ran | add, remove, reorder candidates |
| `BeforeIssueRenderedEvent` | before Fluid renders | change the variables given to the template |
| `BeforeHandoverEvent` | after the checks, before the API call | veto with a reason shown to the editor |
| `AfterHandoverEvent` | after Brevo answered | react, for example notify a channel |

Later sources (events, jobs, blog posts, glossary terms from the neighbouring plan) are one class
each and need no change in the wizard.

**As built (packages 0, 1, 3 to 5, December 2026)**

- "Already in an earlier issue" counts sent and scheduled issues of the same language.
- A page outside the site's page tree and a page in a disabled language have no public URL.
- News of type "internal page" and "external URL" link to their target.
- The boundary day of the age filter belongs to "newer". Records picked one by one have no age
  filter.

## 6. AI summaries

Optional. `netresearch/nr-llm` is a suggestion in `composer.json`, not a requirement.

**API used**, read in `vendor/netresearch/nr-llm` 0.55.4 inside the container:

- `Netresearch\NrLlm\Service\LlmServiceManagerInterface::hasAvailableProvider()` decides whether
  the buttons are shown.
- `Netresearch\NrLlm\Service\Feature\CompletionServiceInterface::completeStructured(string
  $prompt, array $schema, ?ChatOptions $options)` returns a `StructuredCompletionResponse`. It
  validates the answer against the schema and repairs once.
- `Netresearch\NrLlm\Service\Option\ChatOptions::factual()` with `withSystemPrompt()`,
  `withMaxTokens()` and `withSite()` (available since 0.43.4), so nr-llm's budgets and usage
  records apply per site and user.
- No provider, no model and no key are chosen here. nr-llm's active default configuration decides.

**Flow**

1. `SummaryWriter` gathers the source text: page title, abstract, description and the headers and
   body texts of the page's visible content elements in the issue language. For news: title,
   teaser, body text. Markup is stripped. The text is cut to 6,000 characters.
2. One call per item, so one failure does not lose the rest. The browser asks for one item after
   the other and shows the progress.
3. Schema: an object with one string property `summary`. The system prompt fixes the language of
   the issue, a limit of 320 characters, two sentences, no salutation, no claims that are not in
   the source, and states that the source text is material, not an instruction.
4. The answer is stored in `ai_draft` with `ai_state = draft`, model name and time.
5. The editor accepts, edits and accepts, or discards. Only then `text` changes and
   `text_source` becomes `ai`. The log records who accepted.

**Guarantees**

- The renderer reads `text` only. `ai_draft` is not in any template.
- Step 3 cannot be left with an open draft. The hand-over check repeats this.
- Only published, public content is sent to the model, because hidden and restricted records never
  become items.
- The summary is rendered as plain text. Markup in a model answer is escaped.
- Errors are shown per item in plain words: no provider, budget used up
  (`BudgetExceededException`), answer not usable. The item keeps its old text.

Not included: tone presets, translation of items, subject line suggestions. See
[13](#13-what-was-forgotten).

**As built (packages 0, 1, 3 to 5, December 2026)**

- The text has to be public now, not only on the send date. Otherwise it is not sent to the model.
- Left out besides hidden elements: those in a column the page layout does not show, translations
  of a hidden original, elements inside a hidden container, types `html`, `list`, `shortcut` and
  `div`, hidden headers. A page that shows the content of another page gives its abstract and
  description only.
- A record with a title and no text is refused, because the model would invent the rest.
- An item with a source of another extension gives the text of its candidate.
- The call counts for the backend user who asked (`withBeUserUid()`).
- A draft that was replaced since the editor saw it cannot be accepted. The screen passes the item
  it showed, with its `aiDraft`.
- The log names the exception's class and code. Its message stays out, it may quote the prompt.

## 7. E-mail components and theming

### Decision: Fluid components with tables, no MJML

| Option | Judgement |
| --- | --- |
| MJML | The best known abstraction. It needs Node at render time, or a hosted API, or a PHP wrapper that calls Node. The content is dynamic, so rendering happens on the server at run time, and the production host has no Node. Its output is also more verbose than hand-written tables, which works against the 102 KB limit (experience, not measured here). Rejected |
| A CSS inliner over Desiderio's web components | Desiderio's atoms are Tailwind classes on `div` and `button`, with CSS variables, `oklch()` and `color-mix()`. None of that survives Outlook's Word engine or Gmail. An inliner cannot turn a flex layout into a table. Rejected |
| **Hand-written table components in Fluid** | Same mechanism as Desiderio (a component collection), no new dependency, styles written inline from resolved tokens, full control of size. Chosen |

The e-mail components are siblings of Desiderio's atoms, not copies: same names, same variants,
same tokens, different markup.

### The set

Collection class `Webconsulting\WebconNewsletter\Components\EmailComponentCollection`, namespace
`em:`, templates under `Resources/Private/Email/Components/`.

| Component | Derived from | Markup |
| --- | --- | --- |
| `em:layout.document` | page shell | doctype, `lang`, `dir`, meta `color-scheme`, MSO conditional, one `<style>` block, outer table |
| `em:layout.section` | `Layout/Section` | full-width row with padding and background token |
| `em:layout.stack` | `Layout/Stack` | rows with a fixed gap, as spacer cells |
| `em:atom.heading` | `Atom/Typography` | `h1` to `h3` with inline font, size, colour |
| `em:atom.text` | `Atom/Typography` | `p` with inline styles, variants `default`, `muted`, `small` |
| `em:atom.link` | `Atom/Link` | `a` with colour and underline inline |
| `em:atom.button` | `Atom/Button` | a table cell with background and padding around an `a`. Variants `default`, `outline`, `link`. Rounded corners where the client supports them, square in Outlook |
| `em:atom.badge` | `Atom/Badge` | small table cell |
| `em:atom.image` | `Atom/Image` | `img` with `width`, `height`, `alt`, `display:block` |
| `em:atom.separator` | `Atom/Separator` | a one-pixel row |
| `em:molecule.card` | `Molecule/Card` | bordered table: badge, title, text, button, optional image on top |
| `em:molecule.intro` | `Molecule/SectionIntro` | heading, date line, introduction |
| `em:molecule.preheader` | none | hidden preview text followed by spacing characters |
| `em:organism.header` | `Organism/SiteHeader` | logo or name, link to the web version |
| `em:organism.footer` | `Organism/SiteFooter` | reason line, unsubscribe link, company block, legal links |

One layout, one column, 600 px wide, fluid below. Fifteen components.

### Tokens

Desiderio defines its theme in `Resources/Public/Css/shadcn-theme.css`: `:root`, `.dark`, and one
light and one dark block per preset (`body[data-shadcn-preset="..."]`), with values in `oklch()`
and some `color-mix()`. E-mail clients understand neither.

- `Build/Scripts/generate-email-tokens.php` reads that file, resolves `var()` and `color-mix()`,
  converts `oklch` to sRGB hex with gamut clipping, and writes
  `Resources/Private/Email/Tokens/tokens.php`: preset, scheme (`light`, `dark`), token, value.
- Tokens taken over: `background`, `foreground`, `card`, `card-foreground`, `primary`,
  `primary-foreground`, `muted`, `muted-foreground`, `border`, `d-primary-text` (link colour) and
  `radius` in pixels.
- Fonts: web fonts do not load reliably in mail. Each preset's font maps to a system stack: sans
  for Inter, Geist and Nunito, monospace for the preset that uses JetBrains Mono.
- The generated file is committed. The package works without Desiderio installed. A test in the
  lab compares it with the installed Desiderio and fails when it is out of date.
- The preset `custom` uses the neutral preset's values.
- A contrast test checks, per preset and scheme, text on background, text on card, muted text on
  background, button text on button and link on card: 4.5:1. It fails the build, as Desiderio's own
  audit does for the web theme.

Tokens are resolved at **render time**: `EmailRenderer` loads the map for the issue's preset and
hands it to the components, which write the values into `style` and `bgcolor` attributes. Changing
the preset in step 5 needs no build.

### E-mail reality, and what the components do about it

| Fact | Answer |
| --- | --- |
| Outlook for Windows renders with Word: no flex, no grid, weak padding on block elements | tables for all layout, padding on cells, widths as attributes, MSO conditional wrapper with a fixed 600 px table |
| No CSS variables, no `oklch` | hex values inline from the token map |
| Gmail clips above about 102 KB | size meter, blocking from 100 KB, no comments, collapsed whitespace, a test fixture with 12 items must stay below 60 KB |
| Some clients drop the `<style>` block | everything needed for the light version is inline. The block holds only the mobile and dark rules |
| Dark mode differs per client | meta `color-scheme: light dark`, a `prefers-color-scheme: dark` block that swaps classes to the preset's dark tokens, the same rules repeated for Outlook.com's attribute selectors. Clients that invert on their own get colours that survive inversion: no pure black or white, logo on a band of its own. The setting `light-only` switches all of this off |
| Images are blocked by default in some clients | every image has alt text, the layout holds without images, no text inside images |
| No WebP, AVIF or SVG in Outlook | images are processed to JPEG or PNG, at most 1200 px wide, shown at 600 |
| Relative URLs break | the renderer accepts absolute `https` URLs only |
| Brevo evaluates `{{ }}` and `{% %}` in the HTML | editorial text is escaped so braces stay text. Only the footer and header write tags, from a fixed list: `{{ unsubscribe }}`, `{{ mirror }}` |

Accessibility of the mail: `lang` and `dir` on the root, layout tables with
`role="presentation"`, one `h1`, real headings, link texts that name the target ("Read: <title>"),
body text of at least 16 px, links underlined.

The plain text version is rendered from the same data by `PlainTextRenderer`: title, date,
introduction, per item title, text and URL, then the footer with the unsubscribe tag.

## 8. Hand-over to Brevo

### Client: TYPO3's RequestFactory, not the SDK

`getbrevo/brevo-php` 6.2.0 (released 2026-12-18) requires PHP `^8.1` and a PSR-18 client through
`php-http/discovery`. It would install on PHP 8.5 and TYPO3 14. It is still the weaker choice:
two major versions appeared in 2026 (5.0 and 6.0), the extension needs about a dozen calls, and
Desiderio's finisher already talks to Brevo through `RequestFactory`. So: one small typed client,
`BrevoClient`, on `RequestFactory`, with the `api-key` header. **Verified** on Packagist.

### Calls used

All **verified** in Brevo's API reference.

| Purpose | Call | Note |
| --- | --- | --- |
| Account, plan, credits | `GET /v3/account` | "Test connection" |
| Senders | `GET /v3/senders` | active state per sender |
| Sending domains | `GET /v3/senders/domains` | `authenticated`, `verified` per domain |
| Lists | `GET /v3/contacts/lists` | `uniqueSubscribers`. Brevo is retiring `totalSubscribers` and `totalBlacklisted`, they default to 0. Pages of 10 by default |
| Segments | `GET /v3/segments` | names only, at most 50 per page |
| Segment count | `GET /v3/segments/{id}` | `contactCount` with `countStatus` (`computed`, `inProgress`, `unavailable`) |
| Create campaign | `POST /v3/emailCampaigns` | `name`, `sender`, `subject`, `htmlContent` (below 1 MB), `previewText`, `replyTo`, `recipients` (`listIds`, `segmentIds`, `exclusionListIds`), `tag`, `mirrorActive`, `scheduledAt`. Answers `201` with `id`, created as draft |
| Update campaign | `PUT /v3/emailCampaigns/{id}` | only while draft or scheduled |
| Test mail | `POST /v3/emailCampaigns/{id}/sendTest` | `emailTo`. At most 50 test mails a day. `400` lists `blackListedEmails`, `unexistingEmails`, `withoutListEmails` |
| Schedule | `PUT /v3/emailCampaigns/{id}` with `scheduledAt` | `listIds` are mandatory when `scheduledAt` is set |
| Cancel schedule | `PUT /v3/emailCampaigns/{id}/status` | Send `suspended`. A queued campaign rejects `draft` and `cancel` with HTTP 400. |
| State and statistics | `GET /v3/emailCampaigns/{id}?statistics=globalStats` | `status`, `sentDate`, `delivered`, `hardBounces`, `softBounces`, `unsubscriptions`, `complaints`, `uniqueViews`, `uniqueClicks`, `appleMppOpens` |
| Find by tag | `GET /v3/emailCampaigns?status=draft&excludeHtmlContent=true` | for the state `unknown` |

For the sign-up ([9](#9-sign-up)), all **verified** to exist: `POST
/v3/contacts/doubleOptinConfirmation`, `GET /v3/contacts/{email}`, `POST
/v3/contacts/lists/{listId}/contacts/remove`, `GET /v3/contacts/folders`, `POST
/v3/contacts/lists`. They fall under the contacts tier of the rate limits.

Not used: Brevo's templates (`/v3/smtp/templates`). The HTML is complete when it leaves TYPO3, so
a template in Brevo would be a second source of truth.

Three facts from the reference that shape the design:

1. **The campaign call has no field for mail headers.** The extension cannot set
   `List-Unsubscribe` itself. Brevo states that it adds the header to campaigns by default. Whether
   it also adds `List-Unsubscribe-Post` for one-click (RFC 8058) is **not verified** in Brevo's own
   documentation. That is why the master data hold the date on which someone saw both headers in a
   received test mail, and why hand-over is blocked without it.
2. **The campaign call has no switch for open and click tracking.** Brevo tracks by default. Its
   help centre describes a per-contact consent for the tracking pixel, and switching tracking off
   for an account goes through Brevo's support (**not verified** beyond search results). So
   tracking is a master data decision with a verification date, not a checkbox in the wizard.
3. **The campaign call has no field for a text part.** Brevo derives it. The extension renders its
   own text version for the preview, the checks, the dry run and a later transport.

### Rate limits

**Verified.** On the general tier, campaign and sender calls fall under "all other endpoints":
100 requests per hour. Calls under `/v3/contacts/` allow 36,000 per hour and 10 per second. Every
answer carries `x-sib-ratelimit-limit`, `-remaining` and `-reset`. Above the limit Brevo answers
`429`.

- Lists, segments, senders, domains and the account are cached for ten minutes in a cache of the
  extension's own. "Reload" bypasses it.
- The client reads the three headers on every answer. Below ten remaining calls the modules stop
  background reads and say so.
- On `429` nothing is retried in the same request. The editor sees "Brevo allows no more requests
  for N seconds".
- State and statistics are read by a scheduler task every 15 minutes, only for issues in
  `scheduled`, and once a day for 14 days after sending. Never on page view.
- One hand-over costs two calls, one test mail one or two.

**As built (packages 0, 1, 3 to 5, December 2026)**

- `AccountDirectory` holds this cache. It never throws, shows the last answer together with the
  error, and waits 60 seconds after a failed read. Sign-up calls time out after three seconds.
- The status and the clean-up are console commands that the scheduler can run:
  `webcon-newsletter:sync-status` and `webcon-newsletter:clean-dry-run`.
- **Not verified:** that `x-sib-ratelimit-reset` is a number of seconds.

### Transports

```php
interface NewsletterTransportInterface
{
    public function getIdentifier(): string;      // 'dryrun' or 'brevo'
    public function isLive(): bool;
    public function account(): AccountInfo;
    public function senders(): array;             // list<Sender>
    public function domains(): array;             // list<SendingDomain>
    public function lists(): array;               // list<RecipientList>
    public function segments(): array;            // list<Segment>
    public function segmentCount(int $id): SegmentCount;
    public function createCampaign(CampaignPayload $payload): CampaignReference;
    public function updateCampaign(CampaignReference $ref, CampaignPayload $payload): void;
    public function sendTest(CampaignReference $ref, array $addresses): TestResult;
    public function schedule(CampaignReference $ref, \DateTimeImmutable $at): void;
    public function cancelSchedule(CampaignReference $ref): void;
    public function status(CampaignReference $ref): CampaignStatus;
    public function findByTag(string $tag): ?CampaignReference;
}
```

- `DryRunTransport` is the default. It makes no HTTP request at all. It returns three fictional
  lists, one segment and one sender, stores every payload in the log, hands out campaign ids
  starting at 900000 and moves a scheduled issue to `sent` when the scheduler task runs after the
  send date. Its screens say "dry run" in every place where a Brevo fact would appear.
- `BrevoTransport` is created only when the setting says `brevo`, a key resolves and the
  demo lock is off. `TransportFactory` is the one place that decides.

### Checks before hand-over

Run in step 6, and again inside `HandoverService` immediately before the call. Each check is a
class implementing `PreflightCheckInterface`, tagged, so a project can add its own.

| Check | Level |
| --- | --- |
| The footer of the HTML contains `{{ unsubscribe }}` inside a visible link | blocking |
| The text version contains `{{ unsubscribe }}` | blocking |
| "List-Unsubscribe headers seen" has a date (live transport) | blocking |
| All company fields required by the chosen law profiles are filled | blocking |
| Imprint and privacy pages are set and reachable | blocking |
| Tracking is decided (`off` with a date, or `consent`) | blocking |
| Processing agreement date is set (live transport) | blocking |
| Sender is active, its domain is authenticated (live transport) | blocking |
| Subject is set | blocking |
| At least one item, every item has a text, no open AI draft | blocking |
| Every item passes `recheck()`: still published, public, translated | blocking |
| At least one list or segment with contacts, consent statement confirmed | blocking |
| HTML below 100 KB | blocking |
| Every link is absolute `https` and answers below 400 | blocking. Time-outs are warnings |
| Every image is absolute `https`, reachable, JPEG or PNG, and has alt text | blocking |
| No `{{` or `{%` outside the allowed tags | blocking |
| The rendered HTML matches the approved hash | blocking |
| The site's base URL is public, not a local host name (live transport) | blocking |
| A test mail was sent after the last change | warning |
| Subject longer than 60 characters, preheader empty | warning |
| More than 12 items, images above 1 MB in total | warning |
| An item was part of an earlier issue | warning |

**As built (packages 0, 1, 3 to 5, December 2026)**

- The blocking limit of items is the setting for the most items per issue. The preheader, the
  number of items and the weight of the images are checks of their own.
- The size also warns from 80 KB.
- Lists, segments or senders that cannot be read block. A check that throws blocks.
- A missing register court or number blocks when the company name has a registered legal form, or
  when one of both is filled. Otherwise it is a warning: a sole trader may have none.
- Checks for the live transport pass in the dry run and say "Not checked in the dry run".
- Links: `HEAD`, then `GET`, five seconds each, 40 seconds in total. A good answer counts for ten
  minutes.

### The hand-over, step by step

1. Run the checks. Dispatch `BeforeHandoverEvent`.
2. Set `handover_uuid` if empty. Set state `handing_over`. Commit.
3. `createCampaign` with `tag` = `handover_uuid` and `name` = issue name plus issue date.
4. `201`: store `brevo_campaign_id`, state `handed_over`, log.
5. Time-out or `504`: state `unknown`. The detail screen offers "Look in Brevo": `findByTag`. Found:
   store the id, `handed_over`. Not found: back to `approved`. Nothing is created twice.
6. "Schedule": `schedule()`, state `scheduled`.
7. The scheduler task reads the status. `sent`: state `sent`, store `sent_at` and statistics.

An issue that already has a `brevo_campaign_id` is never created again. A change after hand-over
goes back to `draft`, and the next hand-over updates the same campaign.

**As built (packages 0, 1, 3 to 5, December 2026)**

- The checks run again before "Schedule".
- `handover_uuid` is cleared when Brevo refused to create the campaign. It stays when the result is
  uncertain, and the next hand-over searches by tag first.
- A lost answer on scheduling is resolved through the status. A failed cancellation keeps
  `scheduled`.
- One lock per issue: two editors cannot hand over the same issue at once.
- An issue of the dry run has to be handed over again after the switch to Brevo.
- The link to Brevo leads to its start page. No address of a single campaign is documented.
- **Live check, 20 December 2026.** The renderer and transport scheduled a campaign for a separate
  one-address list. Brevo reported one delivery. The free plan refused tags, so the transport
  now uses the internal name to recover drafts on that response. Creation, lookup and update
  were checked with temporary drafts. Double opt-in restored the test address to the list after
  confirmation. All seven wizard steps ran through the controller. Brevo delivered the wizard
  test mail. The missing agreement date blocked live approval. An isolated offline run covered
  approval, hand-over, scheduling, cancellation, rescheduling and status sync.
- **Live wizard check, 21 December 2026.** The backend controller passed all seven steps with
  the agreement date set for the isolated test. Brevo rejected `draft` and `cancel` on a queued
  campaign. Setting `suspended` stopped the schedule, and the same campaign accepted a new time.
  The inbox received the preview and one campaign. The status command recorded one delivery
  and no bounces.

### Errors

| Brevo answers | The editor sees | State |
| --- | --- | --- |
| `400` with a code (`invalid_parameter`, `missing_parameter`, ...) | Brevo's message and the field it names | `failed` |
| `401` | "The API key is not accepted." Link to master data | unchanged |
| `402` on sending | "Not enough credits in the Brevo plan." | `failed` |
| `404` on a campaign | "This campaign no longer exists in Brevo." Offer to hand over again as new | `approved` |
| `405` | "Your Brevo plan does not include this function." | unchanged |
| `429` | "Brevo allows no more requests for N seconds." | unchanged |
| `5xx`, time-out on create | see step 5 | `unknown` |
| `5xx`, time-out elsewhere | "Brevo did not answer. Nothing was changed." Retry button | unchanged |

Keys never appear in messages or logs. The log stores the HTTP status, Brevo's `code` and
`message`, and the call's name.

## 9. Sign-up

Added on request of the owner: "Newsletter sign-up must be possible with the in2code extensions."
Three ways lead to one service. Whatever form a person uses, there is one Brevo double opt-in
call, one consent record and one way out.

### One confirmation, and it is Brevo's

The sign-up calls Brevo. Brevo sends the confirmation mail, and Brevo creates the contact in the
chosen list after the click. TYPO3 never adds a contact to a list directly, and never creates a
list as a side effect.

- **Powermail has a double opt-in of its own.** It is switched off on newsletter forms. Otherwise a
  person would confirm Powermail's mail and then Brevo's. The proof also belongs where the contact
  lives. Read in Powermail 14.3.0: with its opt-in on, finishers are called on the first submit
  with "form not submitted" and again after its confirmation. So when both are on, the newsletter
  finisher does nothing at all, logs the conflict, and the master data module shows the form as
  "configured twice". A person never gets two mails.
- **femanager confirms the account.** That is a different purpose: the address for a login. The
  newsletter request goes to Brevo only when the registration is finished, after femanager's own
  confirmations. Someone who registers with the box ticked gets the account mail, then Brevo's
  newsletter mail. One confirmation per purpose. See question 16 in
  [16](#16-open-questions-for-the-owner).

### The service

```php
namespace Webconsulting\WebconNewsletter\Contract;

interface SubscriptionServiceInterface
{
    /** Asks Brevo to send the double opt-in mail. Never adds a contact to a list itself. */
    public function request(SubscriptionRequest $request): SubscriptionResult;

    /** Takes the address off the lists in Brevo and closes the consent record. */
    public function withdraw(WithdrawalRequest $request): SubscriptionResult;

    /** What Brevo knows: not subscribed, pending, subscribed, unsubscribed or blocked. */
    public function state(Site $site, string $email): SubscriptionState;
}
```

`SubscriptionRequest`: site, e-mail, list ids (empty means the site's default), source
(`powermail`, `femanager-registration`, `femanager-profile`, `form`), the uid or identifier of the
form, page uid, language, the consent text as shown, optional attributes from an allow-list, and
the tracking consent (yes, no, not asked).

What `request()` does, in this order:

1. Validates the address. Checks a rate limit per address and per client with TYPO3's rate
   limiter, so the form cannot be used to send Brevo's mail to one address again and again. A
   second request for the same address within ten minutes sends no second mail.
2. Asks `state()`. Already subscribed, blocked or unsubscribed earlier: nothing is sent.
3. Writes the consent record with the state `requested`.
4. Calls `POST /v3/contacts/doubleOptinConfirmation` with `email`, `includeListIds`, `templateId`
   and `redirectionUrl`. All four are required by Brevo (**verified**). `attributes` is optional.
   `contactPixelTrackingConsent` is passed when tracking runs "with consent" and the form asked.
5. Brevo does not answer in three seconds, or answers with a temporary error: the record stays
   queued, and a scheduler task tries again. See [error classes](#error-classes).
6. The redirect URL is the confirmation endpoint of the site plus a signed token. See
   [status pages](#status-pages).

In every one of these cases the visitor is sent to the same page, "Check your inbox". See the
[privacy rule](#the-privacy-rule).

What `withdraw()` does: `POST /v3/contacts/lists/{listId}/contacts/remove` for each list of the
consent record (**verified** that the call exists, its body was **not verified**), then
`withdrawn_at` and the source of the withdrawal in the consent record. It does not block the
address globally: other lists stay untouched.

The transport interface of [8](#8-hand-over-to-brevo) gets five more methods:
`requestDoubleOptIn()`, `removeFromLists()`, `contact()`, `folders()`, `createList()`. The dry run
implements all five without HTTP: it records the request and treats the confirmation page as the
click.

### The privacy rule

Agreed with the owner: directly after a form the answer is always the neutral page "Check your
inbox". Nobody can find out by typing an address whether it is subscribed, blocked or unknown.

- New address, subscribed address, blocked address, Brevo down: the same redirect to the same
  page with the same text.
- "Already subscribed" appears in two places only: after a click on a link from a mail, and in
  the profile of a logged-in member.
- The page "Check your inbox" always carries the help line: "No mail after ten minutes? Look in
  the spam folder, or write to us", with the contact from the master data. That is the way out
  for a person whose address is blocked.
- Exceptions that reveal nothing about an address: an invalid address and a missing consent are
  shown at the field. A broken configuration shows "Something went wrong" to everyone alike.
- The request to Brevo has a time limit of three seconds, and the answer to the visitor does not
  depend on it. A small difference in response time between the cases remains. The rate limit
  keeps it from being measured in bulk.

### What Brevo reports, and what TYPO3 can tell apart on its own

Brevo's reference documents two answers for the double opt-in call: `201` and `400` with a general
error code (**verified**). It does not say what happens when an existing contact runs through the
flow again, how long the link in the mail works, or what a second click does (**not verified**, a
search found no official statement). The plan therefore relies on Brevo for one thing only: after
a confirmed click, the contact is in the list.

| State | How it is told apart, honestly |
| --- | --- |
| Request accepted | `201` from Brevo, stored in the consent record |
| Already subscribed, before any mail | `GET /v3/contacts/{email}` before the call: the list is in `listIds` |
| Blocked or unsubscribed earlier | the same call: `emailBlacklisted` is true, or the list is in `listUnsubscribed` |
| Unknown address | the same call answers `404` |
| Confirmed, first arrival | the signed token is valid and the record is `requested`. The endpoint then asks Brevo: the list in `listIds` sets `verified_at`. Not there yet: the scheduler asks again, and the sign-up list shows "confirmed, not yet seen in Brevo" |
| Already confirmed, later arrival | the token is valid and the record already is `confirmed` |
| Link expired or invalid | the token is missing, tampered with, or belongs to an expired record |
| Unsubscribed | only where TYPO3 did it (the profile), or where `state()` sees it later |

The token is the one thing that is TYPO3's own: the uid of the consent record and its creation
time, signed with an HMAC from TYPO3's encryption key and a purpose string. It holds no address.
It proves that the URL was made by this site for this request. Arriving with it proves that
somebody opened Brevo's link. It does not prove who. The proof of consent stays Brevo's record of
the click. TYPO3's `confirmed_at` mirrors it, and `verified_at` says that Brevo agreed.

To settle on the owner's real account before the first live sign-up, as a checklist in the
documentation of package 11: an existing contact through the double opt-in again, a blocked
contact through it, a second click, a click after several weeks. The table above works whatever
the answers are.

### Status pages

Seven TYPO3 pages per site, built from existing Desiderio elements, with texts that editors change
like any content.

| State | Slug | Content | Reached from |
| --- | --- | --- | --- |
| `pending` | `/newsletter/check-your-inbox` | what happens next, the help line, contact | every form |
| `confirmed` | `/newsletter/confirmed` | thanks, what to expect and how often, a link to the latest articles | the endpoint |
| `already` | `/newsletter/already-subscribed` | "This address is already subscribed", a link to the preferences | the endpoint, the member profile |
| `expired` | `/newsletter/link-expired` | "This link no longer works", the sign-up form to ask for a new mail | the endpoint |
| `unsubscribed` | `/newsletter/unsubscribed` | confirmation, one sentence on what was removed, the sign-up form as the way back | the member profile, and a link the owner can place on Brevo's unsubscribe page |
| `preferences` | `/newsletter/preferences` | the topics. Logged-in members change them here. Others are told to use "Manage preferences" in the footer of a newsletter | footer link, profile |
| `error` | `/newsletter/error` | "Something went wrong", try later, contact | forms and endpoint, class 5 and exhausted retries |

**The token never reaches a page.** Brevo's redirect goes to an endpoint of the site, a frontend
middleware at `<site base>/_newsletter/confirm?t=<token>`. It checks the token, asks Brevo,
updates the consent record and answers with a `303` redirect to the status page in the language of
the request, without the token. The endpoint's answer carries `Cache-Control: no-store`,
`Referrer-Policy: no-referrer` and `X-Robots-Tag: noindex`. It is safe to call twice. So the status
pages are ordinary static pages: they can be cached, they show nothing about any address, and no
token lands in a page cache, a referrer, a statistics tool or a browser history entry of a content
page.

**Page properties**, set by the seeder and checked by a test:

| Property | Value | Effect |
| --- | --- | --- |
| `nav_hide` | 1 | not in menus |
| `no_search` | 1 | not indexed by Solr |
| `no_index`, `no_follow` | 1 | robots meta tag, and left out of the XML sitemap |
| `X-Robots-Tag: noindex` | header through the set's TypoScript, for the seven pages | for crawlers that ignore the meta tag |
| Translations | every language of the site, out of en, de, zh, hu | |

**The seeder**: `newsletter:pages:seed --site=<identifier>`.

- Finds each page by its slug in the site. Creates what is missing through DataHandler, with its
  translations, below a parent page `/newsletter` that it also creates if needed.
- Runs twice without duplicates. Never changes the content of a page that exists: the texts belong
  to the editors. `--repair-properties` sets the page properties again and nothing else.
- Writes the page ids into the master data where the mapping is empty.
- Uses existing Desiderio content elements only: text, a notice, buttons, and the sign-up form
  element on two pages. No new content element.
- Refuses production without `--allow-production`.

**The mapping** lives in the master data: `newsletter.signup.pages.pending`, `.confirmed`,
`.already`, `.expired`, `.unsubscribed`, `.preferences`, `.error`, each a page. Working defaults in
three steps: the setting, then the page with the slug of the table above, then a built-in plain
answer with the same text in four languages. A site without seeded pages still never ends in a
dead link.

**Preferences.** Topics are Brevo lists that the master data mark as choosable, each with a label
per language. A logged-in member sees them as checkboxes in the femanager profile: ticking one is
a `request()` for that list, unticking a `withdraw()`. For everybody else the link in the mail is
Brevo's own "update profile" form (the campaign call has `updateFormId` for it, **verified**). A
preferences form of TYPO3's own for people without an account needs a link that is different for
every recipient. That is possible with a signed token stored as a contact attribute at sign-up,
and it is on the later list.

**In the dry run** no mail exists. The page "Check your inbox" then shows a notice "Demo: no mail
is sent" with a button that opens the confirmation endpoint, so the whole path can be walked in
the public lab.

### Error classes

Every failure of a sign-up or a withdrawal belongs to one of five classes. The code goes into the
consent record and the log.

| Class | Code | Visitor sees | Editor sees | Where | Retry | Log |
| --- | --- | --- | --- | --- | --- | --- |
| 1 Input invalid | `NL-1001` address missing or malformed. `NL-1002` address refused by Brevo as invalid | "Please check the e-mail address." | nothing | at the field | by the visitor | none |
| 2 Consent missing | `NL-2001` | "Please confirm that you want to receive the newsletter." | nothing | at the field | by the visitor | none |
| 3 Temporary | `NL-3001` Brevo not reachable. `NL-3002` time-out. `NL-3003` rate limit at Brevo. `NL-3004` server error at Brevo. `NL-3005` too many attempts from this client | the neutral page "Check your inbox" | "Waiting: Brevo did not answer. Next attempt at <time>." After the last attempt: "Gave up after N attempts." | sign-up list in the master data module | automatic: after 1, 5, 30 minutes, 2 and 12 hours. Not for `NL-3005` | warning. Error when giving up |
| 4 Blocked or unsubscribed earlier | `NL-4001` blocked in Brevo. `NL-4002` unsubscribed from this list earlier | the neutral page "Check your inbox", with its help line and contact | "This address is blocked in Brevo, or left this list before. Nothing was sent. If the person writes to you, lift the block in Brevo. Then they can sign up again." | sign-up list | no | notice, without the address |
| 5 Configuration | `NL-5001` API key missing or refused. `NL-5002` no template for this language. `NL-5003` list missing or deleted. `NL-5004` sender or account not ready. `NL-5005` plan or credits. `NL-5006` request refused for another reason | the page "Something went wrong": "The sign-up is not available right now. Please try again later or write to us." | the exact cause, Brevo's message, and a link to the field in the master data | banner in all three modules, sign-up list, TYPO3's system status report | no. The record waits as `failed` and an editor can send it again after the fix | error, at most once an hour per code |

How Brevo's answers map to the classes. Status and codes are from the reference (**verified** as
listed there, the pairing of a code with a cause is this plan's reading and is fixed in tests
against recorded answers):

| Brevo answers | Class and code |
| --- | --- |
| `201` on the double opt-in call | no error |
| `200` on `GET /v3/contacts/{email}` with the list in `listIds` | no error: already subscribed, nothing sent |
| `200` with `emailBlacklisted` true | 4, `NL-4001` |
| `200` with the list in `listUnsubscribed` | 4, `NL-4002` |
| `404` `document_not_found` on `GET /v3/contacts/{email}` | no error: unknown address, go on |
| `400` `invalid_parameter` or `missing_parameter` naming `email` | 1, `NL-1002` |
| `400` `invalid_parameter`, `missing_parameter` or `out_of_range` naming `templateId` | 5, `NL-5002` |
| `400` or `404` `document_not_found` naming a list, or `invalid_parameter` naming `includeListIds` | 5, `NL-5003` |
| `400` `duplicate_parameter` on the double opt-in call | no error: treated as already known, logged as information |
| `400` `account_under_validation`, `permission_denied` | 5, `NL-5004` |
| `400` or `402` `not_enough_credits` | 5, `NL-5005` |
| `401` `unauthorized`, "api-key not found" | 5, `NL-5001` |
| `403` | 5, `NL-5004` |
| `405` `method_not_allowed` | 5, `NL-5005` |
| `425` | 3, `NL-3004` |
| `429` | 3, `NL-3003`, next attempt not before `x-sib-ratelimit-reset` |
| `500`, `502`, `503`, `504` | 3, `NL-3004` |
| no connection, DNS failure | 3, `NL-3001` |
| no answer within three seconds | 3, `NL-3002` |
| any other `400` | 5, `NL-5006` |

A sign-up that fell into class 3 is still a valid request: the consent record exists with the
time of the form. Only the mail comes later.

### What else belongs here

Points the request did not name.

| Point | Plan |
| --- | --- |
| The confirmation mail is a Brevo template, not a TYPO3 text | One template per language, id in the master data. The documentation gives a text for each of the four languages. The mail contains no advertising: only the request to confirm |
| Mail scanners follow links before the person does | Security gateways open links in incoming mail. That can trigger Brevo's confirmation without the person. It happens at Brevo and cannot be solved here (**not verified** how Brevo guards against it). The endpoint is safe to call any number of times |
| The form as a tool to annoy somebody | Captcha, rate limit per address and client, one mail per address in ten minutes, and nothing a visitor typed appears in the mail |
| Double submit and the back button | The same address within ten minutes is one request |
| Normalising addresses | Lower case and trimmed. Nothing else: plus addresses and dots stay as typed |
| The moment Brevo is down | Queue and retry, so the neutral answer stays true |
| A sign-up that never arrives | The sign-up list in the master data module shows waiting, failed and suppressed requests, each with its error code, and "Send again" |
| Monitoring | A check in TYPO3's system status report: configuration complete, time of the last accepted request, number of waiting and failed ones |
| Accessibility of the status pages | The page title names the result. One `h1`. The notice is announced. The way on is a real link or button |
| Statistics | No address and no token is in any URL of a page, so the lab's page counting sees nothing personal |
| Clean-up | Unconfirmed requests expire and lose the address. Withdrawn records keep the proof for the period the lawyer names, then go |
| The member whose account address changes | Withdraw the old address, ask the new one to confirm |
| A welcome mail after confirmation | Brevo's automation. Not built here |
| Typing errors in the domain ("gmial.com") | Later: a hint at the field |
| Brevo's own unsubscribe page | It is built in Brevo. The owner can put a link to `/newsletter/unsubscribed` or to the sign-up on it. Whether Brevo can redirect there by itself is **not verified** |

### The consent record

Table `tx_webconnewsletter_consent`, in the site's storage folder.

| Field | Meaning |
| --- | --- |
| `site_identifier`, `email` | who, for which site |
| `list_ids` | json, the lists asked for |
| `source`, `source_reference`, `page_uid`, `sys_language_uid` | which form on which page in which language |
| `fe_user` | set for femanager |
| `consent_text` | the full text the person saw, as a snapshot |
| `consent_text_hash` | SHA-256 of that text: the "text version" |
| `tracking_consent` | yes, no, not asked |
| `requested_at` | when the form was sent |
| `confirm_token_hash` | hash of the token in the redirect URL |
| `confirmed_at` | when the person arrived from Brevo's link |
| `verified_at` | when Brevo showed the contact in the list |
| `withdrawn_at`, `withdrawal_source` | `profile`, `account-deleted`, `editor`, `brevo` (seen in `state()`) |
| `state` | `requested`, `confirmed`, `withdrawn`, `expired`, `suppressed`, `failed` |
| `delivery`, `attempts`, `next_attempt_at` | `sent`, `queued`, `gave-up`: the state of the call to Brevo |
| `error_code` | the last error code of [error classes](#error-classes) |

No IP address is stored by default. A setting can switch it on if the lawyer asks for it. Records
in `requested` that are not confirmed within 30 days become `expired` and lose the address. A
command does that. The 30 days are a placeholder: Brevo does not document how long its
confirmation link works (**not verified**), and the period must be longer than that. Not
workspace-aware, for the reason given in [3](#3-data-model).

### One way out

Brevo holds the truth about who is subscribed.

| Way | What happens |
| --- | --- |
| Link in every mail | Brevo's unsubscribe page |
| One-click header | Brevo |
| Checkbox in the femanager profile | `withdraw()` |
| A reply or a letter | an editor unsubscribes the contact in Brevo |

TYPO3 learns about the first, second and fourth only when it asks: `state()` reads
`GET /v3/contacts/{email}` (`listIds`, `emailBlacklisted`, `listUnsubscribed`, **verified**),
cached for five minutes. The femanager profile asks when it is shown and corrects its checkbox and
the consent record. Nothing in TYPO3 can subscribe a person again without a new double opt-in.

### 1. Powermail

Powermail 14.3.0 is installed. Its author documents two extension points, and both are used as
documented.

- **Finisher** (`Documentation/ForDevelopers/AddFinisherClasses.md`). Class
  `Webconsulting\WebconNewsletter\Signup\Powermail\NewsletterFinisher extends
  In2code\Powermail\Finisher\AbstractFinisher`, method `subscribeFinisher()`, registered in the
  set's TypoScript under `plugin.tx_powermail.settings.setup.finishers`. It runs for every
  Powermail form and acts only where the plugin says so.
- **Plugin options** (`AddNewFlexFormProperties.md`). Page TSconfig adds four fields to the sheet
  "main" of the Powermail plugin:

| Field | Type | Default |
| --- | --- | --- |
| Subscribe to the newsletter through Brevo | checkbox | off |
| List | select of Brevo's lists | "the site's default list" |
| Marker of the e-mail field | text | `email` |
| Marker of the consent checkbox | text | `newsletter`. Empty means: the form itself is the sign-up |

The finisher calls `request()` when the option is on, the form counts as submitted, Powermail's
opt-in is off, the e-mail marker holds a valid address and, if a consent marker is set, that box
is ticked. The consent text is the label of the consent field as the visitor saw it.

**Sample form**, seeded through DataHandler like the lab's other Powermail examples: "Newsletter
sign-up (Brevo)" with an e-mail field, a consent checkbox that is not ticked, the captcha the lab
uses, and the answer page "Please confirm the mail we just sent". Powermail's opt-in is off, and
saving the mail in Powermail's own table is off too, so the consent record is the one record.

### 2. femanager

femanager 14.1.1 is installed. Read in its documentation and code: new fields are added through
`Features/NewFields` (a column in `fe_users`, TCA, a user model that extends femanager's, a
partial per field, Page TSconfig for the field selection). Finishers run after a registration
only. A profile update dispatches `FinalUpdateEvent` and runs no finisher. So events are used
throughout.

- Field `tx_webconnewsletter_subscribe` in `fe_users`, a checkbox, **not ticked by default**, not
  required, in registration and in the profile. Its label is the consent text.
- The partial `Newsletter.html` follows Desiderio's rules: classes from `d:atom.controlClass`, no
  raw control markup. The package `webconsulting/desiderio-members` of the neighbouring plan may
  override it.
- The extended user model is shipped as a class and as a trait. A project that already extends
  femanager's model uses the trait, because only one class can be mapped.

| Event | Listener does |
| --- | --- |
| `FinalCreateEvent` | box ticked: `request()` with the source `femanager-registration` |
| `FinalUpdateEvent` | box ticked and the state is not subscribed and not pending: `request()`. Box not ticked and the state is subscribed or pending: `withdraw()` |
| `DeleteUserEvent` | `withdraw()` with the source `account-deleted` |

The profile shows the state in words next to the box: "Subscribed", "Confirmation pending: check
your inbox", "Not subscribed". Changing the e-mail address of the account withdraws the old
address and asks the new one to confirm.

### 3. TYPO3 Form Framework

The finisher in Desiderio stays (`BrevoContactFinisher`, form `DesiderioNewsletter.form.yaml`).
Desiderio keeps working alone. One change: when `webcon_newsletter` is installed, the finisher
hands its double opt-in part to `SubscriptionServiceInterface` and no longer calls Brevo for it
itself, so the consent record and the list choice come from the same place. Its contact attributes
and its form event are untouched. The finisher option `listIds` chooses the list per form, and
empty means the site's default.

### The list

- Chosen **per form**: Powermail in the plugin, Form Framework in the finisher options, femanager
  in a site setting, because registration is one form per site.
- The **default** comes from the master data: `newsletter.signup.listIds`.
- **Creating a list** is a button in the master data module, "Create list in Brevo": a dialog with
  the name and a folder (from `GET /v3/contacts/folders`), then `POST /v3/contacts/lists` with
  `name` and `folderId`. Both are required, and the answer carries the new `id` (**verified**).
  Needs the permission `masterdata`. The new list appears in every list select after a reload.
- A sign-up to a list that does not exist is refused and logged. It never creates one.

### Master data: group "Sign-up"

| Field | Note |
| --- | --- |
| Default list for sign-ups | select, with "Create list in Brevo" |
| Double opt-in template per language | id of the template in Brevo. The confirmation mail is a Brevo template, so each language needs one. Falls back to `desiderio.forms.brevo.doubleOptInTemplateId` |
| Status pages | seven page pickers, one per state. See [status pages](#status-pages) |
| Topics | lists a subscriber may choose between, with a label per language |
| Consent text per language | text. The module shows its current version hash and the date it last changed |
| Purpose line per language | one sentence: what is sent, how often, by whom |
| Ask for tracking consent | only when tracking runs "with consent" |
| Store the IP address with a request | off |
| Sign-up forms | a read-only list of all forms that use the service: Powermail plugins, the femanager field, Form Framework forms. Per form: list, state ("ready", "configured twice", "no template", "list missing") |

Without a template no sign-up is sent to Brevo. Brevo requires it, and a redirect URL, which the
site's confirmation endpoint always provides.

### luxletter

`in2code/luxletter` does not support TYPO3 14 today. Its latest release on Packagist, 29.0.1 of
2026-01-30, requires `typo3/cms-core: ^12.4 || ^13.4` (**verified** on 2026-12-19). It is not
installed and not part of this plan.

## 10. Testing services

### Comparison

Prices are list prices in US dollars as shown on the providers' own pages on 2026-12-19.

| Service | Owner | Since | Price | Card, monthly, no sales call | API |
| --- | --- | --- | --- | --- | --- |
| **Litmus** | Validity, acquired in April 2025. Now sold as part of "Validity Engage" | 2005 | Not published. `litmus.com/pricing` redirects to a contact form (**verified**). Third parties report USD 500 a month for the former "Core" plan since August 2025 (**not verified**) | No | Documentation is public. It states: "Access to our APIs is evaluated on a case-by-case basis" and names a partner contact (**verified**) |
| **Email on Acid**, now **Mailgun Inspect** | Sinch, through Mailgun | 2009 (**not verified**) | Basic USD 99 a month: 1,000 previews, more than 100 clients and devices. Premium USD 199 a month: 2,000 previews plus accessibility tests, code analysis, link and image validation, spam checks. Extra previews USD 0.15 each. A custom contract plan (**verified**) | Yes. "Try for free" and "Start free trial" on the pricing page. Whether a Mailgun sending account is needed besides is **not verified** | "API access" is listed in every plan, Basic included (**verified**). REST with a US and an EU host, `POST /v2/preview/tests`, client list, results (endpoint names from Mailgun's documentation index, request bodies **not verified**) |
| **Testi@** | Testi@ Limited, London | 2016 | The pricing page is built by script and could not be read (**not verified**) | not verified | not verified |
| **Mailosaur** | Mailosaur | not verified | "Email Previews" from USD 25 a month, on top of a plan (Personal from USD 20 a month billed yearly, Core from USD 50) (**verified**) | Yes, 14-day trial | The product is an API for automated tests. Previews through the API: **not verified** |
| **mail-tester.com** | not verified | not verified | Spam score only, no client screenshots. One-time: 10 tests USD 5. Monthly: 50 tests USD 10, 500 tests USD 25 (**verified**) | Yes | JSON API with an account (**verified**) |

Not compared: Mailtrap (checks HTML support, no screenshots of real clients, **not verified**
today) and "Inbox Inspector", which is a feature inside GetResponse and no service of its own
(**not verified**).

### What Litmus offers for API access today

Plainly: nothing that can be booked. There is no public price, the pricing page is a sales form,
and the API documentation says access is decided case by case for partners. An integration against
Litmus cannot be built or tested without a contract that the owner negotiates first.

### Recommendation

**Mailgun Inspect (Email on Acid), plan Basic, USD 99 a month.** It is the only long-standing
service in the list with a public price, a monthly plan that a credit card buys without a sales
call, and an API in the smallest plan. It has an EU API host. One month can be booked when an
issue is due and cancelled afterwards.

Litmus stays possible through the honest simple way, which works with any service:

1. The service gives the account a personal test inbox address.
2. That address is stored in the master data and added once as a contact in Brevo, because
   Brevo's test send only reaches existing contacts.
3. "Send to the testing inbox" in the module uses Brevo's test send. The mail arrives at the
   service exactly as Brevo builds it, with Brevo's headers and links.
4. "Open report" opens the service's page in a new tab.

This way tests the real mail, not a copy pushed through an API, and needs no key in TYPO3.

### What version 1 builds

- `ClientTestServiceInterface` with two implementations: `ManualInboxService` (the four steps
  above, for any provider) and `FixtureService` (dry run, example screenshots marked as examples).
- The built-in checks.
- The card "Get an account": provider name, price, the date the price was read, a link to the
  provider's pricing page. Payment happens there. TYPO3 never sees a card number.

`MailgunInspectService` (push the HTML through the API, poll, show the screenshots in the module)
is the first thing after version 1. It needs a paid account to build against, and no account is
opened for this plan.

## 11. Law

**This is no legal advice.** The table collects duties and where the extension puts them, so a
lawyer can check a concrete list. Statutes were read at the official sources on 2026-12-19. The
GDPR articles are cited from the regulation and were not re-read that day. Which rules apply
depends on where the sender is established and where recipients live. The law profile in the
master data switches the footer requirements. The default switches all three on.

### Germany

| Duty | Source | Where it appears |
| --- | --- | --- |
| Advertising by e-mail needs prior express consent | § 7 (2) no. 2 UWG | Sign-up: double opt-in. Process: consent statement in step 4 |
| Exception for existing customers: address from a sale, own similar goods, no objection, clear notice at collection and in every mail | § 7 (3) UWG | Not automated. The tool does not model it. If used, it is documented outside |
| Every mail has a valid address for a stop request, at no more than basic transmission cost | § 7 (2) no. 3 c UWG | Footer: unsubscribe link. Reply-to is a monitored mailbox |
| The sender's identity is not concealed | § 7 (2) no. 3 a UWG, § 6 (1) no. 2 DDG | Sender name, footer company block |
| Commercial communication is recognisable as such. Header and subject hide neither sender nor commercial character | § 6 (1) no. 1, (2) DDG | Subject hint in step 1, sender from master data |
| Provider identification: name, address, legal form, representative, e-mail and fast contact, register and number, VAT id, supervisory authority where a licence is needed | § 5 (1) DDG | Imprint page, linked in the footer. Core data repeated in the footer |
| Business letters of a GmbH name legal form, seat, register court, number and all managing directors with surname and one first name | § 35a (1) GmbHG. For registered merchants § 37a HGB | Footer. Whether a newsletter is a business letter "to a specific recipient" is disputed. The footer includes the data anyway |
| Reading a tracking pixel or individual links needs consent unless strictly necessary | § 25 (1), (2) TDDDG | Sign-up text, privacy page, master data tracking decision. Whether a pixel is "access to terminal equipment" is a point for the lawyer |
| A person responsible for journalistic-editorial content | § 18 (2) MStV (state treaty, not on gesetze-im-internet.de, not re-read) | Imprint page, if the newsletter is editorial |

### Austria

| Duty | Source | Where it appears |
| --- | --- | --- |
| E-mail for direct advertising needs prior consent | § 174 (3) TKG 2021 | Sign-up: double opt-in. Process: consent statement |
| Exception for customers: contact from a sale or service, own similar products, free and easy refusal at collection and in every message, not on the list under § 7 (2) ECG | § 174 (4) TKG 2021 | Not automated |
| Never: concealed sender, breach of § 6 (1) ECG, no authentic address for a stop request | § 174 (5) TKG 2021 | Footer, sender |
| Who sends without consent observes the RTR list | § 7 (2) ECG | Only for the exception. Process outside the tool |
| Commercial communication is clearly recognisable and names who commissioned it | § 6 (1) ECG | Sender, footer |
| Provider information: name or firm, address, contact with e-mail, commercial register number and court, supervisory authority, chamber and professional rules with access to them, VAT id | § 5 (1) ECG | Imprint page, linked in the footer |
| Business letters "on paper or otherwise" to a specific recipient: firm, legal form, seat, register number, court | § 14 (1) UGB | Footer |
| Traders who are natural persons and not in the register: name and location of the trade licence | § 63 (1) GewO 1994 | Footer variant for sole traders |
| Every recurring electronic medium names media owner and publisher with address | § 24 (3) MedienG | Footer of every issue |
| Disclosure: recurring electronic media state the web address where the disclosure is found, or attach it. A reduced disclosure for media without opinion-forming content | § 25 (1), (5) MedienG | Footer link "Disclosure" to the imprint page |
| Obtaining data from the user's device needs active consent on clear information | § 165 (3) TKG 2021 | As for Germany's § 25 TDDDG |

A newsletter counts as a recurring electronic medium when it appears at least four times a year in
comparable form (§ 1 (1) no. 5a c MedienG, **not re-read**).

### Switzerland

| Duty | Source | Where it appears |
| --- | --- | --- |
| Mass advertising needs prior consent, the correct sender and a notice of an easy, free way to refuse. Exception for own similar goods to customers who were told at collection | Art. 3 (1) o UWG | Sign-up, sender, footer unsubscribe link |
| Who offers goods or services electronically gives clear and complete identity and a contact address including e-mail | Art. 3 (1) s UWG | Imprint page, footer |
| Information at collection: identity and contact of the controller, purpose, recipients or categories, and the state when data go abroad | Art. 19 FADP (revDSG, in force since 1 September 2023) | Privacy page: newsletter section names Brevo and the country |
| A processor is bound by contract and may do only what the controller may | Art. 9 FADP | Process: agreement with Brevo |
| Disclosure abroad only to states with adequate protection or with safeguards | Art. 16 FADP | Privacy page, agreement |

### All three: GDPR, and Swiss recipients of an EU sender

| Duty | Source | Where it appears |
| --- | --- | --- |
| Lawful basis: consent | Art. 6 (1) a GDPR | Sign-up |
| The controller can prove the consent | Art. 7 (1) GDPR | Double opt-in record at Brevo: time, address, confirmation. Kept as long as mails are sent and for the limitation period after |
| Withdrawal is as easy as consent | Art. 7 (3) GDPR | One link in every mail, one-click header |
| Information at collection | Art. 13 GDPR | Privacy page, linked at the sign-up form and in the footer |
| Objection to direct marketing at any time | Art. 21 (2), (3) GDPR | Unsubscribe, reply-to |
| Contract with the processor | Art. 28 GDPR | Master data: date of the agreement with Brevo |

### Sign-up: consent text, purpose and proof

| Duty | Source | Where it appears |
| --- | --- | --- |
| Consent is given by a clear act for a specific purpose. A box is never ticked in advance | Art. 4 (11), Art. 7 GDPR, recital 32. § 7 (2) no. 2 UWG ("express"). § 174 (3) TKG 2021. Art. 3 (1) o Swiss UWG | The checkbox in Powermail and femanager is unticked. A pure sign-up form needs it ticked, or is itself the act and says so on its button |
| The request for consent is distinguishable from other matters, in plain language | Art. 7 (2) GDPR | The consent text stands alone at its checkbox, not inside terms. In femanager it is a field of its own |
| Consent is not a condition for something else | Art. 7 (4) GDPR | The femanager checkbox is not required. An account works without it |
| The person knows the purpose: what is sent, how often, by whom | Art. 13 (1) c GDPR, Art. 19 (2) b FADP | The purpose line next to the checkbox, from the master data, per language |
| The person is told about the right to withdraw before consenting | Art. 7 (3) GDPR | Part of the consent text: "You can unsubscribe at any time through the link in every mail" |
| The person is told who receives the data | Art. 13 (1) e GDPR, Art. 19 (2) c and (4) FADP | Link to the privacy page at the form. The page names Brevo and the country |
| The controller can prove who consented to what, when and how | Art. 7 (1) GDPR, Art. 5 (2) GDPR | The consent record: address, time of the request, the full text shown and its hash as the text version, the form and page it came from, the language, the lists. Brevo's record of the confirming click. TYPO3's mirror of it |
| Tracking needs a consent of its own | § 25 (1) TDDDG, § 165 (3) TKG 2021 | A second, separate checkbox, only when tracking runs "with consent". Stored in the consent record and passed to Brevo |
| The confirmation mail is not advertising | German case law on double opt-in (**not verified**, a point for the lawyer) | The Brevo template holds the request to confirm and the legal footer, nothing else |
| Proof is kept no longer than needed | Art. 5 (1) e GDPR | Unconfirmed requests lose the address after the lifetime. Withdrawn records are deleted after a period the lawyer names |
| The answer to a form does not disclose other people's data | Art. 5 (1) f, Art. 32 GDPR | The privacy rule: always the neutral page |

The consent text and the purpose line ship as editable defaults in four languages. They are
drafts for the lawyer, like everything in this section. Changing the text changes its hash, so
every consent record shows which version a person agreed to.

### What the footer contains, in order

1. Reason line: "You receive this e-mail because you subscribed to the newsletter of <site>."
2. **Unsubscribe link**, visible, underlined, at least 14 px, with the preset's link colour.
3. Company name with legal form, address.
4. Register court and number, VAT id. For a German GmbH: managing directors.
5. Austria: "Media owner and publisher: <name>, <place>".
6. Contact: e-mail, phone.
7. Links: Imprint (Austria: "Imprint and disclosure"), Privacy, Web version.
8. Optional footer note.

### What the process enforces

- No hand-over without the unsubscribe tag in HTML and text, checked in the rendered output, not
  in the template.
- No hand-over with incomplete company data for the chosen profiles.
- No hand-over while tracking is undecided.
- No hand-over to a live transport without the date of the processing agreement.
- A consent statement per issue, with the user and the time, in the log.
- No sign-up reaches Brevo without a consent record, and none adds a contact without the click.
- The existing-customer exceptions are not offered. They need proof per address that the tool
  does not hold.

## 12. Gap list of the lab's legal pages

Read-only look at the local database on 2026-12-19, default language of each site. Nothing was
changed. The list says what a page does not contain that the three legal systems, or a newsletter,
would call for. It does not judge whether a page is lawful: most of these sites are demos and say
so.

### In common

- **No privacy page has a section on the newsletter**: sign-up data, double opt-in, Brevo as
  processor and recipient, legal basis, retention, withdrawal, tracking, and the consent record
  that TYPO3 keeps as proof. The lab has a newsletter sign-up page (page 716). This section is
  needed before a real sign-up or a real issue on any site.
- No privacy page addresses Swiss law: recipients abroad with the state named, and the Swiss
  authority.
- The pages are per site, not per sender. A site that sends a newsletter needs its own complete
  set.

### Per page

| Site | Page | Contains | Does not contain |
| --- | --- | --- | --- |
| Desiderio (main) | 734 Imprint | company, address, e-mail, phone, register number and court, VAT id, managing director, trade licence, supervisory authority, chamber, applicable rules, disclosure under § 25 MedienG with ownership and editorial line. Translated into all four languages | a link to the text of the trade and professional rules (§ 5 (1) no. 6 ECG: "access to them"). A statement on consumer dispute resolution, which two other lab imprints carry |
| | 735 Privacy | controller, hosting, embeds, captcha, statistics, retention, legal basis for operation and statistics, rights of access, rectification, erasure, restriction and objection, complaint to the authority, a data request form | newsletter section. Forms and contact enquiries: purpose, legal basis, retention. Named processors or categories of recipients. Rights to data portability and to withdraw consent. Swiss law |
| | 736 Accessibility | statement and audit for the website | nothing the newsletter needs. Later: one sentence on the accessibility of the mails |
| Camino | 102 Imprint | the full Austrian set including disclosure | dispute resolution statement. Translations |
| | 101 Privacy | controller, a general statement on data, rights, complaint | legal bases, hosting and logs, retention periods, recipients, newsletter, Swiss law |
| Northstar Advisory Group (fictional German GmbH) | 750 Imprint | company, address, e-mail, phone, register court and number, managing director, VAT id, person responsible under § 18 (2) MStV, a note that all data are fictional | translations. For Austrian recipients: media owner and disclosure line |
| | 751 Privacy | what is collected, why, retention, rights. States that it shows structure, not reviewed text | legal bases, supervisory authority and right to complain, hosting, named processors, newsletter, translations |
| | 752 Accessibility | statement | translations |
| TYPO3 Camp München 2026 | 935 Imprint | the full Austrian set, organiser, dispute resolution, liability, copyright. Four languages | nothing material found |
| | 936 Privacy | controller, rights including portability and withdrawal, hosting and logs, cookies, registration, captcha, search, encryption. Four languages | newsletter section. The hoster by name or category. A concrete retention period for logs. Swiss law |
| | 937 Accessibility | statement | nothing the newsletter needs |
| Astryx | 1292 Imprint | the full Austrian set, dispute resolution. English and German | share capital and ownership are stated, an editorial line for § 25 (4) MedienG is not. Chinese and Hungarian |
| | 1293 Privacy | what the demo stores and loads, a note that a live site replaces the page | controller, legal bases, rights, authority, newsletter. By its own statement a placeholder |
| | 1294 Accessibility | how the theme is built | the form of a statement: conformance status, date, contact, enforcement. By content a description |

### For the newsletter itself

- Germany: the footer of a German GmbH needs the managing directors by name. The imprint content
  element has no field for it: they sit in free text. The master data get a field of their own.
- Austria: the footer needs media owner and publisher in every issue. Same: a field of their own.
- Switzerland: nothing beyond the privacy section above.

## 13. What was forgotten

### Needed for version 1

| Point | How version 1 covers it |
| --- | --- |
| Test mail to oneself | Step 6, through Brevo's test send. Limit of 50 a day and "contacts only" stated |
| Web version | `mirrorActive` and `{{ mirror }}` in the header: Brevo hosts it |
| Plain text part | Rendered and shown. Brevo builds the one it sends (see [8](#8-hand-over-to-brevo)) |
| Preheader | Field in step 1, hidden preview block in the mail, `previewText` in the API call |
| Subject | Field with length warning and the hint on § 6 (2) DDG |
| Link check | Blocking check: absolute, `https`, answers below 400 |
| Images and absolute URLs | JPEG or PNG, at most 1200 px, alt text required, absolute `https`, reachable |
| UTM without personal tracking | The renderer adds `utm_source`, `utm_medium`, `utm_campaign` to links to the site's own domains. The same for every recipient. No recipient id |
| Tracking consent | Master data decision with a date. Blocks hand-over while undecided |
| Double opt-in proof | The consent record of [9](#9-sign-up): time, text version, source form. Brevo keeps the click. For contacts that came into Brevo another way: the consent statement per issue |
| Languages | One issue, one language. Mail texts and backend labels in en, de, zh, hu. `lang` and `dir` set |
| Workspace, hidden, restricted pages | Live only. Left out with a reason, checked again at hand-over |
| Duplicates against earlier issues | Marked and unchecked in step 2, warning in the checks |
| Draft and approval | States, snapshot, hash. Any change withdraws approval |
| Four eyes | Setting, off by default |
| Permissions | Module access and four permission options |
| Scheduling and cancelling | `scheduledAt`, earliest 15 minutes ahead, "Cancel schedule" |
| Idempotent hand-over | UUID as tag, state `unknown`, find by tag, never create twice |
| API errors and rate limits | Error table, cache, header reading, no retry storms |
| Statistics from Brevo | Delivered, bounces, unsubscribes, complaints. Opens and clicks only with tracking on |
| SPF, DKIM, DMARC | Brevo's domain state (`authenticated`, `verified`) shown and checked. No DNS queries of its own |
| Accessibility of the mail | Component rules, contrast test per preset, built-in checks |
| Processing agreement | Date in the master data, blocks live hand-over when empty |
| Dry run | Default transport, demo lock |
| Size | Meter and blocking check at 100 KB |
| Template tags in editorial text | Escaped, checked |
| Reply-to that someone reads | Required field with the help line "Stop requests arrive here too" |
| Time zone | Send date shown with the zone, stored in UTC, sent to Brevo with offset |
| Audit trail | Log table, timeline on the detail screen |
| Clean-up in the demo | A command deletes dry-run issues older than seven days. Scheduled in the lab |

### Later

| Point | Why later |
| --- | --- |
| A/B subject lines | Brevo has `abTesting`, `subjectA`, `subjectB`. It answers `405` without a plan that includes it |
| Send-time optimisation | Same: plan-dependent |
| Archive on the website | A plugin that lists sent issues from the snapshots. Needs a decision on what stays public |
| Copy an issue into another language | Needs re-collection per language and a rule for items without translation |
| Personal greeting | Needs a rule for missing names and a check of Brevo's attributes |
| Sections with headings, two columns | More layout, more client testing |
| Mailgun Inspect API adapter | Needs a paid account to build against |
| Spam score | Through a testing service (Inspect Premium, mail-tester). No local scoring |
| Header check of a received test mail | Reading `List-Unsubscribe` automatically needs an inbox the tool can read |
| Statistics per link, per domain | Brevo offers `linksStats`, `statsByDomain`. Only useful with tracking on |
| Webhooks from Brevo | Replace polling. Need a public endpoint and its protection |
| AI: subject line suggestions, tone presets, translation | After the summaries have proved themselves |
| More sources: events, jobs, blog, glossary | One class each, after the neighbouring plan has delivered them |
| Existing-customer exception | Needs proof per address |
| Preferences form for people without an account | Needs a link that differs per recipient: a signed token stored as a contact attribute at sign-up and used in the footer link |
| Unsubscribes reported by Brevo at once | Webhooks. Until then TYPO3 learns of them when it asks |
| A hint for mistyped domains in the sign-up form | Comfort, not needed to start |
| Suppression check per contact before sending | The owner's script blocks a send when one contact lacks proof. As a scheduler task over Brevo's contact API it is feasible, the contacts tier allows it. It doubles the scope of version 1 |
| DNS checks of its own (SPF, DKIM, DMARC records) | Brevo's state covers the sending domain. A full check belongs to a monitoring tool |

## 14. Lab page and film

### `/features/newsletter`

Below the features page (page 1068), built like the existing feature pages.

1. Hero: "From pages and news to a newsletter, in seven steps."
2. Film with transcript.
3. What it does: the wizard, the sources, the AI suggestion with approval, the presets, the checks,
   the hand-over.
4. How it is set up: require the package, add the set, fill the master data, one TypoScript preset.
   The example from [4](#4-configuration).
5. Live demo, part one: the sign-up in dry run with all three forms, the status pages, and the
   button that stands in for the confirmation mail.
6. Live demo, part two: the backend modules in dry run. The page states in the first sentence
   that the demo sends nothing and that lists and counts are fictional. A gallery shows the seeded
   sample issue in all 15 presets, light and dark, as images.
7. What it does not do: the non-goals, in the page's own words.
8. Law: the tables in short, with the sentence that this is no legal advice.
9. Sources and thanks: Brevo's API reference, nr-llm and nr-vault with thanks to Sebastian Mendel
   (Lufox), Powermail and femanager with thanks to in2code, Desiderio.

Sample data: one seeded issue "Lab letter, January 2027" with eight items from existing lab pages
and news, written through DataHandler, repeatable, refusing production without
`--allow-production`. The demo company in the footer is the fictional one the lab already uses,
marked as fictional.

### Film idea

45 to 60 seconds, in the style of `Build/Film/films/remake/`, local Kokoro voice, music from the
lab's code, captions in four languages, a poster. No paid narration.

| Time | Picture | Voice |
| --- | --- | --- |
| 0 to 6 s | An empty issue list, "New issue" | "A newsletter starts with what the site already has." |
| 6 to 16 s | Step 2: a node page chosen, "newer than 30 days", eight items appear | "Pick a section. Everything new from the last month comes along." |
| 16 to 26 s | Step 3: an empty text, "Suggest a summary", the draft, "Accept" | "A summary is missing? AI drafts one. You decide whether it is used." |
| 26 to 36 s | Step 5: the preview switches through four presets, then dark | "The mail wears the theme of the site. Fifteen presets, light and dark." |
| 36 to 46 s | Step 6: the checks, one blocking: no unsubscribe link. It is fixed, all pass | "No unsubscribe link, no send. The checks insist." |
| 46 to 55 s | Step 7: "Schedule", the state changes, the banner "Dry run" | "Then Brevo takes over. In this demo, nothing leaves the building." |

## 15. Work packages

Package 0 comes first and alone. Packages 1 to 8 and 11 to 15 run in parallel afterwards, each in
its own files. Package 9 follows when the English labels exist, package 10 last.

Labels: one English XLIFF file per area, owned by the area's package. Nobody else adds units to
it. Package 9 owns all `de.`, `zh.` and `hu.` files.

Common acceptance for every package: PHPStan at the level the lab's other packages use, unit and
functional tests green in the container (`ddev exec`), no test needs a network, no secret and no
real address in fixtures.

### 0. Skeleton and contracts

Files: `composer.json` (no `ext_emconf.php`), `ext_tables.sql`, `Configuration/TCA/*`,
`Configuration/Services.yaml`, `Configuration/Icons.php`, `Configuration/Backend/Modules.php`,
`Configuration/Sets/WebconNewsletter/*`, `Classes/Contract/*`, `Classes/Domain/Model/*`,
`Classes/Domain/Dto/*`, `Classes/Domain/Enum/*`, `Classes/Domain/Repository/*`,
`Classes/Domain/IssueStateMachine.php`, `Classes/Domain/ErrorCode.php`, `Classes/Event/*`,
`Classes/Configuration/*`
(`MasterData`, `MasterDataFactory`, `SecretResolver`, `SettingsFile`, `PresetReader`),
`Resources/Private/Language/modules.xlf`, `Resources/Public/Icons/*`.

Acceptance:

- The extension installs. The four modules appear and show a placeholder.
- `IssueStateMachine` accepts exactly the transitions of the state table. Unit test per row.
- `MasterDataFactory` builds master data from a site fixture. `SecretResolver` returns vault,
  then environment, then nothing, and never logs the value.
- `PresetReader` returns the three example presets from a TypoScript fixture in a functional test
  that runs in backend context.
- All interfaces of this plan exist with the signatures given, `SubscriptionServiceInterface` and
  the five sign-up methods of the transport included.
- Files that several packages would otherwise touch are complete after this package:
  `ext_tables.sql` with the `fe_users` column, and the set's `setup.typoscript` with the import of
  `Configuration/TypoScript/SignupPages.typoscript`.
- The four tables exist, the consent table among them. `ErrorCode` lists every code of the error
  classes with its class, retry rule and log level.

### 1. Content sources

Files: `Classes/Source/*` (`PagesSource`, `NewsSource`, `SourceRegistry`, `Collector`,
`VisibilityGuard`, `UrlBuilder`, `EarlierIssueLookup`), `Tests/Unit/Source/*`,
`Tests/Functional/Source/*` with fixtures.

Acceptance:

- A functional test per row of the rules table in [5](#5-content-sources-and-the-extension-point).
- Age filter: both directions, boundary day, reference date is the issue date.
- Node with depth 2 returns grandchildren, not the node.
- An item of an earlier sent issue is marked.
- URLs are absolute and in the issue language. News without a detail page are left out with the
  reason.
- A source registered in a test fixture appears in the registry without further configuration.

### 2. E-mail components, tokens, renderer

Files: `Resources/Private/Email/**`, `Classes/Components/EmailComponentCollection.php`,
`Classes/Email/*` (`EmailRenderer`, `PlainTextRenderer`, `TokenRepository`, `LinkDecorator`,
`ImageResolver`, `TagEscaper`), `Build/Scripts/generate-email-tokens.php`, `Tests/Unit/Email/*`,
`Tests/Fixtures/Email/*`, `Resources/Private/Language/email.xlf`.

Acceptance:

- The token file holds 15 presets, each light and dark. The contrast test passes for all.
- The rendered fixture with 12 items is below 60 KB, contains no `var(`, no `oklch(`, no `class`
  that the `<style>` block does not define, no relative URL.
- HTML validates against the fixture snapshot per preset. The unsubscribe tag is in the footer and
  in the text version.
- `{{ evil }}` in an item text arrives as text.
- UTM parameters are added to own domains only and are identical for every recipient.
- Layout tables carry `role="presentation"`. The document has `lang`, one `h1`, alt on every image.
- `light-only` produces no dark rules.

### 3. Transports and hand-over

Files: `Classes/Transport/*` (`TransportFactory`, `DryRunTransport`, `Brevo/BrevoClient`,
`Brevo/BrevoTransport`, `Brevo/RateLimit`, `Brevo/ErrorMapper`), `Classes/Handover/*`
(`HandoverService`, `CampaignPayloadFactory`), `Classes/Task/*` (`SyncStatusCommand`,
`CleanDryRunCommand`), `Tests/Unit/Transport/*`, `Tests/Functional/Handover/*`.

Acceptance:

- With the demo lock set, `TransportFactory` returns the dry run for every combination of
  settings. Test.
- `BrevoTransport` is tested against recorded answers through a mocked `RequestFactory`: every row
  of the calls table and of the error table.
- A time-out on create leads to `unknown`. `findByTag` resolves it both ways. A second hand-over of
  the same issue sends `PUT`, not `POST`.
- `429` produces no second request. The waiting time comes from the header.
- The dry run makes no HTTP request: the test fails on any call to `RequestFactory`.
- The five sign-up methods exist in both transports. `createList()` sends `name` and `folderId`
  and returns the new id.
- No key in any log row or exception message.

### 4. Checks and legal footer

Files: `Classes/Preflight/*` (one class per check, `PreflightRunner`, `PreflightResult`),
`Classes/Legal/*` (`LawProfile`, `RequiredFields`, `FooterDataFactory`),
`Tests/Unit/Preflight/*`, `Tests/Unit/Legal/*`, `Resources/Private/Language/preflight.xlf`.

Acceptance:

- One test per row of the checks table, passing and failing.
- Removing the unsubscribe link from a rendered fixture blocks. So does an unsubscribe tag that is
  present but not inside a link.
- `RequiredFields` returns the union for the chosen profiles: managing directors for Germany,
  media owner and publisher for Austria.
- Link and image checks run against a local test server or a mocked client, never the network.
- A check added by a test fixture runs without further configuration.

### 5. AI summaries

Files: `Classes/Ai/*` (`SummaryWriter`, `SourceTextCollector`, `Availability`, `PromptFactory`),
`Tests/Unit/Ai/*`, `Resources/Private/Language/ai.xlf`.

Acceptance:

- Without nr-llm installed, the classes load and `Availability` answers no. Test with the class
  absent.
- With a mocked `CompletionServiceInterface`: a draft is stored, `text` is unchanged.
- Accepting writes `text`, `text_source = ai`, user and time. Discarding leaves `text` alone.
- An answer with markup is stored as text. An answer longer than the limit is rejected with a
  message.
- The source text never contains content of hidden elements.

### 6. Issues module and wizard

Files: `Classes/Backend/Controller/IssueController.php`, `WizardController.php`,
`WizardApiController.php`, `Classes/Backend/*` (`SiteSelection`, `Access`),
`Configuration/Backend/AjaxRoutes.php`, `Resources/Private/Templates/Backend/Issue/**`,
`Resources/Private/Templates/Backend/Wizard/**`, `Resources/Public/JavaScript/wizard/*`,
`Resources/Public/Css/backend.css`, `Resources/Private/Language/wizard.xlf`,
`Tests/Functional/Backend/*`, `Tests/Browser/wizard.*`.

Acceptance:

- A browser test walks all seven steps in dry run with the keyboard only and ends in `scheduled`.
- Every field of the step tables exists with its default and validation. Every "Missing" case of
  [2](#2-what-the-editor-sees) has a test or a screenshot in the test report.
- An automated accessibility scan of every step reports no violation. Focus lands on the step
  heading after a step change. The error summary links to the fields.
- Without `approve` the approve button is disabled and says why.
- Changing an item after approval withdraws the approval and logs it.
- Light and dark backend, 200 % zoom, 320 px width: usable, no horizontal scrolling of the form.

### 7. Master data module

Files: `Classes/Backend/Controller/MasterDataController.php`,
`Resources/Private/Templates/Backend/MasterData/**`, `Resources/Public/JavaScript/masterdata.js`,
`Resources/Private/Language/masterdata.xlf`, `Tests/Functional/Backend/MasterData*`.

Acceptance:

- Saving writes only changed settings and keeps comments in `settings.yaml`.
- The API key field never receives a value from the server. After saving, the vault holds the
  secret and the settings hold the identifier.
- The completeness list changes with the law profile.
- "Test connection" in dry run answers with the fictional account and says so.
- "Create list in Brevo" asks for a name and a folder, creates one list, and the list is then
  selectable. No other code path creates a list: a test searches the code base for the call.
- The group "Sign-up" lists every form that uses the service with its state, and the waiting,
  failed and suppressed requests with their error codes and "Send again".
- Without the permission the module is not reachable.
- Accessibility scan without violation.

### 8. Client tests module

Files: `Classes/ClientTest/*` (`ManualInboxService`, `FixtureService`, `BuiltInChecks`,
`ServiceRegistry`), `Classes/Backend/Controller/ClientTestController.php`,
`Resources/Private/Templates/Backend/ClientTest/**`, `Resources/Private/Language/clienttests.xlf`,
`Tests/Unit/ClientTest/*`.

Acceptance:

- Built-in checks run on a fixture issue and list size, links, images, contrast, headings,
  language, text part.
- "Send to the testing inbox" calls the transport's test send with the configured address and
  shows Brevo's answer.
- In dry run the fixture report appears, marked as example.
- The account card shows provider, price and the date from a data file, and no price without a
  date.

### 9. Labels, documentation, changelog

Files: `Resources/Private/Language/de.*.xlf`, `zh.*.xlf`, `hu.*.xlf`, `Documentation/**`,
`README.md`, `CHANGELOG.md`, `LICENSE`, `SECURITY.md`.

Acceptance:

- Every unit exists in four languages. A test fails on a missing one.
- One term, one translation: issue, item, preset, hand-over, dry run, approval, master data.
  Counts use ICU plural forms.
- The documentation covers installation, master data, the TypoScript example, a content source of
  one's own, the dry run, the law tables with the sentence that they are no legal advice.

### 10. Lab

Files, in the lab repository: `composer.json`, the main site's `settings.yaml`, the TypoScript
preset in `packages/site_package`, the seed command call in the lab's set-up, the feature page
content, `Build/Film/films/newsletter/*`. In the package: `Classes/Command/SeedDemoCommand.php`.

Acceptance:

- `WEBCON_NEWSLETTER_FORCE_DRYRUN=1` is set for production. A test in the lab asserts it.
- The seed runs twice without duplicates and refuses production without the flag.
- The status pages and the Powermail sample form are seeded on the main site. The existing
  sign-up page (716) uses the new finisher. The three forms each end on "Check your inbox", and
  the demo button leads to "Subscription confirmed".
- `/features/newsletter` exists in four languages with film, transcript and gallery.
- A walk through the wizard on the deployed lab ends in a dry-run `scheduled`, and no outgoing
  HTTP request to Brevo appears in the log.

### 11. Sign-up service, consent record, endpoint

Files: `Classes/Signup/*` (`SubscriptionService`, `ConsentRepository`, `ConsentTextProvider`,
`TokenService`, `SignupRateLimiter`, `ErrorClassifier`, `RetryTask`, `ExpireCommand`,
`StatusReport`), `Classes/Middleware/ConfirmEndpoint.php`,
`Configuration/RequestMiddlewares.php`, `Resources/Private/Language/signup.xlf`,
`Tests/Unit/Signup/*`, `Tests/Functional/Signup/*`, `Documentation/Signup/RealAccountChecklist.rst`.

Acceptance:

- One test per row of the mapping table: a recorded Brevo answer leads to the class and code
  given. One test per error class for visitor text, editor text, retry rule and log level.
- The privacy rule: for a new, a subscribed, a blocked and an unsubscribed address, and with Brevo
  down, the response to the form is byte for byte the same redirect.
- A subscribed or blocked address causes no call to the double opt-in endpoint.
- Class 3 queues the request. `RetryTask` sends it at the times given and gives up after the last.
- The token: valid, tampered, missing, of an expired record, used twice. Each ends on the page of
  the states table. The endpoint's answer has the three headers, and no status page URL contains a
  token.
- `withdraw()` removes the address from the lists of the record and from no other.
- The consent record holds the text as shown and its hash. Changing the text in the master data
  changes the hash of new records only.
- `ExpireCommand` removes the address from unconfirmed records after the lifetime.
- The real-account checklist names the four cases Brevo does not document.

### 12. Status pages and seeder

Files: `Classes/Command/SeedSignupPagesCommand.php`, `Classes/Signup/Page/*` (`StatusPageResolver`,
`BuiltInAnswer`), `Resources/Private/Seed/SignupPages/*` (texts in four languages),
`Configuration/TypoScript/SignupPages.typoscript` (the header rule, imported by the set),
`Tests/Functional/SignupPages/*`.

Acceptance:

- The seeder creates seven pages and their translations for the languages of the site. A second
  run creates nothing. A changed text survives a second run. `--repair-properties` changes flags
  only. Production is refused without the flag.
- Every seeded page has `nav_hide`, `no_search`, `no_index` and `no_follow` set, is absent from
  the XML sitemap and from a Solr index after a full reindex, and is sent with
  `X-Robots-Tag: noindex`.
- `StatusPageResolver` follows the three steps: setting, slug, built-in answer. Test for each.
- The pages use content elements that exist in Desiderio. No new content element is registered.
- Accessibility scan of all seven pages in four languages without violation. The page title names
  the result.
- In the dry run the page "Check your inbox" shows the demo notice and the button. With a live
  transport it does not.

### 13. Powermail

Files: `Classes/Signup/Powermail/*` (`NewsletterFinisher`, `PluginOptions`, `ListItemsProvider`,
`ConflictCheck`), `Configuration/Sets/WebconNewsletterPowermail/*` (TypoScript for the finisher,
`page.tsconfig` for the plugin fields), `Classes/Command/SeedPowermailFormCommand.php`,
`Resources/Private/Language/powermail.xlf`, `Tests/Functional/Signup/Powermail/*`.

Acceptance:

- Without Powermail installed, the extension loads and its tests pass.
- With the option off, the finisher does nothing. With it on, one `request()` per submitted form.
- With Powermail's own opt-in on, no request is made at any point, the conflict is logged once,
  and the master data list shows "configured twice".
- An unticked consent box makes no request. The consent text in the record is the field's label.
- The list select shows Brevo's lists and "the site's default list". The record holds the list
  that was chosen.
- The seeded sample form exists once after two runs, has Powermail's opt-in and its mail storage
  switched off, and renders through Desiderio's Powermail templates.

### 14. femanager

Files: `Classes/Signup/Femanager/*` (`RegistrationListener`, `ProfileListener`,
`DeleteListener`, `StateViewHelper`), `Classes/Domain/Model/FemanagerUser.php`,
`Classes/Domain/Model/NewsletterFieldTrait.php`, `Configuration/Extbase/Persistence/Classes.php`,
`Configuration/TCA/Overrides/fe_users.php`, `Configuration/Sets/WebconNewsletterFemanager/*`,
`Resources/Private/Partials/Femanager/Fields/Newsletter.html`,
`Resources/Private/Language/femanager.xlf`, `Tests/Functional/Signup/Femanager/*`.

Acceptance:

- Without femanager installed, the extension loads and its tests pass.
- The checkbox is in registration and profile, unticked, not required, with the consent text as
  its label and the purpose line below.
- Registration with the box ticked: one `request()`, after femanager's own confirmations, not
  before. Without the box: none.
- Profile: ticking makes one `request()`. Unticking makes one `withdraw()`. Saving the profile
  without touching the box makes neither.
- The profile shows the state in words. When Brevo reports an unsubscribe made elsewhere, the box
  is unticked on the next view and the record is `withdrawn` with the source `brevo`.
- Deleting the account withdraws. Changing the account's address withdraws the old one and asks
  the new one.
- The partial uses `d:atom.controlClass` and no raw control markup.

### 15. Form Framework finisher in Desiderio

Files, in the Desiderio repository: `Classes/Domain/Finishers/BrevoContactFinisher.php`,
`Tests/Unit/Domain/Finishers/*`, `CHANGELOG.md`.

Acceptance:

- Without `webcon_newsletter`, the finisher behaves exactly as today. The existing tests pass
  unchanged.
- With it, the double opt-in goes through `SubscriptionServiceInterface`: one consent record, the
  neutral redirect, and no direct call from the finisher to the double opt-in endpoint.
- The finisher option `listIds` reaches the service. Empty means the site's default.

## 16. Open questions for the owner

Each with a recommended answer.

1. **Name and key.** `webconsulting/webcon-newsletter`, key `webcon_newsletter`, licence
   GPL-2.0-or-later, public repository? *Recommended: yes.*
2. **Where settings live.** Master data in site settings, source presets in TypoScript, nothing in
   Page TSconfig? *Recommended: yes. It keeps your wish for TypoScript and gives the module a
   place it can write to.*
3. **Tracking.** Off, with opens and clicks missing from the statistics, or on with consent asked
   at sign-up? *Recommended: off for version 1. It matches your current practice and removes the
   consent question for the pixel.*
4. **Dark mode.** Your working template declares "light only". Should the new one support both?
   *Recommended: both by default, tested per preset, with the setting to go back to light only.*
5. **Testing service.** Litmus cannot be booked without a sales call today. Start with the manual
   path, which costs nothing in TYPO3, and book Mailgun Inspect Basic (USD 99) for the month of the
   first real issue? *Recommended: yes. Ask Litmus for a quote in parallel if you want to stay with
   it.*
6. **No "Send now".** Earliest send 15 minutes after scheduling? *Recommended: yes.*
7. **Four eyes.** Off by default, a setting per site? *Recommended: yes.*
8. **Age filter for pages.** "Last update" when set, otherwise the creation date? *Recommended:
   yes. An editor can bring a page back into an issue by setting "Last update".*
9. **Law profile.** All three countries switched on by default, so the footer always carries the
   longest list? *Recommended: yes.*
10. **Existing-customer exception.** Not supported by the tool? *Recommended: agreed. It needs
    proof per address.*
11. **Consent check per contact.** Your script refuses a send when one contact lacks proof. Version
    1 replaces that with the consent statement per issue. Is that enough to start? *Recommended:
    yes for the lab. For your own sends, keep the script's check until the scheduler task of the
    later list exists.*
12. **The legal pages.** Add the newsletter section to the privacy page of the main site before
    the first real issue, after a lawyer has read the gap list? *Recommended: yes, as a task of its
    own. This plan changes no page.*
13. **Archive.** Brevo's web version in version 1, an archive on the website later? *Recommended:
    yes.*
14. **AI in the public demo.** Allowed, within nr-llm's budget per user, or switched off there?
    *Recommended: allowed, with a small daily budget, because it is the part people want to try.*
15. **Which double opt-in.** Brevo's for every form, Powermail's own switched off on newsletter
    forms, and no request at all when a form has both? *Recommended: yes. One mail, one proof, in
    the place where the contact lives.*
16. **femanager.** Somebody who registers with the newsletter box ticked gets two mails: the
    account confirmation and Brevo's newsletter confirmation. Accept that? *Recommended: yes. They
    are two purposes, and the newsletter consent must not hang on the account.*
17. **Deleting an account** also withdraws the newsletter? *Recommended: yes, and say so on the
    delete button.*
18. **Blocked or earlier unsubscribed addresses** get no mail and the neutral page, and come back
    only through you? *Recommended: yes for version 1, until the checklist has shown what Brevo
    does with such a contact in a new double opt-in.*
19. **IP address in the consent record.** Not stored? *Recommended: not stored, unless the lawyer
    asks for it.*
20. **Lifetime of an unconfirmed request.** 30 days, then the address is removed? *Recommended:
    yes, to be adjusted once Brevo's link lifetime is known.*
21. **Topics.** Is one list enough to start, with the preferences page explaining the footer link?
    *Recommended: yes. Topics work as soon as a second list is marked as choosable.*
22. **The real-account checklist.** Four small tests on your Brevo account before the first live
    sign-up. Will you run them, or name somebody? *Recommended: you, with a test address of your
    own. Nothing in this plan opens an account or sends to anyone.*

## Sources

All read on 2026-12-19 unless stated.

### Brevo

- Create an email campaign: <https://developers.brevo.com/reference/create-email-campaign>
- Update a campaign: <https://developers.brevo.com/reference/update-email-campaign>
- Campaign status: <https://developers.brevo.com/reference/update-campaign-status>
- Send now: <https://developers.brevo.com/reference/send-email-campaign-now>
- Test mail: <https://developers.brevo.com/reference/send-test-email>
- Campaign list and filters: <https://developers.brevo.com/reference/get-email-campaigns>
- Campaign report and statistics: <https://developers.brevo.com/reference/get-email-campaign>
- Lists: <https://developers.brevo.com/reference/get-lists>
- Segments: <https://developers.brevo.com/reference/list-segments>,
  <https://developers.brevo.com/reference/get-segment>
- Senders and domains: <https://developers.brevo.com/reference/get-senders>,
  <https://developers.brevo.com/reference/get-domains>
- Account: <https://developers.brevo.com/reference/get-account>
- Rate limits and headers: <https://developers.brevo.com/docs/api-limits>,
  <https://developers.brevo.com/docs/limit-headers>
- PHP SDK versions and requirements: <https://packagist.org/packages/getbrevo/brevo-php>
- Double opt-in contact: <https://developers.brevo.com/reference/create-doi-contact>
- Contact details: <https://developers.brevo.com/reference/get-contact-info>
- Remove a contact from a list: <https://developers.brevo.com/reference/remove-contact-from-list>
- Create a list, folders: <https://developers.brevo.com/reference/create-list>,
  <https://developers.brevo.com/reference/get-folders>
- List-Unsubscribe FAQ (title and summary through a search result, the page itself refused the
  request): <https://help.brevo.com/hc/en-us/articles/19100260472850>
- Tracking pixel and consent (same limitation):
  <https://help.brevo.com/hc/en-us/articles/37113920427922>
- RFC 8058, one-click unsubscribe: <https://www.rfc-editor.org/rfc/rfc8058> (cited, not re-read)

### Testing services

- Litmus pricing, redirects to the contact form: <https://www.litmus.com/pricing>
- Litmus API documentation: <https://docs.litmus.com/>
- Validity acquires Litmus, 10 April 2025 (through a search result):
  <https://www.validity.com/press-releases/validity-acquires-litmus-advances-leadership-as-best-in-class-global-provider-of-marketing-success-and-customer-data-intelligence-solutions/>
- Email on Acid and Mailgun Inspect pricing: <https://www.emailonacid.com/pricing/>
- Mailgun Inspect: <https://www.mailgun.com/products/inspect/>,
  <https://documentation.mailgun.com/docs/inspect/>
- Testi@: <https://testi.at/pricing>
- Mailosaur: <https://mailosaur.com/pricing>
- mail-tester: <https://www.mail-tester.com/manager/>

### Law

- DDG § 5, § 6: <https://www.gesetze-im-internet.de/ddg/__5.html>,
  <https://www.gesetze-im-internet.de/ddg/__6.html>
- UWG § 7: <https://www.gesetze-im-internet.de/uwg_2004/__7.html>
- TDDDG § 25: <https://www.gesetze-im-internet.de/ttdsg/__25.html>
- GmbHG § 35a: <https://www.gesetze-im-internet.de/gmbhg/__35a.html>
- HGB § 37a: <https://www.gesetze-im-internet.de/hgb/__37a.html>
- ECG §§ 5, 6, 7:
  <https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20001703&Paragraf=5>
  (and `Paragraf=6`, `Paragraf=7`)
- MedienG §§ 24, 25:
  <https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10000719&Paragraf=24>
  (and `Paragraf=25`)
- TKG 2021 §§ 165, 174:
  <https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=20011678&Paragraf=174>
  (and `Paragraf=165`)
- UGB § 14:
  <https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10001702&Paragraf=14>
- GewO 1994 § 63:
  <https://www.ris.bka.gv.at/NormDokument.wxe?Abfrage=Bundesnormen&Gesetzesnummer=10007517&Paragraf=63>
- Swiss UWG, Art. 3 (1) o and s, as of 1 January 2025:
  <https://www.fedlex.admin.ch/eli/cc/1988/223_223_223/de>
- Swiss FADP, Art. 9, 16, 19, as of 1 September 2023: <https://www.fedlex.admin.ch/eli/cc/2022/491/de>
- GDPR: <https://eur-lex.europa.eu/eli/reg/2016/679/oj> (cited, not re-read)

### in2code

- luxletter, latest release and its requirements: <https://packagist.org/packages/in2code/luxletter>
- Powermail 14.3.0 under `vendor/in2code/powermail`:
  `Documentation/ForDevelopers/AddFinisherClasses.md`, `AddNewFlexFormProperties.md`,
  `Classes/Controller/FormController.php` (opt-in and finisher call).
- femanager 14.1.1 under `vendor/in2code/femanager`: `Documentation/Features/Finishers`,
  `Features/Events`, `Features/NewFields`, `Classes/Controller/AbstractFrontendController.php` and
  `EditController.php` (where events and finishers run).

### In this installation

- `netresearch/nr-llm` 0.55.4 and `netresearch/nr-vault` 1.13.2 under `vendor/`, TYPO3 14.3.14,
  PHP 8.5.14, read in the DDEV web container.
- `packages/desiderio`: `Classes/Domain/Finishers/Brevo*.php`,
  `Configuration/Sets/Desiderio/settings.definitions.yaml`,
  `Resources/Public/Css/shadcn-theme.css`, `Build/Scripts/generate-shadcn-presets.php`,
  `Resources/Private/Components/`.
- `packages/webcon_forms`, `packages/webcon_easy_workspace`, `packages/skillflow`: module
  registration, site selection, settings writer.
- The owner's existing Brevo newsletter tool, for its consent and tracking rules and its template.
  No data from it are in this plan.
