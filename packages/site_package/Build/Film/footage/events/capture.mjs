/**
 * Shots of the film `events` (page /desiderio/extensions/events/, 2026-12-20): list, calendar, prices, waiting list,
 * content elements and registration of the 24 sample conferences. Visitor pages only; the registration form is
 * filled with invented details and never sent.
 *
 *   node packages/site_package/Build/Film/footage/events/capture.mjs [--only=list,prices]
 */
import { chromium, open, region, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const dir = shotsDir('events');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();
const view = async (path, size = {}) => {
    const context = await visitor(browser, { width: 1280, height: 900, dsf: 3, ...size });
    const page = await context.newPage();
    await open(page, path);
    return page;
};

try {
    if (wanted('list')) {
        // The opening picture: the first three cards, full frame.
        const page = await view('/desiderio/extensions/events/list/', { width: 1064 });
        await region(page, file('list'), { at: page.getByText('24 events', { exact: true }).first(), left: 24, top: 24, width: 1064, ratio: 16 / 9, text: page.getByText('AI in the Hospital: What Doctors Use in 2027').first() });
        await page.context().close();
    }
    if (wanted('filters')) {
        // A narrower window: every filter of a row and the cards stay inside the picture.
        const page = await view('/desiderio/extensions/events/list/', { width: 900 });
        await region(page, file('filter-all'), { at: page.getByText('Region', { exact: true }).first(), left: 32, top: 20, width: 860, text: page.getByRole('link', { name: 'Europe', exact: true }).first() });
        await page.getByRole('link', { name: 'USA', exact: true }).first().click();
        await page.waitForLoadState('load');
        await page.getByRole('link', { name: 'Conference', exact: true }).first().click();
        await page.waitForLoadState('load');
        await sleep(800);
        await region(page, file('filter-usa'), { at: page.getByText('Region', { exact: true }).first(), left: 32, top: 20, width: 860, text: page.getByRole('link', { name: 'Conference', exact: true }).first() });
        await page.context().close();
    }
    if (wanted('calendar')) {
        const page = await view('/desiderio/extensions/events/calendar/2027/3/', { width: 1024 });
        await region(page, file('calendar'), { at: page.getByRole('heading', { name: 'March 2027' }).first(), left: 24, top: 8, width: 1000 });
        await page.context().close();
        const narrow = await view('/desiderio/extensions/events/calendar/2027/3/', { width: 620, height: 900 });
        await region(narrow, file('calendar-narrow'), { at: narrow.getByRole('heading', { name: 'March 2027' }).first(), left: 20, top: 16, width: 620 });
        await narrow.context().close();
    }
    if (wanted('prices')) {
        const page = await view('/desiderio/extensions/events/event/ai-paris-2027/', { width: 800 });
        const price = page.getByText('Price', { exact: true }).first();
        const early = page.getByText('Early bird', { exact: true }).first();
        await region(page, file('prices'), { at: price, left: 80, top: 60, width: 800, text: early });
        await region(page, file('early-bird'), { at: early, left: 60, top: 58, width: 600, text: page.getByText('For everyone who books early').first() });
        await page.context().close();
    }
    if (wanted('content')) {
        const page = await view('/desiderio/extensions/events/event/ai-paris-2027/', { width: 1024 });
        await region(page, file('travel'), { at: page.getByRole('heading', { name: 'How to get there' }).first(), left: 20, top: 40, width: 960, text: page.getByText('By train').first() });
        await region(page, file('hotels'), { at: page.getByRole('heading', { name: 'Hotels near the venue' }).first(), left: 320, top: 40, width: 960, text: page.getByText('Hôtel Tolbiac Jardin').first() });
        await page.context().close();
    }
    if (wanted('waiting')) {
        const page = await view('/desiderio/extensions/events/registration/ai-lisbon-2027/', { width: 1024 });
        await region(page, file('waiting'), { at: page.getByText('The event is fully booked').first(), left: 60, top: 170, width: 900, text: page.getByText('With this form you join the waiting list.').first(), box: page.locator('[role="alert"], [role="status"], [data-slot="alert"]').filter({ hasText: 'The event is fully booked' }).first() });
        await page.context().close();
    }
    if (wanted('registration')) {
        const page = await view('/desiderio/extensions/events/registration/ai-austin-2027/');
        await page.getByLabel('First name').first().fill('Nora');
        await page.getByLabel('Last name').first().fill('Example');
        await page.getByLabel('E-mail').first().fill('nora@example.org');
        await page.getByLabel('Organisation').first().fill('Sample Association');
        await page.getByLabel('Number of participants').first().selectOption('3');
        await sleep(800);
        await page.getByLabel('Team name').first().fill('Three Agents');
        await page.evaluate(() => document.activeElement?.blur());
        await region(page, file('registration'), { at: page.getByText('Participation', { exact: true }).first(), left: 32, top: 20, width: 860, text: page.getByText('You can register up to 5 people').first() });
        await page.context().close();
    }
} finally {
    await browser.close();
}
