# QA6: the address data (tt_address) anonymised

Done 2026-12-06 on the local lab (branch `overhaul/2026-12`). Production is not touched; the script for it is ready
(section 6). This report holds counts, uids, table and column names only: no value of any record.

## 1. What the records were

`tt_address` held 4,813 records, none deleted, no workspace version, no translation.

| Page | What | Records | Created | Set fields |
|---|---|---:|---|---|
| 15 (root of "Blog classico") | a scraped list of online shops ("Bad Shop Watch" candidates, see `Build/Scripts/lib/public-snapshot.sh`) | 4,507 (uid 307–4862) | 2026-05-19, 16:47–19:14 | name, slug, www, description: all; company 527, e-mail 621 (4 of them on example.com), phone 416 |
| 555 (folder "Adressen") | seven people with real e-mail addresses and street addresses | 7 (uid 1–7) | 2026-04-30, 08:04–08:11 | names, slug, e-mail, street, city: all |
| 569 (folder "Address", Desiderio) | the lab's demo addresses | 299 (uid 8–306) | 2026-05-01, 18:30–21:19 | names, e-mail on example.com: all; 12 with www on example.com and NANP 555-01xx phone numbers |

## 2. The selection rule

No fixture holds the 299 demo records: their e-mail addresses occur in no current file of the lab or of any package,
and in the history of the lab, Desiderio, Astryx and webcon_templates only inside the old `dump.sql.gz` (section 7).
Page 569 was created in the same second as its first address, so a script or an agent made them in the database. They
are kept by their content instead:

> A record is **fictional** and stays as it is when at least one of e-mail and web site is set, both are on reserved
> domains (`example.com`, `example.org`, `example.net` and their subdomains; the top-level domains `.example`,
> `.test`, `.invalid`, `.localhost`), and every phone, mobile and fax number is fictional (NANP 555-01xx, or one of
> the Ofcom drama ranges the generator uses). Every other record is anonymised.

> Also anonymised: a record that passes but carries the name (`name`, or first and last name) of a record that fails.

The second clause came from the first search: demo records uid 8–14 on page 569 carry exactly the names of the seven
real people on page 555, and their streets too (only the e-mail addresses were replaced by example.com ones). The demo
list was evidently started from the real one.

Result: 4,521 records anonymised (all 4,507 on page 15, also the four with an example.com e-mail address, because each
has a real web site; the 7 on page 555; uid 8–14 on page 569); 292 demo records kept. An anonymised record passes, and
its name starts with "Sample", so a second run selects nothing.

## 3. The generator

`packages/site_package/Classes/AddressAnonymisation/AddressAnonymiser.php`. Every value derives from the uid, so the
lab and production end with the same values. A field that was empty stays empty (621 records keep an e-mail address,
416 a phone number). "Shop" for records without a first or last name, "Person" for the others.

| Column | Fictional value (uid 4242) |
|---|---|
| name | `Sample Shop 4242` / `Sample Person 4242` |
| slug | `sample-shop-4242` / `sample-person-4242` |
| first_name, middle_name, last_name | `Sample`, `Q.`, `Person 4242` |
| title, title_suffix, position | `Sample title`, `Sample suffix`, `Sample position` |
| company | `Sample Company 4242` |
| email | `shop-4242@example.com` (RFC 2606 §3) |
| www | `https://shop-4242.example` (reserved TLD, RFC 2606 §2, RFC 6761 §6.5) |
| phone / mobile / fax | `+44 20 7946 0242` / `+44 7700 900242` / `+44 117 496 0242` (Ofcom ranges reserved for drama, never allocated) |
| address, building, room | `4242 Sample Street`, `Sample Building`, `Sample Room` |
| city, zip, region, country | `Sample City`, `00000`, `Sample Region`, `Sample Country` |
| description | `Fictional record 4242. The original text was removed.` |
| latitude, longitude | `0.242`, `0.242` (open sea) |
| birthday | 2000-01-01 |
| twitter … youtubechannel (9 social columns) | `https://social.example/<column>/sample-4242` |
| l10n_diffsource | emptied (it would hold earlier values) |

Kept: uid, pid, timestamps, visibility, language and workspace columns, `l10n_state` (field states, no values),
`gender`, `categories`. The tool refuses to run when a selected record has a file in `image` (none has) or a text
column it does not know.

## 4. How it writes, and what it cleans up

- **No history, no log.** Plain `UPDATE`/`DELETE` statements through the DBAL connection, in one transaction. No
  DataHandler, so nothing reaches `sys_history` or `sys_log`; `tstamp` stays. Database errors are reported by class
  and code only, because a driver message can quote a value.
- **The search.** Before writing, the tool takes the real values of the selected records into memory (never to a file
  or the output): web hosts (without `www.`), e-mail addresses, the last nine digits of phone numbers (placeholder runs
  such as 123456789 left out) and names, companies, streets and the start of descriptions of eight characters or
  more. It reads every text and blob column of every table, inflates compressed cache entries and decodes JSON, and
  counts the cells per table and column. After writing it searches again with the same terms.
- **Per place:**

| Table | Rule |
|---|---|
| `tt_address` | anonymised with the generator (also deleted records and workspace versions, had there been any) |
| `sys_refindex` | matching rows deleted (soft references to the e-mail addresses); the command rebuilds the index of the changed records |
| `tx_nrmcpagent_conversation`, `_message`, `_open_point` | a conversation that holds a value is deleted as a whole, with its messages and open points |
| `cache_*`, `cf_*` | a cache table that holds a value is emptied with its tag table |
| `sys_log`, `sys_history`, AI traces and logs, Solr queues and statistics | matching rows deleted |
| anything else | not touched; the run ends with "copies remain" and a non-zero exit code, for a person to decide |

## 5. The run on the lab

Snapshot before the first write: **`qa6-addresses-before-anonymisation-20261206`**
(`.ddev/db_snapshots/qa6-addresses-before-anonymisation-20261206-mariadb_10.11.zst`). **It holds the real data**; delete
it after review. DDEV wrote the file readable for everybody (`rw-rw-rw-`); it was set to `rw-------` like the
snapshot next to it; the folder was left as it was. That other snapshot, `clean-20261206-after-fact-check` (09:51
today, another agent's), holds the real data as well.

Search terms in memory: 4,507 hosts, 586 e-mail addresses, 357 phone numbers, 9,526 names, companies, streets and
description starts.

| Table | Column | Cells before | After | What happened |
|---|---|---:|---:|---|
| `tt_address` | name | 4,521 | 0 | anonymised |
| `tt_address` | www | 4,507 | 0 | anonymised |
| `tt_address` | description | 4,507 | 0 | anonymised |
| `tt_address` | email | 624 | 0 | anonymised |
| `tt_address` | company | 527 | 0 | anonymised |
| `tt_address` | phone | 396 | 0 | anonymised (416 numbers; 20 have fewer than nine digits or are placeholders) |
| `tt_address` | address | 14 | 0 | anonymised |
| `sys_refindex` | ref_string | 622 | 0 | rows deleted; the command rebuilt the index of the 4,521 records (927 rows, fictional addresses) |
| `tx_nrmcpagent_conversation` | title | 1 | 0 | conversations 28 and 30 deleted with their 46 messages |
| `tx_nrmcpagent_message` | payload | 11 | 0 | (as above) |

Fields written: name and slug 4,521, description and www 4,507, email 635, company 527, phone 416, first and last
name, street, city, zip and country 14 each.

Searched and empty before and after: every other table and column of the database (465 tables), including
`sys_history`, `sys_log`, all cache tables (compressed entries inflated), the `tx_nrllm_*` and `tx_nrmcpagent_*`
tables, Powermail answers, `sys_file`, the Solr queues. There were no deleted `tt_address` records and no workspace
versions. One hit was a false positive and is excluded by rule: the skill `legal-impressum` (`tx_nrllm_skill` 140)
contains the placeholder 123456789, which equals the last nine digits of one shop's (itself placeholder) phone number.

Also searched, outside the tables, before the run (hosts and e-mail addresses):

- Solr: four cores with documents (de 320, en 445, hu 228, zh 278), types pages, news and skills: no hit, no
  `tt_address` document.
- Files in the web container: `public/fileadmin`, `var/` (logs included), `public/typo3temp`, 13,034 files: no hit.
- The working tree on the host (tracked and ignored files, without `.git`, `vendor`, `node_modules`), 14,597 files: no
  hit. Archives in `.zst` were not opened (the two snapshots above).

No history was written: `sys_history` and `sys_log` have no `tt_address` row after the run.

Second run: `4813 records, 4813 fictional (kept), 0 selected, 0 changed`, the same checksum, the table's
`CHECKSUM TABLE` value unchanged (2606103484).

## 6. Production

Production runs the deployed image, which does not have the command yet. `Build/Scripts/anonymise-addresses.php` is
one PHP file with the same engine: the class between `BEGIN-ENGINE` and `END-ENGINE` is a verbatim copy, and
`AddressAnonymiserScriptParityTest` fails when the two differ. It needs only the image's `vendor/autoload.php`
(Doctrine DBAL) and the container's `TYPO3_DB_*` variables, and prints counts only.

```
php anonymise-addresses.php --dry-run    # in the web container, from the TYPO3 root
php anonymise-addresses.php
vendor/bin/typo3 referenceindex:update   # rebuilds the e-mail soft references of the changed records
```

Exit codes: 0 done, 1 failed and rolled back, 2 refused or copies remain in a table without a rule (then nothing in
that table was changed, and a person decides).

How it was tested: a full copy of the lab database (`qa6_script_test`, made with `mysqldump` before the run, dropped
afterwards). The script's dry run on the copy and the command's dry run on the lab gave the same counts and the same
checksum (`76636d98…51b6`). Then both ran for real, at the same time: same counts, "found after: nothing" in both,
checksum of the replaced columns `d25486c2…8fb3` in both, `CHECKSUM TABLE` of `tt_address` (all columns) 2606103484
in both, of `tx_nrmcpagent_conversation` 3047877015 in both. The only difference is the reference index: the command
rebuilds it, the script leaves the soft-reference rows of the changed records to `referenceindex:update`.

Production's database may differ from the lab's (other chat conversations, other caches). The script searches it with
its own records' values and reports what it finds; a table without a rule stops it with exit code 2.

## 7. Where the data came from

- **Pages 555 and 569:** the AI chat. Conversation 28 of backend user 1 (uid 1) started on 2026-04-30 at 07:56; page
  555 was created at 07:55, its seven records at 08:04–08:11, and the conversation's messages hold their e-mail
  addresses and names. Conversation 30 (08:55 the same day) carries one of the names in its title. Both are deleted.
  The demo folder (page 569) followed on 2026-05-01, its first seven records copied from the seven real ones.
- **Page 15:** created on 2026-05-19 between 16:47 and 19:14 (2 h 26 min for 4,507 records, so by a program, not by
  hand). `Build/Scripts/lib/public-snapshot.sh` calls them "Bad Shop Watch" candidates another project collected
  (scraped shop imprints). Nothing in the lab belongs to that import: no commit in the lab or a package repository
  between 2026-05-17 and 2026-05-20 touches addresses (the four commits of those days change patches, docs, the
  .gitignore), no import script, CSV or JSON file, no extension table and no scheduler task holds them, and `sys_log`
  starts in December 2026 (older rows were pruned). `tt_address` has no creator column. The import most likely ran
  from the other project straight into this database.
- **Copies in Git history** (lab repository; no package repository has any): only `dump.sql.gz` at the repository root,
  in five versions, each with all 4,507 hosts, the 586 e-mail addresses and the demo records:

| Blob | Commits |
|---|---|
| 096392406bd6, 2a7c6a4482ae, 64ef4ac7ad57, 87d3ca8f802c, d0df57c53f2a | 187cd398 (2026-06-06, adds it), b6ec41c1, ec307194, f6d74ce4 (2026-06-06), b7f81c5b (2026-07-05) change it; 8ed763c2 (2026-07-26) removes it |

  `Build/Scripts/sql/webconsulting-contact-blog.sql` and every other file in all history: no hit.

## 8. Open

- Delete the snapshot `qa6-addresses-before-anonymisation-20261206` after review (and decide about
  `clean-20261206-after-fact-check`, which holds the same data).
- Run the script on production (dry run first), then `referenceindex:update`.
- Backups outside the repository were not searched and probably hold the real values:
  `~/lab-backups/2026-12-05/production/db-production-20261205-2021.sql.gz`, and the chat dumps in
  `~/lab-backups/2026-12-05/private-uploads/chat-conversations/` (`production-20261206.sql`, `lab-20261206.sql`) if
  they include conversations 28 and 30. Backups of production on the server side, likewise.
- The history clean-up (elsewhere) must cover `dump.sql.gz` in the commits above.
- `tstamp` of the records was left unchanged, so the change is not visible as an edit date.

