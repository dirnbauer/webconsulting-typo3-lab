import { createRequire } from 'node:module';
import { writeFileSync } from 'node:fs';
const { chromium } = createRequire('~
const browser = await chromium.launch();
const out = {};
for (const scheme of ['light', 'dark']) {
  const page = await browser.newPage({ ignoreHTTPSErrors: true, colorScheme: scheme, viewport: { width: 1440, height: 900 } });
  await page.addInitScript((s) => { try { localStorage.setItem('d-theme', s); } catch {} }, scheme);
  await page.goto('https://<scratch>.ddev.site/', { waitUntil: 'load' });
  out[scheme] = await page.evaluate(() => {
    const names = ['background','foreground','card','card-foreground','primary','primary-foreground','secondary','secondary-foreground','muted','muted-foreground','accent','accent-foreground','destructive','border','input','ring'];
    const c = document.createElement('canvas'); c.width = c.height = 1; const x = c.getContext('2d', { willReadFrequently: true });
    const probe = document.createElement('div'); document.body.append(probe);
    const hex = (v) => { probe.style.color = v; const rgb = getComputedStyle(probe).color; x.clearRect(0,0,1,1); x.fillStyle = rgb; x.fillRect(0,0,1,1); const d = x.getImageData(0,0,1,1).data; return '#' + [d[0],d[1],d[2]].map(n => n.toString(16).padStart(2,'0')).join('').toUpperCase(); };
    const root = getComputedStyle(document.documentElement);
    const colors = Object.fromEntries(names.map(n => [n, { raw: root.getPropertyValue('--' + n).trim(), hex: hex(`var(--${n})`) }]));
    const h = document.querySelector('h1,h2'); const b = document.body;
    return { preset: document.body.dataset.shadcnPreset ?? document.documentElement.dataset.shadcnPreset ?? '', theme: document.documentElement.className, radius: root.getPropertyValue('--radius').trim(),
      fonts: { body: getComputedStyle(b).fontFamily, heading: h ? getComputedStyle(h).fontFamily : '', headingWeight: h ? getComputedStyle(h).fontWeight : '', bodySize: getComputedStyle(b).fontSize, lineHeight: getComputedStyle(b).lineHeight }, colors };
  });
}
writeFileSync('styleguide/computed-tokens.json', JSON.stringify(out, null, 2));
console.log(JSON.stringify({ preset: out.light.preset, fonts: out.light.fonts, light: Object.fromEntries(Object.entries(out.light.colors).map(([k,v]) => [k, v.hex])), dark: Object.fromEntries(Object.entries(out.dark.colors).map(([k,v]) => [k, v.hex])) }, null, 1));
await browser.close();
