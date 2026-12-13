/** Refresh only the preview images, including films in nested directories. */
import { tmpdir } from 'node:os';
import { mkdtempSync, rmSync, readdirSync, readFileSync, writeFileSync, unlinkSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { chromium, FILM } from './lib/capture.mjs';
import { poster } from './lib/poster.mjs';

const root = join(FILM, '../../Resources/Private/Fixtures/Films');
const browser = await chromium.launch();
const temp = mkdtempSync(join(tmpdir(), 'film-posters-'));
const png = join(temp, 'cover.png');
try {
    const page = await browser.newPage();
    for (const file of readdirSync(root, { recursive: true }).filter(f => f.endsWith('/film.json'))) {
        const path = join(root, file);
        const film = JSON.parse(readFileSync(path, 'utf8'));
        const portrait = film.width < film.height;
        await page.setViewportSize(portrait ? { width: 720, height: 1280 } : { width: 1600, height: 900 });
        const input = await poster(page, film.id, film.header, portrait);
        writeFileSync(png, input);
        const bytes = execFileSync('cwebp', ['-quiet', '-q', '90', '-m', '6', png, '-o', '-']);
        const hash = createHash('sha256').update(bytes).digest('hex').slice(0, 8);
        const old = film.poster;
        film.poster = old.replace(/-[a-f0-9]{8}\.webp$/, '-' + hash + '.webp');
        film.bytes.poster = bytes.length;
        writeFileSync(join(dirname(path), film.poster), bytes);
        writeFileSync(path, JSON.stringify(film, null, 2) + '\n');
        if (old !== film.poster) unlinkSync(join(dirname(path), old));
        console.log(film.poster);
    }
} finally {
    rmSync(temp, { recursive: true });
    await browser.close();
}
