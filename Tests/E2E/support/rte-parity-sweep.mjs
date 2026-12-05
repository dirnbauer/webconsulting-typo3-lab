// Compares every editable rich text on the given pages: the published page against the Visual Editor.
//
//   Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-parity-sweep.mjs <out.json> <uid>:<path> [<uid>:<path> ...]
//
// Each rich-text field the Visual Editor makes editable (ve-editable-rich-text) is paired with the wrapper on the
// published page that holds the same text, and their elements are compared property by property (the same
// property list as rte-parity-measure.mjs). The editable root's own box (padding, margin, border, background,
// outline) is the Visual Editor's field affordance and is left out.
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { PROPS, visualEditorFrame } from './rte-parity-measure.mjs';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [outFile, ...pages] = process.argv.slice(2);
const ROOT_SKIP = new Set(['marginTop', 'marginBottom', 'paddingLeft', 'paddingTop', 'borderLeftWidth', 'borderLeftColor', 'borderBottomWidth', 'borderTopWidth', 'backgroundColor']);

// Runs in the page: every rich-text wrapper, keyed by its text.
function collect({ props, editableOnly }) {
  const norm = (text) => text.replace(/[­​⁠﻿]/g, '').replace(/\s+/g, ' ').trim().slice(0, 120);
  const tag = (element) => ({ i: 'em', b: 'strong' })[element.tagName.toLowerCase()] ?? element.tagName.toLowerCase();
  const label = (element) => tag(element) + [...element.classList].filter((name) => !name.startsWith('ck')).sort().map((name) => `.${name}`).join('');
  const style = (element) => { const computed = getComputedStyle(element); return Object.fromEntries(props.map((prop) => [prop, computed[prop]])); };
  const skip = (element) => element.matches('br[data-cke-filler], .ck-widget__type-around, .ck-widget__selection-handle, .ck-table-column-resizer, .ck-fake-selection-container, [data-ck-unsafe-element]');
  const unwrap = (element) => element.classList.contains('ck-list-bogus-paragraph') || element.classList.contains('ck-table-bogus-paragraph');
  const result = [];
  for (const wrapper of document.querySelectorAll('.d-richtext, .ce-fsc__richtext, .ce-bodytext')) {
    if (wrapper.parentElement?.closest('.d-richtext, .ce-fsc__richtext, .ce-bodytext')) continue;
    const editable = wrapper.querySelector(':scope > ve-editable-rich-text');
    if (editableOnly && !editable) continue;
    const root = editable?.querySelector('.ck-content') ?? wrapper;
    const elements = [];
    const walk = (parent) => {
      for (const child of parent.children) {
        if (skip(child)) continue;
        if (unwrap(child)) { walk(child); continue; }
        elements.push({ label: label(child), style: style(child) });
        walk(child);
      }
    };
    walk(root);
    result.push({
      key: norm(root.textContent),
      wrapper: [...wrapper.classList].join(' '),
      uid: editable?.getAttribute('uid') ?? null,
      field: editable?.getAttribute('field') ?? null,
      root: style(root),
      elements,
    });
  }
  return result;
}

function diffWrapper(reference, other) {
  const diffs = [];
  for (const prop of Object.keys(reference.root)) {
    if (!ROOT_SKIP.has(prop) && reference.root[prop] !== other.root[prop]) diffs.push(`root ${prop}: ${reference.root[prop]} → ${other.root[prop]}`);
  }
  const a = reference.elements.map((element) => element.label);
  const b = other.elements.map((element) => element.label);
  const lengths = Array.from({ length: a.length + 1 }, () => new Uint16Array(b.length + 1));
  for (let i = a.length - 1; i >= 0; i--) {
    for (let j = b.length - 1; j >= 0; j--) lengths[i][j] = a[i] === b[j] ? lengths[i + 1][j + 1] + 1 : Math.max(lengths[i + 1][j], lengths[i][j + 1]);
  }
  const unpaired = [];
  for (let i = 0, j = 0; i < a.length || j < b.length;) {
    if (i < a.length && j < b.length && a[i] === b[j]) {
      for (const prop of Object.keys(reference.elements[i].style)) {
        if (reference.elements[i].style[prop] !== other.elements[j].style[prop]) diffs.push(`${a[i]} ${prop}: ${reference.elements[i].style[prop]} → ${other.elements[j].style[prop]}`);
      }
      i++; j++;
    } else if (j >= b.length || (i < a.length && lengths[i + 1][j] >= lengths[i][j + 1])) unpaired.push(`page only: ${a[i++]}`);
    else unpaired.push(`editor only: ${b[j++]}`);
  }
  return { diffs, unpaired, elements: Math.min(a.length, b.length) };
}

const browser = await chromium.launch();
const report = { measuredAt: new Date().toISOString(), pages: [] };
try {
  const context = await browser.newContext({ viewport: { width: 1600, height: 1100 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
  const backend = await context.newPage();
  await backend.goto(`${base}/typo3/login?loginProvider=1433416747`);
  await backend.fill('#t3-username', process.env.RTE_PARITY_E2E_USER);
  await backend.fill('#t3-password', readFileSync(process.env.RTE_PARITY_E2E_PASSWORD_FILE, 'utf8').trim());
  await Promise.all([backend.waitForURL(/\/typo3\/(main|module)/, { timeout: 45000 }), backend.click('#t3-login-submit')]);
  for (const spec of pages) {
    const [uid, path] = spec.split(':');
    const entry = { uid: Number(uid), path, wrappers: [] };
    report.pages.push(entry);
    try {
      const frame = await visualEditorFrame(backend, Number(uid), path);
      if (process.env.RTE_PARITY_SIMULATE_BEFORE) {
        // The state before the rich-text editing rules, in this browser only: Desiderio's rules for the
        // editing DOM are deleted from the page's style sheets (CSSOM), nothing on the site changes.
        entry.rulesRemoved = await frame.evaluate(() => {
          let removed = 0;
          const own = (sheet) => /\/_assets\/vite\/|ContentBlocks/.test(sheet.href ?? '');
          const sweep = (list) => {
            for (let i = list.cssRules.length - 1; i >= 0; i--) {
              const rule = list.cssRules[i];
              const selector = rule.selectorText ?? '';
              if (/ck-content\.ck-editor__editable|ve-editable-rich-text \.ck|ve-content-element:first-of-type/.test(selector)) {
                list.deleteRule(i);
                removed++;
              } else if (rule.cssRules) sweep(rule);
            }
          };
          for (const sheet of document.styleSheets) if (own(sheet)) sweep(sheet);
          return removed;
        });
      }
      await backend.waitForTimeout(800);
      const viewport = await frame.evaluate(() => window.innerWidth);
      const editor = await frame.evaluate(collect, { props: PROPS, editableOnly: true });
      const frontContext = await browser.newContext({ viewport: { width: viewport, height: 1100 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
      const front = await frontContext.newPage();
      await front.goto(base + path, { waitUntil: 'networkidle' });
      await front.evaluate(() => document.fonts.ready);
      const published = await front.evaluate(collect, { props: PROPS, editableOnly: false });
      await frontContext.close();
      // The same text can stand in two elements (two pricing tables with the same plan description):
      // the wrapper's classes tell them apart, and each published wrapper is used once.
      const unused = [...published];
      const take = (wrapper) => {
        const index = unused.findIndex((candidate) => candidate.key === wrapper.key && candidate.wrapper === wrapper.wrapper);
        const fallback = index === -1 ? unused.findIndex((candidate) => candidate.key === wrapper.key) : index;
        return fallback === -1 ? null : unused.splice(fallback, 1)[0];
      };
      for (const wrapper of editor) {
        const match = take(wrapper);
        if (!match) { entry.wrappers.push({ uid: wrapper.uid, field: wrapper.field, wrapper: wrapper.wrapper, key: wrapper.key.slice(0, 60), unmatched: true }); continue; }
        entry.wrappers.push({ uid: wrapper.uid, field: wrapper.field, wrapper: wrapper.wrapper, key: wrapper.key.slice(0, 60), ...diffWrapper(match, wrapper) });
      }
    } catch (error) {
      entry.error = String(error?.message ?? error);
    }
    const values = entry.wrappers.reduce((sum, wrapper) => sum + (wrapper.diffs?.length ?? 0), 0);
    console.log(`${path}: ${entry.wrappers.length} editable rich texts, ${values} differing values${entry.error ? `, error: ${entry.error}` : ''}`);
  }
} finally {
  writeFileSync(outFile, JSON.stringify(report, null, 1));
  await browser.close();
}
