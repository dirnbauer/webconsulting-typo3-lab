#!/usr/bin/env node
/**
 * Frontend stills for the overview films: every content element of the ten
 * content-type pages, the homepage and a pricing section in all 15 theme
 * presets (light and dark), and the first screen of every page the hub films
 * show. A visitor's browser, without backend cookie, so no admin panel.
 *
 *   node capture-frontend.mjs [--only=elements|themes|pages|skills|clips] [--slug=plans-pricing]
 *
 * `elements` tells an element by the class of its section, not by its database record, so it can also read the
 * public site: LAB_BASE=https://typo3-lab.webconsulting.at (the local forms print a captcha note there).
 *
 * Writes JPEG stills to <cache>/footage/stills/<group>/ and their list to
 * footage.json under "stills-<group>"; `skills` writes the agentic-skills
 * film's three PNGs to <cache>/footage/stills/ (no manifest entry: the film
 * names them).
 */

import { spawnSync } from 'node:child_process';
import { mkdirSync, readFileSync, readdirSync, rmSync } from 'node:fs';
import { join } from 'node:path';
import { BASE, DSF, FOOTAGE, LAB, VIEW, argument, chromium, remember, screencast, sleep, textBoxes } from './lib/capture.mjs';

const only = argument('only');
const HEADER = 77;
const HIDE = 'agentation-toolbar, .typo3-adminPanel-bar, #TSFE_ADMIN_PANEL_FORM { display: none !important; }'
    + ' *, *::before, *::after { scroll-behavior: auto !important; }';

const CATEGORIES = ['hero-landing-intros', 'navigation-wayfinding', 'content-editorial', 'features-benefits', 'plans-pricing',
    'trust-social-proof', 'people-team', 'data-dashboards', 'leads-conversion', 'footers-utility-areas'];
const PRESETS = ['b6G5977cw', 'b0', 'b27GcrRo', 'b4hb38Fyj', 'b3IWPgRwnI', 'aurora', 'marine', 'forest', 'ember', 'bloom',
    'lagoon', 'gold', 'midnight', 'blossom', 'citrus'];

function sql(query) {
    const result = spawnSync('ddev', ['mysql', '-N', '-e', query], { cwd: LAB, encoding: 'utf8' });
    if (result.status !== 0) throw new Error(result.stderr);
    return result.stdout.trim().split('\n').filter(Boolean).map((line) => line.split('\t'));
}

function elementTitles() {
    const root = join(LAB, 'vendor/webconsulting/desiderio/ContentBlocks/ContentElements');
    const titles = {};
    for (const name of readdirSync(root)) {
        const config = readFileSync(join(root, name, 'config.yaml'), 'utf8');
        const type = config.match(/^typeName:\s*(\S+)/m)?.[1];
        const title = config.match(/^title:\s*'?(.*?)'?\s*$/m)?.[1]?.replace(/''/g, "'");
        if (type && title) titles[type] = title;
    }
    return titles;
}

async function visitor(browser, mode = 'light') {
    const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: VIEW, deviceScaleFactor: DSF, locale: 'en-GB' });
    await context.addInitScript(([css, theme]) => {
        try { window.localStorage.setItem('d-theme', theme); } catch {}
        document.addEventListener('DOMContentLoaded', () => {
            const style = document.createElement('style');
            style.textContent = css;
            document.head.append(style);
        });
    }, [HIDE, mode]);
    return context;
}

async function open(page, path) {
    await page.goto(BASE + path, { waitUntil: 'load', timeout: 120000 });
    await page.evaluate(() => document.fonts.ready);
    // Scroll once through the page so lazy images and reveal effects have run.
    const height = await page.evaluate(() => document.documentElement.scrollHeight);
    for (let y = 0; y < height; y += 600) {
        await page.evaluate((top) => window.scrollTo(0, top), y);
        await sleep(90);
    }
    await page.evaluate(() => window.scrollTo(0, 0));
    await sleep(800);
}

async function shoot(page, file, top) {
    await page.evaluate((y) => window.scrollTo(0, y), Math.max(0, Math.round(top)));
    await sleep(700);
    await page.screenshot({ path: file, type: 'jpeg', quality: 90 });
}

function stillsDir(group) {
    const dir = join(FOOTAGE, 'stills', group);
    rmSync(dir, { recursive: true, force: true });
    mkdirSync(dir, { recursive: true });
    return dir;
}

async function elements(browser) {
    const titles = elementTitles();
    const slugs = argument('slug') ? [argument('slug')] : CATEGORIES;
    const context = await visitor(browser);
    const page = await context.newPage();
    for (const slug of slugs) {
        const dir = stillsDir(`elements/${slug}`);
        await open(page, `/desiderio/content-elements/${slug}/`);
        const preset = await page.evaluate(() => document.body.dataset.shadcnPreset ?? '');
        const anchors = await page.evaluate(() => {
            const list = [...document.querySelectorAll('a[id^="c"]')].filter((a) => /^c\d+$/.test(a.id))
                .map((a) => {
                    // A second anchor with a readable name can stand between the record's anchor and its section.
                    let section = a.nextElementSibling;
                    while (section?.tagName === 'A' && !section.textContent.trim()) section = section.nextElementSibling;
                    return {
                        classes: [...(section?.classList ?? [])],
                        header: section?.querySelector('h1, h2, h3')?.textContent.trim() ?? '',
                        top: a.getBoundingClientRect().top + window.scrollY,
                    };
                });
            const end = document.querySelector('footer')?.getBoundingClientRect().top + window.scrollY;
            return list.map((item, index) => ({ ...item, height: (list[index + 1]?.top ?? end) - item.top }));
        });
        const stills = [];
        await shoot(page, join(dir, '00-top.jpg'), 0);
        stills.push({ file: 'elements/' + slug + '/00-top.jpg', type: 'top' });
        for (const [index, anchor] of anchors.entries()) {
            const type = anchor.classes.flatMap((name) => [name, name.replace(/-section$/, ''), 'nav-' + name])
                .map((name) => `desiderio_${name.replaceAll('-', '')}`).find((name) => titles[name]);
            if (!type || index === 0) continue;
            const free = VIEW.height - HEADER - 24;
            const top = anchor.height < free ? anchor.top - HEADER - 12 - (free - anchor.height) / 2 : anchor.top - HEADER - 12;
            const name = `${String(index).padStart(2, '0')}-${type.replace('desiderio_', '')}.jpg`;
            await shoot(page, join(dir, name), top);
            stills.push({ file: `elements/${slug}/${name}`, type, title: titles[type] ?? type, header: anchor.header, height: Math.round(anchor.height) });
        }
        remember(`stills-elements-${slug}`, { kind: 'stills', preset, width: VIEW.width * DSF, height: VIEW.height * DSF, stills });
        console.log(`${slug}: ${stills.length} stills (${preset})`);
    }
    await context.close();
}

async function themes(browser) {
    const dir = stillsDir('themes');
    const stills = [];
    for (const mode of ['light', 'dark']) {
        const context = await visitor(browser, mode);
        const page = await context.newPage();
        for (const [path, name] of [['/', 'home'], ['/content-types/plans-pricing/', 'pricing'], ['/content-types/data-dashboards/', 'dashboard']]) {
            await open(page, path);
            const top = name === 'home' ? 0 : await page.evaluate(() => {
                const anchors = [...document.querySelectorAll('a[id^="c"]')].filter((a) => /^c\d+$/.test(a.id));
                return anchors[1].getBoundingClientRect().top + window.scrollY - 89;
            });
            await page.addStyleTag({ content: '*, *::before, *::after { transition: none !important; animation-duration: 0s !important; }' });
            for (const preset of PRESETS) {
                await page.evaluate((value) => { document.body.dataset.shadcnPreset = value; }, preset);
                await page.evaluate(async () => {
                    const family = getComputedStyle(document.body).getPropertyValue('--d-font-sans').trim();
                    if (family) { try { await document.fonts.load(`16px ${family}`); await document.fonts.load(`700 16px ${family}`); } catch {} }
                    await document.fonts.ready;
                });
                const file = `${name}-${preset}-${mode}.jpg`;
                await shoot(page, join(dir, file), top);
                stills.push({ file: `themes/${file}`, page: name, preset, mode });
            }
        }
        await context.close();
    }
    remember('stills-themes', { kind: 'stills', width: VIEW.width * DSF, height: VIEW.height * DSF, stills });
    console.log(`themes: ${stills.length} stills`);
}

async function pages(browser) {
    const dir = stillsDir('pages');
    const rows = sql(`SELECT uid, slug, title FROM pages WHERE (pid IN (1068, 2229) OR uid IN (1068, 2229, 1093, 1311)) AND sys_language_uid=0 AND deleted=0 AND hidden=0 AND t3ver_wsid=0 AND doktype=1 ORDER BY pid, sorting`);
    const context = await visitor(browser);
    const page = await context.newPage();
    const stills = [];
    for (const [uid, slug, title] of rows) {
        try {
            await open(page, slug + '/');
        } catch (error) {
            console.warn(`${slug}: ${error.message.split('\n')[0]}`);
            continue;
        }
        const name = slug.replace(/^\//, '').replace(/\//g, '--');
        // The first screen, and the one below it.
        for (const [index, top] of [[0, 0], [1, 760]]) {
            const file = `${name}-${index}.jpg`;
            await shoot(page, join(dir, file), top);
            stills.push({ file: `pages/${file}`, uid: Number(uid), slug, title, index });
        }
    }
    await context.close();
    remember('stills-pages', { kind: 'stills', width: VIEW.width * DSF, height: VIEW.height * DSF, stills });
    console.log(`pages: ${stills.length} stills`);
}

/**
 * The three PNG stills of the agentic-skills film (films/skills.mjs), at the
 * names it uses (stills/skills-*.png). Made by hand on 2026-11-08, captured
 * by script since 2026-12-04 (WP7 film batch), so a lost cache cannot blank them.
 * Refuses an answer other than 200 and a broken image in view.
 */
async function skills(browser) {
    const dir = join(FOOTAGE, 'stills');
    mkdirSync(dir, { recursive: true });
    const context = await visitor(browser);
    const page = await context.newPage();
    const section = (text) => page.evaluate((needle) => {
        const heading = [...document.querySelectorAll('h1, h2, h3')].find((h) => h.textContent.trim().startsWith(needle));
        const box = heading?.closest('section, .frame, [class*="section"]') ?? heading;
        return box ? box.getBoundingClientRect().top + window.scrollY : null;
    }, text);
    const still = async (name, top) => {
        await page.evaluate((y) => window.scrollTo(0, y), Math.max(0, Math.round(top)));
        await sleep(900);
        const broken = await page.evaluate(() => [...document.images]
            .filter((img) => img.getBoundingClientRect().bottom > 0 && img.getBoundingClientRect().top < window.innerHeight && img.complete && !img.naturalWidth)
            .map((img) => img.src));
        if (broken.length) throw new Error(`${name}: broken images ${broken.join(' ')}`);
        await page.screenshot({ path: join(dir, `${name}.png`) });
        console.log(`stills/${name}.png`);
    };
    const visit = async (path) => {
        const response = await page.goto(BASE + path, { waitUntil: 'load', timeout: 120000 });
        if (response?.status() !== 200) throw new Error(`${path}: HTTP ${response?.status()}`);
        await open(page, path);
    };
    await visit('/ai/agentic-skills/');
    const groups = await section('12 groups');
    if (groups === null) throw new Error('/ai/agentic-skills/: no "12 groups" section');
    // The eyebrow just under the header: three full rows of group cards.
    await still('skills-hub-groups', groups - HEADER - 24 + 100);
    const talks = await section('Built on talks');
    if (talks === null) throw new Error('/ai/agentic-skills/: no "Built on talks" section');
    await still('skills-hub-mtug', talks - HEADER - 24);
    await visit('/ai/agentic-skills/find/');
    await still('skills-find', 0);
    await context.close();
}

/**
 * wp6e-shadcn-presets (films/skill-footage.mjs, typo3-shadcn-content-elements; shown in
 * skills-design-system): the pricing examples page as a visitor, the theme preset switched
 * midnight → marine → ember → bloom on body[data-shadcn-preset], then dark mode through the
 * header's own colour-scheme menu. First recorded by hand on 2026-11-04; scripted on
 * 2026-12-04 (WP7 film batch) to the event times of that recording, which the spec's
 * `segments` ([900, 6900] and [8200, 12600] ms) are cut to: marine 1.75 s, ember 3.45 s,
 * bloom 5.35 s, pointer on the toggle 8.2 s, menu open 8.4 s, Dark 10.0 s, end 12.9 s.
 */
async function clips(browser) {
    const context = await visitor(browser);
    const page = await context.newPage();
    const response = await page.goto(BASE + '/content-types/plans-pricing/', { waitUntil: 'load', timeout: 120000 });
    if (response?.status() !== 200) throw new Error(`/content-types/plans-pricing/: HTTP ${response?.status()}`);
    await open(page, '/content-types/plans-pricing/');
    // The pricing table's heading 242 CSS px below the window top, as in the 2026-11-04 recording
    // (the page has gained a film element above it since, so no element index).
    const top = await page.evaluate(() => {
        const heading = [...document.querySelectorAll('h2, h3')].find((h) => h.textContent.includes('From the free core to unlimited sites'));
        return heading ? heading.getBoundingClientRect().top + window.scrollY - 242 : null;
    });
    if (top === null) throw new Error('/content-types/plans-pricing/: no pricing table ("From the free core to unlimited sites")');
    await page.evaluate((y) => window.scrollTo(0, y), Math.round(top));
    await page.evaluate(() => { document.body.dataset.shadcnPreset = 'midnight'; });
    await sleep(1200);
    const price = (await textBoxes(page, '€1,990/year')).find((box) => box.y > 0 && box.y < VIEW.height);
    if (!price) throw new Error('/content-types/plans-pricing/: no Agency price');
    const toggle = await page.locator('[data-d-theme-summary]').first().boundingBox();
    if (!toggle) throw new Error('/content-types/plans-pricing/: no colour-scheme toggle in the header');
    const cursor = [Math.round(price.x - 4), Math.round(price.y + price.height / 2)];
    await screencast(page, 'wp6e-shadcn-presets', async (rec) => {
        const began = Date.now();
        const until = async (ms) => { const wait = ms - (Date.now() - began); if (wait > 0) await sleep(wait); };
        for (const [ms, preset] of [[1750, 'marine'], [3450, 'ember'], [5350, 'bloom']]) {
            await until(ms);
            await page.evaluate((value) => { document.body.dataset.shadcnPreset = value; }, preset);
            rec.mark(preset);
        }
        // Each glide runs about a third over its nominal length (mouse moves are slow), so it starts early.
        await until(6850);
        await rec.glide(toggle.x + toggle.width / 2, toggle.y + toggle.height / 2, 950);
        rec.mark('toggle');
        await until(8150);
        await rec.click(toggle.x + toggle.width / 2, toggle.y + toggle.height / 2, 80);
        rec.mark('menu');
        const dark = await page.locator('[data-d-theme-option="dark"]').first().boundingBox();
        if (!dark) throw new Error('colour-scheme menu: no "Dark" item');
        await until(8650);
        await rec.glide(dark.x + 24, dark.y + dark.height / 2, 650);
        await until(9620);
        await rec.click(dark.x + 24, dark.y + dark.height / 2, 80);
        rec.mark('dark');
        await until(12900);
    }, { cursor });
    await context.close();
}

const browser = await chromium.launch();
try {
    if (only === 'clips') await clips(browser);
    if (!only || only === 'elements') await elements(browser);
    if (!only || only === 'themes') await themes(browser);
    if (!only || only === 'pages') await pages(browser);
    if (!only || only === 'skills') await skills(browser);
} finally {
    await browser.close();
}
