/**
 * Shots of the film `members` (page /features/members/, 2026-12-20): an invented person registers, reads the
 * confirmation email on the page, confirms the account, searches the directory and opens the profile. The account
 * is deleted at the end (_tools/demo-member.mjs). The picture of the email ends above the confirmation link.
 *
 *   node packages/site_package/Build/Film/footage/members/capture.mjs
 *   ddev typo3 sitepackage:purge-demo-members
 */
import { chromium, open, region, shotsDir, sleep, visitor } from '../_tools/hub-capture.mjs';
import { confirmAndLogin, fillRegistration, leave, refuseNewsletterField, submitRegistration } from '../_tools/demo-member.mjs';
import { join } from 'node:path';

const dir = shotsDir('members');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();

try {
    const wide = await (await visitor(browser, { width: 1024, height: 900, dsf: 3 })).newPage();
    await open(wide, '/features/members/');
    const card = wide.getByText('Member directory', { exact: true }).last();
    await region(wide, file('opening'), { at: wide.getByRole('heading', { name: 'Try it' }).first(), left: 24, top: 40, width: 1024, ratio: 16 / 9, text: card });

    const page = await (await visitor(browser, { width: 700, height: 900, dsf: 3 })).newPage();
    const person = await fillRegistration(page, { username: 'robin.sample', firstName: 'Robin', lastName: 'Sample' });
    await refuseNewsletterField(page);
    const label = (text) => page.getByText(text, { exact: true }).first();
    await region(page, file('register'), { at: page.locator('label[for="femanager_field_username"]'), left: 24, top: 40, width: 700, text: page.locator('label[for="femanager_field_username"]') });
    await region(page, file('register-name'), { at: page.locator('label[for="femanager_field_firstName"]'), left: 24, top: 40, width: 700, text: page.locator('label[for="femanager_field_firstName"]') });
    const link = await submitRegistration(page);
    await region(page, file('mail'), { at: label('This e-mail was not sent'), left: 40, top: 54, width: 700, text: label('This e-mail was not sent') });
    await page.goto(link);
    await sleep(1000);
    const button = page.getByRole('button', { name: 'Confirm account' });
    await region(page, file('confirm'), { at: button, left: 24, top: 150, width: 700, text: button });
    await confirmAndLogin(page, link, person);
    try {
        await open(page, '/features/members/directory/');
        const field = label('Search members');
        await region(page, file('directory'), { at: field, left: 24, top: 40, width: 700, text: page.getByText('40 members').first() });
        await page.getByLabel('Search members').first().fill('Hamburg');
        await page.locator('main').getByRole('button', { name: 'Search' }).first().click();
        await page.waitForLoadState('load');
        await sleep(1200);
        await region(page, file('search'), { at: label('Search members'), left: 24, top: 40, width: 700, text: label('Show all members') });
        await open(page, '/features/members/profile/');
        await refuseNewsletterField(page);
        await region(page, file('profile'), { at: label('Your details'), left: 24, top: 40, width: 700, text: page.locator('main label').filter({ hasText: 'First name' }).first() });
        await label('Delete account').click();
        await sleep(500);
        const last = page.locator('main details[open]').getByRole('button').last();
        await region(page, file('delete'), { at: label('Delete account'), left: 40, top: 110, width: 700, text: last });
    } finally {
        await leave(page, person);
    }
} finally {
    await browser.close();
}
