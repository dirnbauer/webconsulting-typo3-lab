"""skills-search-seo-agents: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-search-seo-agents/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-search-seo-agents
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
t = (RAW / "seo.transcript.txt").read_text().splitlines()

en = t.index(next(l for l in t if l.startswith("$ curl") and "/blog/en/" in l))
links_en = [l for l in t[en + 1:en + 7] if l.startswith("<link")]
de = t.index(next(l for l in t if l.startswith("$ curl") and "/blog/ |" in l))
links_de = [l for l in t[de + 1:de + 8] if l.startswith("<")]
sitemap = next(l for l in t if l.startswith("200 application/xml"))
body = '<div class="cols">' + ev.terminal("/blog/en/ · canonical and hreflang", links_en, focus=(0, len(links_en) - 1)) \
    + ev.terminal("/blog/ (German) · the same set, and the sitemap", links_de + ["", "sitemap.xml: " + sitemap]) + "</div>"
ev.write(PAGES / "b2-hreflang.html", ev.page("Google mixes up our language versions.", "typo3-seo · the lab's blog site, read-only (curl)", body,
         note="Both language versions name themselves canonical and list all three languages plus x-default: the check finds nothing to fix here."))

sched = json.loads((RAW / "scheduler-audit.json").read_text())
workers = [f"uid {x['uid']:>2}  {x['task_type'].split(chr(92))[-1]:<21} last run {x['last_execution']['iso8601'][:16].replace('T', ' ')}" for x in sched["scheduler"]["tasks"] if "Solr" in x["task_type"]]
q = t.index(next(l for l in t if "GROUP BY item_type" in l))
queue = [re.sub(r"\t+", "  ", l) for l in t[q + 1:q + 5]]
err = [re.sub(r"\t+", "  ", l) for l in t[q + 6:q + 8]]
body = '<div class="cols">' + ev.terminal("Solr index queue (tx_solr_indexqueue_item)", queue + [""] + err, focus=(1, 1)) \
    + ev.terminal("last run of the index workers (Scheduler audit, same day)", workers + ["", "no cron runs the Scheduler in the lab: manual mode"]) + "</div>"
ev.write(PAGES / "b4-solr.html", ev.page("Why does the search miss new pages?", "typo3-solr · the lab, read-only (SQL)", body,
         note="Diagnosis only: running the workers would write to the lab's index, which this run may not do."))

# ---------------------------------------------------------------- beat 3: structured data
sd = (RAW / "structured-data.transcript.txt").read_text().splitlines()
rec = [re.sub(r"^\s+", "", l) for l in sd[sd.index(next(l for l in sd if "SELECT uid, title" in l)) + 2:] if ":" in l][:6]
jl = json.loads((RAW / "structured-data" / "article-after.jsonld.json").read_text())
art = jl["mainEntity"]
shown = {k: art[k] for k in ("@type", "headline", "description", "datePublished", "author", "inLanguage") if k in art}
jlines = json.dumps(shown, indent=1, ensure_ascii=False).splitlines()
# The run's marker comment carries its time: "# 2026-12-05T15:11:55+01:00 template fixed: …".
fixed = next(i for i, l in enumerate(sd) if l.startswith("#") and "template fixed" in l)
chk_b = [l for l in sd[:fixed] if l.startswith(("ERROR", "NOTE", "1 error", "0 error"))]
chk_a = [l for l in sd[fixed:] if l.startswith(("ERROR", "NOTE", "1 error", "0 error"))]
body = '<div class="cols">' + ev.terminal("the record (tx_news_domain_model_news 1)", [r[:60] for r in rec]) \
    + ev.terminal("JSON-LD on its detail page (brotkrueml/schema, from the record)", [l[:64] for l in jlines]) \
    + ev.terminal("offline check (schema.org 30.1 vocabulary)", ["before:"] + [l[:60] for l in chk_b] + ["", "after the template fix:"] + chk_a, focus=(len(chk_b) + 2, len(chk_b) + 4)) + "</div>"
ev.write(PAGES / "b3-jsonld.html", ev.page("Add structured data to the news pages.", "typo3-structured-data · scratch TYPO3 14.3.12 with news", body,
         note="The check found dateModified (the record's timestamp) one second before datePublished; dateModified is now emitted only when the record changed later. EXT:news' parallel Microdata was removed from the overridden templates."))

# ---------------------------------------------------------------- beat 5: WebMCP
log = (RAW / "webmcp" / "chrome158.log").read_text().splitlines()
start = next(i for i, l in enumerate(log) if l.startswith("getTools()"))
end = next(i for i, l in enumerate(log) if l.startswith("executeTool"))
tool = json.loads("\n".join(log[start:end])[len("getTools(): "):])[0]
tdef = [f"name: {tool['name']}", "description: " + tool["description"][:70] + "…", "inputSchema:"] + [f"  {k}: {v.get('type')}{' (' + v['format'] + ')' if v.get('format') else ''}, max {v.get('maxLength')}" for k, v in tool["inputSchema"]["properties"].items()] \
    + ["  required: " + ", ".join(tool["inputSchema"]["required"]), "annotations: consequentialHint false, readOnlyHint false"]
state = next(l for l in log if l.startswith("form state"))
blocked = sum(1 for l in log if l.startswith("BLOCKED POST"))
body = ('<div class="cols">' + ev.terminal(f"{log[0]} · document.modelContext.getTools()", tdef + ["", "executeTool(tool, {name, email, message}) →", '  {"filled": ["name","email","message"],', '   "consent": "left for the visitor", "submitted": false}', f"POST requests sent: {blocked}"], focus=(len(tdef) + 1, len(tdef) + 4))
        + '<div class="panel"><div class="head">the contact form after the call (Chrome 158)</div><img src="../png/webmcp-form-crop.png" style="width:100%"></div></div>')
ev.write(PAGES / "b5-webmcp.html", ev.page("Let agents use our contact form.", "typo3-webmcp · scratch site · Chrome 158 with WebMCP testing", body,
         note="Chrome's own WebMCP API discovered and ran the tool; the call came from a test script, not from an AI model. The consent box stays empty, nothing was sent (every POST was blocked; none was attempted)."))

manifest = {
    "film": "skills-search-seo-agents",
    "skills": "github.com/dirnbauer/typo3-skills @ c158583",
    "client": "Claude Code (Opus 5.5), run by the film worker F1",
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"png": "png/webmcp-filled.png", "focus": [0.23, 0.26, 0.26, 0.16]}], "opening": "strongest real picture: png/b3-jsonld.png or png/webmcp-filled.png. A lab frontend picture after the reseed: the blog /blog/en/ article page, region the article header (title, date) as the visible counterpart of the JSON-LD"},
        {"beat": 2, "ask": "Check our language versions for Google.", "skill": "typo3-seo", "where": "the lab, read-only", "date": "2026-12-05T15:01+01:00",
         "numbers": {"languages": 3, "hreflang_links": 4, "problems_found": 0},
         "pictures": [{"html": "pages/b2-hreflang.html", "png": "png/b2-hreflang.png"}], "files": ["raw/seo.transcript.txt"]},
        {"beat": 3, "ask": "Add structured data to the news pages.", "skill": "typo3-structured-data", "where": "scratch DDEV film-skills-search-seo-agents (TYPO3 14.3.12, news 14.1.3, brotkrueml/schema 4.5.0)",
         "commands": ["import 23 news (DataHandler)", "News detail template override with schema:type.newsArticle", "check_jsonld.py against schema.org 30.1 (offline)", "fix dateModified, check again"],
         "date": "2026-12-05T15:12+01:00", "numbers": {"errors_before": 1, "errors_after": 0, "notes": 1},
         "pictures": [{"html": "pages/b3-jsonld.html", "png": "png/b3-jsonld.png"}],
         "files": ["raw/structured-data.transcript.txt", "raw/structured-data/"]},
        {"beat": 4, "ask": "Why does the search miss new pages?", "skill": "typo3-solr", "where": "the lab, read-only", "date": "2026-12-05T15:04+01:00",
         "numbers": {"queue_items": 444, "pages_never_indexed": 115, "items_with_errors": 1, "index_workers": 6, "last_worker_run": "2026-09-20"},
         "pictures": [{"html": "pages/b4-solr.html", "png": "png/b4-solr.png"}], "files": ["raw/seo.transcript.txt", "raw/scheduler-audit.json"]},
        {"beat": 5, "ask": "Let agents use our contact form.", "skill": "typo3-webmcp", "where": "scratch site; Chrome 158.0.8127.108 (installed) with --enable-features=WebMCPTesting via Playwright",
         "commands": ["EXT:form contact form (name, email, message, consent)", "webmcp-contact.js: document.modelContext.registerTool prepare_contact_message", "Chrome: getTools(), executeTool()"],
         "date": "2026-12-05T15:20+01:00", "numbers": {"tools": 1, "fields_filled": 3, "consent_ticked": False, "posts_sent": 0},
         "result": "Chrome's WebMCP path worked: the browser listed and executed the tool; the caller was a test script, not an AI model",
         "pictures": [{"html": "pages/b5-webmcp.html", "png": "png/b5-webmcp.png"}, {"png": "png/webmcp-filled.png", "focus": [0.23, 0.26, 0.26, 0.16]}],
         "files": ["raw/webmcp/chrome158.log", "raw/webmcp/webmcp-contact.js", "raw/webmcp/contact.form.yaml", "raw/webmcp/webmcp-chrome.mjs"]},
        {"beat": 6, "ask": None, "pictures": [], "note": "clone line typing; no run"},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
