#!/usr/bin/env node
/**
 * Pictures of the desiderio film (films/remake/desiderio.mjs) that the Styleguide screenshots do not hold:
 *
 *   node packages/site_package/Build/Film/footage/desiderio/capture.mjs [--only=hero,cost,groups]
 *
 *   hero   the first screen of /desiderio/design-system/ (visitor): the page's own promise; 16:9, the opening is full frame
 *   cost   the question "What does it cost?" on that page, opened (visitor)
 *   groups the groups of /content-types/, "Find an element by what you need" (visitor)
 *
 * PNGs at 3 device px into footage/desiderio/shots/.
 */

import { join } from 'node:path';
import { chromium, noBrokenImages, open, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('desiderio');
const PATH = '/desiderio/design-system/';
const WIDTH = 1060;
const HEIGHT = Math.round(WIDTH / 2.05);

const browser = await chromium.launch();
try {
    if (wanted('hero')) {
        const context = await visitor(browser, { width: WIDTH, height: 800, dsf: 3 });
        const page = await context.newPage();
        await open(page, PATH);
        await noBrokenImages(page, 'hero');
        await shoot(page, join(DIR, 'page-hero.png'), { x: 0, y: 0, width: WIDTH, height: Math.round(WIDTH * 9 / 16) });
        await context.close();
    }
    if (wanted('cost')) {
        const context = await visitor(browser, { width: WIDTH, height: 800, dsf: 3 });
        const page = await context.newPage();
        await open(page, PATH);
        const question = page.locator('.faq__question-text', { hasText: 'What does it cost?' }).first();
        await question.scrollIntoViewIfNeeded();
        await question.click();
        await sleep(900);
        // The sticky site header would lie over the question: it is left out of this one picture.
        await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
        const top = await question.evaluate((element) => element.getBoundingClientRect().top + window.scrollY);
        await page.evaluate((y) => window.scrollTo(0, y), Math.round(top - 190));
        await sleep(900);
        const text = await page.evaluate(() => document.body.innerText.includes('free under GPL-2.0-or-later'));
        if (!text) throw new Error('cost: the answer is not on the page');
        await shoot(page, join(DIR, 'faq-cost.png'), { x: 0, y: 0, width: WIDTH, height: HEIGHT });
        await context.close();
    }
    if (wanted('groups')) {
        const context = await visitor(browser, { width: WIDTH, height: 800, dsf: 3 });
        const page = await context.newPage();
        await open(page, '/content-types/');
        await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
        const top = await page.evaluate(() => {
            const head = [...document.querySelectorAll('h2, h3')].find((e) => e.textContent.trim() === 'Find an element by what you need');
            return head ? head.getBoundingClientRect().top + window.scrollY : null;
        });
        if (top === null) throw new Error('groups: no heading "Find an element by what you need"');
        await page.evaluate((y) => window.scrollTo(0, y), Math.round(top - 185));
        await sleep(900);
        await noBrokenImages(page, 'groups');
        await shoot(page, join(DIR, 'content-groups.png'), { x: 0, y: 0, width: WIDTH, height: HEIGHT });
        await context.close();
    }
} finally {
    await browser.close();
}
