/**
 * The gallery on /features/newsletter: the sample issue "Lab letter, January 2027" in the 15 theme presets, each
 * picture with the light mail on the left and the dark one on the right. The pictures are the preview of step 5.
 *
 *   packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/newsletter/gallery.mjs [--only=aurora,b0]
 *
 * Writes webp files to Resources/Public/Images/DeveloperTools/newsletter/. Needs ffmpeg and cwebp.
 */
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { backend, chromium, FOOTAGE_DIR, sleep, wanted } from '../_tools/hub-capture.mjs';
import { wizard, sampleIssue } from './issue.mjs';

const target = resolve(FOOTAGE_DIR, '../../../Resources/Public/Images/DeveloperTools/newsletter');
const WIDTH = 660;
const HEIGHT = 828;
mkdirSync(target, { recursive: true });
const work = mkdtempSync(join(tmpdir(), 'newsletter-gallery-'));
const browser = await chromium.launch();

try {
    const { context, page } = await backend(browser, { width: 1280, height: 1000, dsf: 2 });
    const frame = await wizard(page, sampleIssue(), 5);
    const presets = await frame.locator('select[name="preset"] option, input[name="preset"]').evaluateAll((all) => all.map((one) => one.value).filter(Boolean));
    if (presets.length !== 15) throw new Error(`15 presets expected, found ${presets.length}: ${presets}`);
    const preview = await frame.locator('iframe[src*="preview"]').first().evaluate((element) => element.src);
    const mail = await context.newPage();
    await mail.setViewportSize({ width: WIDTH, height: HEIGHT });
    for (const preset of presets.filter((name) => wanted(name.toLowerCase()) || wanted(name))) {
        const files = [];
        for (const scheme of ['light', 'dark']) {
            const url = new URL(preview);
            url.searchParams.set('preset', preset);
            url.searchParams.set('scheme', scheme);
            // As an iframe asks for it: opened in a tab, the backend would put its own frame around the mail.
            const response = await context.request.get(url.href, { headers: { 'Sec-Fetch-Dest': 'iframe' } });
            const html = await response.text();
            if (!response.ok() || html.includes('typo3-contentIframe')) throw new Error(`${preset} ${scheme}: HTTP ${response.status()}, not the mail`);
            await mail.setContent(html, { waitUntil: 'load' });
            await sleep(150);
            const file = join(work, `${preset}-${scheme}.png`);
            await mail.screenshot({ path: file });
            files.push(file);
        }
        const out = join(target, `${preset.toLowerCase()}.webp`);
        const pair = join(work, `${preset}.png`);
        execFileSync('ffmpeg', ['-y', '-v', 'error', '-i', files[0], '-i', files[1], '-filter_complex', 'hstack=inputs=2,scale=1600:-2:flags=lanczos', pair]);
        execFileSync('cwebp', ['-quiet', '-q', '84', '-m', '6', '-sharp_yuv', pair, '-o', out]);
        console.log(`${out.split('/').slice(-2).join('/')} ${Math.round(statSync(out).size / 1024)} KB`);
    }
} finally {
    await browser.close();
    rmSync(work, { recursive: true, force: true });
}
