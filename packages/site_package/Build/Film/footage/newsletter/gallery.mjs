/**
 * From the lab root with DDEV running:
 *   node packages/site_package/Build/Film/footage/newsletter/gallery.mjs [--only=lagoon,b0]
 * Render all languages in light and dark. Only this gallery uses shallow photos.
 */
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { chromium, FOOTAGE_DIR, wanted } from '../_tools/hub-capture.mjs';

const target = resolve(FOOTAGE_DIR, '../../../Resources/Public/Images/DeveloperTools/newsletter');
const photos = [
    'Library/lib-hero-workshop-074283e5.webp',
    'Blog/blog-calm-layout-open-book-9e24e1ef.webp',
];
const output = execFileSync('ddev', ['exec', 'php', 'packages/site_package/Build/Film/footage/newsletter/render-gallery.php'],
    { encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 });
const previews = output.trim().split('\n').map((line) => JSON.parse(line));
for (const language of ['en', 'de', 'zh', 'hu']) {
    const presets = previews.filter(([code]) => code === language).map(([, preset]) => preset);
    if (new Set(presets).size !== 15) throw new Error(`Expected 15 presets for ${language}`);
}

const browser = await chromium.launch();
const work = mkdtempSync(join(tmpdir(), 'newsletter-gallery-'));
try {
    const mail = await browser.newPage({ viewport: { width: 720, height: 900 }, deviceScaleFactor: 2 });
    await mail.route('**/*', (route) => {
        const index = photos.findIndex((_, i) => route.request().url() === `https://gallery.invalid/${i + 1}.webp`);
        return index < 0 ? route.abort() : route.fulfill({ path: join('packages/desiderio/Resources/Public/Styleguide', photos[index]) });
    });
    for (const [language, preset, html] of previews) {
        const name = preset.toLowerCase();
        if (!wanted(name) && !wanted(preset)) continue;
        const folder = language === 'en' ? target : join(target, language);
        mkdirSync(folder, { recursive: true });
        await mail.setContent(html, { waitUntil: 'load' });
        await mail.addStyleTag({ content: `
            .em-card img { height: 108px !important; object-fit: cover; }
            .em-card img[src$="/1.webp"] { object-position: 50% 28%; }
            .em-card img[src$="/2.webp"] { object-position: 50% 62%; }
        ` });
        const bottom = await mail.evaluate(async () => {
            await document.fonts.ready;
            const photos = [...document.querySelectorAll('table.em-card img')];
            if (photos.length !== 2) throw new Error('Expected two illustrated articles');
            await Promise.all(photos.map((img) => img.decode()));
            return photos[1].closest('table.em-card').getBoundingClientRect().bottom;
        });
        // A translation or a monospaced heading can wrap. Keep both cards and
        // a little space below them, with a 16:10 aspect ratio for the pair.
        const height = Math.ceil((bottom + 24) / 5) * 5;
        await mail.setViewportSize({ width: height * 4 / 5, height });
        const files = [];
        for (const colorScheme of ['light', 'dark']) {
            await mail.emulateMedia({ colorScheme });
            const file = join(work, `${colorScheme}.png`);
            await mail.screenshot({ path: file });
            files.push(file);
        }
        const out = join(folder, `${name}.webp`);
        const pair = join(work, 'pair.png');
        execFileSync('ffmpeg', ['-y', '-v', 'error', '-i', files[0], '-i', files[1], '-filter_complex', 'hstack=inputs=2,scale=1600:-2:flags=lanczos', pair]);
        execFileSync('cwebp', ['-quiet', '-q', '84', '-m', '6', '-sharp_yuv', pair, '-o', out]);
        console.log(`${language}/${name} ${bottom}px ${Math.round(statSync(out).size / 1024)} KB`);
    }
} finally {
    await browser.close();
    rmSync(work, { recursive: true, force: true });
}
