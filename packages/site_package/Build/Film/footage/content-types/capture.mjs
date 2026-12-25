#!/usr/bin/env node
/**
 * Pictures of the content-types film (films/remake/content-types.mjs): the hub page /content-types/ as a
 * visitor sees it, in a 900 px window at 3 device px so that the cards' text is readable in the film's band.
 *
 *   node packages/site_package/Build/Film/footage/content-types/capture.mjs [--only=top,groups,free]
 *
 *   top      the page's first screen: "All 244 elements, sorted into 10 groups"
 *   groups   the group cards under "Find an element by what you need"
 *   free     the closing banner "All 244 elements are in the free package"
 *
 * PNGs into footage/content-types/shots/.
 */

import { join } from 'node:path';
import { chromium, noBrokenImages, open, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('content-types');
const WIDTH = 900;
const HEIGHT = 760;

/** Scrolls the leaf element with exactly this text to `top` px below the window's top. */
async function toText(page, text, top) {
    const y = await page.evaluate((wanted) => {
        const leaf = [...document.querySelectorAll('main *')].find((e) => e.childElementCount === 0 && e.textContent.trim() === wanted);
        return leaf ? leaf.getBoundingClientRect().top + window.scrollY : null;
    }, text);
    if (y == null) throw new Error(`/content-types/: no text "${text}"`);
    await page.evaluate((to) => window.scrollTo(0, to), Math.max(0, Math.round(y - top)));
    await sleep(900);
}

const browser = await chromium.launch();
try {
    for (const [name, text, top] of [['top', null, 0], ['groups', 'Find an element by what you need', 110], ['groups-2', 'Plans and pricing', 60], ['free', 'All 244 elements are in the free package', 220]]) {
        if (!wanted(name.replace(/-\d$/, ''))) continue;
        const context = await visitor(browser, { width: WIDTH, height: HEIGHT, dsf: 3 });
        const page = await context.newPage();
        await open(page, '/content-types/');
        if (name === 'top') {
            // Keep the film out of its own opening shot and show the group cards below the title.
            await page.addStyleTag({ content: '.feature-video, .lab-transcript { display: none !important; }' });
        }
        if (name === 'free') {
            // Frame the price banner on its own background, without the adjacent white sections.
            await page.addStyleTag({ content: '.cta-banner { min-height: 100vh; display: grid; align-items: center; }' });
        }
        if (text) {
            // The sticky site header would lie over the cards: it is left out of these pictures.
            await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
            if (name === 'free') {
                await page.locator('.cta-banner').evaluate(banner => banner.scrollIntoView({ block: 'center' }));
                await sleep(900);
            } else {
                await toText(page, text, top);
            }
        } else {
            await page.evaluate(() => window.scrollTo(0, 0));
            await sleep(600);
        }
        await noBrokenImages(page, name);
        await shoot(page, join(DIR, `hub-${name}.png`));
        await context.close();
    }
} finally {
    await browser.close();
}
