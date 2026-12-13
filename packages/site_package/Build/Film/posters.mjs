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
const browser = await chromium.launch();
const temp = mkdtempSync(join(tmpdir(), 'film-posters-'));
const png = join(temp, 'cover.png');
try {
    const page = await browser.newPage();
    async function encode(id, title, portrait = false, film, directory) {
        // Use the demonstration itself. Avoid both the title card and the closing credits.
        let frame = '';
        if (film && id !== 'home') {
            // Hold on a readable result, away from cuts, terminal pauses and category titles.
            const moment = {
                blog: .28, 'capex-one': .55, 'content-types': .46, 'easy-workspace': .28, features: .55, ledger: .44,
                'records-list': .81, 'skills-accessibility': .64, 'skills-code-migration': .44,
                'skills-content-modelling': .64, 'skills-design-system': .44, 'skills-editor-experience': .64,
                'skills-proven-site-upgrade': .74, 'skills-release-open-source': .81, 'skills-search-seo-agents': .28,
                'skills-security-operations': .44, 'skills-testing-quality': .44, 'skills-upgrade-planning': .28,
                'skills-v14-development': .81, themes: .74, 'visual-editor': .81,
            }[id] ?? (id.startsWith('content-types-') ? .55 : .36);
            const seek = film.duration * moment;
            const crop = portrait ? 'scale=720:-2' : 'crop=iw*0.9:ih*0.77:iw*0.05:ih*0.12,scale=1280:-2';
            const still = execFileSync('ffmpeg', ['-loglevel', 'error', '-ss', String(seek), '-i', join(directory, film.mp4),
                '-frames:v', '1', '-vf', crop, '-f', 'image2pipe', '-vcodec', 'png', '-'], { maxBuffer: 8 * 1024 * 1024 });
            frame = 'data:image/png;base64,' + still.toString('base64');
        }
        await page.setViewportSize(portrait ? { width: 720, height: 1280 } : { width: 1600, height: 900 });
        writeFileSync(png, await poster(page, id, title, portrait, frame));
        return execFileSync('cwebp', ['-quiet', '-q', '90', '-m', '6', png, '-o', '-']);
    }
    if (!filter || filter.includes('templates')) writeFileSync(join(root, '../templates-film-poster.webp'), await encode('templates', 'Ten website templates for TYPO3'));
    for (const file of readdirSync(root, { recursive: true }).filter(f => f.endsWith('/film.json'))) {
        const path = join(root, file);
        const film = JSON.parse(readFileSync(path, 'utf8'));
        if (filter && !filter.includes(film.id)) continue;
        const bytes = await encode(film.id, film.header, film.width < film.height, film, dirname(path));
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
