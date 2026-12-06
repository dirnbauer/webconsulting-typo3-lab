"""skills-v14-development: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-v14-development/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-v14-development

The runs (2026-12-05, film worker F2): a scratch extension film_v14_demo with DDEV from the
typo3-ddev skill's templates (scratch project film-skills-v14-development, TYPO3 14.3.12 in
/var/www/html/v14). png/b4-*.png and png/b5-*.png are screenshots of that instance, taken with
~/projects/film-runs/_skills-f2/capture/site-shots.mjs (1920 x 1080, light); their focus was
measured there and is kept in this script.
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


# ---------------------------------------------------------------- beat 2: controller, checked against the installed source
controller = lines("code/RecentPagesController.php")
start = next(i for i, l in enumerate(controller) if l.startswith("#[AsController]"))
code = controller[start:start + 36]
lookup = lines("51-api-lookup.txt")
keep = []
for i, l in enumerate(lookup):
    if l.startswith("$ grep") and any(k in l for k in ("AsController", "ModuleTemplateFactory", "assignMultiple", "loadJavaScriptModule", "createNamedParameter", "PARAM_INT\"")):
        keep.append(l)
        j = i + 1
        while j < len(lookup) and not lookup[j].startswith("$") and not lookup[j].endswith(".js"):
            keep.append(lookup[j].strip())
            j += 1
keep = [k for k in keep if k][:20]
body = '<div class="cols">' + ev.terminal("Classes/Controller/RecentPagesController.php", code) \
    + ev.terminal("ddev exec grep … vendor/typo3   # the installed 14.3.12 source", keep, focus=(0, len(keep) - 1)) + "</div>"
ev.write(PAGES / "b2-controller.html", ev.page("Write a backend controller", "typo3-v14-reference · every API checked in the installed source first", body,
         note="Module registration, Fluid template and Lit element: raw/code/. Lookups: raw/51-api-lookup.txt."))

# ---------------------------------------------------------------- beat 3: TypoScript lookup
upd = lines("56-typoscript-update-anonymous.txt")
look = lines("57-lookup-page-title.txt")
cfg = look.index("--- toplevelobjects/config.md (grep match) ---")
section = look[cfg + 1:]
def block(name, n):
    i = section.index("### " + name)
    return [l for l in section[i:i + n] if l.strip() and not l.startswith("|-")]
rows = ["$ scripts/lookup.sh --update   # gh not logged in: anonymous HTTPS clone of the 14.3 docs"] \
    + [l for l in upd if l.startswith("Update complete")] \
    + [look[0]] + look[1:3] + [l for l in look if l.startswith("--- ")][:9] + ["# each header is followed by its section; from toplevelobjects/config.md:"] \
    + block("pageTitle", 8) + block("pageTitleProviders", 6)[:5]
f0 = rows.index("### pageTitle")
body = '<style>pre{font-size:17px}</style>' + ev.terminal("film_v14_demo · typo3-typoscript-ref, TYPO3 14 / docs 14.3, local cache", rows, focus=(f0, len(rows) - 1))
ev.write(PAGES / "b3-typoscript.html", ev.page("Which TypoScript key sets the page title?", "looked up locally, in the reference of the version you run", body,
         note="The cache: 168 TypoScript, 87 Fluid, 183 ViewHelper pages fetched anonymously (raw/56). Full output raw/57, raw/58. The first run without the fallback found nothing (raw/52-53)."))

# ---------------------------------------------------------------- beat 5: DDEV starting, TYPO3 answering
run = lines("60-clean-fixed-skill.raw.txt")
pick = [l for l in run if l.startswith(("$ ", "[", "exit=", "TYPO3 CMS")) or l.strip() in ("200", "404") or "Congratulations" in l or l.startswith("| film_v14_demo")]
pick = [p for p in pick if not p.startswith("[3")]
f0 = next(i for i, l in enumerate(pick) if "typo3/login" in l)
pick.insert(f0 + 2, "")
body = ev.terminal("film_v14_demo · a clean scratch project, .ddev from the fixed typo3-ddev skill", pick, focus=(f0, f0 + 1))
ev.write(PAGES / "b5-ddev.html", ev.page("Start a TYPO3 14 for this", "typo3-ddev · ddev start, ddev install-v14", body,
         note="With the skill as it will be released (~/projects/film-runs/skill-patches/typo3-ddev.patch). As shipped before, install-v14 failed 7 times (raw/49*)."))

SHOT_FOCUS = {"b4-module-filtered": [0.368, 0.3, 0.617, 0.433], "b4-module": [0.368, 0.3, 0.617, 0.632]}
manifest = {
    "film": "skills-v14-development",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F2",
    "date": "2026-12-05",
    "opening": {"png": "png/b4-module-filtered.png", "why": "the running TYPO3 14.3.12 backend with the new module and its Lit filter: the only full product screenshot of the six"},
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/b4-module-filtered.png", "focus": [0.368, 0.3, 0.617, 0.433], "note": "the opening picture: the module in the running backend (same as beat 4)"}]},
        {"beat": 2, "ask": "Write a backend controller.", "skill": "typo3-v14-reference",
         "where": "scratch extension film_v14_demo; lookups in the scratch DDEV project's /var/www/html/v14/vendor/typo3",
         "commands": ["ddev exec grep … (raw/51-api-lookup.txt)", "php -l"], "numbers": {"apis_checked": 9, "core_version": "14.3.12"},
         "pictures": [{"html": "pages/b2-controller.html", "png": "png/b2-controller.png"}]},
        {"beat": 3, "ask": "Which TypoScript key sets the page title?", "skill": "typo3-typoscript-ref",
         "where": "film_v14_demo, version detected 14 / docs 14.3", "commands": ["scripts/lookup.sh --update (anonymous fallback)", "scripts/lookup.sh \"page title\"", "scripts/lookup.sh \"pageTitle\""],
         "numbers": {"files_matched": 9, "pages_cached": 443, "fetched_anonymously": True, "first_run_results": 0},
         "pictures": [{"html": "pages/b3-typoscript.html", "png": "png/b3-typoscript.png"}]},
        {"beat": 4, "ask": "Build this module's list as a Web Component.", "skill": "typo3-webcomponents",
         "where": "scratch DDEV project, backend module Content > Recent pages", "commands": ["Configuration/JavaScriptModules.php", "PageRenderer::loadJavaScriptModule", "Lit element <film-page-filter>"],
         "numbers": {"rows": 10, "rows_after_filter_elements": 6},
         "pictures": [{"png": "png/b4-module-filtered.png", "focus": SHOT_FOCUS["b4-module-filtered"], "note": "screenshot of the running backend, filter 'elements'"},
                      {"png": "png/b4-module.png", "focus": SHOT_FOCUS["b4-module"], "note": "unfiltered"}]},
        {"beat": 5, "ask": "Start a TYPO3 14 for this.", "skill": "typo3-ddev",
         "where": "scratch DDEV project film-skills-v14-development", "commands": ["ddev start", "ddev install-v14", "curl /typo3/login", "curl /camino/"],
         "numbers": {"ddev_start_seconds": 14, "install_seconds": 37, "login_status": 200, "camino_status": 200, "failed_attempts_before": 7, "template_fixes": 6},
         "pictures": [{"html": "pages/b5-ddev.html", "png": "png/b5-ddev.png"},
                      {"png": "png/b5-camino-fixed-skill.png", "focus": [0.095, 0.29, 0.31, 0.15], "note": "the Camino site of the same instance; focus read off the picture (the headline)"}, {"png": "png/b5-login-fixed-skill.png", "focus": [0.416, 0.354, 0.168, 0.232], "note": "the backend login of the same instance"}]},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print("pages:", sorted(p.name for p in PAGES.glob("*.html")))
