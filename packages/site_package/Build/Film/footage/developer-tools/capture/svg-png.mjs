// Dark film stills at three pixels per SVG unit. The site uses the adaptive SVGs directly.
import { readFileSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { pathToFileURL } from 'node:url';
import { chromium, FILM } from '../../../lib/capture.mjs';

const src = resolve(FILM, '../../Resources/Public/Images/DeveloperTools');
const out = join(FILM, 'footage/developer-tools/diagrams');
const browser = await chromium.launch();
try {
  for (const name of ['hardware-four-machines', 'inkling-small-routes', 'local-model-stack',
    'openidea-t3-idea', 'qwen-4-35b-memory', 't3-code-remote']) {
    const file = join(src, name + '.svg');
    const [, , width, height] = readFileSync(file, 'utf8').match(/viewBox="([^"]+)"/)[1].split(/\s+/).map(Number);
    const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: 3, colorScheme: 'dark' });
    await page.goto(pathToFileURL(file).href);
    await page.evaluate(() => document.fonts.ready);
    const still = await page.screenshot({ path: join(out, name + '@3x.png'), omitBackground: true });
    if (name === 'hardware-four-machines') {
      // Preserve the row highlight coordinates and padding in films/remake/hardware.mjs.
      const background = await page.evaluate(() => getComputedStyle(document.documentElement).getPropertyValue('--canvas'));
      for (const [suffix, w, h, x, y] of [['band', 4579, 2234, 129, 67], ['16x9', 4320, 2432, 0, 166]]) {
        const padded = await browser.newPage({ viewport: { width: w, height: h } });
        await padded.setContent(`<body style="margin:0;background:${background}">
          <img style="position:absolute;left:${x}px;top:${y}px" src="data:image/png;base64,${still.toString('base64')}">`);
        await padded.screenshot({ path: join(out, name + '-' + suffix + '@3x.png') });
        await padded.close();
      }
    }
    await page.close();
  }
} finally {
  await browser.close();
}
