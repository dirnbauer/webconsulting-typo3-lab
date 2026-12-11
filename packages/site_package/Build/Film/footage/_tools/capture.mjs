#!/usr/bin/env node
/**
 * Pictures of the skill-film answers, from the HTML pages that footage/<film>/build.py
 * wrote out of the stored output of real runs (2026-12-05, films F1).
 *
 *   node packages/site_package/Build/Film/footage/_tools/capture.mjs --film=skills-security-operations
 *   node packages/site_package/Build/Film/footage/_tools/capture.mjs            # every film with a manifest
 *
 * For every picture in footage/<film>/manifest.json: opens its "html" (a local file, no
 * network), takes a 1920 x 1080 PNG (1536 x 864 CSS px at 1.25, as lib/capture.mjs), light
 * scheme, and measures #focus as [x, y, w, h] in 0..1 into the manifest's "focus". Pictures
 * that are screenshots of a scratch site (no "html") are kept as they are.
 */

import { existsSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { createRequire } from 'node:module';

const HERE = dirname(fileURLToPath(import.meta.url));
const FOOTAGE = resolve(HERE, '..');
const LAB = resolve(FOOTAGE, '../../../../..');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const VIEW = { width: 1536, height: 864 };
const only = process.argv.find((arg) => arg.startsWith('--film='))?.split('=')[1];

const films = readdirSync(FOOTAGE).filter((name) => !name.startsWith('_') && existsSync(join(FOOTAGE, name, 'manifest.json')))
    .filter((name) => !only || name === only);
const browser = await chromium.launch();
try {
    const context = await browser.newContext({ viewport: VIEW, deviceScaleFactor: 1.25, colorScheme: 'light', locale: 'en-GB', offline: true });
    const page = await context.newPage();
    for (const film of films) {
        const file = join(FOOTAGE, film, 'manifest.json');
        const manifest = JSON.parse(readFileSync(file, 'utf8'));
        for (const beat of manifest.beats) {
            for (const picture of beat.pictures ?? []) {
                if (!picture.html) continue;
                await page.goto(pathToFileURL(join(FOOTAGE, film, picture.html)).href, { waitUntil: 'load' });
                await page.evaluate(() => document.fonts.ready);
                const box = await page.locator('#focus').first().boundingBox().catch(() => null);
                picture.focus = box ? [box.x / VIEW.width, box.y / VIEW.height, box.width / VIEW.width, box.height / VIEW.height]
                    .map((value) => Math.round(Math.min(1, Math.max(0, value)) * 1000) / 1000) : null;
                await page.screenshot({ path: join(FOOTAGE, film, picture.png) });
                console.log(`${film} beat ${beat.beat}: ${picture.png} focus ${JSON.stringify(picture.focus)}`);
            }
        }
        writeFileSync(file, JSON.stringify(manifest, null, 2) + '\n');
    }
} finally {
    await browser.close();
}
