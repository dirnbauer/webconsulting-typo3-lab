#!/usr/bin/env node
/**
 * Nook product photography. Print one prompt per line for Nano Banana 3 in
 * Google Flow (direct image, 2K, square, one result). The first three frames
 * are the product, its detail and the room. Frame four is a spare angle.
 *
 * node Build/Scripts/nook-images.mjs prompts > var/nook/prompts.txt
 * node Build/Scripts/nook-images.mjs import var/nook/masters
 * node Build/Scripts/nook-images.mjs check
 */
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, mkdirSync, mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('../..', import.meta.url));
const products = JSON.parse(readFileSync(join(root, 'packages/site_package/Resources/Private/Data/Shop/products.json')));
const destination = join(root, 'packages/site_package/Resources/Private/ContentImages/nook');
const [command, source, ...args] = process.argv.slice(2);
const magick = (...options) => execFileSync('magick', options, { encoding: 'utf8' }).trim();

function brief({ sku, imagePrompt, dimensions, imageAlt }) {
  return [
    `${sku} is internal metadata, do NOT print it.`,
    'Produce ONE square photographic contact sheet, precisely divided into a 2 by 2 grid of FOUR equally sized square photographs with invisible seams at exactly x=50% and y=50%, edge to edge, NO GUTTER, no white lines, no borders, no labels, no text, no logos or drawings.',
    'A premium Vienna furniture shop editorial, warm morning light, tactile honest materials, photoreal analogue medium format.',
    `The exact SAME product in all 4 photos: ${imagePrompt}. ${dimensions}.`,
    'Preserve its exact shape, details, colours, proportions and materials throughout.',
    'TOP LEFT: elegant clean three-quarter product catalogue photo, whole piece centered on a seamless light warm stone-gray cyclorama, generous 16% breathing room on every side, unstyled, realistic contact shadow.',
    `TOP RIGHT: art-directed extreme macro photo of ${imageAlt[1]}, grazing light and tangible texture filling the square.`,
    `BOTTOM LEFT: ${imageAlt[2]}, thoughtfully designed small Vienna apartment with warm off-white plaster, oak floor and an unexpected rich tomato red or cobalt blue secondary accent, architectural shadows, show entire piece prominently in use.`,
    'BOTTOM RIGHT: clean studio photograph from a different angle showing its working details and construction, full object visible. Perfect even 2x2 grid. No people, no faces, no lettering anywhere.',
  ].join(' ');
}

function importSheet(sku, input) {
  const folder = join(destination, sku);
  const targets = [1, 2, 3].map(n => join(folder, `${n}.webp`));
  if (targets.some(existsSync) && !args.includes('--replace')) {
    if (!targets.every(existsSync)) throw new Error(`Incomplete set for ${sku}, inspect before replacing`);
    return false;
  }
  const size = magick('identify', '-format', '%wx%h', input);
  if (size !== '2048x2048') throw new Error(`${input} is ${size}, expected 2048x2048`);
  // Some contact sheets have a uniform paper margin. Only remove a narrow,
  // centred square border. A pale background alone must not shift the grid.
  const bounds = magick(input, '-fuzz', '4%', '-trim', '-format', '%wx%h%O', 'info:');
  const [, width, height, x, y] = (bounds.match(/^(\d+)x(\d+)\+(\d+)\+(\d+)$/) ?? []).map(Number);
  const edges = [x, y, 2048 - x - width, 2048 - y - height];
  const inset = Math.max(...edges);
  const margin = inset > 2 && inset <= 80 && inset - Math.min(...edges) <= 2
    ? ['-shave', `${inset}x${inset}`, '+repage', '-resize', '2048x2048!'] : [];
  mkdirSync(folder, { recursive: true });
  // Leave an inset at contact-sheet joins to avoid a hairline from the adjacent photo.
  // Keep the encoder's temporary output outside the synchronised TYPO3 tree.
  const temp = mkdtempSync(join(tmpdir(), 'nook-'));
  try {
    magick(input, ...margin, '-crop', '2x2@', '+repage', '-delete', '3', '-shave', '12x12',
      '-strip', '-quality', '87', '-scene', '1', join(temp, '%d.webp'));
    targets.forEach((path, i) => copyFileSync(join(temp, (i + 1) + '.webp'), path));
  } finally {
    rmSync(temp, { recursive: true, force: true });
  }
  return true;
}

if (command === 'prompts') {
  // First pass supplies every category on the first page.
  const position = p => (Number(p.sku.slice(3)) - 1) % 20;
  products.sort((a, b) => position(a) - position(b));
  products.forEach(product => console.log(brief(product)));
} else if (command === 'import' && source) {
  let imported = 0;
  for (const { sku } of products) {
    const input = join(source, sku + '.jpg');
    if (existsSync(input) && importSheet(sku, input)) imported++;
  }
  console.log(`Imported ${imported} series.`);
} else if (command === 'check') {
  const seen = new Set();
  const problems = [];
  for (const { sku } of products) {
    for (const position of [1, 2, 3]) {
      const file = join(destination, sku, position + '.webp');
      if (!existsSync(file)) { problems.push(`Missing ${sku}/${position}`); continue; }
      const bytes = readFileSync(file);
      const signature = createHash('sha256').update(bytes).digest('hex');
      if (seen.has(signature) || bytes.subarray(8, 12).toString() !== 'WEBP'
          || magick('identify', '-format', '%wx%h', file) !== '1000x1000') {
        problems.push(`Duplicate or invalid ${sku}/${position}`);
      }
      seen.add(signature);
    }
  }
  console.log(`${seen.size} unique images. ${problems.length} issues.`);
  if (problems.length) {
    console.error(problems.slice(0, 10).join('\n'));
    process.exitCode = 1;
  }
} else {
  throw new Error('Use prompts, import <directory> [--replace], or check.');
}
