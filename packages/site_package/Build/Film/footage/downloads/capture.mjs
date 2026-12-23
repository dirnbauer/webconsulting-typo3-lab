/**
 * Shots of the film `downloads` (page /desiderio/extensions/downloads/, 2026-12-20): the public file, the files for members,
 * how the signed link is checked, and what a copied link does. Two invented demo accounts (_tools/demo-member.mjs)
 * are made for it: one copies a link, the other one opens it and gets 403 with the page "No access with this
 * account"; a visitor without login lands on the login page. Both accounts are deleted at the end. No link, token or password is printed or in a picture.
 *
 *   node packages/site_package/Build/Film/footage/downloads/capture.mjs [--only=pages,members,denied]
 *   ddev typo3 sitepackage:purge-demo-members
 */
import { chromium, open, region, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { confirmAndLogin, fillRegistration, leave, submitRegistration } from '../_tools/demo-member.mjs';
import { join } from 'node:path';

const dir = shotsDir('downloads');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();
const tab = async (size = {}) => (await visitor(browser, { width: 700, height: 900, dsf: 3, ...size })).newPage();

try {
    if (wanted('pages')) {
        const page = await tab();
        await open(page, '/desiderio/extensions/downloads/public/');
        const title = page.getByText('Guide to the member area').first();
        await region(page, file('public'), { at: page.getByRole('heading', { name: 'Getting started' }).first(), left: 24, top: 70, width: 700, text: title });
        const wide = await tab({ width: 900 });
        await open(wide, '/desiderio/extensions/downloads/');
        const table = wide.getByText('Member with the link of somebody else').first();
        await region(wide, file('table'), { at: wide.locator('table').first(), left: 12, top: 50, width: 876, text: table, box: wide.locator('tr').filter({ hasText: 'Member of the project team' }).first() });
        await page.goto(wide.url());
        await sleep(800);
        const step = page.getByText('TYPO3 writes a signed link').first();
        await region(page, file('signed'), { at: step, left: 100, top: 44, width: 700, text: step });
        await wide.getByText('How long a link works').first().click();
        await sleep(600);
        const long = wide.getByText('How long a link works').first();
        await region(wide, file('expires'), { at: long, left: 40, top: 120, width: 800, text: long });
        await page.context().close();
        await wide.context().close();
    }
    if (wanted('members') || wanted('denied')) {
        const one = await tab();
        const two = await tab();
        const people = [
            [one, { username: 'robin.sample', firstName: 'Robin', lastName: 'Sample' }],
            [two, { username: 'alex.example', firstName: 'Alex', lastName: 'Example' }],
        ];
        const joined = [];
        try {
            for (const [page, name] of people) {
                const person = await fillRegistration(page, name);
                await confirmAndLogin(page, await submitRegistration(page), person);
                joined.push([page, person]);
            }
            await open(one, '/desiderio/extensions/downloads/members/');
            if (wanted('members')) {
                const heading = one.getByRole('heading', { name: 'Profile and access' }).first();
                await region(one, file('members'), { at: heading, left: 24, top: 30, width: 700, text: one.getByText('Checklist for a complete profile').first() });
                await region(one, file('group'), { at: one.getByText('One more list for one group').first(), left: 80, top: 120, width: 700, text: one.getByText('One more list for one group').first() });
                await one.setViewportSize({ width: 1024, height: 900 });
                await sleep(600);
                await region(one, file('opening'), { at: one.getByRole('heading', { name: 'Downloads for members' }).first(), left: 24, top: 60, width: 1024, ratio: 16 / 9, text: one.getByText('Checklist for a complete profile').first() });
            }
            const link = await one.locator('main a[href*="securedl"]').first().getAttribute('href');
            const copied = new URL(link, one.url()).href;
            const denied = await two.goto(copied);
            if (denied.status() !== 403) throw new Error(`The copied link answered ${denied.status()}, not 403.`);
            await sleep(600);
            const title = two.getByRole('heading', { name: 'No access with this account', level: 1 });
            if (!(await title.count()) || !(await two.locator('header').count()) || !(await two.locator('footer').count())) throw new Error('403 without the designed page.');
            await region(two, file('denied'), { at: title, left: 24, top: 30, width: 700, text: two.getByText('Did somebody send you this link?').first() });
            const nobody = await tab();
            await nobody.goto(copied);
            if (!/\/desiderio\/extensions\/login\/form\//.test(nobody.url())) throw new Error('A visitor without login did not reach the login page.');
            await sleep(1000);
            if (wanted('members')) await region(nobody, file('login'), { at: nobody.getByText('Username', { exact: true }).first(), left: 24, top: 60, width: 700, text: nobody.getByText('Forgot your password?').first() });
            await nobody.context().close();
        } finally {
            for (const [page, person] of joined) await leave(page, person);
        }
    }
} finally {
    await browser.close();
}
