#!/usr/bin/env node
/**
 * Backend stills for the overview films, where a tour screenshot from
 * Desiderio's Styleguide folder does not fit: the Desiderio tour shows the
 * page module in German, the film is English.
 *
 *   ddev exec php packages/site_package/Build/Film/backend-session.php 9 > var/film/backend-session.txt
 *   node capture-backend.mjs [--only=stills|screens]
 *
 * Writes JPEG stills to <cache>/footage/stills/backend/ and their list to
 * footage.json under "stills-backend". Each still is one content element's
 * card in the page module, in the default language, with the backend in dark.
 *
 * SCREENS are whole backend windows (1920 × 1080 PNG, dark) at the names the
 * films use, so a lost cache does not blank them (added 2026-12-04, WP7 film
 * batch). Use the English-speaking admin `claude` (be_users 9), as the films do.
 */

import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { BASE, DSF, FOOTAGE, VIEW, argument, backendContext, chromium, remember, sleep } from './lib/capture.mjs';

const only = argument('only');

const STILLS = [
    // The 3-column feature grid of the Desiderio feature page, as in the tour shot.
    { name: 'desiderio-page-module', page: 667, element: 167616 },
];

const SCREENS = [
    // skills-security-operations, typo3-backend-rights (films/skill-footage.mjs): the Users module, groups view.
    { file: 'stills/wp6d/backend-rights-groups.png', path: '/typo3/module/users/management/BackendUser/groups', ready: 'text=Backend user groups' },
];

const browser = await chromium.launch();
try {
    const { context } = await backendContext(browser, {});
    const page = await context.newPage();
    await page.emulateMedia({ colorScheme: 'dark' });
    const dir = join(FOOTAGE, 'stills/backend');
    mkdirSync(dir, { recursive: true });
    const stills = [];
    for (const still of only === 'screens' ? [] : STILLS) {
        await page.goto(`${BASE}/typo3/module/web/layout?id=${still.page}&language=0`, { waitUntil: 'load', timeout: 240000 });
        // The module runs in the backend's content frame.
        const card = page.frameLocator('#typo3-contentIframe').locator(`#element-tt_content-${still.element} > .t3-page-ce-element`);
        await card.waitFor({ timeout: 120000 });
        await card.scrollIntoViewIfNeeded();
        await sleep(800);
        const box = await card.boundingBox();
        if (!box) throw new Error(`No card for tt_content ${still.element}`);
        const margin = 12;
        const clip = {
            x: Math.max(0, box.x - margin),
            y: Math.max(0, box.y - margin),
            width: Math.min(VIEW.width, box.width + 2 * margin),
            height: box.height + 2 * margin,
        };
        const file = join(dir, `${still.name}.jpg`);
        await page.screenshot({ path: file, type: 'jpeg', quality: 92, clip });
        stills.push({ name: still.name, file: `stills/backend/${still.name}.jpg`, width: Math.round(clip.width * DSF), height: Math.round(clip.height * DSF) });
        console.log(`${still.name}: ${file}`);
    }
    if (only !== 'screens') remember('stills-backend', { kind: 'stills', stills });
    for (const screen of only === 'stills' ? [] : SCREENS) {
        const response = await page.goto(BASE + screen.path, { waitUntil: 'load', timeout: 240000 });
        if (response?.status() !== 200) throw new Error(`${screen.path}: HTTP ${response?.status()}`);
        if (/\/typo3\/login/.test(page.url())) throw new Error(`${screen.path}: login screen (session expired?)`);
        await page.frameLocator('#typo3-contentIframe').locator(screen.ready).first().waitFor({ timeout: 120000 });
        await sleep(1500);
        mkdirSync(join(FOOTAGE, screen.file, '..'), { recursive: true });
        await page.screenshot({ path: join(FOOTAGE, screen.file) });
        console.log(`${screen.file}: ${join(FOOTAGE, screen.file)}`);
    }
} finally {
    await browser.close();
}
