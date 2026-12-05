#!/usr/bin/env node
/**
 * Backend pictures of the rebuilt scratch site film-skills-content-modelling (F3, 2026-12-05), at 3 device px
 * per CSS px (DSF=2 for the first captures) (1280 x 720 CSS) so their text is 24 px or more in a film. The same steps as the run's
 * wizard.mjs / pagemodule.mjs / newsform.mjs (~/projects/film-runs/skills-content-modelling/), larger.
 *
 *   PW=… node …/capture/scratch-f3.mjs wizard        png/f3-wizard.png, f3-form-filled.png, f3-page-module.png
 *   PW=… node …/capture/scratch-f3.mjs labels <tag>  png/f3-labels-<tag>.png (the Teaser form, record uid 1)
 *   PW=… node …/capture/scratch-f3.mjs tree          png/f3-pagetree.png (the page tree, Austria expanded)
 *   PW=… node …/capture/scratch-f3.mjs news <uid>    png/f3-news-tags.png (a news record, its tags)
 */
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const FOOT = join(HERE, '..');
const LAB = join(FOOT, '../../../../../..');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const BASE = 'https://film-skills-content-modelling.ddev.site';
const IMG = process.env.IMG ?? join(process.env.HOME, 'projects/film-runs/skills-content-modelling/site/public/fileadmin/teaser-photo.jpg');
const [step = 'wizard', arg] = process.argv.slice(2);
const out = (name) => join(FOOT, 'png', name);

const browser = await chromium.launch();
const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1280, height: 720 }, deviceScaleFactor: Number(process.env.DSF ?? 3), locale: 'en-GB', colorScheme: 'light' });
const page = await context.newPage();
await page.goto(BASE + '/typo3/');
await page.fill('#t3-username', 'admin');
await page.fill('#t3-password', process.env.PW);
await page.click('#t3-login-submit');
await page.waitForURL(/\/typo3\/(main|module)/, { timeout: 60000 });
const frame = () => page.frameLocator('#typo3-contentIframe');

if (step === 'wizardonly' || step === 'pagemodule') {
    await page.goto(BASE + '/typo3/module/web/layout?id=1');
    await page.waitForTimeout(3000);
    if (step === 'wizardonly') {
        await frame().locator('typo3-backend-new-content-element-wizard-button, button:has-text("Create new content")').first().click();
        await page.waitForTimeout(2500);
    }
    await page.screenshot({ path: out(step === 'wizardonly' ? 'f3-wizard.png' : 'f3-page-module.png') });
} else if (step === 'wizard') {
    await page.goto(BASE + '/typo3/module/web/layout?id=1');
    await page.waitForTimeout(2500);
    await frame().locator('typo3-backend-new-content-element-wizard-button, button:has-text("Create new content")').first().click();
    await page.waitForTimeout(2500);
    await page.screenshot({ path: out('f3-wizard.png') });
    await page.locator('text=Teaser').first().click();
    await page.waitForTimeout(3000);
    await frame().locator('input[data-formengine-input-name$="[header]"]').fill('Film teaser: a headline, an image and a link');
    await frame().locator('input[data-formengine-input-name$="[film_teaser_link_text]"]').fill('Read the story');
    await frame().locator('input[data-formengine-input-name$="[film_teaser_link]"]').fill('https://typo3.org/');
    await frame().locator('input[type="file"]').first().setInputFiles(IMG);
    await page.waitForTimeout(4000);
    await page.screenshot({ path: out('f3-form-filled.png') });
    await frame().locator('button[name="_savedok"], button:has-text("Save")').first().click();
    await page.waitForTimeout(4000);
    await frame().locator('a:has-text("Close"), button:has-text("Close")').first().click().catch(() => {});
    await page.waitForTimeout(3000);
    await page.screenshot({ path: out('f3-page-module.png') });
} else if (step === 'labels') {
    await page.goto(BASE + '/typo3/record/edit?edit%5Btt_content%5D%5B1%5D=edit');
    await page.waitForTimeout(3500);
    await page.mouse.move(800, 500);
    await page.mouse.wheel(0, Number(process.env.SCROLL ?? 300));
    await page.waitForTimeout(800);
    await page.screenshot({ path: out(`f3-labels-${arg}.png`) });
} else if (step === 'tree') {
    await page.goto(BASE + '/typo3/module/web/layout?id=2');
    await page.waitForTimeout(4000);
    // Expand Austria and its first two regions (the tree's own toggles).
    for (const name of ['Austria', 'Vienna', 'Tyrol']) {
        await page.locator(`[role="treeitem"]:has-text("${name}") .node-toggle, [role="treeitem"]:has-text("${name}") [data-tree-action="toggle"]`).first().click().catch((e) => console.log('toggle', name, e.message.split('\n')[0]));
        await page.waitForTimeout(1200);
    }
    await page.screenshot({ path: out('f3-pagetree.png') });
} else if (step === 'news') {
    await page.goto(BASE + `/typo3/record/edit?edit%5Btx_news_domain_model_news%5D%5B${arg}%5D=edit`);
    await page.waitForTimeout(3500);
    const f = page.frames()[1];
    await f.locator('a, button').filter({ hasText: /^\s*Relations\s*$/ }).first().click();
    await page.waitForTimeout(1500);
    await page.mouse.move(800, 500);
    await page.mouse.wheel(0, Number(process.env.SCROLL ?? 600));
    await page.waitForTimeout(800);
    await page.screenshot({ path: out('f3-news-tags.png') });
}
await browser.close();
