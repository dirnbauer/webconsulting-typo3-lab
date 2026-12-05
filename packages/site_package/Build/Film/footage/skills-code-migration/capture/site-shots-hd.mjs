#!/usr/bin/env node
// Screenshots of a scratch TYPO3 14.3.12 site (skills-v14-development, skills-testing-quality, skills-code-migration) at a size
// a film can read: 1440 x 810 CSS px at 3 device px (4320 x 2430), light scheme, English. Written by the
// assembly worker F4 on 2026-12-05 after the scratch project was rebuilt with the fixed typo3-ddev skill
// (~/projects/film-runs/skills-v14-development/clean/run.sh; transcript clean/rebuild-f4.txt).
//   FILM_PW=… node site-shots-hd.mjs <jobs.json>
// jobs: [{ base, login?: {user, passwordEnv}, steps: [{ goto, out, click?: selector, fill?: [selector, text], frame?: true, wait?: ms }] }]
import { readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const VIEW = { width: Number(process.env.VIEW_W ?? 1440), height: Number(process.env.VIEW_H ?? 810) };
const jobs = JSON.parse(readFileSync(process.argv[2], 'utf8'));
const browser = await chromium.launch();
for (const job of jobs) {
  const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: VIEW, deviceScaleFactor: Number(process.env.DPR ?? 3), colorScheme: 'light', locale: 'en-GB' });
  const page = await context.newPage();
  if (job.login) {
    await page.goto(job.base + '/typo3/', { waitUntil: 'load' });
    await page.fill('#t3-username', job.login.user);
    await page.fill('#t3-password', process.env[job.login.passwordEnv]);
    await Promise.all([page.waitForURL(/\/typo3\/(main|module)/, { timeout: 60000 }), page.click('#t3-login-submit')]);
  }
  for (const step of job.steps) {
    if (step.goto) await page.goto(job.base + step.goto, { waitUntil: 'networkidle', timeout: 120000 });
    let target = page;
    if (step.frame) { const handle = await page.waitForSelector('iframe#typo3-contentIframe'); target = await handle.contentFrame(); await target.waitForLoadState('networkidle'); }
    if (step.click) { await target.locator(step.click).first().click(); }
    if (step.fill) { await target.locator(step.fill[0]).first().fill(""); await target.locator(step.fill[0]).first().click(); await page.keyboard.type(step.fill[1], { delay: 40 }); }
    await page.waitForTimeout(step.wait ?? 800);
    if (step.out) { await page.screenshot({ path: step.out }); console.log(step.out); }
  }
  await context.close();
}
await browser.close();
