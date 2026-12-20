/**
 * The backend pictures on /features/newsletter: the newsletter module with the sample issue "Lab letter, January 2027".
 *
 *   FILM_ADMIN_USER_NAME=newsletter-shots packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/newsletter/backend-gallery.mjs [--only=issues,theme] [--out=<folder>]
 *
 * Writes backend-<name>.webp to Resources/Public/Images/DeveloperTools/newsletter/. Needs cwebp.
 */
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { argument, backend, chromium, FOOTAGE_DIR, module, sleep, wanted } from '../_tools/hub-capture.mjs';
import { ISSUES, sampleIssue, wizard } from './issue.mjs';

const target = resolve(argument('out') ?? join(FOOTAGE_DIR, '../../../Resources/Public/Images/DeveloperTools/newsletter'));
mkdirSync(target, { recursive: true });
const work = mkdtempSync(join(tmpdir(), 'newsletter-backend-'));
const issue = sampleIssue();
const MODULE = '/typo3/module/content/newsletter';

const SHOTS = [
    // The whole backend window, to show where the module is.
    { name: 'overview', window: true, open: (page) => module(page, MODULE, 'h1') },
    { name: 'issues', open: (page) => module(page, `${ISSUES}?site=desiderio`, 'h1') },
    { name: 'issue', viewport: { width: 1420, height: 900 }, open: (page) => wizard(page, issue, 1) },
    { name: 'content', open: (page) => wizard(page, issue, 2) },
    { name: 'texts', open: (page) => wizard(page, issue, 3) },
    { name: 'recipients', open: (page) => wizard(page, issue, 4) },
    { name: 'theme', open: (page) => wizard(page, issue, 5) },
    { name: 'checks', open: (page) => wizard(page, issue, 6) },
    // Include the complete issue summary, down to the theme and transport.
    { name: 'approval', viewport: { width: 1508, height: 980 }, open: (page) => wizard(page, issue, 7) },
    { name: 'master-data', open: (page) => module(page, `${MODULE}/master-data?site=desiderio`, 'form') },
    { name: 'client-tests', open: (page) => module(page, `${MODULE}/client-tests?site=desiderio&issue=${issue}`, 'h1') },
];

// The gallery crops to 16:10. The module frame alone keeps the text readable.
const RATIO = 16 / 10;
const browser = await chromium.launch();
try {
    const viewport = { width: 1280, height: 800 };
    const { page } = await backend(browser, { ...viewport, dsf: 2 });
    for (const shot of SHOTS.filter(({ name }) => wanted(name))) {
        await page.setViewportSize(shot.viewport ?? viewport);
        const frame = await shot.open(page);
        await sleep(1500);
        // The wizard moves the focus to its heading; a picture needs no focus ring.
        await frame.locator('body').evaluate((body) => body.ownerDocument.activeElement?.blur());
        const box = await page.locator('#typo3-contentIframe').boundingBox();
        const width = Math.min(box.width, box.height * RATIO);
        const clip = shot.window ? undefined : { x: box.x, y: box.y, width, height: width / RATIO };
        const png = join(work, `${shot.name}.png`);
        await page.screenshot({ path: png, ...(clip ? { clip } : {}) });
        const out = join(target, `backend-${shot.name}.webp`);
        execFileSync('cwebp', ['-quiet', '-q', '86', '-m', '6', '-sharp_yuv', '-resize', '2000', '0', png, '-o', out]);
        console.log(`${out} ${Math.round(statSync(out).size / 1024)} KB`);
    }
} finally {
    await browser.close();
    rmSync(work, { recursive: true, force: true });
}
