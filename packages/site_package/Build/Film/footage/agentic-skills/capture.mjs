#!/usr/bin/env node
/**
 * Pictures of the agentic-skills film (films/remake/agentic-skills.mjs) from the lab, as a visitor:
 *
 *   node packages/site_package/Build/Film/footage/agentic-skills/capture.mjs [--only=hub,finder]
 *
 *   hub     the hub page /ai/agentic-skills/: its first screen (title, install), the TYPO3 Dev Companion
 *           section, the twelve groups, the community talks
 *   finder  the skill finder /ai/agentic-skills/find/ as a sequence: empty, a search typed, a group
 *           chosen, the install line of the group copied ("Copied")
 *
 * PNGs at 2 device px into footage/agentic-skills/shots/. The terminal pictures of the film (the install
 * run, the three results) are transcripts: footage/agentic-skills/raw/ and the skill films' footage.
 */

import { BASE, chromium, noBrokenImages, open, scrollTo, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const DIR = shotsDir('agentic-skills');
const browser = await chromium.launch();
try {
    if (wanted('hub')) {
        const context = await visitor(browser, { width: 1280, height: 720 });
        const page = await context.newPage();
        await open(page, '/ai/agentic-skills/');
        await noBrokenImages(page, 'hub-top');
        await shoot(page, join(DIR, 'hub-top.png'));
        for (const [name, heading, top] of [
            ['hub-companion', 'h2:has-text("Dev Companion")', 150],
            ['hub-groups', 'h2:has-text("12 groups")', 120],
            ['hub-community', 'h2:has-text("Built on talks")', 120],
        ]) {
            await scrollTo(page, heading, top);
            await noBrokenImages(page, name);
            await shoot(page, join(DIR, `${name}.png`));
        }
        // The Dev Companion diagram as the page shows it (Benjamin Kott / TYPO3, MIT licence, adapted; the credit is on it).
        const diagram = page.locator('img[src*="dev-companion-skills"]').first();
        await diagram.scrollIntoViewIfNeeded();
        await page.evaluate(() => window.scrollBy(0, -120));
        await sleep(900);
        await noBrokenImages(page, 'hub-diagram');
        await diagram.screenshot({ path: join(DIR, 'hub-diagram.png') });
        console.log('footage/agentic-skills/shots/hub-diagram.png');
        await context.close();
    }
    if (wanted('finder')) {
        // 3 device px: the last picture is taken in an 820 px window (below), and must still fill the film's band.
        // 900 CSS px (round 3): the group chips wrap inside the window, so the picture can show the page's full width readably.
        const context = await visitor(browser, { width: 900, height: 720, dsf: 3 });
        await context.grantPermissions(['clipboard-read', 'clipboard-write'], { origin: BASE });
        const page = await context.newPage();
        await open(page, '/ai/agentic-skills/find/');
        const search = page.locator('input[data-skillflow-search-input]').first();
        await scrollTo(page, 'text=Search the skills', 96);
        await shoot(page, join(DIR, 'finder-0-empty.png'));
        // A search typed like a person: the list filters as you type.
        await search.click();
        const typed = Date.now();
        await search.pressSequentially('upgrade', { delay: 90 });
        // The live search fetches the result page (about 4 to 6 s on the lab, 2026-12-05); wait for its count.
        await page.waitForFunction(() => /for .upgrade/.test(document.querySelector('[data-skillflow-search-status]')?.textContent ?? '')
            && document.querySelector('[data-skillflow-search-results]')?.getAttribute('aria-busy') !== 'true', null, { timeout: 60000 });
        console.log(`live search answered ${Date.now() - typed} ms after the first key`);
        await sleep(600);
        await shoot(page, join(DIR, 'finder-1-search.png'));
        // A group chosen: the chip is a link to the group's filter.
        await Promise.all([
            page.waitForLoadState('load'),
            page.locator('a.sf-chip[data-skillflow-key="group:proven-site-upgrade"]').first().click(),
        ]);
        await page.waitForURL(/group%3Aproven-site-upgrade|group:proven-site-upgrade/, { timeout: 60000 });
        await page.evaluate(() => document.fonts.ready);
        await sleep(1200);
        await scrollTo(page, 'text=Search the skills', 96);
        await shoot(page, join(DIR, 'finder-2-group.png'));
        // The group's install line, copied.
        // The group's pack card stands first in the list, its Copy button beside the line. In an 820 px window the
        // line wraps beside the button, so line and "Copied" fit one readable picture.
        await page.setViewportSize({ width: 820, height: 700 });
        await sleep(800);
        await page.locator('button.sf-copy:visible').first().evaluate((element) => { element.ownerDocument.scrollingElement.scrollTop += element.getBoundingClientRect().top - 330; });
        await sleep(600);
        await page.locator('button.sf-copy:visible').first().click();
        await sleep(400);
        await shoot(page, join(DIR, 'finder-3-copied.png'));
        const copied = await page.evaluate(() => navigator.clipboard.readText());
        console.log(`clipboard: ${copied}`);
        await context.close();
    }
} finally {
    await browser.close();
}
