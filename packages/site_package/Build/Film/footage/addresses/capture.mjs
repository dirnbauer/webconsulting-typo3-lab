/**
 * Shots of the film `addresses` (page /desiderio/extensions/addresses/, 2026-12-20): the address search with its filters, an
 * address page in two languages, the field behind the opening hours, and the sitewide search with the filters of
 * two content types.
 *
 *   node packages/site_package/Build/Film/footage/addresses/capture.mjs [--only=filters,search]
 *
 * `hours-field` needs a backend session of an English-speaking admin (backend-session.php, README) in FILM_SESSION
 * and the uid of the address "Ulmotal School" in RECORD; nothing is saved there.
 */
import { backend, chromium, module, moduleRegion, open, region, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const dir = shotsDir('addresses');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();
const view = async (path, size = {}) => {
    const context = await visitor(browser, { width: 1024, height: 900, dsf: 3, ...size });
    const page = await context.newPage();
    await open(page, path);
    return page;
};
/** Ticks a filter; the page loads again with the results. */
const tick = async (page, facet, value) => {
    await Promise.all([page.waitForURL((url) => url.href.includes(value), { timeout: 60000 }), page.locator(`[id="d-facet-${facet}-${value}"]`).check()]);
    await page.waitForLoadState('load');
    await sleep(1200);
    console.log(`${facet} ${value}: ${(await page.locator('main').innerText()).match(/Found [^.]*/)?.[0]}`);
};

try {
    if (wanted('filters')) {
        const page = await view('/desiderio/extensions/addresses/search/');
        const found = () => page.getByText(/^\s*Found /).first();
        const shot = async (name, extra = {}) => {
            await page.evaluate(() => document.activeElement?.blur());
            await region(page, file(name), { at: page.locator('main input[type="search"]').first(), left: 322, top: 40, width: 960, text: found(), ...extra });
        };
        await shot('search');
        await shot('opening', { ratio: 16 / 9 });
        await tick(page, 'addressIndustry', 'Retail');
        await tick(page, 'addressIndustry', 'Education');
        await shot('two-industries');
        await tick(page, 'addressOpen', 'saturday');
        await shot('saturday', { box: page.getByText(/^\s*Narrowed by/).first().locator('xpath=..') });
        await page.context().close();
    }
    if (wanted('address')) {
        for (const [language, prefix, heading] of [['en', '', 'Opening hours'], ['de', '/de', 'Öffnungszeiten']]) {
            const page = await view(`${prefix}/desiderio/extensions/addresses/directory/ulmotal-school`, { width: 700 });
            await region(page, file(`hours-${language}`), { at: page.getByText(heading, { exact: true }).first(), left: 60, top: 60, width: 700, text: page.getByText(/Tuesday|Dienstag/).first() });
            await page.context().close();
        }
    }
    if (wanted('types')) {
        const page = await view('/search/?tx_solr[q]=language', { height: 1400 });
        const results = 'main input[type="search"]';
        await region(page, file('site-search'), { at: results, left: 310, top: 40, width: 960, text: page.getByText(/^\s*Found /).first() });
        // The type is ticked, the filters of that type stand below it.
        await tick(page, 'type', 'tx_sfeventmgt_domain_model_event');
        await region(page, file('type-events'), { at: results, left: 310, top: -180, width: 900, text: page.locator('main').getByText('Country', { exact: true }).first() });
        const jobs = await view('/search/?tx_solr[q]=language', { height: 1400 });
        await tick(jobs, 'type', 'tx_jobapplications_domain_model_posting');
        await region(jobs, file('type-jobs'), { at: results, left: 310, top: -180, width: 900, text: jobs.locator('main').getByText('Category', { exact: true }).first() });
        await jobs.context().close();
        await page.context().close();
    }
    if (wanted('hours-field') && process.env.RECORD && process.env.FILM_SESSION) {
        const { context, page } = await backend(browser, { width: 1000, height: 1900, dsf: 3 });
        const frame = await module(page, `/typo3/record/edit?edit%5Btt_address%5D%5B${process.env.RECORD}%5D=edit`, 'form');
        await frame.getByRole('tab', { name: 'Profile' }).click();
        await sleep(800);
        await moduleRegion(page, file('hours-field'), { at: frame.getByText('Opening hours', { exact: true }).first(), left: 20, top: 90, width: 756, text: frame.getByText('Opening hours', { exact: true }).first() });
        await context.close();
    }
} finally {
    await browser.close();
}
