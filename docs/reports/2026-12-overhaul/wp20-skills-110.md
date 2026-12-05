# WP20: typo3-skills release 1.1.0 made ready

Written 2026-12-05 by the implementation worker (Claude Code, Opus 5.5). Clone
`~/projects/skill-fixes/typo3-skills`, branch `fixes-2026-12`, now at **`bf07562`**, 33 commits ahead of
`origin/main` (`c158583`), fast-forward possible. **Nothing pushed, tagged, merged or posted.** In the lab only
this file was written; the lab's DDEV project was not touched.

## 1. The Content Blocks preview defect

**Cause.** Content Blocks' own generator, not the skill's text alone. `HtmlTemplateCodeGenerator` (Content Blocks
2.4.10) writes, for `make:content-block` and for `content-blocks:generate:backend-preview --force`, a `Header`
section with the header, a `Content` section that prints every field, the header again included
(`{data -> f:render.text(field: 'header')}`), and every `Link` field as `<f:link.typolink …>Link</f:link.typolink>`.
The kickstart writes the file once, from its own one-field `config.yaml`. The skill told the agent to kickstart but
never to replace that file, and called these previews "migrated" ones only.

**Found while proving it, in the skill itself:**

- the SKILL.md "Backend Preview Template" example had no `<f:layout name="Preview"/>`. Content Blocks then renders
  the whole template into header, body and footer: the element appeared **three times** and the standard header was
  gone (screenshot `nolayout.png`);
- the SKILL.md and SKILL-MIGRATION.md frontend examples used `f:or(default: 'Learn more')`. Fluid 5.3 has only
  `alternative`: `UndeclaredArgumentException`, the page shows "Oops, an error occurred!".

**Fix (`54c6ab8`).** Kickstart step: the preview is Content Blocks' default, replace it once `config.yaml` is final.
`references/19-backend-previews.md`: new first section "The generated preview and the three-line fix" with the
generated output and

```html
<f:layout name="Preview"/>
<f:section name="Content">
    <p>{data.text}</p>
    <p>{f:if(condition: data.link.title, then: data.link.title, else: data.link.url)}</p>
</f:section>
```

(no `Header` section, so the core header shows `header` once; `f:or` does not help since an empty title is `''`).
The SKILL.md preview example now uses the layout; the frontend examples use `f:if`. New behaviour eval
`typo3-content-blocks-behaviour-generated-preview-repeats-header` (**proposed**: the owner has not seen it). The skill
has no own `CHANGELOG.md`; the collection changelog names it.

**Proof.** The film's scratch project no longer existed as a DDEV project (its folder holds the film material and was
left alone), so a fresh one: `~/projects/film-runs/skills-110-cb-preview`, TYPO3 **14.3.12**, Content Blocks
**2.4.10**, a new extension `scratch_blocks`, the skill's steps (kickstart, `config.yaml` with header, Textarea `text`,
Link `link`, `cache:flush -g system`, `extension:setup`, `composer dump-autoload`). Page module read through Playwright:

| Template | Card body as the editor sees it |
|---|---|
| kickstart, before `config.yaml` | header, then header again |
| generated (`generate:backend-preview --force`) | "Teaser headline once" / "Teaser headline once Teaser body text once Link" |
| SKILL.md example before the fix (no layout) | the block three times, no standard header |
| **the three-line template** | "Teaser headline once" / "Teaser body text once" / "TYPO3 project site" (link title); page link without title: `t3://page?uid=1` |
| **SKILL.md hero example after the fix, as written** | "Hero headline once" / "Hero subheadline once" / "Read the story: https://typo3.org/"; frontend 200 with "Read the story" and the "Learn more" fallback (before: "Oops") |

Evidence: `~/projects/skill-fixes/evidence/wp20-cb-preview/` (generated and fixed templates, the extension,
`generated.png`, `nolayout.png`, `final.png`, the Playwright script). Scratch project removed (`ddev delete -Oy`,
folder deleted; `ddev list` shows none of mine). Started at load 9.6.

## 2. The film reports' other findings against the branch

| Finding (report) | Status |
|---|---|
| content-blocks: preview repeats header, link "Link" (F3 round 3) | fixed now, `54c6ab8` |
| content-blocks: public-resource error after the first block (F3) | `8d8b471` |
| site-conformance: DDEV lab scored instead of N/A (F3) | `b301780` |
| shadcn: colour scan counted HTML entities, no colour check (F3) | `58c7984` |
| records-list-types: Timeline missing, `descriptionField` (F3) | `42ec71e` (+ Records List Types 2.0.4) |
| wcag22: `0` opened states, home page lost at 60 s, status sentence, manual method claimed (F3) | `734d8cd` |
| typo3-ddev install-v14 (F4) | `0a703bb`, `f62c789` |
| conformance wrapper fails with a relative folder (F4 round 3) | `d67efd4` |
| rector: `withPhpSets()` read the tool project's PHP (F4 round 3) | `c1c8e71`, `8ff3449` |
| scanner, extension:setup, rollback, audio, sys_template, v14 labels, typoscript-ref, docs (F4 table) | `3da433d`, `daf10fe`, `60d08c1`, `ec88b71`, `9830ead`, `a166a10`, `8c70dfb` |
| search queue with 12 pages of a Solr-off site (F3) | not a skill defect (the report says so) |

**Neither fixed nor in READY.md's three:**

1. `typo3-wcag22-aa-agentic`: statement and checklist are German only (F3 "decisions" 2 and "what a fixed skill
   still gets wrong"). In my reading by design (the skill writes statements for AT/DE/CH legal profiles;
   `generate-statement.mjs` has one German template), not changed. If an English statement is wanted, that is a
   feature for the owner to decide.
2. No skill covers the v14 page-module preview of a **plugin** (the removed `tt_content_drawItem` hook; in 14.3
   `GridColumnItem::getRecord()` returns a `Record`, so `$record['…']` crashes). F4's code-migration run fixed it by
   hand; the report does not call it a skill defect. A gap, not a regression; not changed.

## 3. The evals

- **17** film-run behaviour cases are now `status: reviewed`, `reviewed_by: dirnbauer` (the repository's existing
  convention) — `ad07b22`. Each checked against its skill: the assertion's step exists in the skill at `HEAD` and was
  absent at `c158583` (keyword probe per case, plus reading the steps for the Mutagen rollback, `user_settings`,
  `descriptionField` workaround, HITL wording). None dropped. One wording change: the visual-editor prompt says
  "they" instead of "he".
- Reviewed cases 52 → **69** of 526; suites with reviewed cases 5 → 13 of 41.
- `evals-baseline.json` (last recorded July: 173 trigger cases) recorded again from `run_evals.py --json`: 274 trigger
  cases, reviewed 37 / proposed 236 at 100 %, 1 xfail (`legal-impressum-neg-02`, replacing the stale
  `typo3-rector-neg-04` entry); new `behaviour` block (252 cases, 32 reviewed) from `validate_evals.py`, because the
  lexical grader does not grade behaviour cases — `e4c7d38`. `AGENTS.md` and `catalog/` regenerated with
  `./install.sh --generate-only` (same commit); `catalog/skill-doctor.json` — `bf07562`.
- Changelog sentence corrected (reviewed by the owner; the one new Content Blocks case is proposed).

## 4. The release

- `CHANGELOG.md`: "1.1.0 — 2026-12-05", a paragraph on what a user notices, the Content Blocks and installer fixes —
  `5bd2e78`.
- Versions: `gemini-extension.json` 1.1.0, `.codex-plugin/plugin.json` 1.1.0, `scripts/generate_gemini_manifest.py`
  `VERSION = "1.1.0"`, changelog 1.1.0. README and the install output state no version. No earlier tags exist, so the
  tag is `v1.1.0`.
- README numbers: **61** skills (61 folders), **49** `typo3-*` + **12** supporting (true); the README's "The skills"
  section has **6** groups (14 + 18 + 8 + 11 + 3 + 7 = 61, each skill exactly once); client list (Claude Code, Cursor,
  Codex, Gemini CLI/Antigravity, Windsurf, ChatGPT desktop; Copilot/Cline/Aider via AGENTS.md) matches
  `install.sh --client`. "Twelve groups" is not a README number; it is the lab's skill finder (below).
- **The lab's skill finder (60 vs 61).** `packages/skillflow/Resources/Private/Catalog/typo3-skills.yaml` lists all
  61 skills in 12 groups, but **`legal-impressum` has `group: ''`**, so the group counts add up to 60. 61 is right; no
  skill is in two groups. In the repository's README catalog `legal-impressum` is under "Beyond TYPO3". The lab file is
  not mine to change; giving it a group (e.g. `security-operations` or `release-open-source`) is an editorial choice.
- `VENDORED.md` / `vendor-lock.json`: all **523** pinned files of the 16 Netresearch skills match their SHA-256;
  every change in a vendored skill since `c158583` is a `webconsulting-*` file (14 files). `VENDORED.md` described
  only `references/webconsulting-additions.md` as overlay; it now names the code overlays too and that a re-sync keeps
  them (`sync_netresearch.py` removes only lock-recorded files) — `5bd2e78`. `vendor-lock.json` unchanged.

### The installer defect (added mid-task)

Reproduced exactly as the README says (fresh clone, `cd typo3-skills`, `./install.sh`, scratch `HOME`):
`⚠ Warning: Could not detect project root. Using script directory.`, then `.agents/ .claude/ .codex/ .cursor/
.gemini/ .windsurf/` created **inside the clone**. The fault is `install.sh` (fallback `PROJECT_ROOT=$SCRIPT_DIR`),
not the README. Fix `fd317d4`: no project found → user-level install only, with one sentence ("No project folder
here, so the skills are installed for your user only; to add them to a project, run install.sh from your project's
folder (the one with composer.json) or pass --project <folder>."); `--project-only` and containers stop with exit 2
and that sentence; new `--project <folder>`; the cwd is never the clone; `--help` printed one line short (fixed).
README quick start and "Installation in detail" updated. Regression tests in `scripts/tests/test_installer.py`
(run by `check.sh`): the quick start for all clients and each single client, `--project-only` refusing, `--project`
installing — **7 failures on the old installer, 0 now**.

## 5. Checks (all at `bf07562` unless noted)

CI (`.github/workflows/checks.yml` and `.gitlab-ci.yml`) runs `npm ci` in `skills/typo3-upgrade-run/scripts` and
`./scripts/check.sh`. Locally Node 26.14.0 and Python 3.15.2 (CI pins Node 24.22.1, Python 3.12).

```
$ (cd skills/typo3-upgrade-run/scripts && NPM_CONFIG_ENGINE_STRICT=true npm ci)   # ok
$ ./scripts/check.sh
  ✓ frontmatter, naming, size limits
  ✓ directives and progressive disclosure (S6, S7)
  ✓ eval structure and coverage (S4, S5)
  ✓ trigger evals actually pass (S2, S4)
  ✓ no unrecorded trigger overlaps (S3)
  ✓ collection tooling regression tests
  ✓ pinned upstream bytes and attribution
  ✓ harness unit and e2e suite
8 check(s) passed.
```

(run at `5bd2e78`; the later commit only changes `catalog/skill-doctor.json`.) Details: collection tests **50 OK**
(10 installer tests, 2 new); harness **642/642**, 0 skipped; trigger evals 274, reviewed 100 %, proposed 100 %;
`validate_evals.py`: 41/41 suites, 526 cases, 69 reviewed, 0 invalid; `check_attribution_guardrails.py`: passed for
55 upstream-derived skills; `node scripts/skill_doctor.mjs`: 1 `inspect-owned` finding, the same as before;
`python3 scripts/chatgpt_plugin.py --check`: 61 skills / 1319 files; `./install.sh --generate-only` leaves the tree
clean.

Install script, scratch `HOME` and scratch project (with `composer.json`) per client, at `bf07562`:

| Client | Exit | User skills | Project skills |
|---|---|---|---|
| claude | 0 | 61 | 61 |
| cursor | 0 | 61 | 61 (+ `.cursor/rules/*.mdc`) |
| codex | 0 | 61 | 61 |
| gemini | 0 | 61 | 61 |
| windsurf | 0 | 61 | 61 |
| chatgpt (`--user-only`, `codex` replaced by a stub that only echoes) | 0 | plugin with 61 skills | — |
| quick start inside the real clone | 0 | 61 | none; the clone stays clean, the one-sentence hint, no warning |

## Commits added in this task

`ad07b22` evals reviewed · `fd317d4` install.sh · `54c6ab8` typo3-content-blocks · `e4c7d38` catalogs and baseline ·
`5bd2e78` changelog and VENDORED · `bf07562` skill-doctor report.
**Not mine:** `c01abfb` "Licence: canonical text, copyright notice, third-party notices" appeared on the branch at
19:41 while I worked (another agent; its LICENSE edits were in my tree from 19:39:58). I did not touch, stage or
revert it; the gate above ran with it in place.

## Release commands (for the owner to approve; not run)

```bash
cd ~/projects/skill-fixes/typo3-skills
git fetch origin
git switch main
git merge --ff-only fixes-2026-12          # main c158583 -> bf07562
git tag -a v1.1.0 -m "typo3-skills 1.1.0"
git push origin main
git push origin v1.1.0
```

Open for the owner: sign the one proposed Content Blocks eval; whether `legal-impressum` gets a group in the lab's
skill finder; the two "neither" items in section 2.

## Round 2 (follow-up): the licence commit and typo3-simplify

Branch now at **`f378ffe`**, 35 commits ahead of `origin/main`, fast-forward possible. Nothing posted.

- **`c01abfb` (licence worker)** kept as is; my commits build on it. One line in the 1.1.0 changelog names it.
  The gate passed with it in place, before and after this round.
- **`typo3-simplify`: origin established, it ships.** The owner wrote it on 2026-03-01 in `webconsulting-skills`
  (`2b618ad`, "TYPO3-adapted versions of Boris Cherny's code-simplifier and batch skills", same commit as
  `typo3-batch`, which the collection already treats as its own). Its frontmatter said `MIT / CC-BY-SA-4.0` until an
  accuracy round on 2026-03-22 (`9be410b`, "SPDX license") wrote `Apache-2.0 / CC-BY-SA-4.0`. Compared with the
  public `anthropics/claude-plugins-official` `plugins/code-simplifier` agent (Apache-2.0): one shared phrase, the
  description's first sentence ("…code for clarity, consistency, and maintainability while preserving…"); the body
  (TYPO3 API tables, v14 checklists) is the owner's own. That sentence is rewritten; no run of four words is shared
  now. Result (`2f653cf`): licence `MIT / CC-BY-SA-4.0`, `origin: webconsulting`, a credit line for the idea; removed
  from `VENDORED.md` and from `LICENSE`'s third-party list; AGENTS.md/README labels corrected; owner in
  `scripts/audit_skills.py` set to webconsulting. As an owned skill it needs evals: 7 proposed cases (4 positive,
  3 negative); "tidy up" added to the description's user vocabulary so the lexical gate stays at 100 %.
- **Counts:** 61 skills (unchanged); vendored 20 → **19**, maintained 41 → **42**; eval cases 533, 69 reviewed;
  trigger cases 281 at 100 %. `evals-baseline.json` and `catalog/` regenerated (`f378ffe`).
- **Checks at `f378ffe`:** `./scripts/check.sh` 8/8 passed; install for claude, cursor, codex, gemini, windsurf exit 0
  with 61 skills each; the quick start inside the clone exit 0, clone clean.
- Observation, not changed: `thermo-nuclear-code-quality-review` is labelled owner "Cursor" in the README but is
  neither in `VENDORED.md` nor in `LICENSE`'s third-party list; worth the licence worker's look.

Commits this round: `2f653cf`, `f378ffe`. Release commands unchanged (fast-forward now to `f378ffe`).

## Round 3: thermo-nuclear-code-quality-review, and every skill's origin

Branch at **`54da8fa`**, 38 commits ahead of `origin/main`, fast-forward possible. Nothing posted. Upstream histories
read from blobless clones in the scratchpad (public repositories, no login).

**thermo-nuclear-code-quality-review: vendored, Cursor's, ships.** Added here on 2026-09-06 (`49dbd5a`), owner
"Cursor" in the catalogue, but in neither `VENDORED.md` nor `LICENSE`. Upstream: `github.com/cursor/plugins`,
`cursor-team-kit/skills/thermo-nuclear-code-quality-review/SKILL.md` (byte-identical copy in `thermos/`), plugin
licence **MIT, Copyright (c) 2026 Cursor** (`cursor-team-kit/LICENSE`). Our copy equals the upstream body at
`93b00b8` (the repository head on the import date) except two edited sentences and an appended credits block.
Now: upstream body restored byte for byte, our frontmatter kept (routing description), the two rules
("explicit request only", "read-only by default, findings with file and line") and the credits in
`references/webconsulting-additions.md`, `LICENSE` copied from upstream, pinned in `vendor-lock.json`, row in
`VENDORED.md`, Cursor in `LICENSE`'s third-party list. Its eval suite is ours: `evals/webconsulting-evals.json`
(vendored skills are exempt from the suite rule; its trigger cases no longer run, as for the other vendored skills).

**Pass over all 61.** Result: **20 vendored** (16 Netresearch, Supabase, Vercel, ehmo, Cursor), **41 maintained by
webconsulting**; every record agrees (`scripts/check_ownership.py`). Corrected on the way:

| Skill(s) | Was | Now |
|---|---|---|
| `postgres-best-practices`, `web-design-guidelines`, `web-platform-design` | in VENDORED.md with commit "—", not pinned, frontmatter renamed and credits appended in SKILL.md, overlays claiming "byte-identical" | pinned like Netresearch: `supabase/agent-skills` `1356046` (all 36 files exact), `vercel-labs/agent-skills` `7c180d9` (MIT stated in the README; the repository has no licence file, recorded as `license_source`), `ehmo/platform-design-skills` `dc2be82`; upstream LICENSE copied; credits in the overlay |
| all four above + thermo | SKILL.md edited in place | upstream body byte-identical; only the frontmatter is ours (name must equal the folder), recorded as `adapted` with upstream and body SHA-256, checked by the guardrail |
| 13 maintained skills (`architecture-decision-records`, `typo3-backend-rights`, `typo3-design-system-page`, `typo3-playwright`, `typo3-scheduler-jobs`, the six `typo3-upgrade-*`, `typo3-webcomponents`) | no licence in the frontmatter | `MIT / CC-BY-SA-4.0` |
| `typo3-wcag22-aa-agentic` | frontmatter `MIT`, its LICENSE without holder | collection licence; holder webconsulting GmbH (history: "original webconsulting work", `bd18ab8`) |
| `typo3-simplify` | a second credits block at the end still named Anthropic's repository as original (missed in round 2) | idea credit, this repository as original |
| `typo3-batch` | "Copyright (c) Anthropic — Batch operation patterns (MIT License)" for Claude Code's bundled `/batch`, which has no open licence and whose text is not public (no comparison possible) | idea credit; the TYPO3 text was written here (`2b618ad`) |

`typo3-structured-data` and `typo3-webmcp` stay maintained: they adapt concepts from MIT sources (Corey Haines'
`schema`, `Blackie360/webmcp-skill` at a recorded snapshot) and carry those notices in their own credits sections;
their licence field "MIT / CC-BY-SA-4.0; adapted sources retain their original licences" is accepted by the check.

**Tooling.** `sync_netresearch.py` keeps the other owners' pins when it rewrites the lock (it used to write only the
Netresearch inventory); `generate_inventory.py` takes the owner per lock entry and counts Netresearch repositories
by owner; `check_attribution_guardrails.py` checks an `adapted` file's body hash and accepts `license_source`.
**New check** `scripts/check_ownership.py`, step "ownership and licence records agree" in `./scripts/check.sh`:
on the tree before this round it reports 27 disagreements, on `bf07562` the `typo3-simplify` listing; regression
test `scripts/tests/test_ownership.py` (five kinds of disagreement).

**Checks at `54da8fa`:** `./scripts/check.sh` **9/9 passed**; ownership 61 = 20 + 41; install for claude, cursor,
codex, gemini, windsurf exit 0 with 61 skills each; `./install.sh --generate-only` leaves the tree clean;
`chatgpt_plugin.py --check` 61 skills / 1320 files; trigger evals 275 at 100 %; 526 eval cases, 69 reviewed;
Skill Doctor 0 `inspect-owned` (the old one was thermo-nuclear).

Commits this round: `fe58fc4`, `f898095`, `54da8fa`.

## Round 4: the Netresearch upstreams moved to github.com/lufox-digital

Branch at **`744abb6`**, 40 commits ahead of `origin/main`, fast-forward possible. Nothing posted.

- **Where they live.** All 16 repositories and the marketplace answer `301` at `github.com/netresearch/<name>` and
  point to **`github.com/lufox-digital/<same name>`** (organisation "Lufox Digital GmbH (former Netresearch DTT
  GmbH)", created 2009, website www.lufox.de). Identity: every pinned commit fetched from the new address, and all
  **523** pinned files compared by SHA-256: all match; the marketplace's pinned commit `def063e` is there too.
  Pins unchanged.
- **Records changed** (`1b9477f`): `vendor-lock.json`, `.sync-config.json`, `scripts/audit_skills.py`,
  `scripts/sync_netresearch.py`, `VENDORED.md`, README, AGENTS.md, `LICENSE`, the catalogue, the 16 overlays, one
  owned reference. Left as they are: 29 pinned upstream files whose own text names the old address (byte-identical
  by rule), the "formerly github.com/netresearch" note in `LICENSE`, and test fixtures that use the old address as
  the negative example.
- **Credits**: "Netresearch DTT GmbH (now Lufox Digital GmbH)" in README, AGENTS.md, `VENDORED.md`, `LICENSE` and
  the overlays' credit blocks; the README/AGENTS link goes to www.lufox.de (the organisation's declared site;
  www.netresearch.de answers, but whose site it is now was not established). `netresearch` stays as a vendor or
  package name and as the owner label "Netresearch".
- **Sync** (`1b9477f`): `UPSTREAM_ORG = "lufox-digital"`; `verify_upstream()` for the marketplace and every
  repository: the checkout's `origin` must be the canonical address, the address must answer 200 (a redirect is
  reported with its target, never followed), the pinned commit must be in the checkout's history. Tests: accepted,
  redirect, foreign origin, missing pinned commit, `netresearch/<name>` out of scope. Live probe: old address 301
  to lufox-digital, new address 200.
- **Offline check** (`744abb6`): `catalog/upstream-moves.json` lists moved organisations; `check_ownership.py`
  (in `./scripts/check.sh`) fails on any record pointing there (pinned upstream files exempt). It named 32 lines
  before the catalogue was regenerated; regression test added.
- **Checks at `744abb6`:** `./scripts/check.sh` **9/9 passed**; ownership 61 = 20 + 41; generate-only leaves the
  tree clean. Changelog line added.
