// The split hero is 16:10. Preserve the aspect ratio and colours of each project logo.
import { readFileSync, mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const target = new URL('../../../Resources/Public/Images/DeveloperTools/updates.webp', import.meta.url);
const logos = ['guetezeichen', 'saferinternet', 'combsol'].map(name => {
    const source = new URL(`./logos/${name}.svg`, import.meta.url);
    return `<img alt="${name}" src="data:image/svg+xml;base64,${readFileSync(source, 'base64')}">`;
});
const browser = await chromium.launch();
const work = mkdtempSync(join(tmpdir(), 'practice-hero-'));
try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    await page.setContent(`<!doctype html><meta charset="utf-8"><style>
        body {
            margin: 0; height: 100vh; display: grid; align-content: center;
            grid-template-columns: 39% 40%; justify-content: center;
            column-gap: 8%; row-gap: 13vh; align-items: center; background: white;
        }
        img { display: block; width: 100%; }
        img:first-child { grid-row: span 2; }
    </style>${logos.join('')}`);
    await page.evaluate(() => Promise.all(Array.from(document.images, image => image.decode())));
    const png = join(work, 'projects.png');
    await page.screenshot({ path: png });
    execFileSync('cwebp', ['-quiet', '-lossless', '-m', '6', png, '-o', fileURLToPath(target)]);
} finally {
    rmSync(work, { recursive: true });
    await browser.close();
}
