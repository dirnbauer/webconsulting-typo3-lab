#!/usr/bin/env node
// The Powermail Studio manual as render-guides wrote it in the run's scratch clone (copied to the film's raw records, f4/docs-rendered,
// unchanged), opened from disk (file://, offline) at 1440 x 810 CSS px, 3 device px, light. Assembly worker F4.
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { internal } from '../../../lib/capture.mjs';
const HERE = dirname(fileURLToPath(import.meta.url));
const RAW = internal('film/footage/skills-release-open-source/raw');
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1440, height: 810 }, deviceScaleFactor: 3, colorScheme: 'light', locale: 'en-GB', offline: true });
const page = await context.newPage();
for (const [name, scroll] of [['Index', 0], ['Configuration', 0], ['Installation', 0]]) {
  await page.goto(pathToFileURL(join(RAW, 'f4/docs-rendered', `${name}.html`)).href, { waitUntil: 'load' });
  await page.evaluate((y) => window.scrollTo(0, y), scroll);
  await page.waitForTimeout(800);
  await page.screenshot({ path: join(HERE, `../shots-hd/docs-${name.toLowerCase()}.png`) });
  console.log(`shots-hd/docs-${name.toLowerCase()}.png`);
}
await browser.close();
