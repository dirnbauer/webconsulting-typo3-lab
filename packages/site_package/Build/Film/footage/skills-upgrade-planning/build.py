"""skills-upgrade-planning: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-upgrade-planning/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-upgrade-planning

The runs (2026-12-05, film worker F2) on the scratch DDEV project film-upgrade-demo: TYPO3 13.4.40
with the Introduction Package 4.7.0 and four content changes, upgraded to 14.3.12. raw/scripts/
holds the estimate script and the final version of the step runner (rung14.sh); the step runner
changed between attempts, as each attempt's transcript shows.
"""

import html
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


# ---------------------------------------------------------------- beat 2: the estimate
est = lines("04-phase5-6-estimate.txt")
rows = [l for l in est if l.strip()]
body = ev.terminal("film-upgrade-demo · TYPO3 13.4.40 → 14.3 · typo3-upgrade-effort-model, phases 1 to 6", rows, focus=(1, len(rows) - 2))
ev.write(PAGES / "b2-estimate.html", ev.page("How long will the upgrade to 14 take?", "one row per extension: category, risk, hours", body,
         note="Inputs: composer.lock (2 extensions, 27 system extensions), Packagist constraints, no custom code (raw/01-03). Calibration-free: the model has no team history here."))

# ---------------------------------------------------------------- beat 3: the project moved
a6 = lines("17-rung14-attempt6.txt")
schema = [l.strip() for l in a6 if l.strip().startswith(("| Add", "| Change"))]
wizards = [l.strip() for l in a6 if "Successfully ran wizard" in l]
rows = ["# site configuration and TypoScript (on 13.4, raw/16)",
        "$ printf 'dependencies:\\n  - bootstrap-package/full\\n' >> config/sites/introduction/config.yaml",
        "$ UPDATE sys_template SET include_static_file = '', clear = 0 WHERE uid = 3",
        "# content: the contact form's definition out of EXT:introduction (raw/12)",
        first("12-form-definition-migration.txt", "$ cp "),
        "# Composer and the database (attempt 6, raw/17)",
        first("17-rung14-attempt6.txt", "Lock file operations")] + [l for l in a6 if "Upgrading typo3fluid" in l or "Removing typo3/cms-introduction" in l or "Upgrading bk2k" in l] \
    + ["$ typo3 database:updateschema '*.add,*.change'"] + schema + ["$ typo3 upgrade:run"] + wizards + [first("17-rung14-attempt6.txt", "No wizards available")]
rows = [r.strip() if not r.startswith("$") else r for r in rows]
f0 = next(i for i, l in enumerate(rows) if l.startswith("$ typo3 database:updateschema"))
rows.insert(len(rows), "")
body = ev.terminal("film-upgrade-demo · typo3-project-upgrade and the rung-14 node", rows, focus=(f0, len(rows) - 2))
ev.write(PAGES / "b3-project.html", ev.page("Move the project to the new LTS", "site configuration, TypoScript, content, Composer, database", body,
         note="Templates: none of the project's own (Bootstrap Package 16 brings its own). Docker: DDEV unchanged (PHP 8.3, MariaDB 10.11)."))

# ---------------------------------------------------------------- beat 4: rollback points
attempts = [
    ("1", "10-rung14-attempt1.txt", "affected by security advisories", "composer require -W refused every 14.3 release; the message blamed advisories that end below 14.3.12", "edit the constraints, then composer update -W"),
    ("2", "11-rung14-attempt2.txt", "update [--with WITH]", "composer update crashed half-way; the rollback left 14.3 code over the 13.4 database", "two passes; vendor/ removed and Mutagen synced in every rollback"),
    ("3", "13-rung14-attempt3.txt", "Unknown column 'user_settings'", "extension:setup logs in the CLI user before it migrates the schema", "schema first, with typo3-console"),
    ("4", "14-rung14-attempt4.txt", "500", "wizards done, frontend 500", "the error goes into the transcript"),
    ("5", "15-rung14-attempt5.txt", "No page configured for type=0", "No page configured for type=0: the old static include is gone in Bootstrap Package 16", "site set instead of the static include, on 13.4 first"),
    ("6", "17-rung14-attempt6.txt", "checks passed", "TYPO3 14.3.12, every check 200", ""),
]
trs = []
for n, name, needle, what, fix in attempts:
    took = next(l for l in lines(name) if l.startswith("[attempt"))
    secs = took.split(" after ")[1].rstrip("]")
    passed = "passed" in took
    pill = f'<span class="pill {"ok" if passed else "bad"}">{"passed" if passed else "rolled back"}</span>'
    focus = ' id="focus"' if n == "5" else ""
    trs.append(f"<tr{focus}><td class=\"num\">{n}</td><td>{html.escape(what)}</td><td>{pill}</td><td class=\"num\">{secs}</td><td>{html.escape(fix)}</td></tr>")
body = ('<div class="panel"><div class="head">film-upgrade-demo · typo3-upgrade-migration, node rung-14 · each attempt behind a Git anchor and a DDEV snapshot</div>'
        '<table><tr><th>#</th><th>What happened</th><th></th><th>Took</th><th>What the next attempt changed</th></tr>' + "".join(trs) + "</table></div>")
ev.write(PAGES / "b4-rollback.html", ev.page("Run the next migration step", "a failed attempt is rolled back in under a minute", body,
         note="Times from each transcript's last line (raw/10-17). Attempt 2's rollback was finished by hand in two more steps (raw/11b, 11c): 21 s that failed, 38 s that worked."))

# ---------------------------------------------------------------- beat 5: retrospective
retro_file = RAW / "20-retrospective.txt"
if retro_file.exists():
    retro = retro_file.read_text().splitlines()
    f0 = next((i for i, l in enumerate(retro) if l.startswith("# stopped at")), 0)
    body = ev.terminal("film-upgrade-demo/.typo3-update · typo3-upgrade-retrospective, read-only", retro, focus=(f0, min(f0 + 3, len(retro) - 1)))
    ev.write(PAGES / "b5-retrospective.html", ev.page("Where did this run stop?", "done, open, wrong: from the run's own state and journal", body,
             note="State: .typo3-update/state.json and journal.jsonl of the run of 2026-12-05 (raw/20-retrospective.txt)."))

manifest = {
    "film": "skills-upgrade-planning",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F2",
    "date": "2026-12-05",
    "opening": {"png": "png/b4-rollback.png", "why": "six attempts, five rolled back in under a minute, the sixth passing: the plan surviving reality"},
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"html": "pages/b4-rollback.html", "png": "png/b4-rollback.png", "note": "the opening picture: the six attempts (same as beat 4)"}]},
        {"beat": 2, "ask": "How long will the upgrade to 14 take?", "skill": "typo3-upgrade-effort-model",
         "where": "scratch DDEV project film-upgrade-demo (TYPO3 13.4.40)", "commands": ["composer show / jq composer.lock", "composer show -a", "composer why-not typo3/cms-core 14.3.12", "python3 scripts/estimate.py"],
         "numbers": {"extensions": 2, "system_extensions": 27, "hours_low": 2.5, "hours_high": 9, "multipliers_applied": 0},
         "pictures": [{"html": "pages/b2-estimate.html", "png": "png/b2-estimate.png"}]},
        {"beat": 3, "ask": "Move the project to the new LTS.", "skill": "typo3-project-upgrade",
         "where": "same project", "commands": ["site set dependency", "sys_template static include removed", "form definition moved", "composer update -W", "database:updateschema", "extension:setup", "upgrade:run"],
         "numbers": {"fields_added": 17, "tables_added": 2, "fields_changed": 329, "wizards_run": 4},
         "pictures": [{"html": "pages/b3-project.html", "png": "png/b3-project.png"}]},
        {"beat": 4, "ask": "Run the next migration step.", "skill": "typo3-upgrade-migration",
         "where": "same project, node rung-14", "commands": ["scripts/rung14.sh attempt1 … attempt6"],
         "numbers": {"attempts": 6, "rolled_back": 5, "rollback_seconds_min": 31, "rollback_seconds_max": 42, "passing_attempt_seconds": 29},
         "pictures": [{"html": "pages/b4-rollback.html", "png": "png/b4-rollback.png"}]},
        {"beat": 5, "ask": "Where did this run stop?", "skill": "typo3-upgrade-retrospective",
         "where": "film-upgrade-demo/.typo3-update (read-only)", "commands": ["t3u graph-status", "t3u status", "git log"],
         "numbers": {}, "pictures": [{"html": "pages/b5-retrospective.html", "png": "png/b5-retrospective.png"}]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print("pages:", sorted(p.name for p in PAGES.glob("*.html")))
