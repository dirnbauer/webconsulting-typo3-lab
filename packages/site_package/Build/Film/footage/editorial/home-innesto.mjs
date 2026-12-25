/** From the lab root: bash packages/site_package/Build/Film/footage/_tools/with-film-admin.sh node packages/site_package/Build/Film/footage/editorial/home-innesto.mjs */
import assert from 'node:assert/strict';
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { FOOTAGE, remember } from '../../lib/capture.mjs';
import { BASE, backend, chromium, module, shotsDir, sleep } from '../_tools/hub-capture.mjs';

const title = 'Daily event volume in Frankfurt and Dublin';
const shot = name => join(shotsDir('editorial'), 'home-innesto-' + name + '.png');
const clip = { width: 1110, height: 542 };
const browser = await chromium.launch();
try {
    const page = await browser.newPage({ viewport: { width: clip.width, height: 850 }, deviceScaleFactor: 2 });
    await page.goto('https://blocks.so/stats#stats-10', { waitUntil: 'domcontentloaded' });
    const block = page.locator('#stats-10');
    await block.getByText('Alpha Corp', { exact: false }).first().waitFor();
    await page.evaluate(() => document.fonts.ready);
    await block.evaluate(e => window.scrollBy({ top: e.getBoundingClientRect().top - 115, behavior: 'instant' }));
    await sleep(1600);
    await page.screenshot({ path: shot('blocks'), clip: { ...clip, x: 0, y: 0 } });
    await page.goto('https://typo3-lab.webconsulting.at/innesto-demo/', { waitUntil: 'domcontentloaded' });
    await page.evaluate(() => document.fonts.ready);
    const heading = page.getByText(title, { exact: true });
    await heading.evaluate(e => e.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await sleep(1400);
    await page.screenshot({ path: shot('live'), clip: { ...clip, x: 0, y: Math.round((await heading.boundingBox()).y) - 190 } });
    await page.close();

    assert.ok(new URL(BASE).hostname.endsWith('.ddev.site'));
    const { page: editor } = await backend(browser, { width: 1350, height: 1100, dsf: 2 });
    const form = await module(editor, '/typo3/record/edit?edit%5Btt_content%5D%5B77255%5D=edit');
    await form.getByText('Frankfurt events', { exact: true }).first().waitFor();
    const label = await form.getByText('Eyebrow text', { exact: true }).first().boundingBox();
    await editor.screenshot({ path: shot('fields'), clip: { ...clip, x: 240, y: Math.round(label.y) - 24 } });
    await module(editor, '/typo3/module/web/edit?id=1032');
    const frame = editor.frameLocator('#typo3-contentIframe').frameLocator('iframe').first();
    const field = frame.locator('ve-editable-text[uid="77255"][field="header"]');
    const text = field.locator('[contenteditable]');
    await text.waitFor();
    await sleep(1000);
    await text.evaluate(e => e.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await sleep(500);
    const box = await text.boundingBox();
    const area = { ...clip, x: 240, y: Math.round(box.y) - 171 };
    const name = 'home-innesto-heading';
    mkdirSync(join(FOOTAGE, name), { recursive: true });

    // Record each actual input state at native resolution. Hold identical frames
    // for a fixed number of ticks so that capture latency never alters the cut.
    const pointer = [], clicks = [];
    let frames = 0;
    function point(x, y) {
        pointer.push([Math.round(frames * 1000 / 30), (x - area.x) * 2, (y - area.y) * 2]);
    }
    async function hold(count) {
        const jpeg = await editor.screenshot({ type: 'jpeg', quality: 97, clip: area });
        for (let i = 0; i < count; i++) writeFileSync(join(FOOTAGE, name, String(frames++).padStart(4, '0') + '.jpg'), jpeg);
    }
    async function click(target, ticks) {
        const { x, y, width, height } = await target.boundingBox();
        const cx = x + width / 2, cy = y + height / 2;
        await editor.mouse.move(cx, cy);
        await sleep(180);
        await hold(ticks);
        point(cx, cy);
        clicks.push(pointer.at(-1)[0]);
        await editor.mouse.click(cx, cy);
    }
    point(box.x - 60, box.y + 75);
    await click(text, 13);
    await editor.keyboard.press('ControlOrMeta+a');
    await hold(7);
    for (const key of 'Traffic by region') {
        await editor.keyboard.type(key);
        await hold(2);
    }
    assert.equal(await text.innerText(), 'Traffic by region');
    point(box.x + box.width / 2, box.y + box.height / 2);
    await click(field.locator('ve-reset-button button'), 18);
    await sleep(300);
    assert.equal(await text.innerText(), title);
    await hold(24);
    remember(name, { kind: 'screencast', frames, width: clip.width * 2, height: clip.height * 2, pointer, clicks });
    console.log(name, frames, 'frames. Heading reset.');
} finally {
    await browser.close();
}
