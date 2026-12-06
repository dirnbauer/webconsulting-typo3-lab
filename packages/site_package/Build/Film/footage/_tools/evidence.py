"""Builds the answer pages of the skill films from the stored output of real runs.

Each page is one self-contained HTML file, 1536 x 864 CSS px (captured at 1.25 device
pixels: 1920 x 1080), light scheme. It shows text that a run printed or wrote, never
invented output: the builder only chooses which lines to show, and marks every gap
with a visible "lines omitted" bar, which is not part of the output.

The element with id="focus" is the one region the voice points at; capture.mjs
measures it and writes it into the film's manifest as [x, y, w, h] in 0..1.

Used by footage/<film>/build.py; no third-party modules.
"""

from __future__ import annotations

import html
import json
import re
from pathlib import Path

ANSI = re.compile(r"\x1b\[[0-9;]*[A-Za-z]")


def strip_ansi(text: str) -> str:
    return ANSI.sub("", text)


CSS = """
:root { --bg:#f6f7f9; --panel:#ffffff; --ink:#14171c; --muted:#5b6472; --line:#d9dde3;
  --ok:#0f7b3f; --bad:#b4231b; --warn:#9a5b00; --add:#e7f6ec; --del:#fbe9e8; --accent:#2c5cc5; }
* { box-sizing:border-box; }
html,body { margin:0; width:1536px; height:864px; overflow:hidden; background:var(--bg); color:var(--ink);
  font-family:"Inter","Helvetica Neue",Arial,sans-serif; }
.frame { position:absolute; inset:24px 28px; display:flex; flex-direction:column; gap:14px; }
.bar { display:flex; align-items:baseline; gap:16px; }
.bar h1 { margin:0; font-size:30px; font-weight:650; letter-spacing:-0.01em; }
.bar .where { font-size:19px; color:var(--muted); font-family:"JetBrains Mono","SF Mono",Menlo,monospace; }
.panel { background:var(--panel); border:1px solid var(--line); border-radius:12px; overflow:hidden; flex:1; display:flex; flex-direction:column; }
.panel .head { padding:10px 16px; border-bottom:1px solid var(--line); font-size:17px; color:var(--muted);
  font-family:"JetBrains Mono","SF Mono",Menlo,monospace; display:flex; gap:10px; align-items:center; }
.dots { display:inline-flex; gap:6px; } .dots i { width:12px; height:12px; border-radius:50%; background:#d0d4da; display:block; }
pre { margin:0; padding:14px 18px; font-family:"JetBrains Mono","SF Mono",Menlo,monospace; font-size:21px; line-height:1.38;
  white-space:pre; overflow:hidden; }
pre .cmd { color:var(--accent); font-weight:600; }
pre .ok { color:var(--ok); } pre .bad { color:var(--bad); font-weight:600; } pre .warn { color:var(--warn); }
pre .add { background:var(--add); display:inline-block; width:100%; } pre .del { background:var(--del); display:inline-block; width:100%; }
pre .hunk { color:var(--muted); }
.gap { display:block; margin:4px 0; padding:2px 10px; font-family:"Inter",Arial,sans-serif; font-size:15px; color:var(--muted);
  background:repeating-linear-gradient(135deg,#eef0f3 0 8px,#f6f7f9 8px 16px); border-radius:6px; width:max-content; }
table { border-collapse:collapse; width:100%; font-size:22px; }
th, td { text-align:left; padding:9px 16px; border-bottom:1px solid var(--line); vertical-align:top; }
th { font-size:16px; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); font-weight:600; }
td.num { text-align:right; font-variant-numeric:tabular-nums; font-weight:650; }
td.mono, span.mono { font-family:"JetBrains Mono","SF Mono",Menlo,monospace; font-size:19px; }
.pill { display:inline-block; padding:2px 10px; border-radius:999px; font-size:16px; font-weight:650; }
.pill.bad { background:var(--del); color:var(--bad); } .pill.ok { background:var(--add); color:var(--ok); } .pill.warn { background:#fdf1dc; color:var(--warn); }
.cols { display:flex; gap:14px; flex:1; min-height:0; } .cols > .panel { flex:1; }
.big { font-size:64px; font-weight:700; letter-spacing:-0.02em; }
.note { font-size:15px; color:var(--muted); }
#focus { outline:0; }
"""


def page(title: str, where: str, body: str, note: str = "") -> str:
    note_html = f'<div class="note">{html.escape(note)}</div>' if note else ""
    return (
        "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">"
        f"<title>{html.escape(title)}</title><style>{CSS}</style></head><body><div class=\"frame\">"
        f"<div class=\"bar\"><h1>{html.escape(title)}</h1><span class=\"where\">{html.escape(where)}</span></div>"
        f"{body}{note_html}</div></body></html>\n"
    )


def gap(count: int) -> str:
    return f'<span class="gap">{count} lines omitted here (not shown, kept in the transcript)</span>'


def classify(line: str) -> str:
    """Colour a line by what it says; the text itself is untouched."""
    esc = html.escape(line)
    if line.startswith("$ "):
        return f'<span class="cmd">{esc}</span>'
    if line.startswith("+") and not line.startswith("+++"):
        return f'<span class="add">{esc}</span>'
    if line.startswith("-") and not line.startswith("---"):
        return f'<span class="del">{esc}</span>'
    if line.startswith("@@"):
        return f'<span class="hunk">{esc}</span>'
    if re.match(r"^\s*(FAIL|FIX|ERROR|error)\b", line):
        return f'<span class="bad">{esc}</span>'
    if re.match(r"^\s*(PASS|ok|OK)\b", line):
        return f'<span class="ok">{esc}</span>'
    if re.match(r"^\s*(WARN|warning)\b", line):
        return f'<span class="warn">{esc}</span>'
    return esc


def terminal(head: str, lines: list, focus: tuple | None = None) -> str:
    """lines: strings, or ('gap', n). focus: (first, last) line index (inclusive) to wrap in #focus."""
    out = []
    for index, line in enumerate(lines):
        if isinstance(line, tuple) and line[0] == "gap":
            rendered = gap(line[1])
        else:
            rendered = classify(line)
        if focus and index == focus[0]:
            out.append('<span id="focus" style="display:inline-block;width:100%">')
        out.append(rendered + "\n")
        if focus and index == focus[1]:
            out.append("</span>")
    return (
        f'<div class="panel"><div class="head"><span class="dots"><i></i><i></i><i></i></span>{html.escape(head)}</div>'
        f"<pre>{''.join(out)}</pre></div>"
    )


def excerpt(all_lines: list, ranges: list) -> list:
    """Pick line ranges [(start, end_exclusive), ...] from all_lines; gaps become ('gap', n)."""
    result = []
    cursor = 0
    for start, end in ranges:
        if start > cursor:
            result.append(("gap", start - cursor))
        result.extend(all_lines[start:end])
        cursor = end
    if cursor < len(all_lines):
        result.append(("gap", len(all_lines) - cursor))
    return result


def write(path: Path, content: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content, encoding="utf-8")


def save_manifest(path: Path, manifest: dict) -> None:
    """Keeps the focus rectangles capture.mjs measured on an earlier run, and the top-level sections that later
    rounds added by hand (f3_round2, f4, …), which the build does not write."""
    if path.exists():
        old = json.loads(path.read_text())
        manifest.update({key: value for key, value in old.items() if key not in manifest})
        old_beats = {beat["beat"]: beat for beat in old.get("beats", [])}
        for beat in manifest["beats"]:
            for shot in beat.get("pictures", []):
                previous = next((p for p in old_beats.get(beat["beat"], {}).get("pictures", []) if p.get("png") == shot.get("png")), None)
                if previous and "focus" in previous and "focus" not in shot:
                    shot["focus"] = previous["focus"]
    path.write_text(json.dumps(manifest, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")


def compact_diff(lines: list, context: int = 1) -> list:
    """Keeps changed lines and `context` lines before each change; gaps become ('gap', n)."""
    keep = set()
    for i, line in enumerate(lines):
        if (line.startswith("+") and not line.startswith("+++")) or (line.startswith("-") and not line.startswith("---")):
            keep.update(range(max(0, i - context), i + 1))
    out, last = [], -1
    for i in sorted(keep):
        if lines[i].startswith(("@@", "diff ", "index ", "+++", "---")):
            continue
        if last >= 0 and i > last + 1:
            out.append(("gap", i - last - 1))
        out.append(lines[i])
        last = i
    return out
