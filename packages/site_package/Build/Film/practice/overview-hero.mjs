// Render the three project details at the same 16:10 ratio as Desiderio's split hero.
import { readFileSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const resource = path => new URL('../../../Resources/Public/' + path, import.meta.url);
const hero = file => resource('Images/DeveloperTools/' + file);
const data = path => readFileSync(path).toString('base64');
const panels = [
    ['Saferinternet.at', hero('saferinternet.webp'), 0.4825, 0.308, 0.297],
    ['Gütezeichen Österreich', new URL('./guetezeichen/zertifikat-detail.webp', import.meta.url), 0.766, 0.328, 0.263],
    ['Combustion Solutions', new URL('./combsol/burners.webp', import.meta.url), 0.268, 0.501, 0.366],
];
const browser = await chromium.launch();
const work = mkdtempSync(join(tmpdir(), 'practice-hero-'));
try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    await page.setContent(`<!doctype html><meta charset="utf-8"><style>
        @font-face { font-family: Hanken; src: url(data:font/woff2;base64,${data(resource('Backend/Fonts/hanken-grotesk-latin.woff2'))}); font-weight: 100 900 }
        * { box-sizing: border-box }
        body {
            display: flex; align-items: center; justify-content: center; gap: 25px;
            margin: 0; height: 100vh; color: #112e3c;
            background: radial-gradient(ellipse at 85% 12%, #f9fcff, transparent 70%),
                        radial-gradient(ellipse at 10% 98%, #ddf5eb, transparent 60%), #d8edf8;
        }
        figure {
            width: 426px; margin: 0; padding: 14px; border-radius: 26px; background: white;
            box-shadow: 0 24px 48px -16px #2c617c35, 0 2px 6px #274f6710, 0 0 0 1px #103d4e0a;
        }
        figure:nth-child(2) { transform: translateY(-42px) }
        div { position: relative; overflow: hidden; height: 308px; border-radius: 15px }
        figure:first-child div { height: 222px; margin-block: 43px }
        img { position: absolute; left: 50%; top: 50% }
        figcaption { padding: 30px 0 19px; font: 730 34px/1.15 Hanken; letter-spacing: -1px; text-align: center; white-space: nowrap }
    </style>${panels.map(([title, file, x, y, width]) =>
        `<figure><div><img src="data:image/webp;base64,${data(file)}" style="width:${100 / width}%;transform:translate(-${100 * x}%,-${100 * y}%)"></div><figcaption>${title}</figcaption></figure>`
    ).join('')}`);
    await page.evaluate(async () => {
        await Promise.all([...document.images].map(image => image.decode()));
        await document.fonts.ready;
        for (const caption of document.querySelectorAll('figcaption')) {
            if (caption.scrollWidth > caption.clientWidth) throw new Error(caption.textContent + ' does not fit.');
        }
    });
    const png = join(work, 'projects.png');
    await page.screenshot({ path: png });
    execFileSync('cwebp', ['-quiet', '-q', '91', png, '-o', fileURLToPath(hero('updates.webp'))]);
} finally {
    rmSync(work, { recursive: true });
    await browser.close();
}
