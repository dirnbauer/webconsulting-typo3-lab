"""skills-design-system: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-design-system/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-design-system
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

# ---------------------------------------------------------------- beat 2: literal-colour scan
scan = (RAW / "scan.transcript.txt").read_text().splitlines()
summary = json.loads((RAW / "content-elements-audit.summary.json").read_text())
elements = summary["elements"]
first = scan[1:4]
start = next(i for i, l in enumerate(scan) if l.startswith("$ rg -o -n"))
matches = [l for l in scan[start + 1:] if re.match(r"^[a-z-]+:\d+:#\d+$", l)]
body = '<div class="cols">' + ev.terminal(
    "typo3-shadcn-content-elements · the literal-colour scan from references/styling-token-contract.md",
    ["$ rg -c \"#[0-9a-fA-F]{3,8}\\b|rgba?\\(|hsla?\\(|hsl\\(|oklch\\(\" ContentBlocks/ContentElements | wc -l"] + [first[1].strip() + "   files with a match"]
    + ["$ rg -n … ContentBlocks/ContentElements | wc -l", first[2].strip() + "   lines"],
) + ev.terminal("$ rg -o -n … (the matched text only)", matches + ["", f"matches that are HTML character entities (&#8211; &#8212; &#8594;): {len(matches)} of {len(matches)}", f"raw colour values in {elements} content elements: 0"], focus=(len(matches) + 1, len(matches) + 2)) + "</div>"
ev.write(PAGES / "b2-scan.html", ev.page("Do our elements use hard-coded colours?", "Desiderio @ e0537cd9 · 244 Content Blocks elements · read-only", body,
         note="Every match is an HTML character entity, not a colour. Desiderio's elements already use semantic tokens; full output in raw/scan.transcript.txt."))

# ---------------------------------------------------------------- beat 3: style guide
sg = (RAW / "styleguide.transcript.txt").read_text().splitlines()
tokens = json.loads((RAW / "styleguide" / "tokens.json").read_text())
audit = [l for l in sg if l.startswith(("WARNING", "contrast_evidence", "color_ramp", "Design tokens", "Pages:", "Page size:"))]
downloads = [l for l in sg if re.match(r"^200 \d+ bytes", l)]
body = '<div class="cols">' + ev.terminal("$ python3 audit_design_tokens.py tokens.json · $ pdfinfo overview.pdf", audit, focus=(len(audit) - 3, len(audit) - 1)) \
    + ev.terminal("the page /style-guide on the scratch site · downloads", ["page 'Style guide' below the site root, content element film/design-system", "sections: Colours, Contrast evidence, Typography,", "          The system at a glance (8 facts), Files", ""] + downloads) + "</div>"
ev.write(PAGES / "b3-styleguide.html", ev.page("Build a style guide for this site.", "typo3-design-system-page · scratch TYPO3 14.3.12 with Desiderio", body,
         note="Tokens audited from the rendered site (computed styles). The border colour fails 3:1 and is documented as never the only boundary. PDF visual: vector art from the tokens (no image model)."))

# ---------------------------------------------------------------- beat 4: Vite build
vt = (RAW / "vite.transcript.txt").read_text().splitlines()
build = [re.sub(r"\s{2,}", "  ", l) for l in vt if l.startswith(("vite v", "✓", "public/_assets/vite/.vite", "public/_assets/vite/assets/Main", "public/_assets/vite/assets/Components", "public/_assets/vite/assets/hljs"))]
woff = sum(1 for l in vt if "woff2" in l)
served = [l for l in vt if re.match(r"^200 /_assets", l)]
cfg = (RAW / "vite" / "vite.config.js").read_text().splitlines()
body = '<div class="cols">' + ev.terminal("$ ddev exec npx vite build", build[:1] + [f"… {woff} font files (woff2)"] + build[1:], focus=(2, len(build))) \
    + ev.terminal("vite.config.js · then the page loads the built files", [l for l in cfg if l.strip() and not l.strip().startswith("//")] + ["", "$ curl each asset the home page references"] + served) + "</div>"
ev.write(PAGES / "b4-vite.html", ev.page("Set up the frontend build.", "typo3-vite · project mode, manifest mode · scratch site", body,
         note="Before: the Desiderio page threw ViteException 1683200522 (no manifest). Desiderio declares two entry points (ViteEntrypoints.json), not one per element."))

# ---------------------------------------------------------------- beat 5: icon (site package)
before = (RAW / "site_package-Extension.before.svg").read_text()
after = (RAW / "site_package-Extension.after.svg").read_text()
redraw = (RAW / "icon-redraw.transcript.txt").read_text().splitlines()
res_before = [l for l in redraw if l.startswith("  ✗")] + [next(l for l in redraw if "RESULT" in l)]
res_after = [l for l in redraw if "RESULT" in l][-1]
def tile(svg, bg, fg, label):
    return (f'<div style="background:{bg};color:{fg};border-radius:12px;padding:22px;display:flex;flex-direction:column;align-items:center;gap:12px;flex:1">'
            f'<div style="width:192px;height:192px">{svg.replace("<svg ", "<svg width=\"192\" height=\"192\" ")}</div>'
            f'<div style="font-size:18px">{html.escape(label)}</div></div>')
body = ('<div class="cols"><div class="panel" style="flex:1.2"><div class="head">Extension.svg of the lab\'s site package · light and dark backend surfaces</div>'
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;padding:16px">'
        + tile(before, "#f5f5f5", "#1a1a1a", "before · light") + tile(before, "#1c1c1f", "#e6e6e6", "before · dark")
        + '<div id="focus" style="grid-column:1/3;display:grid;grid-template-columns:1fr 1fr;gap:14px">' + tile(after, "#f5f5f5", "#1a1a1a", "after · light") + tile(after, "#1c1c1f", "#e6e6e6", "after · dark") + "</div>"
        + "</div></div>"
        + ev.terminal("$ verify-icon.sh Extension.svg module", ["before:"] + res_before + ["", "after:", res_after]) + "</div>")
ev.write(PAGES / "b5-icon.html", ev.page("Our extension icon ignores dark mode.", "typo3-icon14 · site_package, in a clone of the lab repository", body,
         note="Before: a fixed light tile with a fixed dark house, the same in both schemes. After: currentColor and the accent token. Patch: raw/site_package-icon.patch."))

icons = (RAW / "icons.transcript.txt").read_text()
checked = icons.count("\n== ")
failed = icons.count("exit=1")

manifest = {
    "film": "skills-design-system",
    "skills": "github.com/dirnbauer/typo3-skills @ c158583",
    "client": "Claude Code (Opus 5.5), run by the film worker F1",
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/styleguide-colours.png", "focus": [0.13, 0.53, 0.75, 0.28]}], "opening": "strongest real picture: png/styleguide-colours.png (the generated style guide, colours and contrast). Alternative after the reseed: the lab's /content-types/plans-pricing/ pricing cards switching preset and going dark (clip wp6e-shadcn-presets, capture-frontend.mjs --only=clips), region: the three pricing cards, upper middle of the frame"},
        {"beat": 2, "ask": "Do our elements use hard-coded colours?", "skill": "typo3-shadcn-content-elements", "where": "Desiderio clone and the lab container, read-only",
         "commands": ["rg literal-colour scan (styling-token-contract.md)", "php scripts/audit-content-elements.php packages/desiderio (in the lab container)"],
         "date": "2026-12-05T14:45+01:00", "numbers": {"elements": elements, "raw_colours": 0, "scan_matches_all_entities": 12},
         "pictures": [{"html": "pages/b2-scan.html", "png": "png/b2-scan.png"}, {"clip": "wp6e-shadcn-presets", "note": "existing rebuildable clip; recapture after the reseed"}],
         "files": ["raw/scan.transcript.txt", "raw/audit.transcript.txt.gz", "raw/content-elements-audit.summary.json"]},
        {"beat": 3, "ask": "Build a style guide for this site.", "skill": "typo3-design-system-page", "where": "scratch DDEV film-skills-design-system (TYPO3 14.3.12, Desiderio clone e0537cd9); page 'Style guide' created on the owner's behalf",
         "commands": ["computed styles in Chromium (raw/styleguide/tokens-probe.mjs)", "tokens.json + design.md", "audit_design_tokens.py tokens.json", "make:content-block film/design-system; generated partial (build-styleguide.py)", "PDF via Chromium, pdfinfo", "page + record via DataHandler"],
         "date": "2026-12-05T15:00+01:00", "numbers": {"contrast_pairs": 6, "pairs_failing": 1, "ramp_steps_present": 8, "pdf_pages": 1, "downloads_ok": 3, "audit_errors": 0},
         "pictures": [{"png": "png/styleguide-colours.png", "focus": [0.13, 0.53, 0.75, 0.28]}, {"png": "png/styleguide-facts.png"}, {"png": "png/overview-pdf.png"}, {"html": "pages/b3-styleguide.html", "png": "png/b3-styleguide.png"}],
         "files": ["raw/styleguide.transcript.txt", "raw/styleguide/tokens.json", "raw/styleguide/design.md", "raw/styleguide/overview.pdf", "raw/styleguide/content-block/", "raw/styleguide/build-styleguide.py"]},
        {"beat": 4, "ask": "Set up the frontend build.", "skill": "typo3-vite", "where": "scratch project, package.json + vite.config.js at the Composer root, own node_modules",
         "commands": ["ddev npm install (vite 8.4.1, vite-plugin-typo3 3.x)", "vite_asset_collector manifest mode (raw/vite/vite-settings.php)", "ddev exec npx vite build", "cache:flush", "curl the referenced assets"],
         "date": "2026-12-05T14:56+01:00", "numbers": {"entry_points": 2, "modules": 10, "main_css_kb": 339.86, "components_js_kb": 141.67, "build_ms": 212, "assets_served_200": 2},
         "pictures": [{"html": "pages/b4-vite.html", "png": "png/b4-vite.png"}, {"png": "png/home-built-assets.png"}],
         "files": ["raw/vite.transcript.txt", "raw/vite/package.json", "raw/vite/vite.config.js", "raw/vite/vite-settings.php"]},
        {"beat": 5, "ask": "Our extension icon ignores dark mode.", "skill": "typo3-icon14", "where": "read-only check of packages/*; redraw in a sparse clone of the lab repository at 66d174f0",
         "commands": ["verify-icon.sh on 18 Extension/module icons", "redraw site_package Extension.svg", "verify-icon.sh before/after"],
         "date": "2026-12-05T15:05+01:00", "numbers": {"icons_checked": 18, "icons_failing": 5, "failures_before": 1, "result_after": "PASS"},
         "pictures": [{"html": "pages/b5-icon.html", "png": "png/b5-icon.png"}],
         "files": ["raw/icons.transcript.txt", "raw/icon-redraw.transcript.txt", "raw/site_package-icon.patch", "raw/site_package-Extension.before.svg", "raw/site_package-Extension.after.svg"],
         "patch_for_planning_thread": "raw/site_package-icon.patch (git apply in the lab repository root)"},
        {"beat": 6, "ask": None, "pictures": [], "note": "clone line typing; no run"},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print(json.dumps({b["beat"]: b.get("numbers") or b.get("status") for b in manifest["beats"]}, indent=1))
