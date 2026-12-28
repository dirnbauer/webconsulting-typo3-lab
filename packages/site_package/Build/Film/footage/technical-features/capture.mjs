/**
 * Shots of the film `technical-features` (page /technical-features/, 2026-12-19): one Desiderio element,
 * desiderio/feature-grid-3, from its schema to the page: the first such element on
 * /desiderio/content-elements/features-benefits/ in the local lab, found by its class because every seed gives it
 * a new uid. Its files are shown as terminals in the film.
 *
 * From the lab root, on the host, with DDEV running:
 *   bash packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *     node packages/site_package/Build/Film/footage/technical-features/capture.mjs [--only=element-light,form]
 */
import { backend, chromium, module, noBrokenImages, open, scrollTo, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const PATH = '/desiderio/content-elements/features-benefits/';
const SECTION = 'a[id^="c"] + section.feature-grid-3';
const dir = shotsDir('technical-features');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();

try {
    for (const mode of ['light', 'dark']) {
        const name = `element-${mode}`;
        if (!wanted(name)) continue;
        const context = await visitor(browser, { width: 1280, height: 760, mode });
        const page = await context.newPage();
        await open(page, PATH);
        await scrollTo(page, SECTION, 104);
        await noBrokenImages(page, name);
        await shoot(page, file(name));
        await context.close();
    }

    if (wanted('form')) {
        const visit = await visitor(browser);
        const front = await visit.newPage();
        await open(front, PATH, { scroll: false });
        const record = await front.locator(SECTION).first().evaluate((section) => section.previousElementSibling.id.slice(1));
        await visit.close();
        const { context, page } = await backend(browser, { width: 1280, height: 900 });
        await module(page, `/typo3/record/edit?edit%5Btt_content%5D%5B${record}%5D=edit`, 'form');
        await sleep(1500);
        await shoot(page, file('form'));
        await context.close();
    }

    if (wanted('hero')) {
        // The hero picture of the page: the section at 16:10 (desiderio/hero-saas crops to that ratio).
        // At 960 CSS px the three cards and their heading fill that frame.
        const width = 960;
        const context = await visitor(browser, { width, height: 1000, dsf: 2.5 });
        const page = await context.newPage();
        await open(page, PATH);
        await scrollTo(page, SECTION, 120);
        const heading = await page.locator(`${SECTION} h2`).first().boundingBox();
        await shoot(page, file('hero'), { x: 0, y: Math.max(0, heading.y - 28), width, height: width * 10 / 16 });
        await context.close();
    }
} finally {
    await browser.close();
}
