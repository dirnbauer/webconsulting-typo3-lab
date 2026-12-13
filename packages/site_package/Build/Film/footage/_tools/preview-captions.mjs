#!/usr/bin/env node
/**
 * The English caption track of a remade film's silent review cut, before any voice exists: the film's
 * `say` lines at the times the timeline gives them (estimated lengths while no take exists), with the cue
 * rule of render-films.mjs captions() (60 ms before a line, 240 ms after). Written next to the silent cut:
 * film/reviews/<id>/<id>-silent.en.vtt in the private records (LAB_INTERNAL_DIR, see lib/capture.mjs). The final track is written by render-films.mjs with the takes.
 *
 *   node packages/site_package/Build/Film/footage/_tools/preview-captions.mjs --film=skills-accessibility [--skip-unanswered]
 */

import { createReadStream, existsSync, statSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { createRequire } from 'node:module';
import { dirname, extname, join, normalize, resolve } from 'node:path';
import { homedir } from 'node:os';
import { fileURLToPath } from 'node:url';
import { internal } from '../../lib/capture.mjs';

const HERE = dirname(fileURLToPath(import.meta.url));
const LAB = resolve(HERE, '../../../../../..');
const CACHE = process.env.LAB_FILMS_CACHE ?? join(homedir(), '.cache/lab-films');
const { chromium } = createRequire(join(LAB, 'packages/desiderio/package.json'))('playwright');
const id = process.argv.find((arg) => arg.startsWith('--film='))?.split('=')[1];
const skip = process.argv.includes('--skip-unanswered');
if (!id) throw new Error('--film=<id>');

const TYPES = { '.html': 'text/html', '.mjs': 'text/javascript', '.js': 'text/javascript', '.json': 'application/json', '.png': 'image/png', '.svg': 'image/svg+xml', '.webp': 'image/webp', '.jpg': 'image/jpeg', '.woff2': 'font/woff2', '.css': 'text/css' };
const server = createServer((request, response) => {
    const path = normalize(decodeURIComponent(new URL(request.url, 'http://localhost').pathname));
    const [base, rest] = path.startsWith('/cache/') ? [CACHE, path.slice('/cache'.length)] : [LAB, path];
    const file = join(base, rest);
    if (!file.startsWith(base) || !existsSync(file) || statSync(file).isDirectory()) return response.writeHead(404).end();
    response.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream' });
    createReadStream(file).pipe(response);
});
await new Promise((done) => server.listen(0, '127.0.0.1', done));
const browser = await chromium.launch();
try {
    const page = await browser.newPage({ viewport: { width: 1920, height: 1080 } });
    await page.goto(`http://127.0.0.1:${server.address().port}/packages/site_package/Build/Film/film.html?film=${id}&remake=1${skip ? '&skip-unanswered=1' : ''}`);
    await page.waitForFunction(() => window.TIMELINE, null, { timeout: 60000 });
    const { lines, duration } = await page.evaluate(() => window.TIMELINE);
    const time = (ms) => new Date(Math.max(0, Math.round(ms))).toISOString().slice(11, 23);
    const cues = lines.map((line, i) => `${i + 1}\n${time(Math.max(0, line.at - 60))} --> ${time(Math.min(duration, line.at + line.duration + 240))}\n${line.show}\n`);
    const out = internal('film/reviews', id, `${id}-silent.en.vtt`);
    writeFileSync(out, `WEBVTT - ${id} (narration, English; times estimated, no take yet)\n\n${cues.join('\n')}`);
    console.log(`${id}: ${lines.length} cues → ${out}`);
} finally {
    await browser.close();
    server.close();
}
