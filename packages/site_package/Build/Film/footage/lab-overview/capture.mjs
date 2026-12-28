#!/usr/bin/env node
/**
 * Pictures of the lab-overview film (films/remake/lab-overview.mjs) that the Styleguide screenshots cannot
 * give readably or in English:
 *
 *   node packages/site_package/Build/Film/footage/lab-overview/capture.mjs --only=solr,ledger,medatlas
 *   packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/lab-overview/capture.mjs --only=visual-editor,powermail
 *
 *   themes         one row of theme preset cards on /themes/ (visitor)
 *   home           the lab's start page, its first screen (the opening; the Styleguide's screenshot is older)
 *   solr           the lab's search page: a query typed, Solr's suggestions open (visitor)
 *   ledger         the English product page /software/ledger/: Ledger has no English interface (visitor)
 *   medatlas       the English product page /software/medatlas/: MedAtlas has no English interface (visitor)
 *   visual-editor  the Visual Editor (module web_edit) on the lab's Desiderio start page (one-run admin)
 *   powermail      Powermail Studio, the lab's own interface for Powermail forms (one-run admin)
 *
 * The Visual Editor (visual_editor_enhancements) and Powermail Studio (webcon_forms) are still changing:
 * capture them last, and note the installed versions (printed by this script).
 * PNGs at 2 device px into footage/lab-overview/shots/.
 */

import { spawnSync } from 'node:child_process';
import { join } from 'node:path';
import { backend, chromium, module, noBrokenImages, open, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('lab-overview');
const LAB = join(DIR, '../../../../../../..');

function versions(...keys) {
    const result = spawnSync('ddev', ['exec', 'vendor/bin/typo3', 'extension:list'], { cwd: LAB, encoding: 'utf8' });
    for (const line of result.stdout.split('\n')) if (keys.some((key) => line.includes(` ${key} `))) console.log(line.trim());
}

const browser = await chromium.launch();
try {
    if (wanted('themes')) {
        // One whole row of theme preset cards in the film's 2.05:1 band: at 1060 CSS px the page sets the cards two to a
        // row, 495 px tall, so a 1060 x 517 window holds the row with a margin and nothing cut (the Styleguide's shot
        // showed a row and a half).
        const context = await visitor(browser, { width: 1060, height: 800 });
        const page = await context.newPage();
        await open(page, '/themes/');
        const card = await page.evaluate(() => {
            const name = [...document.querySelectorAll('*')].find((e) => e.childElementCount === 0 && e.textContent.trim() === 'Mist dashboard');
            let box = name;
            while (box?.parentElement && box.getBoundingClientRect().height < 200) box = box.parentElement;
            const r = box?.getBoundingClientRect();
            return r ? { top: r.top + window.scrollY, height: r.height } : null;
        });
        if (!card) throw new Error('/themes/: no card "Mist dashboard"');
        // The sticky site header would lie over the cards' top: it is left out of this one picture.
        await page.addStyleTag({ content: '.desiderio-header { visibility: hidden !important; }' });
        const height = Math.round(1060 / 2.05);
        await page.evaluate((y) => window.scrollTo(0, y), Math.round(card.top - (height - card.height) / 2));
        await sleep(900);
        await noBrokenImages(page, 'themes');
        await shoot(page, join(DIR, 'themes-row.png'), { x: 0, y: 0, width: 1060, height });
        await context.close();
    }
    if (wanted('solr')) {
        // A tall window: the page is short, and the open list reaches below the first screen.
        const context = await visitor(browser, { width: 1280, height: 1100 });
        const page = await context.newPage();
        await open(page, '/search/', { scroll: false });
        const input = page.locator('input[name="tx_solr[q]"]').first();
        await input.click();
        await input.pressSequentially(process.env.FILM_SOLR_QUERY ?? 'acces', { delay: 120 });
        // Solr's suggest answers as you type: wait for the list.
        await page.locator('.d-solr-suggest__item, [role="option"], .autocomplete-suggestion, [data-suggest-item]').first().waitFor({ timeout: 30000 });
        await sleep(1200);
        await shoot(page, join(DIR, 'solr-suggest.png'));
        await context.close();
    }
    for (const [name, path] of [['home', '/'], ['ledger', '/software/ledger/'], ['medatlas', '/software/medatlas/']]) {
        if (!wanted(name)) continue;
        const context = await visitor(browser, { width: 1280, height: 720 });
        const page = await context.newPage();
        await open(page, path);
        await noBrokenImages(page, name);
        await shoot(page, join(DIR, `${name}-page.png`));
        await context.close();
    }
    if (wanted('visual-editor')) {
        versions('visual_editor', 'visual_editor_enhancements');
        const { page, held } = await backend(browser, { width: 1280, height: 800 });
        await module(page, `/typo3/module/web/edit?id=${process.env.FILM_VE_PAGE ?? 505}`);
        await sleep(6000);
        await shoot(page, join(DIR, 'visual-editor.png'));
        // Click into the page's headline: the Visual Editor makes it editable on the page. Nothing is typed or saved
        // (and every request other than GET is held by footage/_tools/hub-capture.mjs).
        const frames = page.frames().filter((frame) => frame !== page.mainFrame());
        let clicked = false;
        for (const frame of frames) {
            const headline = frame.locator('text=/we always wanted it/').first();
            if (await headline.count()) {
                await headline.click();
                clicked = true;
                break;
            }
        }
        if (!clicked) {
            for (const frame of frames) console.log(`frame ${frame.url().slice(0, 120)}: ${await frame.locator('text=/we always wanted/').count()}`);
            throw new Error('visual editor: no headline "Desiderio — TYPO3 as we always wanted it" in the page frames');
        }
        await sleep(2500);
        await shoot(page, join(DIR, 'visual-editor-editing.png'));
        console.log(held.join('\n'));
        await page.context().close();
    }
    if (wanted('powermail')) {
        versions('powermail', 'powermail_studio');
        // A tall window: the form list below the module's notices.
        const { page } = await backend(browser, { width: 1280, height: 1200 });
        await module(page, '/typo3/module/content/powermail-studio', 'text=New form');
        await shoot(page, join(DIR, 'powermail-studio.png'));
        await page.context().close();
    }
} finally {
    await browser.close();
}
