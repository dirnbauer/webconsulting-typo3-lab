/**
 * Helpers of the hub-film captures (films F6, 2026-12-05: lab-overview, ai, agentic-skills, redaktion).
 * Each film has footage/<film>/capture.mjs, which lists its shots and calls these. Pictures are PNGs in
 * footage/<film>/shots/, taken at 2 device px so that a crop of about 960 x 470 CSS px fills the film's
 * answer band (1728 x 843) at 0.9 and more, with 14 px interface text at 24 px or more in the frame.
 *
 *   visitor pages:  no cookie, no admin panel, light scheme unless asked
 *   backend pages:  lib/capture.mjs backendContext (FILM_SESSION from footage/_tools/with-film-admin.sh);
 *                   every request but GET/HEAD is answered by the stub there, so nothing is saved
 */

import { mkdirSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { BASE, argument, chromium, sleep } from '../../lib/capture.mjs';

export { BASE, argument, chromium, sleep };
export const FOOTAGE_DIR = resolve(dirname(fileURLToPath(import.meta.url)), '..');
export const DSF = 2;

const HIDE = 'agentation-toolbar, .typo3-adminPanel-bar, #TSFE_ADMIN_PANEL_FORM { display: none !important; }'
    + ' *, *::before, *::after { scroll-behavior: auto !important; }';

export function shotsDir(film) {
    const dir = join(FOOTAGE_DIR, film, 'shots');
    mkdirSync(dir, { recursive: true });
    return dir;
}

export async function visitor(browser, { width = 1280, height = 720, mode = 'light', dsf = DSF } = {}) {
    const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width, height }, deviceScaleFactor: dsf, locale: 'en-GB', colorScheme: mode });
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

/**
 * A backend page as the one-run admin of with-film-admin.sh (session cookie from FILM_SESSION), at 3 device px
 * (backend text is 13 to 14 CSS px: at 2 device px it stays under 24 px in the film).
 * Like lib/capture.mjs backendContext, nothing it does is saved: requests other than GET and HEAD are held and
 * answered with an empty success, unless their path matches `pass` (the chat's own requests, which must reach
 * the model to show a real proposal; approving is never passed).
 */
export async function backend(browser, { width = 1280, height = 800, dsf = 3, mode = 'light', pass = null } = {}) {
    const jwt = readFileSync(process.env.FILM_SESSION ?? '', 'utf8').trim();
    const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width, height }, deviceScaleFactor: dsf, locale: 'en-GB', colorScheme: mode });
    const host = new URL(BASE).hostname;
    await context.addCookies([{ name: 'be_typo_user', value: jwt, domain: host, path: '/', secure: true, httpOnly: true, sameSite: 'Strict' }]);
    const held = [];
    await context.route('**/*', (route) => {
        const request = route.request();
        const url = new URL(request.url());
        if (url.hostname !== host) { held.push(`abort ${request.method()} ${url.href.slice(0, 100)}`); return route.abort(); }
        if (request.method() === 'GET' || request.method() === 'HEAD') return route.continue();
        if (pass && pass.test(url.pathname + url.search)) { held.push(`pass ${request.method()} ${url.pathname}`); return route.continue(); }
        held.push(`hold ${request.method()} ${url.pathname}`);
        return route.fulfill({ status: 200, contentType: 'application/json', body: '{"ok":true}' });
    });
    const page = await context.newPage();
    return { context, page, held };
}

/** Opens a visitor page, refuses anything but 200, and scrolls once through it so lazy pictures have loaded. */
export async function open(page, path, { scroll = true } = {}) {
    const response = await page.goto(BASE + path, { waitUntil: 'load', timeout: 120000 });
    if (response?.status() !== 200) throw new Error(`${path}: HTTP ${response?.status()}`);
    await page.evaluate(() => document.fonts.ready);
    if (scroll) {
        const height = await page.evaluate(() => document.documentElement.scrollHeight);
        for (let y = 0; y < height; y += 600) {
            await page.evaluate((top) => window.scrollTo(0, top), y);
            await sleep(60);
        }
        await page.evaluate(() => window.scrollTo(0, 0));
    }
    await sleep(800);
    return response;
}

/** Opens a backend module (path below /typo3/) and returns the module's frame. */
export async function module(page, path, ready) {
    const response = await page.goto(BASE + path, { waitUntil: 'load', timeout: 240000 });
    if (response?.status() !== 200) throw new Error(`${path}: HTTP ${response?.status()}`);
    if (/\/typo3\/login/.test(page.url())) throw new Error(`${path}: login screen (session expired?)`);
    const frame = page.frameLocator('#typo3-contentIframe');
    if (ready) await frame.locator(ready).first().waitFor({ timeout: 120000 });
    await sleep(1500);
    return frame;
}

/** Scrolls the window (or the module frame) so that the element with `text` sits `top` CSS px from the top. */
export async function scrollTo(target, selector, top = 100) {
    await target.locator(selector).first().evaluate((element, offset) => {
        const scroller = element.ownerDocument.scrollingElement;
        scroller.scrollTop += element.getBoundingClientRect().top - offset;
    }, top);
    await sleep(700);
}

export async function shoot(page, file, clip) {
    await page.screenshot({ path: file, ...(clip ? { clip } : {}) });
    console.log(file.replace(FOOTAGE_DIR + '/', 'footage/'));
}

/** Refuses a picture with a broken image in view. */
export async function noBrokenImages(page, name) {
    const broken = await page.evaluate(() => [...document.images]
        .filter((img) => img.getBoundingClientRect().bottom > 0 && img.getBoundingClientRect().top < window.innerHeight && img.complete && !img.naturalWidth)
        .map((img) => img.src));
    if (broken.length) throw new Error(`${name}: broken images ${broken.join(' ')}`);
}

export const only = argument('only');
export const wanted = (name) => !only || only.split(',').includes(name);
