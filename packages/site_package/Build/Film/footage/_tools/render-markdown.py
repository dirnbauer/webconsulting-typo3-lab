"""Renders a Markdown file a run wrote (a report, a statement) as the document a person would read: one
self-contained HTML page, 1536 x 864 CSS px, light scheme, for _tools/capture-hd.mjs.

    python3 -I render-markdown.py <in.md> <out.html> <title> [ranges]      # ranges: "1-11,26-29" (1-based)

The lines in the ranges are rendered; every left-out stretch is a visible "lines left out" bar.
Only the Markdown the runs write is understood: #/##/### headings, "- " lists, "> " quotes, **bold**,
`code`, paragraphs. The text is not changed.
"""
from __future__ import annotations
import html, re, sys
from pathlib import Path

src, out, title = sys.argv[1], sys.argv[2], sys.argv[3]
lines = Path(src).read_text(encoding="utf-8").split("\n")
spec = sys.argv[4] if len(sys.argv) > 4 else f"1-{len(lines)}"
ranges = [tuple(int(x) for x in (r.split("-") + [r])[:2]) for r in spec.split(",")]

def inline(t: str) -> str:
    t = html.escape(t)
    t = re.sub(r"\*\*(.+?)\*\*", r"<strong>\1</strong>", t)
    t = re.sub(r"`([^`]+)`", r"<code>\1</code>", t)
    return t

body, in_list = [], False
def close_list():
    global in_list
    if in_list: body.append("</ul>"); in_list = False
gap = lambda n: f'<div class="gap">{n} lines left out (in the file)</div>'
shown = [i for a, b in ranges for i in range(a, b + 1)]
prev = 0
for i in shown:
    if i > prev + 1:
        close_list(); body.append(gap(i - prev - 1))
    prev = i
    line = lines[i - 1]
    if line.startswith("- "):
        if not in_list: body.append("<ul>"); in_list = True
        body.append(f"<li>{inline(line[2:])}</li>")
    else:
        close_list()
        m = re.match(r"(#{1,3}) (.*)", line)
        if m: body.append(f"<h{len(m.group(1))}>{inline(m.group(2))}</h{len(m.group(1))}>")
        elif line.startswith("> "): body.append(f"<blockquote>{inline(line[2:])}</blockquote>")
        elif line.strip(): body.append(f"<p>{inline(line)}</p>")
close_list()
if prev < len(lines) and any(l.strip() for l in lines[prev:]): body.append(gap(len(lines) - prev))

CSS = """
html,body{margin:0;width:1536px;height:864px;overflow:hidden;background:#eceef2;font-family:"Inter","Helvetica Neue",Arial,sans-serif;color:#14171c}
.doc{position:absolute;left:96px;right:96px;top:28px;bottom:0;background:#fff;border-radius:10px 10px 0 0;box-shadow:0 2px 14px rgba(0,0,0,.08);padding:30px 56px;overflow:hidden}
.where{font:17px "JetBrains Mono",Menlo,monospace;color:#5b6472;margin-bottom:14px}
h1{font-size:46px;margin:0 0 12px;letter-spacing:-.01em}h2{font-size:38px;margin:18px 0 8px}h3{font-size:32px;margin:14px 0 6px}
p,li,blockquote{font-size:31px;line-height:1.4;margin:4px 0}ul{margin:4px 0 4px 6px;padding-left:28px}
blockquote{border-left:4px solid #c9ced6;padding-left:16px;color:#3b4350}
code{font:27px "JetBrains Mono",Menlo,monospace;background:#f1f3f6;padding:1px 6px;border-radius:4px}
.gap{display:inline-block;margin:8px 0;padding:3px 12px;font-size:16px;color:#5b6472;border-radius:6px;background:repeating-linear-gradient(135deg,#eef0f3 0 8px,#f6f7f9 8px 16px)}
"""
Path(out).write_text(f'<!doctype html><html lang="en"><head><meta charset="utf-8"><title>{html.escape(title)}</title><style>{CSS}</style></head>'
                     f'<body><div class="doc"><div class="where">{html.escape(title)}</div>{"".join(body)}</div></body></html>\n', encoding="utf-8")
print(out)
