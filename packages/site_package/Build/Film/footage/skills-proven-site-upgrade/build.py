"""skills-proven-site-upgrade: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-proven-site-upgrade/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-proven-site-upgrade

Two runs (2026-12-05, film worker F2) of typo3-upgrade-run's harness t3u 2.1.0 on the same scratch
site, TYPO3 13.4.40 with the Introduction Package:
- the proof run (raw/proof/, scratch DDEV project film-upgrade-proof): harness fixed before anything
  was sealed (skill-patches/typo3-upgrade-run.patch), Baseline A, loop 140 behind snapshot-create,
  target content epoch, compare-all, declared changes, verdict. Its pages are b2 to b5.
- the first run (raw/ top level, film-upgrade-demo): no verdict, kept as material; its pages are
  run1-*.html (the builder of that run: raw/build-first-run.py.txt).
"""

import shutil
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent / "_tools"))
import evidence as ev  # noqa: E402
import internal  # noqa: E402

RAW = internal.raw(HERE.name)
PROOF = RAW / "proof"
PAGES = HERE / "pages"
SKILLS = "github.com/dirnbauer/typo3-skills @ c158583 with skill-patches/typo3-upgrade-run.patch"


def lines(name, base=PROOF):
    return (base / name).read_text().splitlines()


def t3u(name, base=PROOF):
    return [l.replace("[t3u] ", "") for l in lines(name, base) if l.startswith(("$", "[t3u]", "exit="))]


# ---------------------------------------------------------------- beat 2: the preflight (proof run)
report = ["$ cat .typo3-update/nodes/intake/evidence.md"] + [l for l in lines("09b-intake-evidence.md") if l.strip()]
close = t3u("09-intake-close.txt")
f0 = next(i for i, l in enumerate(report) if l.startswith("Findings and routes"))
body = '<style>pre{font-size:15px}</style><div class="cols">' \
    + ev.terminal("film-upgrade-proof · typo3-upgrade-intake, read-only: the preflight report", report, focus=(f0, len(report) - 2)) \
    + '<div class="panel" style="flex:0 0 560px">' + ev.terminal("t3u node-close intake, then what the graph offers", close)[len('<div class="panel">'):] + "</div>"
ev.write(PAGES / "b2-preflight.html", ev.page("Start the discovery for our site update", "repository, runtime, database, files, extensions, risks", body,
         note="Probe: raw/proof/09a. The graph: 72 nodes, 206 edges (raw/proof/02)."))

# ---------------------------------------------------------------- beat 3: the baseline (proof run)
first = PROOF / "first-try-render-wrote-metadata"
drift = [l.replace("[t3u] ", "") for l in lines("13-content-drift.txt", first)][:2]
rows = ["# first try: sealed, then the content no longer matched the fingerprint"] + drift \
    + ["# the first render had written image metadata: restart on the rendered database", ""] \
    + [l for l in t3u("05-discover-urls.txt") if "URLs ·" in l or l.startswith("$")] \
    + [l for l in t3u("06-selftest.txt") if l.startswith("$") or "Determinism proven" in l] \
    + [l for l in t3u("07-seal.txt") if l.startswith("$") or "sealed:" in l] \
    + [l for l in t3u("08-content-assert.txt") if l.startswith("$") or "matches the sealed" in l]
f0 = next(i for i, l in enumerate(rows) if "Determinism proven" in l)
rows.insert(f0 + 3, "") if len(rows) > f0 + 3 else None
body = ev.terminal("film-upgrade-proof · typo3-upgrade-baseline · harness with the audio fix", rows, focus=(f0, f0 + 2))
ev.write(PAGES / "b3-baseline.html", ev.page("Capture the site before we touch it", "shot twice until both match, then sealed", body,
         note="80 URLs from the page tree, 40 in pixels: 360 screenshots per capture. The first try is in raw/proof/first-try-render-wrote-metadata/."))

# ---------------------------------------------------------------- beat 4: loop 140 (proof run)
loop = lines("20-loop140.txt")
keep = []
for l in loop:
    s = l.strip()
    if l.startswith("## ") or s.startswith(("exit=", "TYPO3 CMS 14", "Unknown column", "| Add", "| Change", "[OK] No wizards", "<form>")) \
            or s.startswith(("/ ", "/de/ ", "/content-examples", "/typo3/ ")) or "No page configured" in s or "cp: " in s:
        keep.append(s if not l.startswith("## ") else l)
keep = [k[:150] for k in keep]
open_lines = [l for l in t3u("11-snapshot-create.txt") + t3u("12-loop-open.txt") if l.startswith("$") or "created" in l or " open" in l]
rows = open_lines + keep
split = next(i for i, l in enumerate(rows) if l.startswith("## iteration 2, f"))
left, right = rows[:split], rows[split:]
f0 = next(i for i, l in enumerate(right) if l.startswith("## iteration 3: checks"))
body = '<style>pre{font-size:14.5px}</style><div class="cols">' + ev.terminal("film-upgrade-proof · loop 140, rung-14 · iterations 1 and 2", left) \
    + ev.terminal("iterations 2 to 4: the 500, the site set, the checks, the cache lifetime", right, focus=(f0, len(right) - 1)) + "</div>"
ev.write(PAGES / "b4-upgrade.html", ev.page("Update this project to 14.3 in DDEV", "behind the harness's snapshot; four iterations", body,
         note="1 failed on a folder Git does not keep, rolled back; 2 met Core 14.3.12's extension:setup and the frontend 500; 3 passed; 4 restored the one-day cache lifetime. raw/proof/20-loop140.txt."))

# ---------------------------------------------------------------- beat 5: the review and the verdict (proof run)
first_cmp = [l.replace("[t3u] ", "") for l in lines("23-compare-all.txt") if l.startswith("[t3u]") and "is open" not in l]
dom = [l.replace("[t3u] ", "") for l in lines("28-compare-dom-class-rules.txt") if "DOM:" in l]
# The two footer screenshots are copied next to the pictures (png/), so the page does not reach into raw/.
for version in ("13.4.40", "14.3.12"):
    shutil.copyfile(PROOF / "evidence" / f"home-footer-{version}.png", HERE / "png" / f"b5-home-footer-{version}.png")
pair = ('<div class="panel" style="flex:0 0 900px"><div class="head">home page, desktop, the footer: 13.4.40 above, 14.3.12 below</div>'
        '<div style="padding:10px;display:flex;flex-direction:column;gap:8px">'
        '<img src="../png/b5-home-footer-13.4.40.png" style="width:876px;height:auto">'
        '<img id="focus" src="../png/b5-home-footer-14.3.12.png" style="width:876px;height:auto"></div></div>')
rows = ["$ t3u compare-all   # first, without declarations"] + first_cmp[:3] + [""] + [
    "# HTTP: max-age one day -> one year (Core 14 default):", "#   restored, config.cache_period = 86400",
    "# DOM: one cause per class, 25 class rules + 4 pages", "$ t3u compare-dom   # with the class rules"] + dom + [
    "", "# pixels: footer band +40 px, social icons reversed", "#   accepted as Bootstrap Package 16 (APR-005)"]
body = '<style>pre{font-size:17px}</style><div class="cols">' + ev.terminal("film-upgrade-proof · typo3-upgrade-closure · review", rows) + pair + "</div>"
ev.write(PAGES / "b5-review.html", ev.page("Is it done?", "every difference reviewed: restored, or declared with its cause", body,
         note="Classes, causes and decisions: raw/proof/evidence/review.md; rules: raw/proof/decisions/; acceptances: raw/proof/approvals/ (decided by the planning thread on the owner's behalf)."))

verdict_file = PROOF / "30-compare-all-final.txt"
if verdict_file.exists():
    final = [l.replace("[t3u] ", "") for l in lines("30-compare-all-final.txt") if not ("is open" in l)]
    final = [l for l in final if l.strip()][:20]
    f0 = 1
    body = '<style>pre{font-size:19px}</style>' + ev.terminal("film-upgrade-proof · Baseline A (13.4.40) against 14.3.12 · final compare-all of loop 140", final, focus=(f0, len(final) - 1))
    ev.write(PAGES / "b5-verdict.html", ev.page("Is it done?", "the harness's verdict, in its own words", body,
             note="raw/proof/29 (capture), 29b (content still matches), 30 (compare-all); declared changes: 123 rules under 6 acceptances (raw/proof/decisions, raw/proof/approvals)."))

manifest = {
    "film": "skills-proven-site-upgrade",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F2",
    "date": "2026-12-05",
    "opening": {"png": "png/b5-verdict.png", "why": "the harness's own verdict after the upgrade: the proof the film is named after"},
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"html": "pages/b5-verdict.html", "png": "png/b5-verdict.png", "note": "title over the verdict (same picture as beat 5)"}]},
        {"beat": 2, "ask": "Start the discovery for our site update.", "skill": "typo3-upgrade-intake",
         "where": "scratch DDEV project film-upgrade-proof", "commands": ["t3u init", "t3u doctor", "t3u graph-init", "t3u node-open/close intake"],
         "numbers": {"graph_nodes": 72, "graph_edges": 206, "pages": 85, "content_elements": 227, "files": 89, "ready_after_intake": 7},
         "pictures": [{"html": "pages/b2-preflight.html", "png": "png/b2-preflight.png"}]},
        {"beat": 3, "ask": "Capture the site before we touch it.", "skill": "typo3-upgrade-baseline",
         "where": "same project", "commands": ["t3u env-fingerprint/content-fingerprint --write-baseline", "t3u discover-urls --from-pages", "t3u selftest-determinism --fresh-browser", "t3u seal-baseline --id A-original", "t3u content-fingerprint --assert"],
         "numbers": {"urls": 80, "pixel_urls": 40, "screenshots": 360, "sealed_files": 961, "first_try_drift_table": "sys_file_metadata"},
         "pictures": [{"html": "pages/b3-baseline.html", "png": "png/b3-baseline.png"}]},
        {"beat": 4, "ask": "Update this project to 14.3 in DDEV.", "skill": "typo3-upgrade-migration",
         "where": "same project, loop 140", "commands": ["t3u loop-start/snapshot-create/loop-open", "step commands in raw/proof/20-loop140.txt", "t3u content-fingerprint --write-target"],
         "numbers": {"iterations": 4, "from": "13.4.40", "to": "14.3.12", "fields_added": 17, "tables_added": 2, "fields_changed": 329},
         "pictures": [{"html": "pages/b4-upgrade.html", "png": "png/b4-upgrade.png"}]},
        {"beat": 5, "ask": "Is it done?", "skill": "typo3-upgrade-closure",
         "where": "same project", "commands": ["t3u capture --label after", "t3u compare-all", "t3u approval (per difference class)", "decisions/declared-changes.json", "t3u compare-all"],
         "numbers": {}, "pictures": [{"html": "pages/b5-verdict.html", "png": "png/b5-verdict.png"}, {"html": "pages/b5-review.html", "png": "png/b5-review.png", "note": "the review: first comparison, the restored cache header, the DOM class rules, the footer pair"}]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print("pages:", sorted(p.name for p in PAGES.glob("*.html")))
