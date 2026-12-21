/**
 * Shots of the film `jobs` (page /desiderio/extensions/jobs/, 2026-12-20): the job list with a filter, salaries in two
 * languages, the page of a job and the application form with two mistakes. The form is sent once with missing
 * details: the server answers with the list of errors, and nothing is stored or sent.
 *
 *   node packages/site_package/Build/Film/footage/jobs/capture.mjs [--only=list,errors]
 */
import { chromium, open, region, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const dir = shotsDir('jobs');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();
const view = async (path, size = {}) => {
    const context = await visitor(browser, { width: 1024, height: 900, dsf: 3, ...size });
    const page = await context.newPage();
    await open(page, path);
    return page;
};

try {
    if (wanted('list')) {
        const page = await view('/desiderio/extensions/jobs/list/');
        const card = page.getByText('Receptionist for the Summer Season').first();
        await region(page, file('opening'), { at: card, left: 40, top: 92, width: 1024, ratio: 16 / 9, text: card });
        await page.setViewportSize({ width: 700, height: 900 });
        await sleep(600);
        const filters = page.locator('#job-filter-division');
        await region(page, file('filters'), { at: filters, left: 32, top: 60, width: 700, text: page.getByText('Career level', { exact: true }).first() });
        await filters.selectOption('Software development');
        await page.getByRole('button', { name: 'Show positions' }).click();
        await page.waitForLoadState('load');
        await sleep(1200);
        await region(page, file('filtered'), { at: '#job-filter-division', left: 32, top: 60, width: 700, text: page.getByRole('heading', { name: /^Open positions/ }).last() });
        await page.context().close();
    }
    if (wanted('salary')) {
        for (const [name, path, title, salary] of [['en', '/desiderio/extensions/jobs/list/', 'Junior Data Analyst, 30 hours', /HUF/], ['de', '/de/desiderio/extensions/jobs/list/', 'Junior-Datenanalyst:in, 30 Stunden', /HUF/]]) {
            const page = await view(path, { width: 820 });
            await region(page, file(`salary-${name}`), { at: page.getByText(title).first(), left: 48, top: 70, width: 820, text: page.getByText(salary).first() });
            await page.context().close();
        }
    }
    if (wanted('job')) {
        const page = await view('/desiderio/extensions/jobs/detail/customer-support-remote-austria/');
        await region(page, file('job'), { at: page.getByRole('heading', { name: 'At a glance' }).first(), left: 674, top: 40, width: 960, text: page.getByText('from €2,350 per month').first() });
        await region(page, file('contact'), { at: page.getByRole('heading', { name: 'Contact person' }).first(), left: 674, top: 260, width: 960, text: page.getByRole('heading', { name: 'Contact person' }).first() });
        await page.context().close();
    }
    if (wanted('errors')) {
        const page = await view('/desiderio/extensions/jobs/apply/');
        await region(page, file('demo'), { at: page.getByText('Files and follow-up').first(), left: 80, top: 100, width: 960, text: page.getByText('You can send the form without a CV').first() });
        await page.getByLabel('First name').first().fill('Nora');
        await page.getByLabel('Email').first().fill('nora.example');
        // Without the browser's own check the server answers, as it does for a visitor whose browser checks nothing.
        await page.evaluate(() => document.querySelectorAll('form').forEach((form) => { form.noValidate = true; }));
        await page.getByRole('button', { name: 'Send application' }).click();
        await page.waitForLoadState('load');
        await sleep(1200);
        await region(page, file('errors'), { at: page.getByText('3 fields need your attention').first(), left: 40, top: 60, width: 760, text: page.getByText('3 fields need your attention').first(), box: page.locator('[role="alert"], [data-slot="alert"]').filter({ hasText: '3 fields need your attention' }).first() });
        await page.context().close();
    }
} finally {
    await browser.close();
}
