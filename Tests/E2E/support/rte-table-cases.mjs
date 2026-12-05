// The table of the styleguide seed in both presets: published page, Visual Editor and backend form, light and dark.
//
//   Tests/E2E/support/with-rte-parity-admin.sh node Tests/E2E/support/rte-table-cases.mjs <out.json> <screenshot dir>
//
// Uses the scratch page of rte-scratch.mjs (a paragraph and the table, once per preset) and deletes it at the end.
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { SCRATCH_SLUG, createScratch, removeScratch } from './rte-scratch.mjs';
import { TABLE_HTML } from './rte-roundtrip.mjs';
import { PROPS, compare, formFrame, measure, visualEditorFrame } from './rte-parity-measure.mjs';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [outFile, shotDir] = process.argv.slice(2);
const SELECTORS = ['p', 'figure', 'table', 'thead', 'th', 'td', 'figcaption'];
const PRESETS = { desiderio: '.textmedia__richtext', default: '.ce-fsc__richtext' };
const html = `<p>Opening hours of the support desk, by day:</p>\n${TABLE_HTML}`;

const toDark = (target) => target.evaluate(() => {
  const html = document.documentElement;
  const still = document.createElement('style');
  still.textContent = '*, *::before, *::after { transition: none !important; }';
  document.head.append(still);
  html.classList.add('dark');
  for (const node of [html, document.body]) node.setAttribute('data-theme', 'dark');
  document.body.setAttribute('data-theme-current', 'dark');
});

const scratch = createScratch({ desiderioHtml: html, defaultHtml: html });
const browser = await chromium.launch();
const report = { measuredAt: new Date().toISOString(), scratch, presets: {} };
try {
  const context = await browser.newContext({ viewport: { width: 1600, height: 1100 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
  const backend = await context.newPage();
  await backend.goto(`${base}/typo3/login?loginProvider=1433416747`);
  await backend.fill('#t3-username', process.env.RTE_PARITY_E2E_USER);
  await backend.fill('#t3-password', readFileSync(process.env.RTE_PARITY_E2E_PASSWORD_FILE, 'utf8').trim());
  await Promise.all([backend.waitForURL(/\/typo3\/(main|module)/, { timeout: 45_000 }), backend.click('#t3-login-submit')]);

  for (const scheme of ['light', 'dark']) {
    const ve = await visualEditorFrame(backend, scratch.page, SCRATCH_SLUG);
    if (scheme === 'dark') await toDark(ve);
    await backend.waitForTimeout(500);
    const width = await ve.evaluate(() => window.innerWidth);
    const frontContext = await browser.newContext({ viewport: { width, height: 1100 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce', colorScheme: scheme });
    const front = await frontContext.newPage();
    await front.goto(base + SCRATCH_SLUG, { waitUntil: 'networkidle' });
    if (scheme === 'dark') await toDark(front);
    await front.waitForTimeout(400);
    for (const [preset, wrapper] of Object.entries(PRESETS)) {
      const entry = (report.presets[preset] ??= {});
      const published = await front.evaluate(measure, { wrapper, selectors: SELECTORS, props: PROPS, pick: 'first' });
      const editor = await ve.evaluate(measure, { wrapper, selectors: SELECTORS, props: PROPS, pick: 'first' });
      entry[`published-${scheme}`] = published;
      entry[`visualEditor-${scheme}`] = editor;
      entry[`diff-visualEditor-${scheme}`] = compare(published, editor);
      await front.locator(`${wrapper} figure.table`).first().screenshot({ path: join(shotDir, `table-${preset}-frontend-${scheme}.png`) });
      const veFigure = ve.locator(`${wrapper} .ck-content figure.table`).first();
      await veFigure.scrollIntoViewIfNeeded();
      await veFigure.screenshot({ path: join(shotDir, `table-${preset}-visual-editor-${scheme}.png`) });
    }
    await frontContext.close();
  }

  // At 390px the table scrolls inside its element; the page does not get wider than the screen.
  const narrow = await browser.newContext({ viewport: { width: 390, height: 844 }, ignoreHTTPSErrors: true, reducedMotion: 'reduce' });
  const phone = await narrow.newPage();
  await phone.goto(base + SCRATCH_SLUG, { waitUntil: 'networkidle' });
  report.narrow = await phone.evaluate((wrappers) => ({
    pageOverflow: document.documentElement.scrollWidth - window.innerWidth,
    tables: Object.fromEntries(Object.entries(wrappers).map(([preset, wrapper]) => {
      const table = document.querySelector(`${wrapper} table`);
      const scroller = [table, table.closest('figure')].find((node) => node && node.scrollWidth > node.clientWidth && ['auto', 'scroll'].includes(getComputedStyle(node).overflowX));
      return [preset, { tableWidth: table.scrollWidth, boxWidth: table.clientWidth, scrollsInside: Boolean(scroller) }];
    })),
  }), PRESETS);
  for (const preset of Object.keys(PRESETS)) {
    await phone.locator(`${PRESETS[preset]} table`).first().screenshot({ path: join(shotDir, `table-${preset}-frontend-390.png`) });
  }
  await narrow.close();

  for (const [preset, uid] of [['desiderio', scratch.desiderio], ['default', scratch.classic]]) {
    const frame = await formFrame(backend, uid);
    for (const scheme of ['light', 'dark']) {
      await frame.evaluate((value) => document.documentElement.setAttribute('data-color-scheme', value), scheme);
      await backend.waitForTimeout(600);
      const form = await frame.evaluate(measure, { wrapper: 'typo3-rte-ckeditor-ckeditor5', selectors: SELECTORS, props: PROPS, pick: 'largest' });
      report.presets[preset][`form-${scheme}`] = form;
      const figure = frame.locator('.ck-content figure.table').first();
      await figure.scrollIntoViewIfNeeded();
      await figure.screenshot({ path: join(shotDir, `table-${preset}-backend-form-${scheme}.png`) });
    }
    report.presets[preset]['diff-form-light'] = compare(report.presets[preset]['published-light'], report.presets[preset]['form-light']);
  }
  await context.close();
} catch (error) {
  report.error = String(error?.stack ?? error);
  process.exitCode = 1;
  console.error(report.error);
} finally {
  await browser.close();
  writeFileSync(outFile, JSON.stringify(report, null, 1));
  removeScratch(scratch);
}
console.log(`390px: page overflow ${report.narrow?.pageOverflow}px; ${JSON.stringify(report.narrow?.tables)}`);
for (const [preset, entry] of Object.entries(report.presets)) {
  for (const key of Object.keys(entry).filter((name) => name.startsWith('diff-'))) {
    const diff = entry[key];
    console.log(`${preset} ${key}: ${diff.missing ? 'n/a' : `${diff.selectorDiffs} selector / ${diff.elementDiffs} element values (${diff.elementsCompared})`} ${JSON.stringify(diff.byProp ?? {})}`);
  }
}
