"""skills-editor-experience: manifest (and one answer page) from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-editor-experience/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-editor-experience

The backend screenshots in png/ were taken on the scratch project film-skills-editor-experience
(Playwright, 1536 x 864 at 1.25, light, en-GB) and cannot be re-taken: the project was removed.
"""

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
ws = (RAW / "ws.transcript.txt").read_text().splitlines()
keep = [l for l in ws if l.startswith("$ ddev exec vendor/bin/typo3 workspace:autopublish") or "Published" in l
        or re.match(r"^\d+\t", l) or l.startswith("uid\t") or l.startswith("Launch day") or l.startswith("Editors type") or l.startswith("# ")]
keep = [re.sub(r"\t+", "  ", l) for l in keep if "ddev exec php scripts/dh.php" not in l][:22]
body = ev.terminal("workspace Launch · edited by the editor, set to 'Ready to publish', published at the launch date", keep,
                   focus=(next(i for i, l in enumerate(keep) if "Published" in l), len(keep) - 1))
ev.write(PAGES / "b3-workspace.html", ev.page("Prepare content for a launch date.", "typo3-workspaces · scratch TYPO3 14.3.12", body,
         note="The command is the one a Scheduler task runs; no cron was set up. Traps the skill names (files are not versioned, preview links expire) were not hit in this run."))

manifest = {
    "film": "skills-editor-experience",
    "skills": "github.com/dirnbauer/typo3-skills @ c158583",
    "client": "Claude Code (Opus 5.5), run by the film worker F1",
    "scratch": "DDEV project film-skills-editor-experience, TYPO3 14.3.12, visual-editor 1.12.0, workspaces 14.3.12, records-list-types 2.0.3 (VCS), news 14.1.3; created and removed 2026-12-05",
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/ve-saved.png", "focus": [0.31, 0.34, 0.42, 0.08]}], "opening": "strongest real picture: png/ve-saved.png (the editor's headline on the page, \"1 change saved\"). No lab frontend picture needed"},
        {"beat": 2, "ask": "Editors want to type on the page.", "skill": "typo3-visual-editor", "where": "scratch project, non-admin editor",
         "commands": ["page.10.20 CONTENT -> PAGEVIEW + page-content + f:render.contentArea", "grant web_edit and Live workspace to the Editor group (DataHandler)", "editor: click headline, type, Save (Playwright)"],
         "date": "2026-12-05T14:21+01:00", "numbers": {"changes_saved": 1, "saved_by": "editor (non-admin)"},
         "pictures": [{"png": "png/ve-open.png", "focus": [0.31, 0.34, 0.42, 0.08]}, {"png": "png/ve-saved.png", "focus": [0.31, 0.34, 0.42, 0.08]}],
         "files": ["raw/ve.transcript.txt", "raw/visual-editor.diff", "raw/setup.typoscript"]},
        {"beat": 3, "ask": "Prepare content for a launch date.", "skill": "typo3-workspaces", "where": "scratch project",
         "commands": ["sys_workspace 'Launch' with publish_time (DataHandler)", "editor edits in the workspace (Visual Editor, autosave)", "setStage -10 (DataHandler)", "workspace:autopublish after the launch date"],
         "date": "2026-12-05T14:22-14:26+01:00", "numbers": {"workspaces_published": 1, "records_changed": 1},
         "pictures": [{"png": "png/ws-edit.png", "focus": [0.31, 0.36, 0.53, 0.06]}, {"png": "png/ws-publish-module.png", "focus": [0.37, 0.55, 0.61, 0.08]},
                      {"html": "pages/b3-workspace.html", "png": "png/b3-workspace.png"}],
         "files": ["raw/ws.transcript.txt"]},
        {"beat": 4, "ask": "The Records module is a plain table.", "skill": "typo3-records-list-types", "where": "scratch project",
         "commands": ["composer require webconsulting/records-list-types (VCS entry, as the skill says)", "page.tsconfig: viewMode + gridView + custom type timeline"],
         "numbers": {"views_working": ["grid", "compact", "teaser"], "custom_timeline_shown": False},
         "pictures": [{"png": "png/records-list.png"}, {"png": "png/records-grid.png", "focus": [0.37, 0.4, 0.6, 0.55]}, {"png": "png/records-compact.png"}, {"png": "png/records-teaser.png"}],
         "files": ["raw/records.transcript.txt", "raw/film_site/Configuration/page.tsconfig", "raw/film_site/Resources/Private/Backend/Templates/TimelineView.html"],
         "status": "built-in views real; the custom Timeline from the skill's quick start was not offered by the module (cause not found)"},
        {"beat": 5, "ask": "Add a timestamp button to our editor.", "skill": "typo3-ckeditor5", "where": "scratch project",
         "commands": ["RTE preset Film.yaml + JavaScriptModules.php + timestamp.js", "composer dump-autoload + asset:publish", "verify-ckeditor5.sh: 0 errors", "editor: Timestamp button, Save"],
         "numbers": {"verify_errors": 0, "verify_warnings": 2},
         "pictures": [{"png": "png/rte-timestamp.png", "focus": [0.17, 0.57, 0.81, 0.1]}],
         "files": ["raw/rte.transcript.txt", "raw/records-rte.diff", "raw/film_site/Configuration/RTE/Film.yaml", "raw/film_site/Resources/Public/JavaScript/ckeditor/timestamp.js"],
         "status": "decided 2026-12-05: the timestamp button and the new line"},
        {"beat": 6, "ask": None, "pictures": [], "note": "clone line typing; no run"},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print(json.dumps({b["beat"]: b.get("numbers") for b in manifest["beats"]}, indent=1, default=str))
