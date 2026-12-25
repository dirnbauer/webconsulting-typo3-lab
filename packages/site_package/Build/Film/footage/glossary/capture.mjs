/**
 * Shots of the film `glossary` (page /desiderio/extensions/glossary/, 2026-12-20): the A to Z list, terms in running text in
 * three languages, the page of a term, and the record behind it.
 *
 *   node packages/site_package/Build/Film/footage/glossary/capture.mjs [--only=list,open]
 *
 * `record` needs a backend session of an English-speaking admin (backend-session.php, README) in FILM_SESSION and
 * the uid of the term "Page tree" in RECORD; nothing is saved there.
 */
import { backend, chromium, module, moduleRegion, open, region, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';
import { join } from 'node:path';

const dir = shotsDir('glossary');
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
        const page = await view('/desiderio/extensions/glossary/terms/');
        await region(page, file('list'), { at: page.locator('a[href$="#A" i], nav a').filter({ hasText: /^\s*A\s*$/ }).first(), left: 24, top: 30, width: 1024, text: page.getByRole('link', { name: 'Accessibility tree' }).first() });
        await page.context().close();
    }
    if (wanted('text')) {
        const page = await view('/desiderio/extensions/glossary/in-text/', { width: 720 });
        const heading = page.getByRole('heading', { name: 'Writing in the backend' }).first();
        const term = page.getByRole('button', { name: 'page tree' }).first();
        await region(page, file('text'), { at: heading, left: 28, top: 40, width: 720, text: term });
        // The keyboard reaches the term and Enter opens it, as the page says.
        await page.getByRole('button', { name: 'backend' }).first().focus();
        await page.keyboard.press('Tab');
        await page.keyboard.press('Enter');
        await sleep(700);
        await region(page, file('open'), { at: heading, left: 28, top: 40, width: 720, text: page.getByText('The hierarchical list of all pages').first() });
        await region(page, file('opening'), { at: heading, left: 28, top: 40, width: 720, ratio: 16 / 9, text: page.getByText('The hierarchical list of all pages').first() });
        await page.context().close();
    }
    if (wanted('rules')) {
        const page = await view('/desiderio/extensions/glossary/in-text/', { width: 900 });
        await region(page, file('rules'), { at: page.getByText('What is linked and what is not').first(), left: 60, top: 170, width: 860, text: page.getByText('Only the first mention of a term').first() });
        await page.context().close();
    }
    if (wanted('term')) {
        const page = await view('/desiderio/extensions/glossary/terms/page-tree/', { width: 760 });
        await region(page, file('term'), { at: page.getByRole('heading', { name: 'Page tree' }).first(), left: 28, top: 20, width: 760, text: page.getByText('page trees').first() });
        await page.context().close();
    }
    if (wanted('languages')) {
        const hu = await view('/hu/desiderio/extensions/glossary/in-text/', { width: 720 });
        await region(hu, file('hungarian'), { at: hu.getByRole('heading', { name: 'Írás a háttérfelületen' }).first(), left: 28, top: 40, width: 720, text: hu.getByText('oldalfában').first() });
        await hu.context().close();
        const zh = await view('/zh/desiderio/extensions/glossary/in-text/', { width: 720 });
        await region(zh, file('chinese'), { at: zh.getByRole('heading', { name: '在后台撰写' }).first(), left: 28, top: 40, width: 720, text: zh.getByText('页面树').first() });
        await zh.context().close();
    }
    if (wanted('record') && process.env.RECORD && process.env.FILM_SESSION) {
        const { context, page } = await backend(browser, { width: 1180, height: 1700, dsf: 3 });
        const frame = await module(page, `/typo3/record/edit?edit%5Btx_dpnglossary_domain_model_term%5D%5B${process.env.RECORD}%5D=edit`, 'form');
        await sleep(2500);
        const label = frame.getByText('text shown in the css tooltip').first();
        await moduleRegion(page, file('record'), { at: label, left: 24, top: 24, width: 760, text: frame.getByText('page trees').first() });
        await context.close();
    }
} finally {
    await browser.close();
}
