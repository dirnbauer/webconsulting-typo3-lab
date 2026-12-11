#!/usr/bin/env node
/**
 * Backend pictures of the rebuilt scratch site film-skills-editor-experience (F3, 2026-12-05) at 3 device px
 * per CSS px (DSF=2 for the first captures) (1280 x 720 CSS), so their text is 24 px or more in a film. Same steps as the run's ws.mjs,
 * rte.mjs and records.mjs (~/projects/film-runs/skills-editor-experience/), larger.
 *
 *   PW=… node …/capture/scratch-f3.mjs publish   png/f3-publish-module.png  (workspace "Launch", Publish module)
 *   PW=… node …/capture/scratch-f3.mjs rte       png/f3-rte-timestamp.png  (the Timestamp button pressed; saved)
 *   PW=… node …/capture/scratch-f3.mjs records <pid>  png/f3-records-<MODE>.png (MODE=grid|compact|teaser)
 */
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const FOOT = join(HERE, '..');
const LAB = join(FOOT, '../../../../../..');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const BASE = 'https://film-skills-editor-experience.ddev.site';
const [step, arg] = process.argv.slice(2);
const out = (name) => join(FOOT, 'png', name);

const browser = await chromium.launch();
const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: Number(process.env.W ?? 1280), height: Number(process.env.H ?? 720) }, deviceScaleFactor: Number(process.env.DSF ?? 3), locale: 'en-GB', colorScheme: 'light' });
const page = await context.newPage();
await page.goto(BASE + '/typo3/');
await page.fill('#t3-username', process.env.U ?? 'admin');
await page.fill('#t3-password', process.env.PW);
await page.click('#t3-login-submit');
await page.waitForURL(/\/typo3\/(main|module)/, { timeout: 60000 });

if (step === 'publish') {
    await page.goto(BASE + '/typo3/module/web/layout?id=1');
    await page.waitForTimeout(3000);
    await page.locator('button[title="Select workspace"], button:has-text("LIVE")').first().click();
    await page.waitForTimeout(800);
    await page.locator('button', { hasText: 'Launch' }).first().click();
    await page.waitForTimeout(4000);
    await page.locator('a', { hasText: /^\s*Publish\s*$/ }).first().click();
    await page.waitForTimeout(2500);
    await page.locator('text=Home').first().click().catch(() => {});
    await page.waitForTimeout(6000);
    await page.screenshot({ path: out('f3-publish-module.png') });
} else if (step === 'rte') {
    await page.goto(BASE + '/typo3/record/edit?edit%5Btt_content%5D%5B1%5D=edit');
    await page.waitForTimeout(9000);
    const f = page.frames().find((x) => x.url().includes('token=')) ?? page.mainFrame();
    await page.mouse.move(800, 500); await page.mouse.wheel(0, 380); await page.waitForTimeout(500);
    const editable = f.locator('.ck-editor__editable').first();
    await editable.click();
    await page.keyboard.press('End');
    await page.keyboard.type(' Updated: ');
    await f.locator('.ck-button', { hasText: 'Timestamp' }).first().click();
    await page.waitForTimeout(800);
    await page.screenshot({ path: out('f3-rte-timestamp.png') });
    await f.locator('button[name="_savedok"]').first().click();
    await page.waitForTimeout(3500);
} else if (step === 'records') {
    await page.goto(BASE + `/typo3/module/content/records?id=${arg}&displayMode=${process.env.MODE ?? 'grid'}`);
    await page.waitForTimeout(5000);
    await page.screenshot({ path: out(`f3-records-${process.env.MODE ?? 'grid'}.png`) });
}
await browser.close();
