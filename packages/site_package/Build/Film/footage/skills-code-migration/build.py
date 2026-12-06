"""skills-code-migration: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-code-migration/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-code-migration

The runs (2026-12-05, film worker F2): powermail_cond at its public commit 197bead
(github.com/in2code-de/powermail_cond, "Made v12 compatible", 2023-04-13) in a scratch clone,
Rector 2.9.3 / ssch/typo3-rector 3.18.0, Fractor 1.1.0, PHPStan 2.4.0, TYPO3 14.3.12 for the
Extension Scanner's matchers; a scratch monorepo of seven public extensions for typo3-batch.
"""

import re
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent / "_tools"))
import evidence as ev  # noqa: E402
import internal  # noqa: E402

RAW = internal.raw(HERE.name)
PAGES = HERE / "pages"
SKILLS = "github.com/dirnbauer/typo3-skills @ c158583"


def lines(name):
    return (RAW / name).read_text().splitlines()


def ok_line(name):
    return next(l.strip() for l in lines(name) if "[OK]" in l)


def exit_line(name):
    return next(l for l in reversed(lines(name)) if l.startswith("exit="))


# ---------------------------------------------------------------- beat 2: Rector, dry run to "Rector is done"
runs = [("02-rector-dry-run-1.txt", "rector process --dry-run"), ("03-rector-apply-1.txt", "rector process"),
        ("04-rector-dry-run-2.txt", "rector process --dry-run"), ("05-rector-apply-2.txt", "rector process"),
        ("06-rector-dry-run-3.txt", "rector process --dry-run")]
left = []
for name, cmd in runs:
    left += ["$ vendor/bin/" + cmd, ok_line(name)]
left[-1:] = [left[-1]]
rules, inside = [], False
for l in lines("02-rector-dry-run-1.txt"):
    if l.startswith("Applied rules:"):
        inside = True
    elif inside and l.strip().startswith("* "):
        rules.append(l.strip())
    elif inside and not l.strip():
        inside = False
rule_count = len(set(rules))
left += ["", f"# pass 1: {len(set(rules))} rules applied, among them"] + [r for r in sorted(set(rules)) if "Migrate" in r][:4]
done_index = next(i for i, l in enumerate(left) if "Rector is done" in l)
diff = lines("07-rector.diff")
start = next(i for i, l in enumerate(diff) if l.startswith("diff --git a/ext_localconf.php"))
local = [l for l in diff[start + 4:start + 40]]
local = [l for l in local if not l.startswith("@@")][:24]
body = '<div class="cols">' + ev.terminal("powermail_cond @ 197bead · Rector 2.9.3, UP_TO_TYPO3_14", left, focus=(done_index, done_index)) \
    + ev.terminal("ext_localconf.php, the first pass (git diff)", local) + "</div>"
ev.write(PAGES / "b2-rector.html", ev.page("Fix the deprecated PHP calls", "typo3-rector · dry run, apply, dry run until nothing is left", body,
         note="Pass 1 changed 11 files, pass 2 the upgrade wizard pass 1 had generated (its v14 namespace). Full output in raw/02-06, diff raw/07-rector.diff (13 files)."))

# ---------------------------------------------------------------- beat 3: Fractor on femanager
fd = lines("13-fractor-femanager.diff")
ts_start = next(i for i, l in enumerate(fd) if l.startswith("diff --git") and "setup.typoscript" in l)
ts = [l for l in fd[ts_start + 4:ts_start + 14] if not l.startswith("@@")][:8]
dry = lines("10-fractor-femanager-dry-run-1.txt")
ff_start = next(i for i, l in enumerate(dry) if "FlexFormPi1.xml" in l and l[:1].isdigit())
ff_begin = next(i for i in range(ff_start, len(dry)) if "begin diff" in dry[i]) + 1
ff = [l for l in dry[ff_begin:ff_begin + 14] if not l.startswith("@@")][:12]
diff_lines = ["# Configuration/TypoScript/Main/setup.typoscript"] + ts + ["", "# Configuration/FlexForms/FlexFormPi1.xml (the dry run)"] + ff
right = []
for name, cmd in [("10-fractor-femanager-dry-run-1.txt", "fractor process --dry-run"), ("11-fractor-femanager-apply.txt", "fractor process"),
                  ("12-fractor-femanager-dry-run-2.txt", "fractor process --dry-run"), ("12b-fractor-femanager-apply-2.txt", "fractor process"),
                  ("12c-fractor-femanager-dry-run-3.txt", "fractor process --dry-run")]:
    right += ["$ vendor/bin/" + cmd, ok_line(name)]
ts_focus = (1, len(ts))
body = '<div class="cols">' + ev.terminal("femanager 7.4.1 · Fractor 1.1.0, UP_TO_TYPO3_14 (git diff)", diff_lines, focus=ts_focus) \
    + ev.terminal("dry run, apply, dry run", right) + "</div>"
ev.write(PAGES / "b3-fractor.html", ev.page("Rector left the TypoScript and FlexForms alone", "typo3-fractor · femanager, one of the seven extensions", body,
         note="On powermail_cond itself Fractor changed 2 XLIFF files only (raw/14-16). femanager: 7 files, then 1 more on the second pass (raw/10-13)."))

# ---------------------------------------------------------------- beat 4: one extension to TYPO3 14
def scanner_summary(name):
    return next(l for l in lines(name) if l.startswith("Extension scanner")).split(": ", 1)[1]

composer = [l.strip() for l in lines("38-install-target-v14-final.txt") if l.strip().startswith(("- Root", "- in2code"))]
checks = lines("36-repository-checks.txt")
lint = next(l for l in checks if "files, " in l and "syntax errors" in l)
cs = [l for l in checks if l.startswith("Found 0 of")][-1]
tslint = next(l for l in checks if "Complete without warnings" in l)
rows = [
    "$ php extension-scanner.php   # TYPO3 14.3.12, 23 Core matchers",
    "# 197bead",
    scanner_summary("31-scanner-powermail_cond-197bead.txt"),
    "# after Rector and Fractor",
    scanner_summary("31-scanner-powermail_cond.txt"),
    "# after the hand fixes (no TSFE, FormEngine constructor, PHP 8.4 nullables)",
    scanner_summary("35-scanner-after-fixes.txt"),
    next(l.strip() for l in lines("35-scanner-after-fixes.txt") if "STRONG" in l),
    "# left: a Core false positive, 14.3 defaults the fifth argument to CType",
    "$ vendor/bin/phpstan analyse   # level 5 against 14.3.12, before / after the hand fixes",
    next(l.strip() for l in lines("33-phpstan-v14.txt") if "[ERROR] Found" in l),
    next(l.strip() for l in lines("34-phpstan-v14-after-fixes.txt") if "No errors" in l),
    "",
    "$ composer test:php:lint; composer test:php:cs; composer test:ts:lint",
    lint, cs.split(" in ")[0], tslint,
    "$ composer update --with typo3/cms-core:^14.3 -W",
] + composer
focus_rows = (1, 11)
body = ev.terminal("powermail_cond · typo3-extension-upgrade", rows, focus=focus_rows)
ev.write(PAGES / "b4-one-extension.html", ev.page("Make this extension work with TYPO3 14", "Extension Scanner · Rector · Fractor · PHPStan · the repository's own checks", body,
         note="The repository has no commit hook, only CI (lint, php-cs-fixer, TypoScript lint); those checks ran. TYPO3 14 cannot be installed: no public powermail release supports it. raw/30-38."))

# ---------------------------------------------------------------- beat 5: one change, many extensions
inventory = [l for l in lines("20-batch-inventory.txt")[1:] if l.strip()]
log = lines("23-batch-log.txt")
units = [l for l in log if "CType" in l]
rows = ["$ grep -c 'configurePlugin(|addPlugin(|list_type' packages/*/ext_localconf.php ...   # 7 extensions"] + inventory \
    + ["# news: rector finds nothing to change; container, staticfilecache: no plugins", "",
       "$ git log --oneline   # one unit per extension, php -l clean each"] + list(reversed(units))
f0 = rows.index("$ git log --oneline   # one unit per extension, php -l clean each") + 1
body = ev.terminal("scratch monorepo · typo3-batch · Rector MigratePluginContentElementAndPluginSubtypesRector", rows, focus=(f0, f0 + len(units) - 1))
ev.write(PAGES / "b5-batch.html", ev.page("Apply this change to all our extensions", "plugins become content elements, with the upgrade wizard, in small commits", body,
         note="Seven public extensions at v12-era releases (raw/23-batch-sources.txt). Each commit: 2 files, the wizard plus ext_localconf.php. raw/20-23."))

# ---------------------------------------------------------------- manifest
manifest = {
    "film": "skills-code-migration",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F2",
    "date": "2026-12-05",
    "opening": {"png": "png/b2-rector.png", "why": "'[OK] Rector is done!' after two passes, next to the first pass's diff: the result itself, readable at a glance"},
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"html": "pages/b2-rector.html", "png": "png/b2-rector.png", "note": "title over the Rector run (same picture as beat 2)"}]},
        {"beat": 2, "ask": "Fix the deprecated PHP calls in Classes.", "skill": "typo3-rector",
         "where": "scratch clone of powermail_cond at 197bead; tools in a separate Composer project (TYPO3 12.4.45, the extension's own line)",
         "commands": [r[1] for r in runs], "numbers": {"files_pass_1": 11, "files_pass_2": 1, "rules_pass_1": rule_count, "passes": 2, "files_changed_total": 13},
         "pictures": [{"html": "pages/b2-rector.html", "png": "png/b2-rector.png"}]},
        {"beat": 3, "ask": "Rector left every YAML and TypoScript file alone.", "skill": "typo3-fractor",
         "where": "femanager 7.4.1 in the scratch monorepo (powermail_cond: 2 XLIFF files only)",
         "commands": ["fractor process --dry-run", "fractor process", "fractor process --dry-run", "fractor process", "fractor process --dry-run"],
         "numbers": {"files_pass_1": 7, "files_pass_2": 1, "typoscript_files": 2, "flexforms": 1, "powermail_cond_files": 2},
         "pictures": [{"html": "pages/b3-fractor.html", "png": "png/b3-fractor.png"}]},
        {"beat": 4, "ask": "Make this extension work with TYPO3 14.", "skill": "typo3-extension-upgrade",
         "where": "scratch clone of powermail_cond; TYPO3 14.3.12 tool project for scanner and PHPStan",
         "commands": ["php extension-scanner.php (patched copy, raw/32)", "phpstan analyse level 5", "composer test:php:lint / test:php:cs / test:ts:lint", "composer update --with typo3/cms-core:^14.3 -W"],
         "numbers": {"scanner_strong_before": 6, "scanner_weak_before": 2, "scanner_strong_after": 1, "phpstan_errors_before": 12, "phpstan_errors_after": 0, "v14_installable": False},
         "pictures": [{"html": "pages/b4-one-extension.html", "png": "png/b4-one-extension.png"}]},
        {"beat": 5, "ask": "Apply this change to all our extensions.", "skill": "typo3-batch",
         "where": "scratch monorepo of seven public extensions (raw/23-batch-sources.txt)",
         "commands": ["grep inventory", "rector process <ext> --config rector-batch.php (twice)", "php -l", "git commit"],
         "numbers": {"extensions": 7, "with_plugins": 5, "changed": 4, "commits": 4, "files_per_commit": 2},
         "pictures": [{"html": "pages/b5-batch.html", "png": "png/b5-batch.png"}]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print("pages:", sorted(p.name for p in PAGES.glob("*.html")))
