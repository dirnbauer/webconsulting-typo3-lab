/** Real page excerpts for the homepage, hosting offer and strategy review cuts. */
import { join } from 'node:path';
import { chromium, visitor, open, noBrokenImages, shoot, shotsDir, sleep } from '../_tools/hub-capture.mjs';

const dir = shotsDir('editorial');
const browser = await chromium.launch();
try {
    const context = await visitor(browser, { width: 1120, height: 630, dsf: 2 });
    const page = await context.newPage();
    for (const [url, shots] of [
        ['/', { home: null, create: 'Change the theme in three steps' }],
        ['/pricing/how-we-earn/', { pricing: null, free: 'What is always free, and what costs money', client: 'The first live client site', care: 'Care: we run your site' }],
        ['/typo3-v14-strategy/', { strategy: null, permissions: 'Check what an agent could do', roadmap: 'Where each part stands today' }],
    ]) {
        await open(page, url, { scroll: false });
        for (const [name, title] of Object.entries(shots)) {
            if (title) {
                const heading = page.getByRole('heading', { name: title, exact: true }).first();
                await heading.evaluate(el => window.scrollBy(0, el.getBoundingClientRect().top - 100));
                await sleep(900);
            }
            await noBrokenImages(page, name);
            await shoot(page, join(dir, name + '.png'));
        }
    }
} finally {
    await browser.close();
}
