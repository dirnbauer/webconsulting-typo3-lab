import { createRequire } from 'node:module';
const { chromium } = createRequire(process.env.PLAYWRIGHT_FROM ?? import.meta.url)('playwright');
const [, , url, selector, out] = process.argv;
const browser = await chromium.launch();
const page = await browser.newPage({ ignoreHTTPSErrors: true, viewport: { width: 1536, height: 864 }, deviceScaleFactor: 1.25, colorScheme: 'light' });
await page.goto(url, { waitUntil: 'networkidle' }); await page.mouse.move(0, 0);
const el = page.locator(selector).first(); await el.scrollIntoViewIfNeeded();
await el.evaluate((e) => e.scrollIntoView({ block: 'center' }));
for (let i = 0; i < 400; i++) { await page.keyboard.press('Tab'); if (await el.evaluate((e) => e === document.activeElement)) break; }
await page.waitForTimeout(400);
const info = await el.evaluate((e) => { const s = getComputedStyle(e); let p = e.parentElement, clip = null; while (p) { const o = getComputedStyle(p).overflow; if (o !== 'visible') { clip = p.className.toString().split(' ')[0] + ' overflow:' + o; break; } p = p.parentElement; } return { focused: e === document.activeElement, matchesFocusVisible: e.matches(':focus-visible'), outline: s.outlineStyle + ' ' + s.outlineWidth, boxShadow: s.boxShadow, borderColor: s.borderColor, clippedBy: clip }; });
console.log(JSON.stringify(info));
await page.screenshot({ path: out + '-focused.png' });
await el.evaluate((e) => e.blur()); await page.waitForTimeout(300);
await page.screenshot({ path: out + '-blurred.png' });
await browser.close();
