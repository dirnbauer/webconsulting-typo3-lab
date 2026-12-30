/**
 * Record the three takes of the theme editor film. See ../README.md.
 *
 *   node theme-editor/record.mjs [--part=1|2|3] [--seconds=12]
 *
 * The page runs on a fake clock that moves on by one film frame at a time: timers, the pointer, CSS transitions
 * and the picture stay in step however long a screenshot takes, so a take is smooth and comes out the same again.
 * The parts build on each other (the saved theme, the open panel): --part stops after that part.
 * Writes menus.mp4, cards.mp4 and layout.mp4 to <cache>/footage/theme-editor-long/takes/; their lead-in is 1.2 s.
 */
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { mkdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { FOOTAGE, FPS, argument, chromium } from '../lib/capture.mjs';
import { open, sleep, visitor } from '../footage/_tools/hub-capture.mjs';

const LEAD = 1.2;
const TAKES = [['menus', 50], ['cards', 80], ['layout', 82]];
const out = join(FOOTAGE, 'theme-editor-long/takes');
const play = readFileSync(join(import.meta.dirname, 'capture.js'), 'utf8');
mkdirSync(out, { recursive: true });

/** Bring every running transition and animation to the fake clock's time. */
const STEP = () => {
    const seen = window.filmAnimations ??= new WeakMap();
    const now = Date.now();
    for (const animation of document.getAnimations()) {
        // A finished animation that holds its last picture stays in the list: it must not start again.
        if (animation.timeline !== document.timeline || animation.playState === 'finished') continue;
        if (!seen.has(animation)) {
            seen.set(animation, now);
            animation.pause();
        }
        const elapsed = now - seen.get(animation);
        const end = animation.effect.getComputedTiming().endTime;
        if (elapsed >= end) {
            animation.finish();
        } else {
            animation.currentTime = elapsed;
        }
    }
    // The pointer stays above a menu or panel that has just opened.
    const layers = [...document.querySelectorAll(':popover-open')];
    const arrow = layers.find((layer) => layer.style.pointerEvents === 'none');
    if (arrow && layers.length !== window.filmLayers) {
        arrow.hidePopover();
        arrow.showPopover();
    }
    window.filmLayers = layers.length;
    return window.editorPointer;
};

const browser = await chromium.launch();
try {
    const context = await visitor(browser, { width: 1360, height: 765, dsf: 2 });
    const page = await context.newPage();
    const cdp = await context.newCDPSession(page);
    await page.clock.install();
    await open(page, '/desiderio/themes/', { scroll: false });
    for (const [index, [name, seconds]] of TAKES.entries()) {
        const part = index + 1;
        if (part === 2) {
            await page.clock.resume();
            await open(page, '/pricing/', { scroll: false });
            await page.locator('.d-editor-title').click();
            await page.locator('.d-editor-panel').waitFor({ state: 'visible' });
        }
        // A blinking caret would flicker: it does not follow the fake clock.
        await page.addStyleTag({ content: '.d-editor-panel input { caret-color: transparent }' });
        await sleep(1500);
        if (part < 3) await page.clock.pauseAt(await page.evaluate(() => Date.now() + 1000));
        await page.evaluate((number) => { window.editorChapter = number; }, part);
        await page.evaluate(play);
        const total = Math.round(Math.min(seconds + 0.4, Number(argument('seconds') || Infinity)) * FPS + LEAD * FPS);
        const file = join(out, name + '.mp4');
        const ffmpeg = spawn('ffmpeg', ['-loglevel', 'error', '-y', '-f', 'image2pipe', '-framerate', String(FPS), '-c:v', 'mjpeg', '-i', '-',
            '-vf', 'scale=2720:1530:out_color_matrix=bt709:out_range=tv,format=yuv420p', '-colorspace', 'bt709', '-color_primaries', 'bt709',
            '-color_trc', 'bt709', '-color_range', 'tv', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '12', file], { stdio: ['pipe', 'inherit', 'inherit'] });
        const closed = once(ffmpeg, 'close');
        let mouse = '';
        for (let frame = 0; frame < total; frame++) {
            await page.clock.runFor(Math.round((frame + 1) * 1000 / FPS) - Math.round(frame * 1000 / FPS));
            const [x, y] = await page.evaluate(STEP);
            if (mouse !== x + ',' + y) {
                await page.mouse.move(x, y);
                mouse = x + ',' + y;
            }
            const { data } = await cdp.send('Page.captureScreenshot', { format: 'jpeg', quality: 95, optimizeForSpeed: true });
            if (!ffmpeg.stdin.write(Buffer.from(data, 'base64'))) await once(ffmpeg.stdin, 'drain');
            const error = await page.evaluate(() => window.editorTake.error);
            if (error) throw new Error(`Part ${part}, second ${(frame / FPS - LEAD).toFixed(1)}: ${error}`);
        }
        ffmpeg.stdin.end();
        const [code] = await closed;
        if (code) throw new Error('ffmpeg ended with ' + code);
        console.log(file, JSON.stringify(await page.evaluate(() => window.editorTake)));
        if (argument('part') === String(part)) break;
    }
} finally {
    await browser.close();
}
