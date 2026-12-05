// Keyboard focus check: Tab through a page; for every focused element compare the pixels of a
// clip around it focused vs. blurred and report the strongest colour change (WCAG contrast ratio).
import { createRequire } from 'node:module';
import { writeFileSync } from 'node:fs';
import { PNG } from 'pngjs';
const { chromium } = createRequire(process.env.PLAYWRIGHT_FROM ?? import.meta.url)('playwright');
const BASE = process.env.BASE; const pages = process.argv.slice(2);
const lum = (r, g, b) => { const f = (x) => { x /= 255; return x <= 0.04045 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4; }; return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b); };
const cr = (a, b) => { const [x, y] = [lum(...a), lum(...b)].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };
const browser = await chromium.launch();
const ctx = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1280, height: 800 }, colorScheme: 'light' });
const page = await ctx.newPage();
const results = [];
for (const path of pages) {
  await page.goto(BASE + path, { waitUntil: 'networkidle' });
  await page.mouse.move(0, 0);
  await page.evaluate(() => document.querySelectorAll('[data-cookie], .cookie-banner').forEach((e) => e.remove()));
  const seen = new Set();
  for (let i = 0; i < 160; i++) {
    await page.keyboard.press('Tab');
    const info = await page.evaluate(() => {
      const a = document.activeElement; if (!a || a === document.body) return null;
      a.scrollIntoView({ block: 'center' });
      const r = a.getBoundingClientRect(); const ce = a.closest('[id^="c"][class], .frame, section');
      const el = a.closest('[class*="__"]');
      return { tag: a.tagName.toLowerCase(), cls: (a.getAttribute('class') || '').split(/\s+/).filter(c => c.includes('__')).join(' ').slice(0, 80), block: (el?.className || '').toString().split(/\s+/)[0], text: (a.textContent || a.getAttribute('aria-label') || '').trim().slice(0, 40), x: r.x, y: r.y, w: r.width, h: r.height };
    });
    if (!info || info.w < 2) continue;
    const key = info.block + '|' + info.cls; if (seen.has(key)) continue; seen.add(key);
    await page.waitForTimeout(250);
    const box = await page.evaluate(() => { const a = document.activeElement; const host = a.closest('[class*="__card"],[class*="__item"],[class*="__job"],[class*="__cert"],article,li,figure') ; const t = host && host.getBoundingClientRect().height < 560 ? host : a; const r = t.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height }; });
    const m = 14; const clip = { x: Math.max(0, box.x - m), y: Math.max(0, box.y - m), width: Math.min(1280, box.w + 2 * m), height: Math.min(800, box.h + 2 * m) };
    if (clip.width < 4 || clip.height < 4 || clip.y > 790) continue;
    const on = PNG.sync.read(await page.screenshot({ clip }));
    await page.evaluate(() => { window.__f = document.activeElement; document.activeElement.blur(); });
    await page.waitForTimeout(250);
    const off = PNG.sync.read(await page.screenshot({ clip }));
    await page.evaluate(() => window.__f.focus({ focusVisible: true }));
    let changed = 0, best = 1;
    for (let p = 0; p < on.data.length; p += 4) {
      const A = [on.data[p], on.data[p + 1], on.data[p + 2]], B = [off.data[p], off.data[p + 1], off.data[p + 2]];
      if (Math.abs(A[0] - B[0]) + Math.abs(A[1] - B[1]) + Math.abs(A[2] - B[2]) > 6) { changed++; best = Math.max(best, cr(A, B)); }
    }
    results.push({ page: path, ...info, changedPx: changed, maxContrast: Math.round(best * 100) / 100 });
  }
}
writeFileSync(process.env.OUT ?? 'focus-results.json', JSON.stringify(results, null, 1));
for (const r of results.filter((x) => x.maxContrast < 3).sort((a, b) => a.maxContrast - b.maxContrast)) console.log(`${r.maxContrast.toFixed(2)}  ${String(r.changedPx).padStart(5)}px  ${r.page}  ${r.block} ${r.cls} <${r.tag}> "${r.text}"`);
console.log(`checked ${results.length} distinct focus targets on ${pages.length} pages; below 3:1: ${results.filter((x) => x.maxContrast < 3).length}`);
await browser.close();
