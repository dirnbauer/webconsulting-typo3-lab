/**
 * The backend pictures on /features/newsletter: the newsletter module with the sample issue "Lab letter, January 2027".
 *
 *   FILM_ADMIN_USER_NAME=newsletter-shots packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/newsletter/backend-gallery.mjs [--only=issues,theme] [--out=<folder>]
 *
 * The hero (--only=images) uses a second demo issue with an article photo. On labs
 * with only the seeded issue, a full run leaves the existing hero in place.
 * Writes backend-<name>.webp to Resources/Public/Images/DeveloperTools/newsletter/. Needs cwebp.
 */
import { execFileSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { argument, backend, chromium, FOOTAGE_DIR, module, sleep, wanted } from '../_tools/hub-capture.mjs';
import { ISSUES, issueUid, sampleIssue, wizard } from './issue.mjs';

const target = resolve(argument('out') ?? join(FOOTAGE_DIR, '../../../Resources/Public/Images/DeveloperTools/newsletter'));
mkdirSync(target, { recursive: true });
const work = mkdtempSync(join(tmpdir(), 'newsletter-backend-'));
const issue = sampleIssue();
const MODULE = '/typo3/module/content/newsletter';

// Step 3 uses backend thumbnails. Check the actual mail too, where a login
// redirect or an expiring download link would leave readers with only alt text.
async function checkMailImages(page, issue) {
    const frame = await wizard(page, issue, 5);
    const mail = frame.frameLocator('.nl-frame');
    await mail.locator('img').first().waitFor({ state: 'attached' });
    await mail.locator('img').evaluateAll(async (images) => {
        await Promise.all(images.map(async (image) => {
            if (/^\/(securedl|typo3)\//.test(new URL(image.src).pathname)) {
                throw new Error('Newsletter images must use permanent public URLs.');
            }
            await image.decode();
        }));
    });
}

const SHOTS = [
    // The whole backend window, to show where the module is.
    { name: 'overview', window: true, open: (page) => module(page, MODULE, 'h1') },
    { name: 'issues', open: (page) => module(page, `${ISSUES}?site=desiderio`, 'h1') },
    { name: 'issue', viewport: { width: 1420, height: 900 }, open: (page) => wizard(page, issue, 1) },
    { name: 'content', open: (page) => wizard(page, issue, 2) },
    { name: 'texts', open: (page) => wizard(page, issue, 3) },
    {
        name: 'images',
        open: async (page) => {
            const illustrated = issueUid('Neues aus dem TYPO3-Labor');
            if (!illustrated && !argument('only')) {
                console.warn('Skipping the hero: the illustrated demo issue is missing.');
                return null;
            }
            if (!illustrated) throw new Error('The images shot needs the illustrated demo issue “Neues aus dem TYPO3-Labor”.');
            await checkMailImages(page, illustrated);
            const frame = await wizard(page, illustrated, 3);
            await frame.locator('.nl-item-image img').first().evaluate((image) => image.decode());
            return frame;
        },
    },
    { name: 'recipients', open: (page) => wizard(page, issue, 4) },
    { name: 'theme', open: (page) => wizard(page, issue, 5) },
    {
        name: 'preview',
        open: async (page) => {
            const frame = await wizard(page, issue, 5);
            // Keep the preview heading and file size below the sticky document header.
            await frame.locator('#preview').evaluate((section) => {
                const header = section.ownerDocument.querySelector('.module-docheader-wrapper');
                const top = header.getBoundingClientRect().bottom + 12;
                section.ownerDocument.scrollingElement.scrollTop += section.getBoundingClientRect().top - top;
            });
            await frame.frameLocator('.nl-frame').locator('body').waitFor();
            return frame;
        },
    },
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
        if (!frame) continue;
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
