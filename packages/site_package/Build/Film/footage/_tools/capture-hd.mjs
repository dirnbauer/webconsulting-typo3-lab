#!/usr/bin/env node
/**
 * The answer pages of the skill films at a larger size, for the design of 2026-12-05 ("pictures are read"):
 * the same HTML pages capture.mjs takes at 1920 x 1080, here at 2.5 device pixels per CSS pixel (3840 x 2160),
 * so a film can crop to the evidence and still show it at no more than 1:1 with text of 24 px or more.
 *
 *   node packages/site_package/Build/Film/footage/_tools/capture-hd.mjs --film=skills-security-operations
 *   node packages/site_package/Build/Film/footage/_tools/capture-hd.mjs            # every film with pages/
 *
 * Writes footage/<film>/png-hd/<page>.png for every pages/*.html (a local file, no network, light scheme,
 * 1536 x 864 CSS px as capture.mjs). Leaves png/ and manifest.json alone. Rebuildable: the pages come from
 * footage/<film>/build.py, which takes them from raw/ only.
 */

import { existsSync, mkdirSync, readdirSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { createRequire } from 'node:module';

const HERE = dirname(fileURLToPath(import.meta.url));
const FOOTAGE = resolve(HERE, '..');
const LAB = resolve(FOOTAGE, '../../../../..');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const VIEW = { width: 1536, height: 864 };
const SCALE = Number(process.argv.find((arg) => arg.startsWith('--scale='))?.split('=')[1] ?? 2.5);
const only = process.argv.find((arg) => arg.startsWith('--film='))?.split('=')[1];

const films = readdirSync(FOOTAGE).filter((name) => !name.startsWith('_') && existsSync(join(FOOTAGE, name, 'pages')))
    .filter((name) => !only || name === only);
const browser = await chromium.launch();
try {
    const context = await browser.newContext({ viewport: VIEW, deviceScaleFactor: SCALE, colorScheme: 'light', locale: 'en-GB', offline: true });
    const page = await context.newPage();
    for (const film of films) {
        const out = join(FOOTAGE, film, 'png-hd');
        mkdirSync(out, { recursive: true });
        for (const html of readdirSync(join(FOOTAGE, film, 'pages')).filter((name) => name.endsWith('.html')).sort()) {
            await page.goto(pathToFileURL(join(FOOTAGE, film, 'pages', html)).href, { waitUntil: 'load' });
            await page.evaluate(() => document.fonts.ready);
            const png = join(out, html.replace(/\.html$/, '.png'));
            await page.screenshot({ path: png });
            console.log(`${film}: png-hd/${html.replace(/\.html$/, '.png')}`);
        }
    }
} finally {
    await browser.close();
}
