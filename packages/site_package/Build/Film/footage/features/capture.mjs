#!/usr/bin/env node
/**
 * Pictures of the features film (films/remake/features.mjs), both from the visitor's page /features/:
 *
 *   node packages/site_package/Build/Film/footage/features/capture.mjs [--only=hub,editing]
 *
 *   hub       the first screen of /features/: "17 website tools", "Ready-made tools for your client sites"
 *   editing   the section "Editing that saves editors clicks" with its first row of cards
 *
 * PNGs into footage/features/shots/: hub at 3 device px and 16:9 (the opening fills the frame), editing at 3 device px
 * in the film's 2.05:1 answer band.
 */

import { join } from 'node:path';
import { chromium, noBrokenImages, open, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('features');
const WIDTH = 1060;
const HEIGHT = Math.round(WIDTH / 2.05);

const browser = await chromium.launch();
try {
    if (wanted('hub')) {
        // The opening fills the whole 16:9 frame: 3 device px, so 1920 x 1080 is covered without enlarging.
        const context = await visitor(browser, { width: WIDTH, height: 800, dsf: 3 });
        const page = await context.newPage();
        await open(page, '/features/');
        await page.evaluate(() => window.scrollTo(0, 0));
        await sleep(900);
        await shoot(page, join(DIR, 'hub-top.png'), { x: 0, y: 0, width: WIDTH, height: Math.round(WIDTH * 9 / 16) });
        await context.close();
    }
    if (wanted('editing')) {
        // 3 device px (fix round, 2026-12-12): the film shows the middle of the section, and 2 device px were too few to
        // bring it closer than the whole picture.
        const context = await visitor(browser, { width: WIDTH, height: 800, dsf: 3 });
        const page = await context.newPage();
        await open(page, '/features/');
        const top = await page.evaluate(() => {
            const head = [...document.querySelectorAll('h2, h3')].find((e) => e.textContent.trim() === 'Editing that saves editors clicks');
            return head ? head.getBoundingClientRect().top + window.scrollY : null;
        });
        if (top == null) throw new Error('/features/: no heading "Editing that saves editors clicks"');
        // The sticky site header would lie over the section's heading: it is left out of this one picture.
        await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
        await page.evaluate((y) => window.scrollTo(0, y), Math.round(top - 36));
        await sleep(900);
        await noBrokenImages(page, 'editing');
        await shoot(page, join(DIR, 'editing-section.png'), { x: 0, y: 0, width: WIDTH, height: HEIGHT });
        await context.close();
    }
} finally {
    await browser.close();
}
