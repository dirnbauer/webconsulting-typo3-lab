# Review of the overhaul branches (2026-12-05)

Reviewer: review sub-agent (read-only). Scope: lab `overhaul/2026-12` against `origin/main` (11 commits, `1d38daa7..aa631d88`),
`packages/desiderio` `overhaul/2026-12` (2 commits), `packages/webcon_jev` `overhaul/2026-12` (1 commit). Committed work only.

## Summary

- The database cleanup is carefully built (quoted identifiers, validated step names, protected tables, context gate for diffsource, dry run by default) and its unit tests and PHPStan pass. A full dry run on the lab took 10 s and planned 15 items.
- **The most serious problem for production:** step a hard-deletes soft-deleted Powermail forms, pages and fields that the mails it protects still point to. In the lab every mail (44 of 44) has lost its form and every answer (276 of 276) has lost its field.
- Step c cannot do what it promises. A version of a *deleted* workspace can never be discarded, and the step then removes the workspace row anyway. The WP1 report says this case is covered. It is not.
- By default both the command and `ddev lab-db-cleanup --execute` run every step, including the schema step that drops tables and columns. Outside DDEV nothing requires a backup. The dry run, which the owner will use to give the go on production, does not show the cascade rows that DataHandler removes as well.
- I found no secrets in the committed diffs, no SQL built from user input, and nothing that would let the reseed history switch leak into web requests.
- Findings: 0 critical, 1 high, 4 medium, 6 low. There are also 3 suspected issues.

## Findings, most harmful on production first

### 1. HIGH: Step a destroys the forms and fields that kept Powermail mails refer to

- **Where:** `packages/site_package/Classes/DatabaseCleanup/CleanupPlanner.php:66-116` (`deletedRecords()`), `:738-776` (`protectedChildrenOf()`). `ProtectedTables.php:39-44` protects only `tx_powermail_domain_model_mail` and `_answer`.
- **Trigger:** An editor soft-deletes a Powermail form, or one of its pages or fields, that has received mails. Every lab reseed does the same. Then `sitepackage:db:cleanup --execute`, with or without `--step=deleted` (also inside `lab-update`).
- **Effect:** The mails and answers are kept, but the form, page and field rows they reference (`mail.form`, `answer.field`) are hard-deleted. A soft delete can be undone in the recycler; this cannot. The answers lose their field label, type and marker for good. Powermail code that assumes a field, such as `Mail::getAnswersByFieldMarker()` at `vendor/in2code/powermail/Classes/Domain/Model/Mail.php:497` (`$answer->getField()->getMarker()`), then has nothing to read. The protection only follows *inline children* of a deleted parent (`protectedChildrenOf`). It does not follow references *from* a protected row to a deleted row.
- **Evidence (lab, read-only queries):**
  - `select count(*), sum(field not in (select uid from tx_powermail_domain_model_field)) from tx_powermail_domain_model_answer` → `276 / 276`.
  - The same check for `mail.form` → `44 / 44`.
  - The dry run's reference-index section shows the same: "to tx_powermail_domain_model_field: 203, to tx_powermail_domain_model_form: 40".

  Part of this loss is older than the cleanup (earlier reseeds). The code path that would cause it on production was confirmed by reading.
- **Suggested fix:** Treat a deleted row as blocked while a row of a protected table references it through a select or group field. Concretely: for every protected table, walk its TCA `select`/`group` columns with a `foreign_table`/`allowed`, and add the referenced uids to `keptRecords`, the same way `protectedChildrenOf()` does for inline. At the very least, list `tx_powermail_domain_model_form`, `_page` and `_field` as "deleted-only while referenced by a mail". Add a unit test with a deleted field and a live answer.

### 2. MEDIUM: Step c cannot discard versions of deleted workspaces, then deletes the workspace row anyway

- **Where:** `QuietDataHandler.php:39-57` (`discardVersion()`); `DatabaseCleanupCommand.php:446-450` and `:840-847` (the return value of `discardVersion()` is ignored).
- **Trigger:** A workspace has `deleted=1` and still holds versions, or versions carry a `t3ver_wsid` that no longer exists. Production with years of editor history may have both.
- **Effect:** `setTemporaryWorkspace()` calls `checkWorkspace()`, which reads `sys_workspace` through a QueryBuilder with the default restrictions (`vendor/typo3/cms-core/Classes/Authentication/BackendUserAuthentication.php:1669-1686`). A deleted workspace is therefore not found, so `discardVersion()` returns `false` and nothing happens. The run reports "DataHandler left N … row(s)" and exits 1. Step c then hard-deletes the `sys_workspace` row regardless. Those versions become versions of a workspace that does not exist, so no later run can remove them either: every run from then on reports a problem and exits 1. `lab-update` swallows that (finding 5).

  `docs/reports/2026-12-overhaul/wp1-database-cleanup.md:307-308` says the fix "also covers step c (versions of deleted workspaces)". The same report says right after that this is "unproven". The code shows it does not work.
- **Evidence:** I read the code paths above. The lab has no such versions (`sys_workspace`: 1, 4 and 20, none deleted), so I could not run it.
- **Suggested fix:** Remove a version whose workspace is deleted or missing without entering the workspace. Run `discard()` with a temporary `workspaceRec` array built from the deleted row, or call `hardDeleteSingleRecord()` together with `discardRecordRelations()` and `discardLocalizationOverlayRecords()` in `QuietDataHandler`. Delete the `sys_workspace` row only when none of its versions is left. Add a functional test for both cases.

### 3. MEDIUM: The default run includes the destructive schema step, and nothing requires a backup outside DDEV

- **Where:** `DatabaseCleanupCommand.php:224-239` (`selectSteps()`: no `--step` means all steps). `.ddev/commands/host/lab-db-cleanup:5` (its example `ddev lab-db-cleanup --execute`). The backup only happens in the DDEV wrapper (`:37-41`).
- **Trigger:** On production, someone runs `vendor/bin/typo3 sitepackage:db:cleanup --execute` after the dry run, as planned under decision 8.
- **Effect:**
  - Step d drops every table and column that no installed extension declares, including those that still hold data. The WP1 report's list includes `tx_typo3desktopconnector_token_revocation` (870 rows), and production still has the nr-landingpage content and schema.
  - It also drops every index the analyser does not know (`SchemaRemovalPlan.php:168`), including indexes an administrator added by hand for performance.
  - The command prints "take a backup" but does not check for one.
  - `lab-update` deliberately keeps the schema step manual. The plain `--execute` does not.
- **Evidence:** Code reading. The lab's dry run shows step d empty today (the schema was already cleaned locally), so production's list will differ from the lab's.
- **Suggested fix:**
  - Make the schema step opt-in (`--step=schema` or `--drop-schema`).
  - In a context that is not Development, refuse `--execute` unless an explicit flag is given (e.g. `--confirm-backup=<name>`).
  - Leave index drops out, or list them separately.

### 4. MEDIUM: A production dry run does not show what `--execute` will remove

- **Where:** `DatabaseCleanupCommand.php:291` (the note "more rows than listed can go"), `:379-387` (in a dry run, steps b and c re-use the plan made before step a), and `deleteWithDataHandler()`.
- **Trigger:** The procedure of decision 8: a dry run on production, then the owner's go.
- **Effect:** The dry run counts only rows that are flagged deleted or orphaned *now*. Rows that DataHandler deletes along with them are not in the numbers: translations, inline children, file references, MM rows, every record on a removed page, and probably live subpages (suspected issue S1). Neither are rows that step b finds only after step a has run. The owner therefore approves a number that is smaller than the actual deletion.
- **Evidence:** Code reading. The lab dry run's "Same as in step a: a dry run removes nothing in between".
- **Suggested fix:** Before the go, run `--execute` on a copy of the production database (a restored dump in DDEV) and attach that report to the dry run. Alternatively, have the dry run compute cascade counts for pages (records per table on the subtree).

### 5. MEDIUM: `lab-update` continues when the cleanup fails

- **Where:** `.ddev/commands/host/lab-update`, the cleanup call ending in `|| echo "… the update goes on."`.
- **Trigger:** Any problem in the cleanup, such as finding 2, or an exception halfway through step a.
- **Effect:** `lab-update` exits 0 with a half-cleaned database. Only a line on stderr shows the failure. An exception ends the command before `CleanupReport::write()` (`DatabaseCleanupCommand.php:210-213`), so the report file the message points to is not written for that run.
- **Evidence:** Reading the script and the command. The WP1 addendum records that every run exited 1 for a day without anyone acting on it.
- **Suggested fix:** Collect the status and exit non-zero at the end of `lab-update` (after the cache flush). Write the report in a `finally` (or after each step) so an aborted run still leaves one.

### 6. LOW: nr-llm without an upper bound, and `composer validate --no-check-all` for everything

- **Where:** `composer.json` (`"netresearch/nr-llm": ">=0.51.1"`), `Build/Scripts/runTests.sh:41`, `Build/Scripts/check-powermail.sh` `step_validate`.
- **Trigger:** The next `composer update`.
- **Effect:**
  - nr-llm is 0.x and has broken compatibility in minor releases (0.53 → 0.55 forced the removal of nr-landingpage). Any 0.56 or 1.0 is accepted.
  - `--no-check-all` also turns off the unbound-constraint and exact-version warnings for *every other* package, so a new `*` or `>=` elsewhere goes unnoticed.
  - The lower bound 0.51.1 lets Composer resolve back to a version from before 0.55 when another package forces it.
- **Evidence:** The diff of `aa631d88`. The owner decided this (concept section 14, point 7), so it is recorded here as a risk only.
- **Suggested fix:** Keep the decision, but add a test (or a check in `check-powermail`) that fails if any *other* root requirement lacks an upper bound.

### 7. LOW: The schema step drops unknown indexes

See finding 3: `SchemaRemovalPlan.php:168` takes every `DROP INDEX … ON …` suggestion. On production this includes indexes added by hand. Fix: report them and do not drop them.

### 8. LOW: Vault FlexForm secrets of hard-deleted records stay behind

- **Where:** `vendor/netresearch/nr-vault/Classes/Hook/FlexFormVaultHook.php:162-172` and `:1743-1750` (`isHardDelete()` checks only whether the table *has* a delete field, not `forceHardDelete`).
- **Effect:** When the cleanup hard-deletes a record of a soft-delete table that carried a vault secret in its FlexForm, the secret stays in `tx_nrvault_*` with nothing pointing to it. `vault:doctor` may later report it. Not data loss, and the protected tables stay untouched, as intended.
- **Evidence:** Code reading. The lab has no deleted `tt_content` row with a vault reference (`… pi_flexform like '%vault%'` → 0).

### 9. LOW: The history switch is silent and process-wide

- **Where:** `ReseedHistorySwitch.php`, `ext_localconf.php` (end of the file).
- **Effect:** Any CLI process that inherits `SITEPACKAGE_RESEED_WITHOUT_HISTORY=1` stops writing `sys_history`, with nothing in the output. Examples: an `export` in a `ddev ssh` session, a Coolify environment variable, a scheduler or messenger worker started from such a shell.

  I checked: `lab-update` sets it per command (`ddev exec env VAR=1 …`), so it does not leak there. Web requests ignore it (the `isCli` check; `ext_localconf` is cached as code, so `getenv()` runs per process). No production file sets it.

  The unit tests cover `apply()`, not the line in `ext_localconf.php`.
- **Suggested fix:** Write one line to stderr or the log when the switch is active.

### 10. LOW: Step b deletes live records on pages that do not reach the root, by plain SQL

- **Where:** `CleanupPlanner.php:204-246` and `DatabaseCleanupCommand.php:331-338`.
- **Effect:** Same semantics as the core's `cleanup:orphanrecords`. On production, however, a page whose parent chain is broken can still serve as an Extbase storage folder or felogin storage pid by uid, and its records are live. Plain SQL also skips DataHandler hooks, for example Solr's garbage collector, so Solr may keep documents of such records.
- **Evidence:** Code reading. The lab has none.
- **Suggested fix:** List these rows in the production dry run and have a person confirm them. Consider reporting-only outside Development.

### 11. LOW: Desiderio field-description id is unique only per marker

- **Where:** `packages/desiderio`, `Resources/Private/Extensions/Powermail/Partials/Form/FieldDescription.html` and `Classes/ViewHelpers/Powermail/DescribedByViewHelper.php`.
- **Effect:** When two Powermail forms on one page share a marker (e.g. `email`), both descriptions get the same id, and `aria-describedby` of the second form points at the first form's text. Powermail's own `powermail_field_<marker>` ids have the same limitation.
- **Suggested fix (optional):** Add the form uid to the id.

## Suspected issues (not confirmed)

- **S1. Live subpages under a deleted page.** `PageTree::splitDeletable()` blocks a deleted page only for protected rows. `DataHandler::deleteSpecificPage()`/`getSubPagesOfPage()` with `forceHardDelete` appears to collect subpages without the deleted restriction, so a *live* subpage (for example one restored in the recycler while its parent stays deleted) and its live content would be hard-deleted together with the parent. I did not trace this to the end. The lab has no live page under a deleted one (query returned no rows). Worth a functional test.
- **S2. webcon_jev CI with Powermail dropped.** `Build/phpstan/without-powermail.neon` ignores only `class.notFound` for `In2code\Powermail…`. Errors with other identifiers that involve Powermail types may still fail the job, which would fail closed. I did not run it (no Composer allowed). The unit and functional tests that reference Powermail classes all carry `#[Group('powermail')]` (grep).
- **S3. Multi-site production.** The cleanup has no site scope. It works on the whole database, including other sites' deleted rows, sessions and traces (`tx_abilities_trace` older than 30 days is deleted). Whether production holds data of other sites or audit-relevant traces is a question for the owner.

## Checked and found sound

- **Tests and static analysis:** `phpunit --filter 'DatabaseCleanup|ReseedHistory|DiffSource|SchemaRemoval|CleanupPlanner|RelationMap|FormalGerman|AddressIcon|PatchDeclarations'` → OK, 48 tests, 794 assertions. PHPStan on the whole lab configuration → no errors.
- **Dry run on the lab** (`sitepackage:db:cleanup` without `--execute`, report written to `/tmp` in the container): finishes in 10 s and writes nothing to the database. Without `--execute` there is no backend authentication and no DataHandler; `TableMetrics` only runs `COUNT(*)` and reads `information_schema`. Result: a 0, b 0, c 0, d 0, e 2, g 13, f 0.
- **SQL built from strings:** every identifier goes through `quoteIdentifier`. Every value is an integer read from the database, a quoted literal (`Connection::quote`), or a timestamp computed in PHP. `--step` and `--skip` are checked against a fixed list. No user input reaches SQL.
- **Schema plan:** only renames to `zzz_deleted_` and drops of `zzz_deleted_` names are understood; anything else is "unrecognised" and never executed. A protected table in the list stops the step. TCA-declared columns are kept. The report is written before anything is dropped.
- **diffsource:**
  - Changes the database only in a Development context (unit-tested for Production and Production/Staging).
  - Each chunk checks its condition again.
  - Workspace versions and protected tables keep their diff source.
  - The tests check that nothing else in the row changes.
- **Inline relations:** no TCA type declares an inline or file relation only in `columnsOverrides` (script over the loaded TCA: 0), so `RelationMap` sees every parent. Parents that share a child table without a table field are judged together. `pages` and `tt_content` are never removed as orphans.
- **Running twice or after an interrupt:** each step re-plans from the database. DataHandler deletions are checked afterwards. `DROP`/`ALTER` are re-planned from the analyser. A second run after a complete one plans nothing.
- **Protected tables:** `sys_history`, `sys_registry`, `sys_template`, `tx_nrvault_*` (never). Live Powermail mails and answers and `be_users`/`be_groups` (deleted-only). Pages carrying protected rows are kept (the dry run shows pages 2434 and 2435 kept for `sys_template`).
- **Deleting soft-deleted rows:** goes through DataHandler `deleteAction(…, true, true)` (signature confirmed in `DataHandler.php:5348`), so translations, inline children, file references and the reference index follow. QuietDataHandler suppresses only history and logging.
- **Wrappers:** `lab-db-cleanup` runs with `set -euo pipefail`, aborts if the snapshot fails, and flushes caches after `--execute`. `lab-update` sets the history switch per command only.
- **Secrets:** a grep of all three diffs for key, token, password and bearer patterns found no values. The reports name the in2code token *file* and the vault identifier `flue_anthropic_api_key`, never a value.
- **check-powermail.sh:** the token stays in a subshell, `to_web` only copies the work files, and the copies are removed at the end.
- **webcon_jev:**
  - `ci-drop-private-packages.sh` refuses to run outside GitHub Actions unless given `--force`.
  - It fails if `composer.lock` still names an in2code package.
  - The deploy-key secret is no longer used.
- **Desiderio:**
  - `requestToken="{requestToken}"` is correct with TYPO3's `FormViewHelper`: `null` adds no token, and Powermail assigns `null` unless request tokens are enabled.
  - `DescribedByViewHelper` keeps existing `aria-describedby` ids and adds its own only when the field has a description.
- **Film pipeline:** the BT.709 conversion and tags are shared in `lib/encode.mjs` and checked by `Tests/JavaScript/FilmEncoding.test.mjs` (not run). The `.htaccess` immutable caching only matches names that carry an 8-hex content hash.
- **Typewright seeder:** reads only live default-language rows and orders content through DataHandler. The 14,842-line diagram HTML links to one external page (github.com) and loads no external script.

## Not checked

- Composer install/update, patch application on a fresh install, `ddev check-powermail` (all forbidden or needing the token).
- Any `--execute`.
- The JavaScript film tests and Playwright suites.
- The webcon_jev CI run.
- Desiderio's own PHPUnit suite (it needs its own Composer install).
- Production data itself.

## Questions for the owner

1. Should Powermail forms, pages and fields that received mails survive the cleanup while a mail points to them (finding 1)? On production this is the editors' archive.
2. Should the schema step become opt-in, and should `--execute` in a Production context require an explicit backup confirmation (finding 3)?
3. Before the production go, may the cleanup run with `--execute` on a restored copy of the production database, so that the go is given on real numbers (finding 4)?
4. Does production hold data of sites other than the lab, or `tx_abilities_trace` rows that must be kept longer than 30 days (S3)?
5. Is a `lab-update` that exits 0 after a failed cleanup intended (finding 5)?
