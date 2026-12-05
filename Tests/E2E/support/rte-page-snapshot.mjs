// Computed styles of every element in <main> of published pages, light and dark, to prove what a CSS change touched.
//
//   node Tests/E2E/support/rte-page-snapshot.mjs snapshot <out.json.gz> <path> [<path> ...]
//   node Tests/E2E/support/rte-page-snapshot.mjs compare <before.json.gz> <after.json.gz> [<report.json>]
//
// No login. Each element is keyed by its position in the DOM (tag and child index from <main>) and labelled with its
// content element (the section's element class) and whether it lies in rich text with a heading or a table.
import { readFileSync, writeFileSync } from 'node:fs';
import { gunzipSync, gzipSync } from 'node:zlib';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
export const SNAPSHOT_PROPS = ['display', 'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'lineHeight', 'letterSpacing', 'color',
  'backgroundColor', 'backgroundImage', 'marginTop', 'marginRight', 'marginBottom', 'marginLeft', 'paddingTop', 'paddingRight',
  'paddingBottom', 'paddingLeft', 'borderTopWidth', 'borderBottomWidth', 'borderLeftWidth', 'borderRightWidth', 'borderTopColor',
  'borderBottomColor', 'textAlign', 'textDecorationLine', 'textTransform', 'overflowX', 'whiteSpace', 'listStyleType', 'width'];

function collect(props) {
  const main = document.querySelector('main') ?? document.body;
  const out = {};
  const walk = (node, path) => {
    [...node.children].forEach((child, index) => {
      const key = `${path}/${child.tagName.toLowerCase()}[${index}]`;
      const computed = getComputedStyle(child);
      const section = child.closest('.desiderio-section');
      const rich = child.closest('.d-richtext');
      out[key] = {
        element: [...(section?.classList ?? [])].find((name) => !name.startsWith('desiderio') && !name.startsWith('bg-') && !name.startsWith('py-')) ?? '-',
        rich: rich ? [...rich.classList].find((name) => name.includes('__')) ?? 'd-richtext' : null,
        richHasHeading: Boolean(rich?.querySelector('h2, h3, h4, h5, h6')),
        richHasTable: Boolean(rich?.querySelector('table')),
        style: props.map((prop) => computed[prop]),
      };
      walk(child, key);
    });
  };
  walk(main, 'main');
  return out;
}

async function snapshot(outFile, paths) {
  const { chromium } = require('@playwright/test');
  const browser = await chromium.launch();
  const result = { takenAt: new Date().toISOString(), props: SNAPSHOT_PROPS, pages: {} };
  try {
    for (const scheme of ['light', 'dark']) {
      const context = await browser.newContext({ viewport: { width: 1360, height: 1000 }, ignoreHTTPSErrors: true, colorScheme: scheme, reducedMotion: 'reduce' });
      const page = await context.newPage();
      for (const path of paths) {
        try { await page.goto(base + path, { waitUntil: 'networkidle', timeout: 60_000 }); } catch { await page.goto(base + path, { waitUntil: 'load', timeout: 90_000 }); }
        await page.evaluate((value) => {
          const still = document.createElement('style');
          still.textContent = '*, *::before, *::after { transition: none !important; animation: none !important; }';
          document.head.append(still);
          const html = document.documentElement;
          html.classList.toggle('dark', value === 'dark');
          for (const node of [html, document.body]) node.setAttribute('data-theme', value);
          document.body.setAttribute('data-theme-current', value);
        }, scheme);
        if (process.env.RTE_SNAPSHOT_WITHOUT_DEFAULTS) {
          // The state without 28-richtext-defaults.css, in this browser only (CSSOM): for pages that had no
          // snapshot before the defaults were deployed.
          await page.evaluate(() => {
            const sweep = (list) => {
              for (let i = list.cssRules.length - 1; i >= 0; i--) {
                const rule = list.cssRules[i];
                if ((rule.selectorText ?? '').startsWith(':where(.d-richtext)')) list.deleteRule(i);
                else if (rule.cssRules) sweep(rule);
              }
            };
            for (const sheet of document.styleSheets) { try { sweep(sheet); } catch { /* cross-origin */ } }
          });
        }
        await page.evaluate(() => document.fonts.ready);
        await page.waitForTimeout(500);
        result.pages[`${scheme} ${path}`] = await page.evaluate(collect, SNAPSHOT_PROPS);
      }
      await context.close();
    }
  } finally {
    await browser.close();
  }
  writeFileSync(outFile, gzipSync(JSON.stringify(result)));
  console.log(`snapshot of ${Object.keys(result.pages).length} page views written to ${outFile}`);
}

function compare(beforeFile, afterFile, reportFile) {
  const before = JSON.parse(gunzipSync(readFileSync(beforeFile)));
  const after = JSON.parse(gunzipSync(readFileSync(afterFile)));
  const report = { pages: {}, byCategory: {} };
  for (const [view, elements] of Object.entries(before.pages)) {
    const now = after.pages[view] ?? {};
    const changed = [];
    for (const [key, entry] of Object.entries(elements)) {
      const other = now[key];
      if (!other) { changed.push({ key, element: entry.element, rich: entry.rich, category: 'gone', props: [] }); continue; }
      const props = before.props.filter((prop, i) => entry.style[i] !== other.style[i]).map((prop) => `${prop}: ${entry.style[before.props.indexOf(prop)]} → ${other.style[before.props.indexOf(prop)]}`);
      if (props.length === 0) continue;
      const category = entry.rich && entry.richHasTable ? 'rich text with a table'
        : entry.rich && entry.richHasHeading ? 'rich text with a heading'
        : ['cta-banner', 'cta-gradient'].includes(entry.element) ? entry.element
        : 'OTHER';
      changed.push({ key, element: entry.element, rich: entry.rich, category, props });
    }
    for (const key of Object.keys(now)) if (!elements[key]) changed.push({ key, element: now[key].element, category: 'new', props: [] });
    report.pages[view] = changed;
    for (const change of changed) {
      const bucket = (report.byCategory[change.category] ??= { elements: 0, contentElements: {} });
      bucket.elements++;
      bucket.contentElements[`${change.element}${change.rich ? ` (${change.rich})` : ''}`] = (bucket.contentElements[`${change.element}${change.rich ? ` (${change.rich})` : ''}`] ?? 0) + 1;
    }
  }
  if (reportFile) writeFileSync(reportFile, JSON.stringify(report, null, 1));
  for (const [category, bucket] of Object.entries(report.byCategory)) {
    console.log(`${category}: ${bucket.elements} element views in ${Object.keys(bucket.contentElements).length} content elements: ${Object.keys(bucket.contentElements).join(', ')}`);
  }
  return report;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const [mode, ...rest] = process.argv.slice(2);
  if (mode === 'snapshot') await snapshot(rest[0], rest.slice(1));
  else if (mode === 'compare') compare(rest[0], rest[1], rest[2]);
  else { console.error('usage: snapshot <out> <path…> | compare <before> <after> [report]'); process.exitCode = 2; }
}
