// Re-capture the three regions of the Qwen page that the qwen-4-35b film shows (same settings as page-shots.mjs).
import { createRequire } from 'node:module';
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
const OUT = process.argv[2];
const URL = 'https://webconsulting-typo3-lab.ddev.site/developer-tools/local-models/qwen-4-35b/';
const browser = await chromium.launch();

async function open(width) {
  const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width, height: 900 }, deviceScaleFactor: 3,
    colorScheme: 'light', reducedMotion: 'reduce', locale: 'en-GB' });
  const page = await context.newPage();
  await page.goto(URL, { waitUntil: 'networkidle', timeout: 120000 });
  await page.evaluate(() => document.fonts.ready);
  await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 400) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 120)); } window.scrollTo(0, 0); });
  await page.waitForTimeout(900);
  return { context, page };
}

// box of the nearest block element around a heading's text, up to the end of the given following element
async function boxOf(page, js) {
  return page.evaluate(js);
}

// 1. stats band at 1280
{
  const { context, page } = await open(1280);
  const b = await boxOf(page, `(() => { const h = [...document.querySelectorAll('h2,h3')].find(e => e.textContent.trim() === 'The numbers at a glance');
    let el = h; while (el.parentElement && !(el.textContent.includes('Apache 2.0') && el.textContent.includes('Download with llama.cpp'))) el = el.parentElement;
    const r = el.getBoundingClientRect(); return { x: r.x, y: r.y + scrollY, w: r.width, h: r.height, tag: el.className }; })()`);
  console.log('stats', JSON.stringify(b));
  await page.screenshot({ path: `${OUT}/stats.png`, fullPage: true, clip: { x: b.x, y: b.y - 8, width: b.w, height: b.h + 48 } });
  await context.close();
}
// 2. machines heading, rule and table at 960
{
  const { context, page } = await open(960);
  const b = await boxOf(page, `(() => { const h = [...document.querySelectorAll('h2')].find(e => e.textContent.trim() === 'Can my machine run it?');
    const t = [...document.querySelectorAll('table')].find(t => t.textContent.includes('Laptop, 32 GB'));
    for (const c of t.querySelectorAll('td,th')) c.style.whiteSpace = 'normal'; t.style.width = '100%'; t.style.tableLayout = 'auto';
    const a = h.getBoundingClientRect(), z = t.getBoundingClientRect();
    return { y0: a.y + scrollY, y1: z.bottom + scrollY, tx: z.x, tw: z.width, hx: a.x }; })()`);
  console.log('machines', JSON.stringify(b));
  const x = Math.max(0, Math.min(b.hx, b.tx) - 16);
  await page.screenshot({ path: `${OUT}/machines.png`, fullPage: true, clip: { x: 0, y: b.y0 - 24, width: 960, height: b.y1 - b.y0 + 48 } });
  await context.close();
}
// 3. speeds table at 1280, columns Hardware, Build and Result
{
  const { context, page } = await open(1280);
  const b = await boxOf(page, `(() => { const t = [...document.querySelectorAll('table')].find(t => t.textContent.includes('RTX 5090'));
    for (const row of t.querySelectorAll('tr')) { const c = row.children; if (c.length === 5) { c[0].style.display = 'none'; c[4].style.display = 'none'; } }
    for (const c of t.querySelectorAll('td,th')) c.style.whiteSpace = 'normal'; t.style.width = '958px'; t.style.maxWidth = '958px';
    const r = t.getBoundingClientRect(); const scroller = t.parentElement; return { x: r.x, y: r.y + scrollY, w: r.width, h: r.height, sw: scroller.scrollWidth, cw: scroller.clientWidth }; })()`);
  await page.waitForTimeout(300);
  const b2 = await boxOf(page, `(() => { const t = [...document.querySelectorAll('table')].find(t => t.textContent.includes('RTX 5090')); const r = t.getBoundingClientRect(); return { x: r.x, y: r.y + scrollY, w: r.width, h: r.height }; })()`);
  console.log('speeds', JSON.stringify(b), JSON.stringify(b2));
  await page.screenshot({ path: `${OUT}/speeds.png`, fullPage: true, clip: { x: b2.x, y: b2.y - 16, width: Math.min(b2.w, 1280 - b2.x), height: b2.h + 32 } });
  await context.close();
}
await browser.close();
