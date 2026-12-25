/**
 * Accounts for the films `members` and `downloads` (2026-12-20): an invented person registers on the demo page,
 * confirms the account and logs in, all through the forms a visitor uses. The password is made here, stays in
 * memory and is never printed. `leave` deletes the account in its own profile; femanager only marks the row, so run
 *
 *   ddev typo3 sitepackage:purge-demo-members
 *
 * afterwards, which removes deleted demo accounts for good. The address is the username at example.org (RFC 2606).
 * femanager refuses more than ten registrations per hour from one address.
 */
import { randomBytes } from 'node:crypto';
import { open, sleep } from './hub-capture.mjs';

const settled = async (page) => { await page.waitForLoadState('load'); await sleep(1200); };

/** Fills in the registration form and returns the person; `submitRegistration` sends it and returns the confirmation link. */
export async function fillRegistration(page, { username, firstName, lastName }) {
    const person = { username, firstName, lastName, password: `${randomBytes(9).toString('base64url')}aA7!` };
    await open(page, '/desiderio/extensions/members/register/');
    await page.locator('#femanager_field_username').fill(username);
    await page.locator('#femanager_field_email').fill(`${username}@example.org`);
    await page.locator('#femanager_field_password').fill(person.password);
    await page.locator('#femanager_field_password_repeat').fill(person.password);
    await page.locator('#femanager_field_firstName').fill(firstName);
    await page.locator('#femanager_field_lastName').fill(lastName);
    await page.locator('#femanager_field_terms').check();
    return person;
}

/** The newsletter set is switched on at times for tests; the films show the form as this repository delivers it. */
export async function refuseNewsletterField(page) {
    if (await page.locator('main').getByText(/newsletter/i).count()) throw new Error('A newsletter field is in the form: take the picture again later.');
}

export async function submitRegistration(page) {
    await page.getByRole('button', { name: 'Create account' }).click();
    await settled(page);
    const links = await page.locator('main a').evaluateAll((all) => all.map((a) => a.href).filter((href) => /\/register\/\?/.test(href)));
    if (!links.length) throw new Error('No confirmation link on the page.');
    return links[0];
}

export async function confirmAndLogin(page, link, { username, password }) {
    await page.goto(link);
    await page.getByRole('button', { name: 'Confirm account' }).click();
    await settled(page);
    await open(page, '/desiderio/extensions/login/form/');
    await page.getByLabel('Username').first().fill(username);
    await page.getByLabel('Password', { exact: true }).first().fill(password);
    await page.locator('main form').getByRole('button', { name: 'Login' }).first().click();
    await settled(page);
    if (!/\/desiderio\/extensions\/login\/members\//.test(page.url())) throw new Error(`Login of ${username} failed.`);
}

export async function leave(page, { username }) {
    await open(page, '/desiderio/extensions/members/profile/');
    if (await page.locator('#femanager_field_username').inputValue() !== username) {
        throw new Error('The active profile does not match the demo account.');
    }
    await page.locator('section[aria-labelledby="femanager-delete-title"] summary').click();
    await sleep(400);
    page.once('dialog', (dialog) => dialog.accept());
    await page.locator('main details[open]').getByRole('button').last().click();
    await settled(page);
    await page.getByText('Your account has been deleted', { exact: true }).waitFor();
    console.log(`account ${username} deleted in its profile`);
}
