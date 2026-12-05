// Screenshots of the public Atlas for the WP19 blog post (second round).
// Device scale 2; every crop keeps an interface label whole or leaves it out.
import { chromium } from 'playwright';
const out = process.argv[2];
const b = await chromium.launch();
async function open(url, viewport) {
  const ctx = await b.newContext({ viewport, deviceScaleFactor: 2, colorScheme: 'light', locale: 'en-GB' });
  const p = await ctx.newPage();
  await p.goto(url, { waitUntil: 'networkidle' });
  await p.waitForTimeout(4500);
  // The "Notes on the source data" panel opens on a first visit; its close button sits at its top right.
  await p.mouse.click(331, 102);
  await p.waitForTimeout(800);
  return p;
}
// 0. Featured image, 1440x900 (16:10): the map alone. The panels, the top bar and the credit line are
//    hidden, because the blog's teasers crop this picture to other shapes and would cut them in half; the
//    map is zoomed out a little so that every city banner lies inside the middle part every crop keeps.
let p = await open('https://atlas.webconsulting.at/at/?lang=en#lens=unemployment', { width: 1440, height: 900 });
await p.addStyleTag({ content: '#topbar,#lens-area,#minimap-wrap,#btn-minimap,.map-credits,.panel,.notes,[class*="notes"]{visibility:hidden!important}' });
await p.evaluate(() => {
  const t = [...document.querySelectorAll('body *')].find(e => e.children.length === 0 && /notes on the source data/i.test(e.textContent || ''));
  let n = t; while (n && n.parentElement && n.parentElement !== document.body) n = n.parentElement;
  if (n) n.style.visibility = 'hidden';
});
await p.mouse.move(720, 450);
await p.mouse.wheel(0, 100);
await p.waitForTimeout(800);
// shift the map 70 px to the right, so Feldkirch's banner clears the left edge of the narrowest crop
await p.mouse.down(); await p.mouse.move(790, 450, { steps: 10 }); await p.mouse.up();
await p.waitForTimeout(1500);
await p.screenshot({ path: out + '/0-featured.png' });
// 1. Unemployment lens with its legend (section 2; shown uncropped): the whole window, so every label is whole
p = await open('https://atlas.webconsulting.at/at/?lang=en#lens=unemployment', { width: 1440, height: 900 });
await p.screenshot({ path: out + '/1-lens.png' });
// 2. Graz panel (section 3): from the left edge, so the credit line and the notes button are whole; ends above
//    the panel's Districts heading and the Wolfsberg and Leibnitz banners
p = await open('https://atlas.webconsulting.at/at/?lang=en#city=60101', { width: 1440, height: 900 });
await p.screenshot({ path: out + '/2-graz.png', clip: { x: 0, y: 40, width: 1440, height: 520 } });
const ctx = await b.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, colorScheme: 'light' });
p = await ctx.newPage();
await p.goto('https://atlas.webconsulting.at/at/data.html', { waitUntil: 'networkidle' });
await p.click('button[data-lang="en"]');
await p.waitForTimeout(1200);
const h = p.locator('h2', { hasText: /Reconciliation/i }).first();
await h.scrollIntoViewIfNeeded();
const box = await h.boundingBox();
await p.evaluate(y => window.scrollTo(0, y), (await p.evaluate(() => window.scrollY)) + box.y - 20);
await p.waitForTimeout(500);
const rows = await p.evaluate(() => [...document.querySelectorAll('table')].find(t => /Vienna against/.test(t.textContent))
  .querySelectorAll('tbody tr')[4].getBoundingClientRect().bottom);
await p.screenshot({ path: out + '/3-checks.png', clip: { x: 140, y: 0, width: 1160, height: Math.floor(rows) + 12 } });
await b.close();
