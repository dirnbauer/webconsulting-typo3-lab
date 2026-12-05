// How far the backend form's rich-text look (preset "desiderio") is from each element's published look.
//
//   node Tests/E2E/support/rte-form-distance.mjs <out.json> <path> [<path> ...]
//
// No login: on the published pages, in the measuring browser only, every content-block rich text (.d-richtext) gets a
// twin box next to it with the same HTML, styled by the preset's content stylesheet (sharedLookCss(): the file the form
// loads, rooted at the box instead of the editor). rte-parity-measure.mjs shows that the form and that box agree (only
// CKEditor's own DOM differs), so the box stands in for the form. Both are compared element by element. The box keeps
// the page's theme tokens: the form uses Desiderio's default preset, a page may run another one (font, colours), which
// is a difference of the site, not of the element.
import { writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { PROPS, sharedLookCss } from './rte-parity-measure.mjs';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [outFile, ...paths] = process.argv.slice(2);

function twins({ props }) {
  const style = (element) => { const computed = getComputedStyle(element); return Object.fromEntries(props.map((prop) => [prop, computed[prop]])); };
  const walk = (root) => {
    const out = [];
    const visit = (parent) => { for (const child of parent.children) { out.push({ label: child.tagName.toLowerCase(), style: style(child) }); visit(child); } };
    visit(root);
    return out;
  };
  const pairs = [];
  for (const wrapper of document.querySelectorAll('.d-richtext')) {
    if (wrapper.parentElement?.closest('.d-richtext, .rte-reference') || !wrapper.getClientRects().length || !wrapper.textContent.trim()) continue;
    const box = document.createElement('div');
    box.className = 'rte-reference';
    box.innerHTML = wrapper.innerHTML;
    wrapper.after(box);
    pairs.push([wrapper, box]);
  }
  return pairs.map(([wrapper, box]) => {
    const section = wrapper.closest('.desiderio-section');
    const result = {
      element: [...(section?.classList ?? [])].find((name) => !name.startsWith('desiderio') && !name.startsWith('bg-') && !name.startsWith('py-')) ?? '?',
      wrapper: [...wrapper.classList].find((name) => name.includes('__')) ?? 'd-richtext',
      root: [style(wrapper), style(box)],
      elements: [walk(wrapper), walk(box)],
    };
    box.remove();
    return result;
  });
}

const ROOT = ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'color', 'letterSpacing'];
const browser = await chromium.launch();
const report = { measuredAt: new Date().toISOString(), rows: [] };
try {
  const context = await browser.newContext({ viewport: { width: 1360, height: 1000 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
  const page = await context.newPage();
  for (const path of paths) {
    try {
      await page.goto(base + path, { waitUntil: 'networkidle', timeout: 60_000 });
    } catch {
      await page.goto(base + path, { waitUntil: 'load', timeout: 90_000 });
    }
    await page.addStyleTag({ content: sharedLookCss({ tokens: false }) });
    await page.evaluate(() => document.fonts.ready);
    for (const pair of await page.evaluate(twins, { props: PROPS })) {
      const diffs = [];
      for (const prop of ROOT) if (pair.root[0][prop] !== pair.root[1][prop]) diffs.push(`root ${prop}`);
      const [a, b] = pair.elements;
      for (let i = 0; i < Math.min(a.length, b.length); i++) {
        for (const prop of PROPS) if (a[i].style[prop] !== b[i].style[prop]) diffs.push(`${a[i].label} ${prop}`);
      }
      report.rows.push({ path, element: pair.element, wrapper: pair.wrapper, elements: a.length, diffs });
    }
  }
} finally {
  // Per element type: how many of its rich texts, the values that differ, and which properties.
  const byElement = {};
  for (const row of report.rows) {
    const entry = (byElement[row.element] ??= { richTexts: 0, elements: 0, values: 0, props: {} });
    entry.richTexts++;
    entry.elements += row.elements;
    entry.values += row.diffs.length;
    for (const diff of row.diffs) entry.props[diff] = (entry.props[diff] ?? 0) + 1;
  }
  report.byElement = byElement;
  writeFileSync(outFile, JSON.stringify(report, null, 1));
  await browser.close();
  const types = Object.keys(byElement).length;
  const same = Object.values(byElement).filter((entry) => entry.values === 0).length;
  console.log(`${report.rows.length} rich texts of ${types} element types; identical to the form: ${same} types`);
}
