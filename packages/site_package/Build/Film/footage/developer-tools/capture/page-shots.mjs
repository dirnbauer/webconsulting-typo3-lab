#!/usr/bin/env node
// Screenshots of the lab's Developer tools pages for the films of the section (film worker F7, 2026-12-05).
// Light scheme, English, 1440 CSS px wide, 3 device px by default, so a film can crop to the evidence at
// no more than 1:1 and keep text at 24 px or more.
//   node page-shots.mjs <jobs.json>
// jobs: [{ url, out, clip?: [x, y, w, h] (CSS px, page coordinates), selector?: css (element screenshot, scrolled into view), fullPage?: true, dpr?, width?, height?,
//          scheme?: 'light'|'dark', hide?: [css, …] (e.g. the cookie banner, never content) }]
import { readFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { createRequire } from 'node:module';
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const jobsFile = resolve(process.argv[2]);
const jobs = JSON.parse(readFileSync(jobsFile, 'utf8'));
const browser = await chromium.launch();
for (const job of jobs) {
  const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: job.width ?? 1440, height: job.height ?? 900 },
    deviceScaleFactor: job.dpr ?? 3, colorScheme: job.scheme ?? 'light', reducedMotion: 'reduce', locale: 'en-GB' });
  const page = await context.newPage();
  await page.goto(job.url, { waitUntil: 'networkidle', timeout: 120000 });
  await page.evaluate(() => document.fonts.ready);
  for (const css of job.hide ?? []) await page.addStyleTag({ content: `${css}{display:none !important}` });
  // Sections reveal on scroll: walk the page once so every element is in its final state.
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 400) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 120)); } window.scrollTo(0, 0); });
  await page.waitForTimeout(job.wait ?? 900);
  const out = resolve(dirname(jobsFile), job.out);
  mkdirSync(dirname(out), { recursive: true });
  if (job.clip) {
    // a region of the page in CSS px [x, y, w, h]: for pages too tall for one full-page capture at 3 device px
    const [x, y, width, height] = job.clip;
    await page.evaluate((top) => window.scrollTo(0, Math.max(0, top - 200)), y);
    await page.waitForTimeout(500);
    await page.screenshot({ path: out, fullPage: true, clip: { x, y, width, height } });
  } else if (job.selector) {
    const el = page.locator(job.selector).first();
    await el.scrollIntoViewIfNeeded();
    await page.waitForTimeout(400);
    await el.screenshot({ path: out });
  } else {
    await page.screenshot({ path: out, fullPage: !!job.fullPage });
  }
  console.log(out);
  await context.close();
}
await browser.close();
