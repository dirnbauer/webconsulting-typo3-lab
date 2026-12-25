/** Refresh only the preview images, including films in nested directories. */
import { tmpdir } from 'node:os';
import { mkdtempSync, rmSync, readdirSync, readFileSync, writeFileSync, unlinkSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { argument, chromium, FILM } from './lib/capture.mjs';
import { poster } from './lib/poster.mjs';

const filter = argument('film')?.split(',');
const root = join(FILM, '../../Resources/Private/Fixtures/Films');
const tours = join(FILM, '../../Resources/Public/Walkthroughs');
const read = path => JSON.parse(readFileSync(path, 'utf8'));
const browser = await chromium.launch();
const temp = mkdtempSync(join(tmpdir(), 'film-posters-'));
const png = join(temp, 'cover.png');
try {
    const page = await browser.newPage();
    async function encode(id, title, duration, portrait = false) {
        await page.setViewportSize(portrait ? { width: 720, height: 1280 } : { width: 1600, height: 900 });
        writeFileSync(png, await poster(page, id, title, portrait, duration));
        return execFileSync('cwebp', ['-quiet', '-q', '90', '-m', '6', png, '-o', '-']);
    }
    const jobs = [];
    if (!filter || filter.includes('templates')) {
        const film = read(join(FILM, '../../../../vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/film/film.json'));
        jobs.push({ target: join(root, '../templates-film-poster.webp'), bytes: await encode('templates', film.title, film.duration) });
    }
    for (const { film, title } of Object.values(read(join(root, '../../Data/Walkthroughs.json')))) {
        const id = 'tour-' + film;
        if (!film || (filter && !filter.includes(id))) continue;
        const duration = Number(execFileSync('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', join(tours, film + '.mp4')]));
        jobs.push({ target: join(tours, film + '.webp'), bytes: await encode(id, title, duration) });
    }
    for (const file of readdirSync(root, { recursive: true }).sort().filter(f => f.endsWith('/film.json'))) {
        const path = join(root, file);
        const film = read(path);
        if (filter && !filter.includes(film.id)) continue;
        const bytes = await encode(film.id, film.header, film.duration, film.width < film.height);
        const old = film.poster;
        const digest = old.match(/-([a-f0-9]{8}|[a-f0-9]{12})\.webp$/);
        if (!digest) throw Error('Missing content hash in ' + old);
        const hash = createHash('sha256').update(bytes).digest('hex').slice(0, digest[1].length);
        film.poster = old.replace(digest[0], '-' + hash + '.webp');
        film.bytes.poster = bytes.length;
        jobs.push({ target: join(dirname(path), film.poster), bytes, path, film, old });
    }
    // A missing font, icon, or unsafe title must fail before replacing any cover.
    for (const { target, bytes, path, film, old } of jobs) {
        writeFileSync(target, bytes);
        if (film) {
            writeFileSync(path, JSON.stringify(film, null, 2) + '\n');
            if (old !== film.poster) unlinkSync(join(dirname(path), old));
        }
        console.log(target);
    }
} finally {
    rmSync(temp, { recursive: true });
    await browser.close();
}
