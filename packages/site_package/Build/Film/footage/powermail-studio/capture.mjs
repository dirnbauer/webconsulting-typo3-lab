#!/usr/bin/env node
/**
 * Pictures of the film powermail-studio (films/remake/powermail-studio.mjs), as a one-run admin:
 *
 *   packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/powermail-studio/capture.mjs [--only=overview,logic]
 *
 * The lab's demo form "Contact form" goes through the editor: a field is added, moved and gets a rule. Nothing is
 * saved: footage/_tools/hub-capture.mjs answers every request but GET and HEAD itself.
 */

import { join } from 'node:path';
import { backend, chromium, module, moduleRegion, shotsDir, sleep, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('powermail-studio');
const MODULE = '/typo3/module/content/powermail-studio';
const FORM = process.env.FILM_FORM ?? '2338';
const file = (name) => join(DIR, `${name}.png`);
const browser = await chromium.launch();

/** The demo form in the editor; the pointer rests in a corner. */
async function editor(page) {
    const frame = await module(page, `${MODULE}/edit?site=desiderio&form=${FORM}`, '.ps-outline__field');
    await page.mouse.move(5, 5);
    return frame;
}

const fieldOf = (frame, name) => frame.locator('.ps-outline__field', { hasText: name });

/** Moves a field with the keyboard, as an editor can: Space, arrows, Space on its handle. */
async function move(page, frame, name, key, steps) {
    await fieldOf(frame, name).locator('[data-handle]').focus();
    await page.keyboard.press('Space');
    for (let step = 0; step < steps; step += 1) await page.keyboard.press(key);
    await page.keyboard.press('Space');
}

try {
    const { page, held } = await backend(browser, { width: 1500, height: 1300 });
    if (wanted('overview')) {
        const frame = await module(page, `${MODULE}?site=desiderio`, '.ps-table');
        if (await frame.locator('[data-locked]').count()) throw new Error('someone has a form open: the overview would show their name');
        await moduleRegion(page, file('overview'), { at: frame.locator('.table-fit'), left: 16, top: 58, width: 780, text: frame.locator('[data-open]', { hasText: 'Appointment request' }).first() });
    }
    if (wanted('new')) {
        // A narrow module sets the templates three to a row, which fills the picture without cutting a card.
        await page.setViewportSize({ width: 1080, height: 1300 });
        const frame = await module(page, `${MODULE}?site=desiderio`, '.ps-table');
        await frame.locator('.module-docheader [data-powermail-studio-action="new"]').click();
        await frame.locator('[data-create-name]').fill('Contact form');
        await frame.locator('.ps-template', { hasText: 'Contact form' }).click();
        await sleep(600);
        await moduleRegion(page, file('new'), { at: frame.locator('[data-create]'), left: 2, top: 2, width: 796, text: frame.locator('.ps-template').getByText('Newsletter sign-up', { exact: true }) });
        await page.setViewportSize({ width: 1500, height: 1300 });
    }
    if (wanted('build')) {
        const frame = await editor(page);
        await fieldOf(frame, 'Email').locator('[data-select]').click();
        await sleep(600);
        await moduleRegion(page, file('opening'), { at: frame.locator('h1'), left: 24, top: 100, width: 1260, ratio: 16 / 9 });
        const outline = frame.locator('.ps-outline__page-head').first();
        await frame.locator('[data-add-field]').first().click();
        await sleep(600);
        await moduleRegion(page, file('types'), { at: outline, left: 20, top: -190, width: 780 });
        await frame.locator('[data-types] .ps-types__type', { hasText: /input/i }).first().click();
        const label = frame.locator('[data-inspector] input').first();
        await label.fill('Company name');
        await label.blur();
        await sleep(600);
        await moduleRegion(page, file('added'), { at: outline, left: 20, top: -64, width: 780, text: frame.locator('.ps-outline__field').getByText('Spam protection') });
        await move(page, frame, 'Company name', 'ArrowUp', 5);
        await fieldOf(frame, 'Company name').locator('[data-select]').click();
        await sleep(600);
        await moduleRegion(page, file('moved'), { at: outline, left: 20, top: -64, width: 780, text: frame.locator('.ps-outline__field').getByText('Spam protection') });
        console.log((await frame.locator('.ps-outline__field').allInnerTexts()).map((text) => text.split('\n')[0]).join(' | '));

        // A rule reads the fields above its target: the field goes below "Topic" first.
        await move(page, frame, 'Company name', 'ArrowDown', 2);
        await frame.getByRole('button', { name: 'Show only when …' }).click();
        const rule = frame.locator('.ps-rule').last();
        await rule.locator('[data-part="source"]').selectOption({ label: 'Topic' });
        await rule.locator('[data-part="value"]').selectOption({ label: 'Sales' });
        await page.mouse.move(5, 5);
        await sleep(600);
        await moduleRegion(page, file('logic'), { at: frame.locator('powermail-studio-logic h2').first(), left: 20, top: 16, width: 640, text: frame.getByText('Show or hide fields and form pages') });
    }
    if (wanted('preview')) {
        const frame = await editor(page);
        await fieldOf(frame, 'Email').locator('[data-select]').click();
        await frame.getByRole('button', { name: 'Preview', exact: true }).click();
        await sleep(6000);
        await moduleRegion(page, file('preview'), { at: frame.getByRole('button', { name: 'Sketch', exact: true }), left: 24, top: 16, width: 780 });
    }
    if (wanted('record')) {
        const frame = await module(page, `/typo3/record/edit?edit[tx_powermail_domain_model_form][${FORM}]=edit`, 'form[name="editform"]');
        await moduleRegion(page, file('record'), { at: frame.locator('h1').first(), left: 24, top: 24, width: 760, text: frame.getByText('Jev routing').first() });
    }
    console.log(held.filter((line) => line.startsWith('abort') || line.startsWith('hold')).join('\n'));
} finally {
    await browser.close();
}
