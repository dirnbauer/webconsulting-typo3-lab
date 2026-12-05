// Screenshots of the public Atlas for the WP19 blog post (third round: licences).
// Only one picture shows map geometry (the lens), with the map layers it does not need switched off.
// The others show no map: the data dossier and the Graz city panel. Device scale 2; every label whole.
import { chromium } from 'playwright';
const out = process.argv[2];
const b = await chromium.launch();
const ctx = await b.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2, colorScheme: 'light', locale: 'en-GB' });
async function atlas(hash) {
  const p = await ctx.newPage();
  await p.goto('https://atlas.webconsulting.at/at/?lang=en' + hash, { waitUntil: 'networkidle' });
  await p.waitForTimeout(4500);
  await p.mouse.click(331, 102);           // collapse "Notes on the source data"
  await p.waitForTimeout(600);
  return p;
}
// 1. Featured: the head of the English data dossier, cut at a table row's border (padded to 1440x900 by the caller).
let p = await ctx.newPage();
await p.goto('https://atlas.webconsulting.at/at/data.html', { waitUntil: 'networkidle' });
await p.click('button[data-lang="en"]');
await p.waitForTimeout(1200);
let bottom = await p.evaluate(() => Math.max(...[...document.querySelectorAll('table tr')].map(r => r.getBoundingClientRect().bottom).filter(y => y <= 880)));
await p.screenshot({ path: out + '/1-dossier.png', clip: { x: 0, y: 0, width: 1440, height: Math.floor(bottom) + 8 } });
// 2. The unemployment lens: map layers off except the hexes, rivers, lakes, relief and city banners.
p = await atlas('#lens=unemployment');
await p.getByRole('button', { name: /^Map/ }).first().click();
await p.waitForTimeout(500);
// The Map menu's layer switches are menuitemcheckbox rows; switch off every one that is on.
const on = p.locator('#map-layers-pop [role=menuitemcheckbox][aria-checked="true"]');
while (await on.count() > 0) { await on.first().click(); await p.waitForTimeout(200); }
await p.waitForTimeout(500);
console.log('map layers', await p.evaluate(() => [...document.querySelectorAll('#map-layers-pop [role=menuitemcheckbox]')].map(r => r.dataset.toggle + '=' + r.getAttribute('aria-checked')).join(', ')));
await p.keyboard.press('Escape');
// Resources on tiles (power plants, mines: OpenStreetMap and others) off as well.
if (await p.locator('#btn-res').getAttribute('aria-pressed') === 'true') await p.locator('#btn-res').click();
await p.mouse.move(905, 20);              // rest the pointer on the top bar's empty space: no hex or legend range highlighted
await p.waitForTimeout(1500);
console.log('layers', await p.evaluate(() => [...document.querySelectorAll('button[aria-pressed]')].map(b => b.textContent.trim() + '=' + b.getAttribute('aria-pressed')).join(', ')));
await p.screenshot({ path: out + '/2-lens.png' });
// 3. The Graz city panel alone, down to the GDP row (above the "Districts" heading).
p = await atlas('#city=60101');
const panel = await p.locator('#city-panel').boundingBox();
const stop = await p.evaluate(() => { const h = [...document.querySelectorAll('#city-panel *')].find(e => e.children.length === 0 && /where people work/i.test(e.textContent)); return h.getBoundingClientRect().top; });
await p.screenshot({ path: out + '/3-graz-panel.png', clip: { x: Math.ceil(panel.x), y: Math.ceil(panel.y), width: Math.floor(panel.width), height: Math.floor(stop - panel.y) - 6 } });
// 4. Reconciliation table, English, ending on a row border.
p = await ctx.newPage();
await p.goto('https://atlas.webconsulting.at/at/data.html', { waitUntil: 'networkidle' });
await p.click('button[data-lang="en"]');
await p.waitForTimeout(1200);
const h = p.locator('h2', { hasText: /Reconciliation/i }).first();
await h.scrollIntoViewIfNeeded();
const box = await h.boundingBox();
await p.evaluate(y => window.scrollTo(0, y), (await p.evaluate(() => window.scrollY)) + box.y - 20);
await p.waitForTimeout(500);
bottom = await p.evaluate(() => [...document.querySelectorAll('table')].find(t => /Vienna against/.test(t.textContent)).querySelectorAll('tbody tr')[4].getBoundingClientRect().bottom);
await p.screenshot({ path: out + '/4-checks.png', clip: { x: 140, y: 0, width: 1160, height: Math.floor(bottom) + 12 } });
await b.close();
// Afterwards (ImageMagick, cwebp), padding with the dossier's own background colour srgb(14,26,43):
//   magick 1-dossier.png -background "srgb(14,26,43)" -gravity north -extent 2880x1800 1-dossier-1610.png
//   magick 3-graz-panel.png -background "srgb(14,26,43)" -gravity center -extent 1560x1040 3-graz-wide.png
//   cwebp -q 84 -resize 1440 0 {1-dossier-1610,2-lens,4-checks}.png; cwebp -q 88 3-graz-wide.png
