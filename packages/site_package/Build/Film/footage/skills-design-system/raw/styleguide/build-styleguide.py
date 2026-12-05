"""Generates the style-guide partial and the PDF overview HTML from tokens.json and design.md
(typo3-design-system-page: 'render the on-page documentation from these sources or generated partials')."""
import html, json, re, sys
from pathlib import Path
src = Path(sys.argv[1]); out_partial = Path(sys.argv[2]); out_pdf_html = Path(sys.argv[3])
t = json.loads((src / 'tokens.json').read_text()); md = (src / 'design.md').read_text()
c = t['colors']
esc = lambda s: html.escape(str(s)).replace('{', '&#123;').replace('}', '&#125;')
def section(name):
    m = re.search(r'^## ' + re.escape(name) + r'\n(.*?)(?=^## |\Z)', md, re.S | re.M); return m.group(1).strip() if m else ''
def bullets(text):
    return ''.join(f'<li>{esc(re.sub(r"`([^`]+)`", r"\1", l[2:]))}</li>' for l in text.splitlines() if l.startswith('- ')) or f'<p>{esc(text)}</p>'
sw = ''.join(f'<li class="ds-swatch"><span class="ds-chip" style="background:{v}" aria-hidden="true"></span><strong>{esc(k)}</strong> <code>{v}</code></li>' for k, v in c.items())
ramp = ''.join(f'<li class="ds-swatch"><span class="ds-chip" style="background:{v}" aria-hidden="true"></span><strong>{k}</strong> <code>{v}</code></li>' for k, v in t['color_ramp'].items())
rows = ''.join(f'<tr><td>{e["foreground"]} on {e["background"]}</td><td>{e["ratio"]}:1</td><td>{e["minimum"]}:1</td><td>{esc(e["purpose"])}</td><td>{"yes" if e["allowed"] else "no"}</td></tr>' for e in t['contrast_evidence'])
facts = [('Brand attitude', 'Main message and brand attitude'), ('Logo', 'Logo'), ('Color', 'Color and contrast'), ('Typography', 'Typography'),
         ('Imagery', 'Imagery and signature'), ('Layout and signature', 'Foundations'), ('Components', 'Components and TYPO3 Content Blocks'), ('Accessibility and media', 'Accessibility and media')]
facts_html = ''.join(f'<article class="ds-fact"><h3>{a}</h3><ul>{bullets(section(s))}</ul></article>' for a, s in facts)
ty = t['typography']
partial = f'''<section class="ds" aria-labelledby="ds-colors">
<h2 id="ds-colors">Colours</h2><ul class="ds-swatches">{sw}</ul>
<h3>Steps present in the implementation ({t["meta"]["color_ramp_status"]})</h3><ul class="ds-swatches">{ramp}</ul>
<h2>Contrast evidence</h2><table class="ds-table"><thead><tr><th>Pair</th><th>Ratio</th><th>Minimum</th><th>Use</th><th>Allowed</th></tr></thead><tbody>{rows}</tbody></table>
<h2>Typography</h2><p class="ds-specimen" style="font-weight:{ty["display"]["weights"][0]}">{esc(ty["display"]["family"])} {ty["display"]["weights"][0]}</p><p>{esc(ty["body"]["family"])}, {ty["body"]["size_px"]} px / {ty["body"]["line_height_px"]} px. {esc(ty["body"]["license"])}</p>
<h2>The system at a glance</h2><div class="ds-facts">{facts_html}</div>
<h2>Files</h2><ul><li><a href="{{{{f:uri.resource(path: 'EXT:film_site/Resources/Public/Documents/DesignSystem/overview.pdf')}}}}">overview.pdf</a></li><li><a href="{{{{f:uri.resource(path: 'EXT:film_site/Resources/Public/Documents/DesignSystem/design.md')}}}}">design.md</a></li><li><a href="{{{{f:uri.resource(path: 'EXT:film_site/Resources/Public/Documents/DesignSystem/tokens.json')}}}}">tokens.json</a></li></ul>
<details><summary>design.md</summary><pre>{esc(md)}</pre></details>
<details><summary>tokens.json</summary><pre>{esc(json.dumps(t, indent=2))}</pre></details>
</section>'''
# resource links must stay Fluid: undo the entity escaping inside href only
partial = partial.replace('{{f:uri', '{f:uri').replace(")}}\"", ")}\"")
out_partial.write_text('<html xmlns:f="http://typo3.org/ns/TYPO3/CMS/Fluid/ViewHelpers" data-namespace-typo3-fluid="true">\n' + partial + '\n</html>\n')
art = ''.join(f'<rect x="{20+i*34}" y="{20+(i%3)*26}" width="30" height="{140-(i%3)*26}" rx="6" fill="{v}" stroke="#0c0c09" stroke-width="0.5"/>' for i, v in enumerate(list(c.values())[:9]))
pdf = f'''<!doctype html><html lang="en"><head><meta charset="utf-8"><style>
@page {{ size: A4 landscape; margin: 12mm; }} body {{ font-family: "JetBrains Mono", ui-monospace, monospace; color: {c["ink"]}; font-size: 10pt; }}
h1 {{ font-size: 22pt; margin: 0 0 4pt; }} .grid {{ display: grid; grid-template-columns: 1.1fr 1fr 1fr; gap: 10mm; }} table {{ border-collapse: collapse; width: 100%; }} td, th {{ border-bottom: 0.5pt solid #ccc; padding: 2pt 4pt; text-align: left; }}
.chip {{ display:inline-block; width: 10pt; height: 10pt; border: 0.5pt solid #999; vertical-align: middle; margin-right: 4pt; }} small {{ color: {c["muted_ink"]}; }}
</style></head><body><h1>Film scratch site · design system {t["meta"]["version"]}</h1><small>Desiderio preset b6G5977cw · audited from computed styles, 2026-12-05 · visual: deterministic vector artwork from the tokens (no image model)</small>
<div class="grid"><div><svg width="330" height="170" role="img" aria-label="Colour bars from the tokens">{art}</svg><h2>Colours</h2>{''.join(f'<div><span class="chip" style="background:{v}"></span>{k} {v}</div>' for k, v in c.items())}</div>
<div><h2>Contrast</h2><table>{''.join(f'<tr><td>{e["foreground"]}/{e["background"]}</td><td>{e["ratio"]}:1</td><td>{"ok" if e["allowed"] else "not for this use"}</td></tr>' for e in t["contrast_evidence"])}</table>
<h2>Type</h2><div style="font-size:18pt;font-weight:800">JetBrains Mono 800</div><div>Body 16/24 px · OFL 1.1 (owner to confirm)</div></div>
<div><h2>Foundations</h2><div>Spacing base 4 px: {", ".join(map(str, t["spacing"]["scale_px"]))}</div><div>Radius {t["components"]["radius"]}</div><div>Focus ring 3 px · targets ≥ 24 px (44 preferred)</div><div>Controls 2 / 2.25 / 2.5 rem</div>
<h2>Components</h2><div>244 Desiderio elements on semantic tokens</div><p><small>Built with the typo3-design-system-page skill.</small></p></div></div></body></html>'''
out_pdf_html.write_text(pdf)
print('partial', out_partial, len(partial), 'bytes; pdf html', out_pdf_html)
