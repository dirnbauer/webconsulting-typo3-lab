#!/usr/bin/env node
/**
 * Pictures of the themes film in the design of 2026-12-05 (films/remake/themes.mjs). A visitor's browser, no
 * backend, nothing written to the site:
 *
 *   node packages/site_package/Build/Film/footage/themes/capture.mjs [--only=home,pricing,cards,where]
 *
 *   home     the lab's start page, first screen, in the preset Ember (the opening)
 *   pricing  the first pricing table of /content-types/plans-pricing/ and the start page, each in Marine, Forest and
 *            Bloom (light) and Midnight (dark)
 *   cards    the top of one row of preset cards on /themes/ (Ember and Bloom), light and dark
 *   where    the section of /themes/ that says where a preset is set
 *
 * A preset is switched the way the site does it: the attribute data-shadcn-preset on the body (capture-frontend.mjs
 * does the same for the old film's stills). PNGs into footage/themes/shots/.
 */

import { join } from 'node:path';
import { chromium, noBrokenImages, open, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('themes');
const BAND = 2.05; // the answer band, 1728 x 843

async function preset(page, value) {
    await page.evaluate((name) => { document.body.dataset.shadcnPreset = name; }, value);
    await page.evaluate(async () => {
        const family = getComputedStyle(document.body).getPropertyValue('--d-font-sans').trim();
        if (family) { try { await document.fonts.load(`16px ${family}`); await document.fonts.load(`700 16px ${family}`); } catch {} }
        await document.fonts.ready;
    });
    await sleep(500);
}

const STILL = '*, *::before, *::after { transition: none !important; animation-duration: 0s !important; }';

const browser = await chromium.launch();
try {
    if (wanted('home')) {
        // The opening is full frame: 16:9, so that nothing of the page is cut at the sides.
        const context = await visitor(browser, { width: 1280, height: 720 });
        const page = await context.newPage();
        await open(page, '/');
        await page.addStyleTag({ content: STILL });
        await preset(page, 'ember');
        await noBrokenImages(page, 'home');
        await shoot(page, join(DIR, 'home-ember.png'));
        await context.close();
    }
    if (wanted('pricing')) {
        // The first pricing table of /content-types/plans-pricing/ (the element after the page's film), and the start
        // page's first screen, each in three presets (light) and one in dark mode.
        for (const [mode, names] of [['light', ['marine', 'forest', 'bloom']], ['dark', ['midnight']]]) {
            const context = await visitor(browser, { width: 1280, height: Math.round(1280 / BAND), mode });
            const page = await context.newPage();
            for (const [path, file] of [['/content-types/plans-pricing/', 'pricing'], ['/', 'home']]) {
                await open(page, path);
                await page.addStyleTag({ content: STILL });
                const top = file === 'home' ? 0 : await page.evaluate(() => {
                    const anchors = [...document.querySelectorAll('a[id^="c"]')].filter((a) => /^c\d+$/.test(a.id));
                    const tops = anchors.map((a) => a.getBoundingClientRect().top + window.scrollY);
                    const index = anchors.findIndex((a, i) => {
                        const from = tops[i], to = tops[i + 1] ?? Infinity;
                        return i > 0 && [...document.querySelectorAll('main *')].some((e) => e.childElementCount === 0 && /[€$]\s?\d/.test(e.textContent)
                            && e.getBoundingClientRect().top + window.scrollY >= from && e.getBoundingClientRect().top + window.scrollY < to);
                    });
                    return index < 0 ? null : tops[index] - 89;
                });
                if (top === null) { console.warn(`${path}: no element with a price found`); continue; }
                for (const name of names) {
                    await preset(page, name);
                    await page.evaluate((y) => window.scrollTo(0, y), top);
                    await sleep(400);
                    await shoot(page, join(DIR, `${file}-${name}-${mode}.png`));
                }
            }
            await context.close();
        }
    }
    if (wanted('cards')) {
        // The top of one row of preset cards (Ember and Bloom): name, description, colours, buttons and the first rows
        // of the card's table. In an 860 CSS px window the cards stand two to a row and their text reaches 24 px in the
        // film's band (12.5 CSS px of ink x 2.2 device px x 0.91); a whole card (500 px tall) would be too small to read.
        for (const mode of ['light', 'dark']) {
            const context = await visitor(browser, { width: 860, height: 800, mode, dsf: 2.2 });
            const page = await context.newPage();
            await open(page, '/themes/');
            const card = await page.evaluate(() => {
                const name = [...document.querySelectorAll('*')].find((e) => e.childElementCount === 0 && e.textContent.trim() === 'Ember');
                let box = name;
                while (box?.parentElement && box.getBoundingClientRect().height < 200) box = box.parentElement;
                const r = box?.getBoundingClientRect();
                return r ? { top: r.top + window.scrollY, height: r.height } : null;
            });
            if (!card) throw new Error('/themes/: no card "Ember"');
            await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
            const height = Math.round(860 / BAND);
            await page.evaluate((y) => window.scrollTo(0, y), Math.round(card.top - 14));
            await sleep(900);
            await shoot(page, join(DIR, `cards-${mode}.png`), { x: 0, y: 0, width: 860, height });
            console.log(`cards ${mode}: card height ${Math.round(card.height)} CSS px in a ${height} px window`);
            await context.close();
        }
    }
    if (wanted('where')) {
        const context = await visitor(browser, { width: 900, height: 800, dsf: 2.2 });
        const page = await context.newPage();
        await open(page, '/themes/');
        const top = await page.evaluate(() => {
            const head = [...document.querySelectorAll('h1, h2, h3')].find((e) => e.textContent.trim() === 'A new theme needs no rebuild');
            return head ? head.getBoundingClientRect().top + window.scrollY : null;
        });
        if (top === null) throw new Error('/themes/: no heading "A new theme needs no rebuild"');
        await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
        await page.evaluate((y) => window.scrollTo(0, y), Math.round(top - 36));
        await sleep(900);
        await shoot(page, join(DIR, 'where.png'), { x: 0, y: 0, width: 900, height: Math.round(900 / BAND) });
        await context.close();
    }
} finally {
    await browser.close();
}
