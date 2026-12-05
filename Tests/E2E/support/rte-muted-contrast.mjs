// Contrast of the Style class "Muted" (span.text-muted) in content-block rich text, light and dark.
//
//   node Tests/E2E/support/rte-muted-contrast.mjs <out.json> <path> [<path> ...]
//
// No login needed: the published pages only. In the measuring browser, every content-block rich text
// (.d-richtext) gets a span.text-muted next to its first text block; the span's colour is compared with the
// surface behind it (the first ancestor with an opaque background) and with the text around it.
import { writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const lab = join(dirname(fileURLToPath(import.meta.url)), '../../..');
const require = createRequire(join(lab, 'package.json'));
const { chromium } = require('@playwright/test');
const base = process.env.PLAYWRIGHT_BASE_URL ?? 'https://webconsulting-typo3-lab.ddev.site';
const [outFile, ...paths] = process.argv.slice(2);

function addSpans() {
  let count = 0;
  for (const wrapper of document.querySelectorAll('.d-richtext')) {
    if (wrapper.parentElement?.closest('.d-richtext') || !wrapper.getClientRects().length) continue;
    const host = wrapper.querySelector('p, li') ?? wrapper;
    const span = document.createElement('span');
    span.className = 'text-muted';
    span.dataset.rteMutedProbe = '';
    span.textContent = ' muted';
    host.append(span);
    count++;
  }
  return count;
}

function probe() {
  const canvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
  const parse = (value) => {
    // Alpha matters: getImageData over a cleared canvas keeps it.
    canvas.clearRect(0, 0, 1, 1);
    canvas.fillStyle = value;
    canvas.fillRect(0, 0, 1, 1);
    return [...canvas.getImageData(0, 0, 1, 1).data];
  };
  const blend = ([r, g, b, a], [br, bg, bb]) => [r, g, b].map((channel, i) => channel * (a / 255) + [br, bg, bb][i] * (1 - a / 255));
  const luminance = (rgb) => {
    const [r, g, b] = rgb.map((channel) => { const c = channel / 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
  };
  const ratio = (a, b) => { const [l1, l2] = [luminance(a), luminance(b)].sort((x, y) => y - x); return (l1 + 0.05) / (l2 + 0.05); };
  // The surfaces behind an element: its opaque background, or, where a gradient paints it, each colour stop of the
  // gradient over what lies below (the contrast taken is the worst of them).
  const surfaces = (element) => {
    const layers = [];
    for (let node = element; node; node = node.parentElement) {
      const style = getComputedStyle(node);
      const stops = [...style.backgroundImage.matchAll(/(?:oklch|oklab|rgba?|hsla?|color|lab|lch)\([^()]*(?:\([^()]*\)[^()]*)*\)/g)].map((match) => parse(match[0]));
      const color = parse(style.backgroundColor);
      if (stops.length > 0) layers.push({ stops });
      if (color[3] > 0) layers.push({ stops: [color] });
      if (color[3] === 255 && stops.every((stop) => stop[3] === 255)) break;
    }
    let results = [parse(getComputedStyle(document.body).backgroundColor)];
    if (results[0][3] < 255) results = [[255, 255, 255, 255]];
    for (const layer of layers.reverse()) results = results.flatMap((below) => layer.stops.map((stop) => [...blend(stop, below), 255]));
    return results.map((result) => result.slice(0, 3));
  };
  const rows = [];
  for (const span of document.querySelectorAll('[data-rte-muted-probe]')) {
    const wrapper = span.closest('.d-richtext');
    const host = span.parentElement;
    const backs = surfaces(span);
    const worst = (color) => Math.min(...backs.map((back) => ratio(blend(parse(color), back), back)));
    const muted = worst(getComputedStyle(span).color);
    const body = worst(getComputedStyle(host).color);
    const section = wrapper.closest('.desiderio-section');
    rows.push({
      element: [...(section?.classList ?? [])].find((name) => !name.startsWith('desiderio') && !name.startsWith('bg-') && !name.startsWith('py-')) ?? '?',
      wrapper: [...wrapper.classList].find((name) => name.includes('__')) ?? 'd-richtext',
      surface: [...(section?.classList ?? [])].find((name) => name.startsWith('bg-')) ?? 'none',
      gradient: backs.length > 1,
      muted: +muted.toFixed(2),
      body: +body.toFixed(2),
      quieter: muted < body - 0.01,
      same: Math.abs(muted - body) <= 0.01,
    });
  }
  return rows;
}

const browser = await chromium.launch();
const report = { measuredAt: new Date().toISOString(), schemes: {} };
try {
  for (const scheme of ['light', 'dark']) {
    const context = await browser.newContext({ viewport: { width: 1360, height: 1000 }, ignoreHTTPSErrors: true, colorScheme: scheme, reducedMotion: 'reduce' });
    const page = await context.newPage();
    const rows = [];
    for (const path of paths) {
      // Other workers share the lab: a slow page gets a second try instead of ending the run.
      try {
        await page.goto(base + path, { waitUntil: 'networkidle', timeout: 60_000 });
      } catch {
        await page.goto(base + path, { waitUntil: 'load', timeout: 90_000 });
      }
      await page.evaluate((value) => {
        // No colour fades while the scheme switches: the colours are read at once.
        const still = document.createElement('style');
        still.textContent = '*, *::before, *::after { transition: none !important; animation: none !important; }';
        document.head.append(still);
        const html = document.documentElement;
        html.classList.toggle('dark', value === 'dark');
        for (const node of [html, document.body]) node.setAttribute('data-theme', value);
        document.body.setAttribute('data-theme-current', value);
      }, scheme);
      await page.evaluate(addSpans);
      // Colours fade after a theme switch; read them when they have settled.
      await page.waitForTimeout(1200);
      for (const row of await page.evaluate(probe)) rows.push({ path, ...row });
    }
    await context.close();
    const values = rows.map((row) => row.muted);
    report.schemes[scheme] = {
      count: rows.length,
      min: Math.min(...values),
      below45: rows.filter((row) => row.muted < 4.5),
      quieter: rows.filter((row) => row.quieter).length,
      same: rows.filter((row) => row.same).length,
      bySurface: Object.fromEntries([...new Set(rows.map((row) => row.surface))].map((surface) => {
        const group = rows.filter((row) => row.surface === surface);
        return [surface, { count: group.length, mutedMin: Math.min(...group.map((row) => row.muted)), bodyMin: Math.min(...group.map((row) => row.body)) }];
      })),
      rows,
    };
    console.log(`${scheme}: ${rows.length} rich texts, muted min ${report.schemes[scheme].min}:1, below 4.5: ${report.schemes[scheme].below45.length}, quieter than the text around: ${report.schemes[scheme].quieter}, same: ${report.schemes[scheme].same}`);
  }
} finally {
  writeFileSync(outFile, JSON.stringify(report, null, 1));
  await browser.close();
}
