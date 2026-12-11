"""skills-release-open-source: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-release-open-source/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-release-open-source

The runs (2026-12-05, film worker F2) on a clone of the lab's packages/webcon_forms at 7ca31e0
(Powermail Studio 0.1.0, unreleased), ~/projects/film-runs/skills-release-open-source/: nothing
was pushed, tagged or published. The Core patch is in a shallow clone of TYPO3 Core main
(1e000b27); nothing was sent to Gerrit or Forge. png/b3-docs-*.png are screenshots of the
render-guides output of that clone (~/projects/film-runs/_skills-f2/capture/site-shots.mjs).
"""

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


def first(name, needle):
    return next(l.strip() for l in lines(name) if needle in l)


# ---------------------------------------------------------------- beat 2: the checks before the tag
composer_problem = [l.strip() for l in lines("02-composer-install-public.txt") if l.strip().startswith("- Root composer.json requires")]
rows = [
    "$ composer validate --strict", first("01-composer-validate.txt", "is valid"),
    "$ composer normalize --dry-run", first("04-composer-normalize.txt", "is not normalized"),
    "# normalized; description now starts with the title (Powermail Studio - …)", first("05-metadata-after.txt", "already normalized"),
    lines("03-release-triage.txt")[0], first("03-release-triage.txt", "composer.json:59"), first("03-release-triage.txt", "CHANGELOG.md:3"),
    first("03-release-triage.txt", "$ for f in"), first("03-release-triage.txt", "de.messages.xlf:"), "# 12 German labels added",
    "$ vendor/bin/phpunit Tests/Unit   # dependencies without powermail", first("72-unit-before.txt", "OK ("),
    "$ composer install   # a fresh clone, Packagist only", composer_problem[0][:110],
]
f0 = len(rows) - 2
body = ev.terminal("Powermail Studio 0.1.0 · typo3-initial-release, done conditions 1 to 4", rows, focus=(f0, f0 + 1))
ev.write(PAGES / "b2-release.html", ev.page("Prepare the first public release", "no tag, nothing published: the checks before the tag", body,
         note="Blocker: in2code/powermail ^14.3 is not on Packagist, so the release cannot be installed publicly. Final review (step 8) not run. raw/01-05, raw/72."))

# ---------------------------------------------------------------- beat 3: documentation
guides = lines("files/guides.xml")
render = lines("12-render.txt")
rows = ["$ cat Documentation/guides.xml"] + guides + ["", "$ scripts/validate_docs.sh .", first("12-render.txt", "RST files"), first("12-render.txt", "Warnings"),
        "$ scripts/render_docs.sh .", first("12-render.txt", "rendered successfully"), "$ grep -c WARNING   # render log", "0"]
body = ev.terminal("Powermail Studio · typo3-docs, render-guides (docs.typo3.org theme)", rows, focus=(1, len(guides)))
ev.write(PAGES / "b3-docs.html", ev.page("Write the documentation", "guides.xml written by the skill's command, four RST pages", body,
         note="The renderer asked for the Composer name as interlink-shortcode; the skill's template says extension key (raw/11). Rendered pages: png/b3-docs-*.png."))

# ---------------------------------------------------------------- beat 4: the Core patch
msg = lines("files/core-commit-message.txt")
patch = lines("0001-BUGFIX-Allow-configurePlugin-without-pluginType.patch")
change_id = next(l for l in patch if l.startswith("Change-Id:"))
red = [l.strip() for l in lines("40-core-test-red.txt") if "FAILURES" in l or "Failures:" in l][:2]
green = [l for l in lines("41-core-test-green.txt") if l.startswith(("OK (",)) or "OK (" in l][:1]
cfg = [l for l in patch if l.startswith("-") and not l.startswith("---")][:8]
left = msg[:1] + [""] + msg[-2:] + [change_id, "", "# Configuration/ExtensionScanner/Php/MethodArgumentRequiredStaticMatcher.php"] + cfg
right = ["$ runTests.sh -s unit …MethodArgumentRequiredStaticMatcherTest.php   # without the fix"] + red + ["FAILURE", "",
         "$ runTests.sh -s unit …   # with the fix"] + green + ["SUCCESS", "", "$ runTests.sh -s cglGit -n", "SUCCESS", "",
         "$ git commit   # Core's commit-msg hook", first("42-core-commit-hook.txt", "You need at least one")]
body = '<div class="cols">' + ev.terminal("TYPO3 Core main · the prepared patch (git format-patch)", left, focus=(0, 4)) \
    + ev.terminal("proof and checks, local only", right) + "</div>"
ev.write(PAGES / "b4-core.html", ev.page("I found a bug in the Core", "typo3-core-contributions · patch, test, Change-Id; nothing sent", body,
         note="The bug: the 14.3 Extension Scanner reports configurePlugin() without the fifth argument, which #105538 made optional. Forge text drafted (raw/45), not filed."))

# ---------------------------------------------------------------- beat 5: supply chain
controls = [
    ("LICENSE file", "missing", "GPL-2.0 text added"),
    ("SECURITY.md", "missing", "added"),
    ("CI: validate, audit, PHPStan, unit tests", "none", "ci.yml (not run: no repository)"),
    ("Least-privilege permissions", "-", "contents: read, write per job"),
    ("Actions pinned to a full SHA", "-", "13 of 13, SHAs from git ls-remote"),
    ("Harden-Runner first step", "-", "4 of 4 jobs"),
    ("Dependabot (composer, actions)", "none", "added"),
    ("Dependency review on pull requests", "none", "added"),
    ("Scorecard", "none", "added"),
    ("SBOM and SLSA provenance on release", "none", "release.yml"),
    ("actionlint over the workflows", "-", "exit 0"),
    ("Signed release tag", "no tag", "no tag (the run creates none)"),
    ("SPDX headers", "11 files without", "open: copyright holder is the owner's call"),
    ("Dependencies resolvable from Packagist", "no", "no: in2code/powermail ^14.3 is not public"),
]
trs = "".join(
    f"<tr{' id=\"focus\"' if i == 4 else ''}><td>{c}</td><td>{b}</td><td>{a}</td><td><span class=\"pill {'ok' if a.split(':')[0] not in ('open', 'no', 'no tag (the run creates none)') else 'bad'}\">"
    f"{'done' if a.split(':')[0] not in ('open', 'no', 'no tag (the run creates none)') else 'open'}</span></td></tr>"
    for i, (c, b, a) in enumerate(controls))
done = sum(1 for _, _, a in controls if a.split(":")[0] not in ("open", "no", "no tag (the run creates none)"))
body = (f'<div class="panel"><div class="head">enterprise-readiness · Powermail Studio · {done} of {len(controls)} controls after the fixes, 0 before</div>'
        f'<table><tr><th>Control</th><th>Before</th><th>After</th><th></th></tr>{trs}</table></div>')
ev.write(PAGES / "b5-supply-chain.html", ev.page("Is our build safe?", "enterprise-readiness · score, gaps, fixes, score again", body,
         note="The skill's checklist (references/mandatory-requirements.md), counted by the agent. Evidence: raw/20-24, raw/files/ci.yml, release.yml, SECURITY.md."))

manifest = {
    "film": "skills-release-open-source",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F2",
    "date": "2026-12-05",
    "opening": {"png": "png/b3-docs-configuration.png", "why": "the manual rendered in the docs.typo3.org theme: a public result, not a terminal"},
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/b3-docs-configuration.png", "focus": [0.324, 0.603, 0.534, 0.229], "note": "the opening picture: the rendered manual (same as beat 3)"}]},
        {"beat": 2, "ask": "Prepare the first public release.", "skill": "typo3-initial-release",
         "where": "clone of packages/webcon_forms at 7ca31e0 in ~/projects/film-runs/skills-release-open-source/",
         "commands": ["composer validate --strict", "composer normalize", "XLIFF unit diff", "phpunit Tests/Unit", "composer install"],
         "numbers": {"version": "0.1.0", "german_labels_added": 12, "unit_tests": 131, "assertions": 459, "publicly_installable": False},
         "pictures": [{"html": "pages/b2-release.html", "png": "png/b2-release.png"}]},
        {"beat": 3, "ask": "Write the documentation.", "skill": "typo3-docs",
         "where": "same clone, Documentation/", "commands": ["cat > Documentation/guides.xml", "validate_docs.sh", "render_docs.sh"],
         "numbers": {"rst_pages": 4, "render_warnings": 0, "confvals": 12},
         "pictures": [{"html": "pages/b3-docs.html", "png": "png/b3-docs.png"},
                      {"png": "png/b3-docs-configuration.png", "focus": [0.324, 0.604, 0.534, 0.228], "note": "rendered Site settings page; focus is the first confval box, read off the picture"},
                      {"png": "png/b3-docs-index.png", "focus": [0.324, 0.338, 0.534, 0.057], "note": "the manual's start page; focus is its heading"}]},
        {"beat": 4, "ask": "I found a bug in the Core.", "skill": "typo3-core-contributions",
         "where": "shallow clone of TYPO3 Core main at 1e000b27, branch bugfix/scanner-configureplugin-false-positive",
         "commands": ["runTests.sh -s unit (red)", "runTests.sh -s unit (green)", "runTests.sh -s cglGit -n", "git commit (hook adds Change-Id)", "validate-commit-message.py"],
         "numbers": {"tests": 11, "failures_without_fix": 2, "files_changed": 2, "lines_added": 37, "lines_removed": 8, "sent": False},
         "pictures": [{"html": "pages/b4-core.html", "png": "png/b4-core.png"}]},
        {"beat": 5, "ask": "Is our build safe?", "skill": "enterprise-readiness",
         "where": "same clone", "commands": ["verify-spdx-headers.sh", "verify-signed-tags.sh", "git ls-remote (action SHAs)", "actionlint"],
         "numbers": {"controls": len(controls), "before": 0, "after": done, "pinned_actions": 13},
         "pictures": [{"html": "pages/b5-supply-chain.html", "png": "png/b5-supply-chain.png"}]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print("pages:", sorted(p.name for p in PAGES.glob("*.html")), "controls done:", done)
