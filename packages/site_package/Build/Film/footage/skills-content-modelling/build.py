"""skills-content-modelling: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-content-modelling/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-content-modelling

Backend screenshots (png/*.png without "html") were taken on the scratch project
film-skills-content-modelling with Playwright (1536 x 864 at 1.25, light, en-GB) and cannot be
re-taken: the project was removed. Their focus rectangles are set here by hand.
"""

import html
import json
import re
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent / "_tools"))
import evidence as ev  # noqa: E402
import internal  # noqa: E402

RAW = internal.raw(HERE.name)
PAGES = HERE / "pages"

# ---------------------------------------------------------------- beat 2: the teaser content block
config = (RAW / "teaser-content-block" / "config.yaml").read_text().splitlines()
teaser = (RAW / "teaser.transcript.txt").read_text().splitlines()
make = [l for l in teaser[1:4]]
columns = [l for l in teaser if l.startswith("film_teaser_")]
body = '<div class="cols">' + ev.terminal(
    "ContentBlocks/ContentElements/teaser/config.yaml · the whole content type", config, focus=(8, len(config) - 1)
) + ev.terminal(
    "terminal · scratch TYPO3 14.3.12, Content Blocks 2.4",
    make + ["", "$ ddev exec vendor/bin/typo3 extension:setup --extension=film_site", ' [OK] Extension(s) "film_site" successfully set up.', "",
            "$ ddev mysql -N -e \"SHOW COLUMNS FROM tt_content LIKE 'film_teaser%'\""] + [re.sub(r"\t+", "  ", c).strip() for c in columns],
) + "</div>"
ev.write(PAGES / "b2-config.html", ev.page("A teaser: headline, image and link.", "typo3-content-blocks · make:content-block, then one config.yaml", body,
         note="Full transcript: raw/teaser.transcript.txt (includes the asset:publish fix the new extension needed)."))

# ---------------------------------------------------------------- beat 3: 576 pages from a spreadsheet
imp = (RAW / "import.transcript.txt").read_text().splitlines()
csv_lines = (RAW / "cities.csv").read_text().splitlines()
start = next(i for i, l in enumerate(imp) if l.startswith("$ ddev exec php scripts/import-pages.php"))
run = imp[start:start + 9]
check = [l.strip() for l in imp if "records from 25 tables" in l or "had 1 added indexes" in l]
check = [re.sub(r"^.*?\[WARNING\]", "[WARNING]", l) for l in check]
counts = next(l for l in imp if re.match(r"^\d+\t\d+$", l)).split("\t")
body = '<div class="cols">' + ev.terminal(
    "cities.csv · the spreadsheet (490 rows)", csv_lines[:9] + [("gap", len(csv_lines) - 9)]
) + ev.terminal(
    "DataHandler import · reference index check",
    run + ["", "$ ddev exec vendor/bin/typo3 referenceindex:update --check"] + check
    + ["", f"pages: {counts[0]}, without a parent: {counts[1]}"],
    focus=(len(run) - 1, len(run) - 1),
) + "</div>"
ev.write(PAGES / "b3-import.html", ev.page("Build a page tree from this spreadsheet.", "typo3-datahandler · scratch TYPO3 14.3.12", body,
         note="The 3 index updates belong to setup and the uploaded image (be_users:2, sys_file:1, sys_file_metadata:1); the pages table needed none. Data: GeoNames, CC BY 4.0."))

# ---------------------------------------------------------------- beat 4: labels
labels_diff = (RAW / "labels.diff").read_text().splitlines()
lab = (RAW / "labels.transcript.txt").read_text().splitlines()
gen = lab[lab.index(next(l for l in lab if "language:generate" in l)): ]
gen_units = [l for l in gen[:30] if "trans-unit id" in l or "<source>" in l][:10]
checks = [l for l in lab if ("duplicate ids:" in l or l.endswith(" parses")) and not l.startswith("$")]
checks = [l.replace("packages/film_site/ContentBlocks/ContentElements/teaser/language/", "") for l in checks]
body = '<div class="cols">' + ev.terminal(
    "$ content-blocks:language:generate film/teaser --print · the keys, with field names as text",
    gen_units,
) + ev.terminal("labels.xlf, now XLIFF 2.0 (and de.labels.xlf) · checks", [l for l in labels_diff if l.startswith("+") and "unit id" in l]
                 + ["", "# duplicate unit ids per file (grep | sort | uniq -d)"] + [l for l in checks if "duplicate" in l] + ["# parsed with PHP DOMDocument (no xmllint in the container)"] + [l for l in checks if "parses" in l],
                 focus=(0, 4)) + "</div>"
ev.write(PAGES / "b4-labels.html", ev.page("Editors see raw field names.", "typo3-translations · the teaser's labels", body,
         note="Before and after on screen: png/labels-before.png, png/labels-after.png. Diff: raw/labels.diff."))

# ---------------------------------------------------------------- beat 5: news tags
real = (RAW / "news-tags-real-run.txt").read_text().splitlines()
dist_start = next(i for i, l in enumerate(real) if "total news" in l)
dist = [l.strip() for l in real[dist_start:dist_start + 9]]
tagged_line = next(l.strip() for l in real if "Tagged" in l)
pop_start = next(i for i, l in enumerate(real) if "Per-tag popularity" in l)
pop = [l for l in real[pop_start:] if re.match(r"^\s+\S.*\s\d+\s*$", l)]
top = [re.sub(r"\s{2,}", "  ", l.strip()) for l in pop[:8]]
news = (RAW / "news.transcript.txt").read_text().splitlines()
verify = next(l for l in reversed(news) if re.match(r"^\d+\t\d+\t\d+\t\d+\t\d+$", l)).split("\t")
body = '<div class="cols">' + ev.terminal(
    "$ ddev exec vendor/bin/typo3 filmsite:news:assign-tags --reset --force",
    [re.sub(r"\s{2,}", "  ", l) for l in dist] + ["", tagged_line, "", "most used tags (news)"] + top,
    focus=(len(dist) + 1, len(dist) + 1),
) + ev.terminal(
    "verify (SQL)", [f"tags: {verify[0]}", f"tags without slug: {verify[1]}", f"tag links (MM rows): {verify[2]}",
                     f"news whose tag counter is wrong: {verify[3]}", f"news with at least one tag: {verify[4]} of {dist[0].split()[-1]}",
                     "", "$ ddev exec vendor/bin/typo3 referenceindex:update", next(l.strip() for l in news if "records from 25 tables" in l and "1254" in l)],
) + "</div>"
ev.write(PAGES / "b5-tags.html", ev.page("Tag our news archive.", "typo3-news-tags · 1,255 news (the TYPO3 Core changelog 12.0–14.3)", body,
         note="Catalogue of 55 single-concept tags from a frequency analysis; two dry runs (raw/news.transcript.txt). 3 tags stay under 1 % coverage (Testing, Webhooks, CSP)."))

numbers_b5 = {"news": int(dist[0].split()[-1]), "tagged": int(verify[4]), "tags": int(verify[0]), "tag_links": int(verify[2]),
              "median": int(dist[3].split()[-1]), "p25": int(dist[2].split()[-1]), "unmatched": int(dist[7].split()[-1])}

manifest = {
    "film": "skills-content-modelling",
    "skills": "github.com/dirnbauer/typo3-skills @ c158583",
    "client": "Claude Code (Opus 5.5), run by the film worker F1",
    "scratch": "DDEV project film-skills-content-modelling, TYPO3 14.3.12, friendsoftypo3/content-blocks 2.4, georgringer/news 14.1; created and removed 2026-12-05",
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/page-module.png", "focus": [0.39, 0.47, 0.57, 0.35], "note": "the saved Teaser in the page module, title over it"}], "opening": "strongest real picture: png/page-module.png (the new Teaser, saved, in the page module); second: png/pagetree.png. No lab frontend picture needed"},
        {"beat": 2, "ask": "A teaser: headline, image and link.", "skill": "typo3-content-blocks", "where": "scratch project",
         "commands": ["make:content-block --content-type=content-element --vendor=film --name=teaser --title=Teaser --extension=film_site -n", "edit config.yaml", "cache:flush -g system", "extension:setup --extension=film_site", "asset:publish", "content-blocks:generate:backend-preview film/teaser --force", "backend: wizard, fill, upload, Save (Playwright)"],
         "date": "2026-12-05T14:02+01:00", "numbers": {"config_files": 1, "new_columns": len(columns)},
         "pictures": [{"html": "pages/b2-config.html", "png": "png/b2-config.png"},
                      {"png": "png/wizard-open.png", "focus": [0.34, 0.28, 0.24, 0.07]},
                      {"png": "png/form-filled.png", "focus": [0.36, 0.48, 0.62, 0.3]},
                      {"png": "png/page-module.png", "focus": [0.39, 0.47, 0.57, 0.35]}],
         "files": ["raw/teaser.transcript.txt", "raw/teaser-content-block/"]},
        {"beat": 3, "ask": "Build a page tree from this spreadsheet.", "skill": "typo3-datahandler", "where": "scratch project",
         "commands": ["ddev exec php scripts/import-pages.php cities.csv 1", "referenceindex:update --check"], "date": "2026-12-05T14:07+01:00",
         "numbers": {"rows": len(csv_lines) - 1, "pages": int(counts[0]), "datahandler_errors": 0, "stale_page_references": 0, "stale_other_references": 3},
         "pictures": [{"html": "pages/b3-import.html", "png": "png/b3-import.png"}, {"png": "png/pagetree.png", "focus": [0.16, 0.19, 0.19, 0.6]}],
         "files": ["raw/import.transcript.txt", "raw/import-pages.php", "raw/cities.csv", "raw/SOURCES.txt"]},
        {"beat": 4, "ask": "Editors see raw field names.", "skill": "typo3-translations", "where": "scratch project",
         "commands": ["content-blocks:language:generate film/teaser --print", "write labels.xlf (XLIFF 2.0) and de.labels.xlf", "duplicate-id check", "DOMDocument parse", "cache:flush"],
         "date": "2026-12-05T14:06+01:00", "numbers": {"raw_names_before": 3, "labels_added": 4, "languages": 2, "duplicate_ids": 0},
         "pictures": [{"png": "png/labels-before.png", "focus": [0.17, 0.54, 0.33, 0.4]}, {"png": "png/labels-after.png", "focus": [0.17, 0.54, 0.33, 0.4]},
                      {"html": "pages/b4-labels.html", "png": "png/b4-labels.png"}],
         "files": ["raw/labels.transcript.txt", "raw/labels.diff"]},
        {"beat": 5, "ask": "Tag our news archive.", "skill": "typo3-news-tags", "where": "scratch project (corpus: TYPO3 Core changelog as news)",
         "commands": ["ddev exec php scripts/import-news.php changelog-news.json", "frequency analysis", "filmsite:news:assign-tags --dry-run --limit=300 (twice)", "filmsite:news:assign-tags --reset --force", "referenceindex:update", "cache:flush"],
         "date": "2026-12-05T14:10+01:00", "numbers": numbers_b5,
         "pictures": [{"html": "pages/b5-tags.html", "png": "png/b5-tags.png"}, {"png": "png/news-tags.png", "focus": [0.17, 0.52, 0.37, 0.4]}],
         "files": ["raw/news.transcript.txt", "raw/news-tags-real-run.txt", "raw/NewsThematicTags.php", "raw/AssignNewsTagsCommand.from-example.diff", "raw/import-news.php"]},
        {"beat": 6, "ask": None, "pictures": [], "note": "clone line typing; no run"},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print(json.dumps({b["beat"]: b.get("numbers") for b in manifest["beats"]}, indent=1))
