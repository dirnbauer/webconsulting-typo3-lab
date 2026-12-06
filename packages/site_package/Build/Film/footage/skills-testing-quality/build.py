"""skills-testing-quality: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-testing-quality/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-testing-quality

The runs (2026-12-05, film worker F2):
- beats 2 and 3 on the scratch extension film_v14_demo (its backend module "Recent pages") in the
  scratch DDEV project film-skills-v14-development, TYPO3 14.3.12, Playwright 1.64.1;
- beats 4 and 5 on a scratch clone of Powermail Studio (the lab's webcon_forms at 7ca31e0),
  dependencies installed without in2code/powermail (not public for TYPO3 14), unit suite only.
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


# ---------------------------------------------------------------- beat 2: red, fix, green
red = lines("60-test-red.txt")
keep_red = [l for l in red if l.startswith("$") or "✘" in l or l.strip().startswith(("Error:", "Expected:", "Received:", "1 failed")) or l.startswith("exit=")]
keep_red = [l.strip() if not l.startswith("$") else l for l in keep_red]
fix = [l for l in lines("61-fix.diff") if (l.startswith(("+", "-")) and not l.startswith(("+++", "---")))]
green = [l.strip() if not l.startswith("$") else l for l in lines("62-test-green.txt") if l.startswith("$") or "✓" in l or "passed" in l or l.startswith("exit=")]
right = fix + [""] + green
right.insert(len(fix) + 4, "")  # the shared terminal() needs a line break after a focus that ends before the last line
g0 = len(fix) + 1
body = '<div class="cols">' + ev.terminal("film_v14_demo · Playwright 1.64.1 · the test first, before any fix", keep_red) \
    + ev.terminal("the fix (git diff), then the same test", right, focus=(g0 + 1, g0 + 2)) + "</div>"
ev.write(PAGES / "b2-red-green.html", ev.page("The filter forgets its value", "typo3-testing · a failing test before the fix", body,
         note="First wording ('when the module reloads') did not reproduce: the test passed before any fix (raw/59). Test and fix: raw/code/, raw/60-62."))

# ---------------------------------------------------------------- beat 3: the journeys
j = lines("63-journeys.txt")
keep = [l if l.startswith("$") else l.strip() for l in j if l.startswith("$") or "✓" in l or "✘" in l or "passed" in l or l.startswith(("exit=", "Version"))]
registry = [l.strip().lstrip("/ ").rstrip() for l in lines("code/recent-pages-journey.spec.mjs")[2:9]]
f0 = next(i for i, l in enumerate(keep) if "✓" in l)
keep.insert(f0 + 4, "")
body = ev.terminal("film_v14_demo · npm run test:e2e against the scratch TYPO3 14.3.12", keep + ["", "# coverage registry (Tests/Playwright/recent-pages-journey.spec.mjs)"] + registry,
                   focus=(f0, f0 + 3))
ev.write(PAGES / "b3-journeys.html", ev.page("Test the editor's journey", "typo3-playwright · roles and labels, web-first assertions", body,
         note="First run: 1 of 4 failed on a wrong locator in the test (the entry is a menuitem), kept as raw/63a. Admin only: the instance has no editor user."))

# ---------------------------------------------------------------- beat 4: conformance
conf = [l.rstrip() for l in lines("76-conformance-patched-macos.txt")]
score_rows = [l.strip() for l in conf if re.match(r"^\s+[A-Z][A-Za-z ]+:\s+\d+/\d+", l)]
report = [re.sub(r"\s{2,}", " ", l) for l in lines("76-conformance-patched-report.md")]
findings = [l.lstrip("- ").replace("**", "") for l in report if ("❌" in l or "⚠️" in l) and "ISSUES FOUND" not in l and "Conformance Level" not in l][:12]
rows = ["$ scripts/check-conformance.sh .   # Powermail Studio 0.1.0 (unreleased), the patched skill on macOS"] + score_rows + ["", "# from the report"] + findings
rows.insert(next(i for i, l in enumerate(rows) if l.startswith("Total Score")) + 1, "")
t0 = next(i for i, l in enumerate(rows) if l.startswith("Total Score"))
body = ev.terminal("powermail_studio · typo3-conformance 2.19.6", rows, focus=(t0, t0))
ev.write(PAGES / "b4-conformance.html", ev.page("Is this extension ready for TER?", "typo3-conformance · scored against TYPO3's standards", body,
         note="With the skill as it will be released (skill-patches/typo3-conformance.patch); the same 74 in a Linux container (raw/77). Unpatched it scored 68, on 37 false array() hits, and broke on macOS (raw/69-70)."))

# ---------------------------------------------------------------- beat 5: simplify, tests unchanged
diff = [l for l in ev.compact_diff(lines("73-simplify.diff"), 0) if not isinstance(l, tuple)]
before = [l.strip() for l in lines("72-unit-before.txt") if l.startswith("OK (")]
after = [l.strip() for l in lines("74-unit-after.txt") if l.startswith("OK (")]
phpstan = [l.strip() for l in lines("75-phpstan-after.txt") if "Found" in l and "error" in l]
right = ["$ vendor/bin/phpunit Tests/Unit   # before the change"] + before + ["$ vendor/bin/phpunit Tests/Unit   # after the change"] + after \
    + ["", "", "$ vendor/bin/phpstan analyse   # level 8, before and after"] + phpstan + ["# the same one error both times (TemplateProvider, Desiderio not installed)"]
body = '<div class="cols">' + ev.terminal("Classes/Domain/MetaProvider.php (git diff, changed lines)", diff[:24]) \
    + ev.terminal("powermail_studio · the unchanged unit suite", right, focus=(3, 3)) + "</div>"
ev.write(PAGES / "b5-simplify.html", ev.page("Simplify this class", "typo3-simplify · one TCA lookup instead of four nested chains", body,
         note="Behaviour preserved: 131 tests, 459 assertions before and after; PHPStan unchanged. raw/72-75."))

manifest = {
    "film": "skills-testing-quality",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F2",
    "date": "2026-12-05",
    "opening": {"png": "png/b2-red-green.png", "why": "red test, fix, green test on one picture: the film's promise in one frame"},
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"html": "pages/b2-red-green.html", "png": "png/b2-red-green.png", "note": "title over red then green (same picture as beat 2)"}]},
        {"beat": 2, "ask": "The filter forgets its value when I come back.", "skill": "typo3-testing",
         "where": "film_v14_demo in the scratch DDEV project film-skills-v14-development",
         "commands": ["npm run test:e2e (red)", "edit page-filter.js", "npm run test:e2e (green)"],
         "numbers": {"red_expected": "elements", "red_received": "", "green_passed": 1, "fix_lines_added": 12},
         "pictures": [{"html": "pages/b2-red-green.html", "png": "png/b2-red-green.png"}]},
        {"beat": 3, "ask": "Test the editor's journey.", "skill": "typo3-playwright",
         "where": "same project", "commands": ["npm run test:e2e"], "numbers": {"tests": 4, "passed": 4, "seconds": 8.8, "first_run_failed": 1},
         "pictures": [{"html": "pages/b3-journeys.html", "png": "png/b3-journeys.png"}]},
        {"beat": 4, "ask": "Is this extension ready for TER?", "skill": "typo3-conformance",
         "where": "scratch clone of Powermail Studio at 7ca31e0", "commands": ["check-conformance.sh . (patched skill, macOS and Linux)"],
         "numbers": {"score": 74, "max": 100, "globals_reported": 16, "makeinstance_reported": 3, "unpatched_score": 68},
         "pictures": [{"html": "pages/b4-conformance.html", "png": "png/b4-conformance.png"}]},
        {"beat": 5, "ask": "Simplify this class.", "skill": "typo3-simplify",
         "where": "same clone, Classes/Domain/MetaProvider.php", "commands": ["phpunit (before)", "edit", "phpunit (after)", "phpstan (before, after)"],
         "numbers": {"tests": 131, "assertions": 459, "nested_chains_replaced": 4, "phpstan_errors_before": 1, "phpstan_errors_after": 1},
         "pictures": [{"html": "pages/b5-simplify.html", "png": "png/b5-simplify.png"}]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print("pages:", sorted(p.name for p in PAGES.glob("*.html")))
