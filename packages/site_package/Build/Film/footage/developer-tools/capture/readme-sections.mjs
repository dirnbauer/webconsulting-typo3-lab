// Screenshots of sections of a GitHub README (between one heading and the next), light, 1100 CSS px, 3 device px.
//   node readme-sections.mjs <url> <outdir> "<heading text>" …
import { createRequire } from 'node:module'; import { mkdirSync } from 'node:fs';
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const args = process.argv.slice(2); const minH = Number(args.find((a) => a.startsWith('--min-height='))?.split('=')[1] ?? 0);
const [url, outdir, ...heads] = args.filter((a) => !a.startsWith('--')); mkdirSync(outdir, { recursive: true });
const b = await chromium.launch(); const p = await (await b.newContext({ viewport: { width: Number(process.env.VIEW_W ?? 1100), height: 1200 }, deviceScaleFactor: Number(process.env.DPR ?? 3), colorScheme: 'light', locale: 'en-GB' })).newPage();
await p.goto(url, { waitUntil: 'networkidle' });
await p.evaluate((m) => { window.__margin = m; }, Number(process.env.MARGIN ?? 24));
for (const head of heads) {
  const box = await p.evaluate((t) => {
    const hs = [...document.querySelectorAll('article h2, article h3')]; const i = hs.findIndex((h) => h.textContent.trim() === t); if (i < 0) return null;
    const a = hs[i].getBoundingClientRect(); const nx = hs[i + 1]?.getBoundingClientRect(); const art = document.querySelector('article').getBoundingClientRect();
    // Margin left and right (MARGIN CSS px, default 24): a push-in never clips the first letters, and a wide
    // picture lets the film show a tall section whole (the picture must cover the answer band's width).
    const m = Number(window.__margin ?? 24);
    return { x: art.x - m, y: a.y + scrollY - 24, w: art.width + 2 * m, h: (nx ? nx.y : art.bottom) - a.y + 12 };
  }, head);
  if (box && box.h < minH) box.h = minH; // a short section: taken taller so the film need not enlarge it
  if (!box) { console.log('missing', head); continue; }
  const out = `${outdir}/readme-${head.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.png`;
  await p.screenshot({ path: out, fullPage: true, clip: { x: box.x, y: box.y, width: box.w, height: box.h } }); console.log(out);
}
await b.close();
