#!/usr/bin/env node
/**
 * Pictures of the lab's own frontend for skills-search-seo-agents (F3, after the reseed of 2026-12-05): a
 * visitor's browser (no backend cookie), English UI, 3 device px on a 1280 x 720 window, read-only GETs.
 *
 *   node …/capture/lab-f3.mjs blog                 png/lab-blog-en.png, png/lab-blog-de.png (the language switch)
 *   node …/capture/lab-f3.mjs search "<query>"     png/lab-search.png (the search page with that query)
 *   node …/capture/lab-f3.mjs article <path>         png/lab-article.png (one blog article, the opening)
 */
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const FOOT = join(HERE, '..');
const LAB = join(FOOT, '../../../../../..');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const BASE = process.env.LAB_BASE ?? 'https://webconsulting-typo3-lab.ddev.site';
const HIDE = 'agentation-toolbar, .typo3-adminPanel-bar, #TSFE_ADMIN_PANEL_FORM { display: none !important; }';
const [step, query] = process.argv.slice(2);
const out = (name) => join(FOOT, 'png', name);

const browser = await chromium.launch();
try {
    const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1280, height: 720 }, deviceScaleFactor: Number(process.env.DSF ?? 3), locale: 'en-GB', colorScheme: 'light' });
    await context.addInitScript((css) => document.addEventListener('DOMContentLoaded', () => { const s = document.createElement('style'); s.textContent = css; document.head.append(s); }), HIDE);
    const page = await context.newPage();
    if (step === 'blog') {
        for (const [path, name] of [['/blog/en/', 'lab-blog-en.png'], ['/blog/', 'lab-blog-de.png']]) {
            await page.goto(BASE + path, { waitUntil: 'networkidle' });
            await page.waitForTimeout(800);
            await page.screenshot({ path: out(name) });
            console.log(name, page.url());
        }
    } else if (step === 'article') {
        await page.goto(BASE + query, { waitUntil: 'networkidle' });
        await page.waitForTimeout(800);
        await page.screenshot({ path: out('lab-article.png') });
        console.log('lab-article.png', page.url());
    } else if (step === 'search') {
        await page.goto(`${BASE}/search/?tx_solr%5Bq%5D=${encodeURIComponent(query)}`, { waitUntil: 'networkidle' });
        await page.waitForTimeout(1200);
        await page.screenshot({ path: out('lab-search.png') });
        console.log('lab-search.png', page.url());
    }
} finally {
    await browser.close();
}
