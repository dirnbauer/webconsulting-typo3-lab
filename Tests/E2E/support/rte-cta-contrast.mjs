// Text contrast in CTA Banner and CTA Gradient for every theme preset, light and dark.
//
//   node Tests/E2E/support/rte-cta-contrast.mjs <out.json> [path]
//
// No login. On the published page (default /desiderio/content-elements/leads-conversion, which shows both), in the measuring
// browser only: each preset of shadcn-theme.css is switched on through body[data-shadcn-preset] (plus the page's own
// preset), light and dark, a span.text-muted is added to each description, and every text element of the two elements
// is measured against the surface behind it (for a gradient, the worst of its colour stops).
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [outFile, path = '/desiderio/content-elements/leads-conversion'] = process.argv.slice(2);
const theme = readFileSync(join(lab, 'packages/desiderio/Resources/Public/Css/shadcn-theme.css'), 'utf8');
const PRESETS = ['(page)', '(theme default)', ...new Set([...theme.matchAll(/^body\[data-shadcn-preset="([^"]+)"\]/gm)].map((match) => match[1]))];

function measureCtas() {
  const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
  const parse = (value) => { canvas.clearRect(0, 0, 1, 1); canvas.fillStyle = value; canvas.fillRect(0, 0, 1, 1); return [...canvas.getImageData(0, 0, 1, 1).data]; };
  const blend = ([r, g, b, a], [br, bg, bb]) => [r, g, b].map((channel, i) => channel * (a / 255) + [br, bg, bb][i] * (1 - a / 255));
  const luminance = (rgb) => { const [r, g, b] = rgb.map((c) => { const v = c / 255; return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }); return 0.2126 * r + 0.7152 * g + 0.0722 * b; };
  const ratio = (a, b) => { const [l1, l2] = [luminance(a), luminance(b)].sort((x, y) => y - x); return (l1 + 0.05) / (l2 + 0.05); };
  const surfaces = (element) => {
    const layers = [];
    for (let node = element; node; node = node.parentElement) {
      const style = getComputedStyle(node);
      const stops = [...style.backgroundImage.matchAll(/(?:oklch|oklab|rgba?|hsla?|color|lab|lch)\([^()]*(?:\([^()]*\)[^()]*)*\)/g)].map((match) => parse(match[0]));
      const color = parse(style.backgroundColor);
      if (stops.length > 0) layers.push(stops);
      if (color[3] > 0) layers.push([color]);
      if (color[3] === 255) break;
    }
    let results = [parse(getComputedStyle(document.body).backgroundColor)];
    if (results[0][3] < 255) results = [[255, 255, 255, 255]];
    for (const layer of layers.reverse()) results = results.flatMap((below) => layer.map((stop) => [...blend(stop, below), 255]));
    return results.map((result) => result.slice(0, 3));
  };
  const rows = [];
  for (const [name, root] of [['cta-banner', document.querySelector('.cta-banner')], ['cta-gradient', document.querySelector('.cta-gradient__card')]]) {
    if (!root) continue;
    for (const element of root.querySelectorAll('h2, h3, p, li, a:not([data-slot="button"]), .text-muted')) {
      if (!element.textContent.trim() || element.closest('[data-slot="button"]')) continue;
      const backs = surfaces(element);
      const contrast = Math.min(...backs.map((back) => ratio(blend(parse(getComputedStyle(element).color), back), back)));
      rows.push({ element: name, part: element.matches('.text-muted') ? 'muted' : element.tagName.toLowerCase(), contrast: +contrast.toFixed(2) });
    }
  }
  return rows;
}

const browser = await chromium.launch();
const report = { measuredAt: new Date().toISOString(), path, results: [] };
try {
  for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ viewport: { width: 1360, height: 1000 }, ignoreHTTPSErrors: true, colorScheme: scheme, reducedMotion: 'reduce' });
    const page = await context.newPage();
    try { await page.goto(base + path, { waitUntil: 'networkidle', timeout: 60_000 }); } catch { await page.goto(base + path, { waitUntil: 'load', timeout: 90_000 }); }
    const pagePreset = await page.evaluate(() => document.body.getAttribute('data-shadcn-preset'));
    await page.evaluate(() => {
      const still = document.createElement('style');
      still.textContent = '*, *::before, *::after { transition: none !important; animation: none !important; }';
      document.head.append(still);
      for (const description of document.querySelectorAll('.cta-banner .d-richtext, .cta-gradient__card .d-richtext')) {
        const span = document.createElement('span');
        span.className = 'text-muted';
        span.textContent = ' muted';
        (description.querySelector('p') ?? description).append(span);
      }
    });
    for (const preset of PRESETS) {
      await page.evaluate(({ value, scheme: mode, own }) => {
        const html = document.documentElement;
        html.classList.toggle('dark', mode === 'dark');
        for (const node of [html, document.body]) node.setAttribute('data-theme', mode);
        if (value === '(page)') document.body.setAttribute('data-shadcn-preset', own ?? '');
        else if (value === '(theme default)') document.body.removeAttribute('data-shadcn-preset');
        else document.body.setAttribute('data-shadcn-preset', value);
      }, { value: preset, scheme, own: pagePreset });
      await page.waitForTimeout(150);
      const rows = await page.evaluate(measureCtas);
      for (const element of ['cta-banner', 'cta-gradient']) {
        const own = rows.filter((row) => row.element === element);
        if (own.length === 0) continue;
        const text = own.filter((row) => row.part !== 'muted');
        report.results.push({
          scheme, preset: preset === '(page)' ? `(page: ${pagePreset})` : preset, element,
          text: Math.min(...text.map((row) => row.contrast)), muted: Math.min(...own.filter((row) => row.part === 'muted').map((row) => row.contrast)),
        });
      }
    }
    await context.close();
  }
} finally {
  await browser.close();
  writeFileSync(outFile, JSON.stringify(report, null, 1));
}
const fails = report.results.filter((row) => row.text < 4.5 || row.muted < 4.5);
console.log(`${report.results.length} preset × scheme × element results; below 4.5:1: ${fails.length}; lowest text ${Math.min(...report.results.map((row) => row.text))}, lowest muted ${Math.min(...report.results.map((row) => row.muted))}`);
