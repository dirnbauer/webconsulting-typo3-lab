// Bounding boxes (CSS px, page coordinates) of headings, tables, figures, code and cards of a page at a width,
// to place film crops. node boxes.mjs <url> [width]
import { createRequire } from 'node:module';
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const [url, width = 1100] = process.argv.slice(2);
const b = await chromium.launch(); const c = await b.newContext({ ignoreHTTPSErrors: true, viewport: { width: +width, height: 900 }, reducedMotion: 'reduce' });
const p = await c.newPage(); await p.goto(url, { waitUntil: 'networkidle' });
const out = await p.evaluate(() => { const H = document.documentElement.scrollHeight; return { H, items: [...document.querySelectorAll('main h1, main h2, main h3, main table, main figure, main img, main pre, main blockquote, main [class*=callout], main [class*=highlight]')].map((e) => { const r = e.getBoundingClientRect(); return [e.tagName, (e.textContent || e.getAttribute('src') || '').trim().replace(/\s+/g, ' ').slice(0, 60), Math.round(r.x), Math.round(r.y + scrollY), Math.round(r.width), Math.round(r.height)]; }) }; });
console.log('height', out.H); for (const i of out.items) console.log(i.join('\t'));
await b.close();
