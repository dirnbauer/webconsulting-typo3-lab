// Backend screenshots for the film local-models (F7, 2026-12-05): English one-run admin, light, 1440 x 900 CSS px,
// 2 device px. The session comes from Build/Film/backend-session.php (FILM_SESSION file; never printed).
//   FILM_SESSION=<file> node backend-shots.mjs <jobs.json>
// jobs: [{ path, out, wait?, frame?: true (TYPO3's content iframe), clickText?: text, fill?: [css, text], press?: key, click?: css, waitFor?: text, timeout? }]
import { readFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { createRequire } from 'node:module';
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const HOST = 'webconsulting-typo3-lab.ddev.site';
const jobsFile = resolve(process.argv[2]);
const jobs = JSON.parse(readFileSync(jobsFile, 'utf8'));
const jwt = readFileSync(process.env.FILM_SESSION, 'utf8').trim();
const browser = await chromium.launch();
const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: Number(process.env.VIEW_W ?? 1440), height: Number(process.env.VIEW_H ?? 900) }, deviceScaleFactor: Number(process.env.DPR ?? 2), colorScheme: 'light', locale: 'en-GB' });
await context.addCookies([{ name: 'be_typo_user', value: jwt, domain: HOST, path: '/', secure: true, httpOnly: true, sameSite: 'Strict' }]);
const page = await context.newPage();
for (const job of jobs) {
  if (job.path) await page.goto(`https://${HOST}${job.path}`, { waitUntil: 'load', timeout: 120000 });
  if (/\/typo3\/login/.test(page.url())) throw new Error('login screen: session not accepted');
  let target = page;
  if (job.frame) { const h = await page.waitForSelector('iframe#typo3-contentIframe', { timeout: 30000 }).catch(() => null); if (h) { target = await h.contentFrame(); await target.waitForLoadState('load'); } }
  if (job.fill) { await target.locator(job.fill[0]).first().click(); await target.locator(job.fill[0]).first().fill(job.fill[1]); }
  if (job.clickText) await target.getByText(job.clickText, { exact: true }).first().click();
  if (job.click) await target.locator(job.click).first().click();
  if (job.press) await target.locator(job.fill?.[0] ?? 'textarea').first().press(job.press);
  if (job.waitFor) {
    const what = job.waitFor.startsWith('re:') ? new RegExp(job.waitFor.slice(3)) : job.waitFor;
    await target.getByText(what).last().waitFor({ timeout: job.timeout ?? 600000 }).catch((e) => console.log('waitFor timed out:', String(e).slice(0, 120)));
  }
  await page.waitForTimeout(job.wait ?? 1500);
  if (job.out) { const out = resolve(dirname(jobsFile), job.out); mkdirSync(dirname(out), { recursive: true }); await page.screenshot({ path: out }); console.log(job.out, page.url().replace(/token=[^&]+/, 'token=…')); }
  if (job.html) { const out = resolve(dirname(jobsFile), job.html); const html = await target.content(); (await import('node:fs')).writeFileSync(out, html); }
}
await browser.close();
