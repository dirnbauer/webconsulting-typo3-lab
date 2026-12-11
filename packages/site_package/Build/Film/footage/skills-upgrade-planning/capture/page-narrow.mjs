#!/usr/bin/env node
// An answer page of footage/<film>/pages/ (F2's build.py output, from raw/ only) in a narrower window, so a
// table's text is larger relative to the page: <W> x <H> CSS px at <DPR> device px, light, offline. F4, 2026-12-05.
//   node skills-upgrade-planning/capture/page-narrow.mjs <film> <page> <W> <H> <DPR>   → footage/<film>/png-hd/<page>-<W>.png
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
const HERE = dirname(fileURLToPath(import.meta.url));
const [film, name, w, h, dpr] = process.argv.slice(2);
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const browser = await chromium.launch();
const page = await (await browser.newContext({ viewport: { width: Number(w), height: Number(h) }, deviceScaleFactor: Number(dpr), colorScheme: 'light', locale: 'en-GB', offline: true })).newPage();
await page.goto(pathToFileURL(join(HERE, '../..', film, 'pages', `${name}.html`)).href, { waitUntil: 'load' });
await page.evaluate(() => document.fonts.ready);
const out = join(HERE, '../..', film, 'png-hd', `${name}-${w}.png`);
await page.screenshot({ path: out });
console.log(out);
await browser.close();
