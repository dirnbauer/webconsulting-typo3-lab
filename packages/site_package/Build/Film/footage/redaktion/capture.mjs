#!/usr/bin/env node
/**
 * The pictures of the redaktion (Typewright) film that can be captured in English from the lab. Typewright
 * itself has no English interface (2.5.1: <html lang="de">, every string German in packages/web-editor/src
 * of ~/projects/desktop-news-typo3), so its screens are the owner's to supply once it has one; see
 * films/remake/redaktion.mjs for the shot list.
 *
 *   node packages/site_package/Build/Film/footage/redaktion/capture.mjs --only=page
 *   packages/site_package/Build/Film/footage/_tools/with-film-admin.sh \
 *       node packages/site_package/Build/Film/footage/redaktion/capture.mjs --only=workspace
 *
 *   page       the English product page /software/typewright/, its first screen (visitor)
 *   workspace  TYPO3's workspace module with two changes waiting for review in "Typewright Tests" (20):
 *              made by workspace-change.php create, captured, then discarded by workspace-change.php discard
 *              (also when the capture fails). Nothing is published.
 *
 * PNGs at 2 device px into footage/redaktion/shots/.
 */

import { spawnSync } from 'node:child_process';
import { join } from 'node:path';
import { backend, chromium, module, noBrokenImages, open, shoot, shotsDir, sleep, visitor, wanted } from '../_tools/hub-capture.mjs';

const DIR = shotsDir('redaktion');
const LAB = join(DIR, '../../../../../../..');
const SCRIPT = 'packages/site_package/Build/Film/footage/redaktion/workspace-change.php';

function ddev(...args) {
    const result = spawnSync('ddev', args, { cwd: LAB, encoding: 'utf8' });
    if (result.status !== 0) throw new Error(`ddev ${args.join(' ')}: ${result.stderr}`);
    return result.stdout.trim();
}

const browser = await chromium.launch();
try {
    if (wanted('page')) {
        const context = await visitor(browser, { width: 1280, height: 720 });
        const page = await context.newPage();
        await open(page, '/software/typewright/');
        await noBrokenImages(page, 'typewright-page');
        await shoot(page, join(DIR, 'typewright-page.png'));
        await context.close();
    }
    if (wanted('workspace')) {
        const uid = process.env.FILM_ADMIN_UID;
        if (!/^\d+$/.test(uid ?? '')) throw new Error('run through footage/_tools/with-film-admin.sh (FILM_ADMIN_UID)');
        console.log(ddev('exec', 'php', SCRIPT, 'create', uid));
        try {
            // The one-run admin works in the workspace (its own be_users row, removed after the run).
            ddev('mysql', '-e', `UPDATE be_users SET workspace_id = 20 WHERE uid = ${uid}`);
            // The module lists the changes through POST requests to its dispatcher (reads); nothing is clicked that publishes.
            const { page, held } = await backend(browser, { width: 1280, height: 800, pass: /\/ajax\/workspace/ });
            try {
                await module(page, '/typo3/module/manage/workspaces?id=8447', 'text=/Write, edit and link/');
            } finally {
                await sleep(2500);
                await shoot(page, join(DIR, 'workspace-review.png'));
            }
            await page.context().close();
        } finally {
            console.log(ddev('exec', 'php', SCRIPT, 'discard', uid));
        }
    }
} finally {
    await browser.close();
}
