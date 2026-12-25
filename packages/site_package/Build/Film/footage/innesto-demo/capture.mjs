/**
 * Shots of the film `innesto-demo` (page /innesto-demo/, 2026-12-19): an element grafted in one run.
 *
 * The run behind them (2026-12-19, DDEV, database snapshot before it, rolled back after the captures):
 *   vendor/bin/typo3 innesto:add magicui/bento-grid --key feature-bento
 *   claude -p "$(cat AI_PROMPT.md)" --permission-mode acceptEdits     (in the element folder, on the host, 204 s)
 *   vendor/bin/typo3 cache:flush && vendor/bin/typo3 extension:setup
 *   vendor/bin/typo3 innesto:seed 1032 --element feature-bento         (tt_content RECORD, set below)
 * The output of that run is kept with the private film records (film/footage/innesto-demo/raw/); the film's
 * terminals quote it.
 *
 * From the lab root, on the host, with DDEV running and the element still installed:
 *   RECORD=<uid> bash packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *     node packages/site_package/Build/Film/footage/innesto-demo/capture.mjs [--only=bento-light,wizard]
 */
import { backend, chromium, module, noBrokenImages, open, scrollTo, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const RECORD = process.env.RECORD ?? '';
const PAGE = 1032;
const PATH = '/innesto-demo/';
const SECTION = '.innesto-stats-area-chart-section';
const dir = shotsDir('innesto-demo');
const file = (name) => join(dir, `${name}.png`);
const browser = await chromium.launch();

try {
    for (const mode of ['light', 'dark']) {
        const name = `bento-${mode}`;
        if (!wanted(name)) continue;
        const context = await visitor(browser, { width: 1280, height: 860, mode });
        const page = await context.newPage();
        await open(page, '/innesto-demo/');
        await scrollTo(page, '.innesto-feature-bento-section', 64);
        await noBrokenImages(page, name);
        await shoot(page, file(name));
        await context.close();
    }

    if (wanted('stats')) {
        const context = await visitor(browser, { width: 1280, height: 860 });
        const page = await context.newPage();
        await open(page, '/innesto-demo/');
        await scrollTo(page, '.innesto-stats-area-chart-section', 64);
        await shoot(page, file('stats'));
        await context.close();
    }

    if (wanted('form') && RECORD) {
        const { context, page } = await backend(browser, { width: 1280, height: 900 });
        const frame = await module(page, `/typo3/record/edit?edit%5Btt_content%5D%5B${RECORD}%5D=edit`, 'form');
        await frame.getByText('Plan, write and ship without switching tools').first().waitFor().catch(() => {});
        await sleep(1500);
        await shoot(page, file('form'));
        await context.close();
    }

    if (wanted('wizard')) {
        const { context, page } = await backend(browser, { width: 1280, height: 900 });
        const frame = await module(page, `/typo3/module/web/layout?id=${PAGE}`, 'typo3-backend-new-content-element-wizard-button');
        await frame.locator('typo3-backend-new-content-element-wizard-button').first().click();
        const wizard = page.locator('typo3-backend-new-record-wizard');
        await wizard.locator('button.navigation-item').first().waitFor({ timeout: 120000 });
        await wizard.locator('input[type="search"]').first().fill('bento');
        await sleep(6000);
        await page.evaluate(() => document.activeElement?.blur());
        await sleep(400);
        const dialog = await page.locator('typo3-backend-modal dialog').first().boundingBox();
        await shoot(page, file('wizard'), dialog);
        await context.close();
    }

    if (wanted('hero')) {
        // The hero picture of the page: the section at 16:10 (desiderio/hero-saas crops to that ratio).
        const context = await visitor(browser, { width: 1440, height: 1100, dsf: 2 });
        const page = await context.newPage();
        await open(page, PATH);
        await scrollTo(page, SECTION, 120);
        const box = await page.locator(SECTION).first().boundingBox();
        const width = 1280;
        await shoot(page, file('hero'), { x: 80, y: Math.max(0, box.y - 24), width, height: width * 10 / 16 });
        await context.close();
    }
} finally {
    await browser.close();
}
