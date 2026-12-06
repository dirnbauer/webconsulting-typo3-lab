"""skills-accessibility: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-accessibility/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-accessibility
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
report = (RAW / "report.md").read_text().splitlines()
lint = (RAW / "template-lint.md").read_text()

summary = [l[2:] for l in report if l.startswith("- Scanned") or l.startswith("- Axe") or l.startswith("- Template/static")]
axe = next(l for l in report if "axe violations" in l)
custom = [l[2:] for l in report if l.startswith("- /")]
kinds = {}
for severity, rule in re.findall(r"\*\*(\w+)\*\* ([a-z-]+)", lint):
    kinds[(severity, rule)] = kinds.get((severity, rule), 0) + 1
findings = [l[2:] for l in report if l.startswith("- **")]
examples = [re.sub(r"^\*\*(\w+)\*\* packages/desiderio/", r"\1  ", f).replace(" — ", "  ") for f in findings if "ContentElements" in f or "Atom/Input" in f][:6]

body = '<div class="cols">' + ev.terminal(
    "$ npm run a11y:all   · Playwright + axe-core on 5 lab pages, then the Fluid/CSS check",
    summary + ["", axe, ""] + [f"{n:4d}  {s}  {r}" for (s, r), n in sorted(kinds.items(), key=lambda x: -x[1])],
    focus=(len(summary) + 1, len(summary) + 1),
) + ev.terminal("findings name the file and line (sample)", [e[:96] for e in examples]) + "</div>"
ev.write(PAGES / "b2-report.html", ev.page("Which template causes each finding?", "typo3-wcag22-aa-agentic · the lab, read-only · 2026-12-05 14:41", body,
         note="The home page timed out after 60 s, so 4 of 5 pages produced states. The 123 'outline: none' hits are heuristic: each needs a look for a replacement focus style."))

hitl_start = report.index("## Required human review")
hitl = [l[2:] for l in report[hitl_start + 1:] if l.startswith("- ")]
body = '<div class="cols">' + ev.terminal("report.md · Required human review (the checklist a person must do)", hitl, focus=(0, len(hitl) - 1)) \
    + ev.terminal("report.md · custom browser checks per page", custom) + "</div>"
ev.write(PAGES / "b4-checklist.html", ev.page("What can only a person check?", "typo3-wcag22-aa-agentic · from the same run", body,
         note="The checklist is generated in German (the skill's default); the patterns of typo3-a11y were not applied in this run."))

statement = (RAW / "accessibility-statement-draft.de.md").read_text().splitlines()
st = [l for l in statement[:40] if l.strip()][:16]
body = ev.terminal("accessibility-statement-draft.de.md · drafted for a scratch page, not for the lab", [l[:110] for l in st], focus=(0, 1))
ev.write(PAGES / "b5-statement.html", ev.page("Draft the accessibility statement.", "npm run a11y:statement", body,
         note="Draft only. It repeats 'vereinbar' in the status sentence and lists a manual spot check from the config's default text that this run did not do."))

# ---------------------------------------------------------------- beat 3: focus fix
import gzip
before = json.load(gzip.open(RAW / "focus" / "before.json.gz"))
after = json.load(gzip.open(RAW / "focus" / "after.json.gz"))
pick = lambda rows, block: next(x for x in rows if x["block"] == block)
rows = []
for block, label in (("textmedia__media-wrapper", "text & media: Show image in full size"), ("product-gallery__stage", "product gallery: Show image in full size")):
    b, a = pick(before, block), pick(after, block)
    rows.append(f"<tr><td>{label}</td><td class='num'>{b['changedPx']} px · {b['maxContrast']}:1</td><td class='num'>{a['changedPx']} px · {a['maxContrast']}:1</td></tr>")
patch = (RAW / "desiderio-lightbox-focus.patch").read_text().splitlines()
plines = [l for l in patch if l.startswith(("+", "-")) and not l.startswith(("+++", "---"))]
body = ('<div class="cols"><div class="panel" style="flex:1.3"><div class="head">keyboard focus on the lightbox button · before | after (same crop)</div>'
        '<div style="display:flex;gap:12px;padding:12px"><figure style="margin:0;flex:1"><img src="../png/before-textmedia-crop.png" style="width:100%;border:1px solid #d9dde3"><figcaption style="font-size:18px">before: focused, nothing visible</figcaption></figure>'
        '<figure id="focus" style="margin:0;flex:1"><img src="../png/after-textmedia-crop.png" style="width:100%;border:1px solid #d9dde3"><figcaption style="font-size:18px">after: a 3 px ring inside the button</figcaption></figure></div>'
        f'<table><tr><th>Target</th><th>Before</th><th>After</th></tr>{"".join(rows)}</table></div>'
        + ev.terminal("16-lightbox.css (Desiderio)", plines) + "</div>")
ev.write(PAGES / "b3-focus.html", ev.page("Fix the missing focus styles.", "typo3-accessibility · Desiderio clone e0537cd9 on a scratch site", body,
         note=f"Keyboard check (Tab) of {len(before)} focus targets on 7 element pages. Fixed: the lightbox button (outline clipped by overflow: hidden). Also without visible focus, not fixed here: the feature-tabs panel."))

numbers = {"pages": 5, "pages_with_results": 4, "states": int(re.search(r"(\d+)", summary[1]).group(1)), "axe_violations": 0, "template_findings": sum(kinds.values()),
           "outline_none": kinds.get(("serious", "scss-focus-outline-none"), 0), "placeholder_only_inputs": kinds.get(("warning", "fluid-placeholder-only-input"), 0)}
manifest = {
    "film": "skills-accessibility",
    "skills": "github.com/dirnbauer/typo3-skills @ c158583",
    "client": "Claude Code (Opus 5.5), run by the film worker F1",
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/after-textmedia-focused.png", "focus": [0.51, 0.16, 0.39, 0.44]}], "opening": "strongest real picture: png/after-textmedia-focused.png (the visible focus ring after the fix)"},
        {"beat": 2, "ask": "Which template causes each finding?", "skill": "typo3-wcag22-aa-agentic", "where": "the lab frontend, read-only; tooling scaffolded into a scratch folder",
         "commands": ["./Skills.sh scaffold --project <scratch>", "npm install", "bash scripts/run-a11y.sh", "npm run a11y:report", "npm run a11y:statement"],
         "date": "2026-12-05T14:41+01:00", "numbers": numbers, "pictures": [{"html": "pages/b2-report.html", "png": "png/b2-report.png"}],
         "files": ["raw/report.md", "raw/report.json.gz", "raw/template-lint.md", "raw/open-issues.yml.gz", "raw/url-inventory.json", "raw/a11y.config.yml", "raw/scan.log", "raw/run-notes.txt"]},
        {"beat": 3, "ask": "Fix the missing focus styles.", "skill": "typo3-accessibility", "where": "scratch DDEV film-skills-design-system with a Desiderio clone; 99 element pages from desiderio:styleguide:seed",
         "commands": ["desiderio:styleguide:seed --parent=3 --allow-production", "focus-measure.mjs (Tab through 7 pages, pixel change and contrast per target)", "look.mjs on the candidates", "edit 16-lightbox.css; node Build/Scripts/build-desiderio-css.mjs; npx vite build; cache:flush", "measure again"],
         "date": "2026-12-05T15:00+01:00", "numbers": {"focus_targets_checked": 223, "invisible_before": 2, "contrast_after": 5.21, "outline_none_without_replacement": 0},
         "pictures": [{"html": "pages/b3-focus.html", "png": "png/b3-focus.png"}, {"png": "png/before-textmedia-focused.png", "focus": [0.51, 0.16, 0.39, 0.44]}, {"png": "png/after-textmedia-focused.png", "focus": [0.51, 0.16, 0.39, 0.44]}],
         "files": ["raw/desiderio-lightbox-focus.patch", "raw/focus-fix.transcript.txt", "raw/focus-seed.transcript.txt", "raw/focus/"],
         "patch_for_planning_thread": "raw/desiderio-lightbox-focus.patch (git apply in packages/desiderio, then build-desiderio-css.mjs)"},
        {"beat": 4, "ask": "What can only a person check?", "skill": "typo3-wcag22-aa-agentic / typo3-a11y", "pictures": [{"html": "pages/b4-checklist.html", "png": "png/b4-checklist.png"}],
         "status": "checklist real; the accessible patterns of typo3-a11y were not applied"},
        {"beat": 5, "ask": "Draft the accessibility statement.", "skill": "typo3-wcag22-aa-agentic", "pictures": [{"html": "pages/b5-statement.html", "png": "png/b5-statement.png"}],
         "files": ["raw/accessibility-statement-draft.de.md"]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print(json.dumps(numbers, indent=1))
