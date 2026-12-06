#!/usr/bin/env node
/**
 * Pictures of the rebuilt scratch site film-skills-search-seo-agents (F3, 2026-12-05), at 2 device px per CSS px
 * so their text is 24 px or more in a film:
 *   png/f3-article.png        the news article (uid 1) in the browser, its JSON-LD from the record
 *   png/f3-webmcp-filled.png  Chrome 158 with WebMCP testing: the contact form after the tool ran (consent empty)
 *   raw/webmcp/chrome158-f3.log  what Chrome returned (getTools, executeTool, the form state); POSTs are blocked
 * The WebMCP call comes from this script through Chrome's own API, not from an AI model.
 *
 *   node packages/site_package/Build/Film/footage/skills-search-seo-agents/capture/scratch-f3.mjs
 *   ONLY=webmcp W=960 H=540 DSF=4 node …   # the form taken again larger (the picture in the film)
 */
import { createRequire } from 'node:module';
import { writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { internal } from '../../../lib/capture.mjs';

const HERE = dirname(fileURLToPath(import.meta.url));
const FOOT = join(HERE, '..');
const LAB = join(FOOT, '../../../../../..');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const HOST = 'https://film-skills-search-seo-agents.ddev.site';
const VIEW = { viewport: { width: Number(process.env.W ?? 1280), height: Number(process.env.H ?? 720) }, deviceScaleFactor: Number(process.env.DSF ?? 2), colorScheme: 'light', locale: 'en-GB', ignoreHTTPSErrors: true };

// 1. The article, in the bundled Chromium.
if (!process.env.ONLY || process.env.ONLY === 'article') {
    const browser = await chromium.launch();
    const page = await (await browser.newContext(VIEW)).newPage();
    await page.goto(`${HOST}/news`, { waitUntil: 'networkidle' });
    const href = await page.locator('a[href*="tx_news_pi1%5Bnews%5D=1&"]').first().getAttribute('href');
    await page.goto(new URL(href, HOST).href, { waitUntil: 'networkidle' });
    await page.screenshot({ path: join(FOOT, 'png/f3-article.png') });
    console.log('article', page.url());
    await browser.close();
}

// 2. The contact form, filled by the page's WebMCP tool in Chrome 158.
if (!process.env.ONLY || process.env.ONLY === 'webmcp') {
    const log = [];
    const browser = await chromium.launch({ channel: 'chrome', args: ['--enable-features=WebMCPTesting', '--enable-experimental-web-platform-features'] });
    log.push('browser: ' + browser.version());
    const ctx = await browser.newContext(VIEW);
    await ctx.route('**/*', (route) => (route.request().method() === 'POST' ? (log.push('BLOCKED POST ' + route.request().url().split('?')[0]), route.abort()) : route.continue()));
    const page = await ctx.newPage();
    await page.goto(`${HOST}/contact`, { waitUntil: 'networkidle' });
    const tools = await page.evaluate(async () => (await document.modelContext.getTools()).map((x) => { const o = {}; for (const k in x) if (typeof x[k] !== 'function') o[k] = x[k]; return o; }));
    log.push('getTools(): ' + JSON.stringify(tools, null, 1));
    const result = await page.evaluate(async () => {
        const args = { name: 'Alex Example', email: 'alex@example.org', message: 'Please send me the price list for Desiderio support.' };
        const [tool] = (await document.modelContext.getTools()).filter((t) => t.name === 'prepare_contact_message');
        let r; try { r = await document.modelContext.executeTool(tool, args); } catch (e) { r = await document.modelContext.executeTool(tool, JSON.stringify(args)); }
        return JSON.parse(JSON.stringify(r ?? null));
    });
    log.push('executeTool: ' + JSON.stringify(result));
    const state = await page.evaluate(() => { const f = document.querySelector('form[id^="contact-"]'); const v = (id) => f.querySelector(`[name$="[${id}]"]:not([type=hidden])`); return { name: v('name').value, email: v('email').value, message: v('message').value, consentChecked: v('consent').checked }; });
    log.push('form state: ' + JSON.stringify(state));
    await page.locator('form[id^="contact-"]').scrollIntoViewIfNeeded();
    await page.screenshot({ path: join(FOOT, 'png/f3-webmcp-filled.png') });
    writeFileSync(internal('film/footage/skills-search-seo-agents/raw/webmcp/chrome158-f3.log'), log.join('\n') + '\n');
    console.log(log.join('\n'));
    await browser.close();
}
