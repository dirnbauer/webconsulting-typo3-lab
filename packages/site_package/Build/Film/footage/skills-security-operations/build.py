"""skills-security-operations: answer pages and manifest from the stored run output in raw/.

    python3 -I packages/site_package/Build/Film/footage/skills-security-operations/build.py
    node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-security-operations
"""

import collections
import gzip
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
SKILLS = "github.com/dirnbauer/typo3-skills @ c158583"

# ---------------------------------------------------------------- beat 2: hardening
transcript = (RAW / "hardening.transcript.txt").read_text().splitlines()
split = next(i for i, line in enumerate(transcript) if "after the hardening" in line)
before, after = transcript[1:split], transcript[split + 1:]
def checks(block):
    return [re.sub(r"\s{2,}", "  ", l.replace("feature security.", "security.")) for l in block if re.match(r"^(FIX|ok)\s", l)]


def after_cmd(block, needle):
    i = next(i for i, l in enumerate(block) if l.startswith("$") and needle in l)
    return block[i + 1:i + 3]


check_before, check_after = checks(before), checks(after)
fails_before = sum(1 for l in check_before if l.startswith("FIX"))
fails_after = sum(1 for l in check_after if l.startswith("FIX"))
summary_before = next(l for l in before if "checks need a fix" in l)
summary_after = next(l for l in after if "checks need a fix" in l)
host_before = after_cmd(before, "evil.example")
host_after = after_cmd(after, "evil.example")
csp_before = after_cmd(before, "content-security-policy")[0]
csp_after = after_cmd(after, "content-security-policy")[0]

body = '<div class="cols">' + ev.terminal(
    "Before · scratch TYPO3 14.3.12",
    ["$ ddev exec php /dev/stdin < assess.php"] + check_before + [summary_before, "",
     "# curl -H 'Host: evil.example' /typo3/", host_before[0] + f" ({host_before[1]} link to it)",
     "# CSP header on the home page (curl -I)", csp_before + " headers"]
) + ev.terminal(
    "After · same check, same project",
    ["$ ddev exec php /dev/stdin < assess.php"] + check_after + [summary_after, "",
     "# curl -H 'Host: evil.example' /typo3/", host_after[0] + "  (" + host_after[1] + ")",
     "# CSP header on the home page (curl -I)", csp_after[:44] + "…"],
    focus=(len(check_after) + 1, len(check_after) + 1),
) + "</div>"
ev.write(PAGES / "b2-check.html", ev.page("Harden this installation before go-live", "film-skills-security-operations · scratch DDEV project", body,
         note="assess.php reads the effective TYPO3_CONF_VARS (raw/assess.php). Values written with TYPO3's ConfigurationManager (raw/harden.php); diff in raw/hardening.diff."))

diff = (RAW / "hardening.diff").read_text().splitlines()
query = (RAW / "query.diff").read_text().splitlines()
settings_start = next(i for i, l in enumerate(diff) if l.startswith("diff --git a/config/system/settings.php"))
settings_lines = [l for l in diff[settings_start:] if "installToolPassword" not in l]
additional_lines = diff[:settings_start]
q_start = next(i for i, l in enumerate(query) if "ConvertClassicTextCommand.php b/" in l)
q_end = next((i for i, l in enumerate(query) if i > q_start and l.startswith("diff --git")), len(query))
diff_lines = (["config/system/additional.php (DDEV defaults removed)"] + [l for l in ev.compact_diff(additional_lines, 0) if not (isinstance(l, str) and l.startswith((" *", "- *", "+ *")))]
              + ["config/system/settings.php"] + ev.compact_diff(settings_lines, 0)
              + ["site_package/Classes/Command/ConvertClassicTextCommand.php (1 of 5 queries)"] + ev.compact_diff(query[q_start:q_end], 0))
diff_lines = [l for l in diff_lines if not (isinstance(l, tuple))]
body = ev.terminal("git diff, changed lines only · settings on the scratch project; the query in a clone of the lab's site package", diff_lines,
                   focus=(0, len(diff_lines) - 1))
ev.write(PAGES / "b2-diff.html", ev.page("The findings, fixed", "trusted hosts · two-factor · CSP · a query with bound values", body,
         note="The context line of the Install Tool password is left out; the stored diff holds a placeholder there, not a hash. Query fix: 5 queries in 2 commands, raw/query.diff; php -l clean."))

# ---------------------------------------------------------------- beat 3: rights audit of the lab
audit = json.loads(gzip.decompress((RAW / "rights-audit.json.gz").read_bytes()))
groups = audit["groups"]
total = len(audit["findings"])
severity = collections.Counter(f["severity"] for f in audit["findings"])
rows = []
for group in groups:
    fs = group["findings"]
    errors = sum(1 for f in fs if f["severity"] == "error")
    warnings = len(fs) - errors
    leaves = 4 - len(group["missing_required_leaf_titles"])
    editors = len(group["enabled_editor_user_uids"])
    rows.append(f"<tr><td>{html.escape(group['title'])}</td><td class='num'>{leaves} of 4</td><td class='num'>{editors}</td>"
                f"<td class='num'>{errors}</td><td class='num'>{warnings}</td></tr>")
global_findings = total - sum(len(g["findings"]) for g in groups)
rows.append(f"<tr><td><em>installation-wide</em> (file storage without a mount)</td><td></td><td></td><td class='num'>{global_findings}</td><td class='num'>0</td></tr>")
main_findings = groups[0]["findings"]
top = "".join(
    f"<tr><td class='mono' style='font-size:16px'>{html.escape(f['code'])}</td><td class='num'>{len(f.get('values', [])) or ''}</td></tr>"
    for f in main_findings[:12])
body = (
    '<div class="cols"><div class="panel" style="flex:1.5"><div class="head">typo3-backend-rights · scripts/audit-backend-rights.php --pretty · lab, read-only</div>'
    '<table><tr><th>Group</th><th>Leaves</th><th>Editors</th><th>Errors</th><th>Warnings</th></tr>' + "".join(rows)
    + f'<tr id="focus"><td><strong>Findings</strong></td><td></td><td></td><td class="num">{severity["error"]}</td><td class="num">{severity["warning"]}</td></tr></table>'
    + f'<div style="padding:18px 16px" class="big">{len(groups)} groups · {total} findings</div></div>'
    '<div class="panel"><div class="head">group "main": first 12 of its findings · values</div><table>' + top + "</table></div></div>"
)
ev.write(PAGES / "b3-rights.html", ev.page("Audit our editor groups", "the lab · TYPO3 14.3.12 · 2026-12-05 13:53", body,
         note="Counted from the audit's JSON (raw/rights-audit.json.gz): per group its own findings, plus one installation-wide finding."))

# ---------------------------------------------------------------- beat 4: Scheduler audit of the lab
sched = json.loads((RAW / "scheduler-audit.json").read_text())
fc = collections.Counter(f["code"] for f in sched["findings"])
missing_baseline = [c for c in sched["candidates"] if c["existing_count"] == 0 and c["applicability"].startswith("baseline")]
tasks = sched["scheduler"]["tasks"]
late = {f["context"]["uid"] for f in sched["findings"] if f["code"] == "task-late"}
ungrouped = {f["context"]["uid"] for f in sched["findings"] if f["code"] == "task-ungrouped"}
task_rows = "".join(
    f"<tr><td class='num'>{t['uid']}</td><td class='mono'>{html.escape(t['task_type'].split(chr(92))[-1])}</td><td class='mono'>{html.escape(t['schedule'].get('cronCmd') or '')}</td>"
    f"<td>{'<span class=\"pill bad\">late</span> ' if t['uid'] in late else ''}{'<span class=\"pill warn\">no group</span>' if t['uid'] in ungrouped else ''}</td></tr>"
    for t in tasks)
miss_rows = "".join(f"<tr><td class='mono'>{html.escape(c['task_type'].split(chr(92))[-1])}</td><td>{html.escape(c['group'])}</td></tr>" for c in missing_baseline)
body = (
    '<div class="cols"><div class="panel" style="flex:1.25"><div class="head">existing tasks · typo3-scheduler-jobs · scripts/audit-scheduler.php · lab, read-only</div>'
    '<table><tr><th>uid</th><th>Task</th><th>Cron</th><th>Audit</th></tr>' + task_rows + "</table></div>"
    '<div class="panel" id="focus"><div class="head">missing: baseline tasks with no record</div><table><tr><th>Task</th><th>Group</th></tr>' + miss_rows
    + f'</table><div style="padding:14px 16px;font-size:22px">{fc["task-late"]} late · {fc["task-ungrouped"]} without a group · {fc["solr-site-worker-missing"]} Sites without a Solr worker · {len(missing_baseline)} baseline tasks missing</div></div></div>'
)
ev.write(PAGES / "b4-scheduler.html", ev.page("Which Scheduler jobs are we missing?", "the lab · TYPO3 14.3.12 · 2026-12-05 13:53", body,
         note="No task row with an empty type exists in the lab, so nothing was repaired. Late: the lab runs no cron (manual mode), last runs Sept/Oct 2026."))

# ---------------------------------------------------------------- beat 5: conformance score
conf = (RAW / "conformance.txt").read_text().splitlines()
rules = {r["code"]: r for r in json.loads((RAW / "conformance-rules.json").read_text())["rules"]}
result = {}
for line in conf:
    m = re.match(r"^\s+(PASS|FAIL)\s+(\S+)\s+(error|warning|info)", line)
    if m:
        result[m.group(2)] = m.group(1)
fam = collections.defaultdict(lambda: [0, 0, 0, 0])  # max, got, pass, fail
for code, state in result.items():
    rule = rules.get(code)
    if not rule:
        continue
    f = fam[rule["category"]]
    f[0] += rule["weight"]
    f[1] += rule["weight"] if state == "PASS" else 0
    f[2 if state == "PASS" else 3] += 1
fam_rows = "".join(
    f"<tr><td class='mono'>{name}</td><td class='num'>{round(100 * v[1] / v[0])} %</td><td class='num'>{v[2]}</td><td class='num'>{v[3]}</td></tr>"
    for name, v in sorted(fam.items(), key=lambda item: item[1][1] / item[1][0]))
score_line = next(l for l in conf if "repo-scope score" in l).strip()
body = (
    '<div class="cols"><div class="panel" style="flex:1.1"><div class="head">$ python3 typo3-site-conformance/checker/check.py &lt;lab root&gt; · read-only</div>'
    + "<pre>" + "\n".join(ev.classify(l) for l in conf[2:9]) + "\n" + ev.gap(len(conf) - 14) + "\n"
    + f'<span id="focus" style="display:inline-block">{html.escape(score_line)}</span>' + "</pre></div>"
    '<div class="panel"><div class="head">per section (weights from checker/rules.json)</div><table><tr><th>Section</th><th>Score</th><th>Pass</th><th>Fail</th></tr>'
    + fam_rows + "</table></div></div>"
)
ev.write(PAGES / "b5-conformance.html", ev.page("Score this project", "the lab · 2026-12-05 13:54", body,
         note="The checker prints the total; the per-section table is summed from its PASS/FAIL lines. The lab has no root compose.yaml (DDEV), which the skill's gate asks for."))

score = int(re.search(r"(\d+)%", score_line).group(1))
failing = int(re.search(r"(\d+) failing", score_line).group(1))

manifest = {
    "film": "skills-security-operations",
    "skills": SKILLS,
    "client": "Claude Code (Opus 5.5), run by the film worker F1",
    "beats": [
        {"beat": 1, "ask": None, "pictures": [{"html": "pages/b3-rights.html", "png": "png/b3-rights.png", "note": "title over the rights audit (same picture as beat 3)"}], "opening": "strongest real picture: png/b3-rights.png (3 groups, 56 findings). Optional after the reseed: the lab backend Users module, groups view (capture-backend.mjs SCREENS backend-rights-groups), region the group list"},
        {"beat": 2, "ask": "Harden this installation before go-live.", "skill": "typo3-security",
         "where": "scratch DDEV project film-skills-security-operations (TYPO3 14.3.12); query fix in a shared clone of the lab repository at 197f0cf1",
         "commands": ["ddev exec php /dev/stdin < raw/assess.php", "ddev exec php /dev/stdin < raw/harden.php", "edit config/system/additional.php", "edit 5 queries (raw/query.diff)", "php -l on both files"],
         "date": "2026-12-05T13:58+01:00",
         "numbers": {"checks": len(check_before), "failing_before": fails_before, "failing_after": fails_after, "queries_bound": 5},
         "pictures": [{"html": "pages/b2-check.html", "png": "png/b2-check.png"}, {"html": "pages/b2-diff.html", "png": "png/b2-diff.png"}],
         "files": ["raw/hardening.transcript.txt", "raw/hardening.diff", "raw/query.diff", "raw/assess.php", "raw/harden.php"]},
        {"beat": 3, "ask": "Audit our editor groups.", "skill": "typo3-backend-rights", "where": "the lab, read-only",
         "commands": ["ddev exec php /dev/stdin --pretty < skills/typo3-backend-rights/scripts/audit-backend-rights.php"], "date": "2026-12-05T13:53:33+01:00",
         "numbers": {"groups": len(groups), "findings": total, "errors": severity["error"], "warnings": severity["warning"], "leaves": 0},
         "pictures": [{"html": "pages/b3-rights.html", "png": "png/b3-rights.png"}], "files": ["raw/rights-audit.json.gz"]},
        {"beat": 4, "ask": "Which Scheduler jobs are we missing?", "skill": "typo3-scheduler-jobs", "where": "the lab, read-only",
         "commands": ["ddev exec php /dev/stdin --pretty < skills/typo3-scheduler-jobs/scripts/audit-scheduler.php"], "date": "2026-12-05T13:53:55+01:00",
         "numbers": {"tasks": len(tasks), "late": fc["task-late"], "ungrouped": fc["task-ungrouped"], "baseline_missing": len(missing_baseline), "solr_sites_without_worker": fc["solr-site-worker-missing"], "repaired": 0},
         "pictures": [{"html": "pages/b4-scheduler.html", "png": "png/b4-scheduler.png"}], "files": ["raw/scheduler-audit.json"]},
        {"beat": 5, "ask": "Score this project.", "skill": "typo3-site-conformance", "where": "the lab repository, read-only",
         "commands": ["python3 skills/typo3-site-conformance/checker/check.py <lab>"], "date": "2026-12-05T13:54:12+01:00",
         "numbers": {"score_percent": score, "failing_rules": failing, "sections": len(fam)},
         "pictures": [{"html": "pages/b5-conformance.html", "png": "png/b5-conformance.png"}], "files": ["raw/conformance.txt", "raw/conformance-rules.json"]},
        {"beat": 6, "ask": None, "pictures": [], "note": "clone line typing; no run"},
    ],
}
ev.save_manifest(HERE / "manifest.json", manifest)
print(json.dumps({b["beat"]: b.get("numbers") for b in manifest["beats"]}, indent=1))
