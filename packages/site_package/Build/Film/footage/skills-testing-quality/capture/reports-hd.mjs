#!/usr/bin/env node
// The Playwright HTML reports of the runs of 2026-12-05 (assembly worker F4, raw/f4/report-*), opened from disk
// (file://, offline) at 1440 x 810 CSS px, 3 device px, light: the overview and the failing test's page.
//   node reports-hd.mjs
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { internal } from '../../../lib/capture.mjs';
const HERE = dirname(fileURLToPath(import.meta.url));
const RAW = internal('film/footage/skills-testing-quality/raw');
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const browser = await chromium.launch();
const context = await browser.newContext({ viewport: { width: 1440, height: 810 }, deviceScaleFactor: 3, colorScheme: 'light', locale: 'en-GB', offline: true });
const page = await context.newPage();
for (const name of ['report-red', 'report-green', 'report-journeys']) {
  await page.goto(pathToFileURL(join(RAW, 'f4', name, 'index.html')).href, { waitUntil: 'load' });
  await page.waitForTimeout(1200);
  await page.screenshot({ path: join(HERE, `../shots-hd/${name}.png`) });
  console.log(`shots-hd/${name}.png`);
  if (name === 'report-red') {
    await page.getByText('the filter keeps its value').first().click();
    await page.waitForTimeout(1200);
    await page.screenshot({ path: join(HERE, '../shots-hd/report-red-test.png') });
    console.log('shots-hd/report-red-test.png');
  }
}
await browser.close();
