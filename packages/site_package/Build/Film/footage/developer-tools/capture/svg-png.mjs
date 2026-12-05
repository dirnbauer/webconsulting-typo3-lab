// Our diagrams of the Developer tools pages as PNG at 3x (4320 x 1980) for the films. node svg-png.mjs
import { createRequire } from 'node:module'; import { readdirSync } from 'node:fs'; import { join, resolve, dirname } from 'node:path'; import { fileURLToPath, pathToFileURL } from 'node:url';
const HERE = dirname(fileURLToPath(import.meta.url));
const SRC = resolve(HERE, '../../../../../Resources/Public/Images/DeveloperTools');
const { chromium } = createRequire(process.env.HOME + '/projects/webconsulting-typo3-lab/packages/desiderio/package.json')('playwright');
import { readFileSync } from 'node:fs';
const b = await chromium.launch();
for (const f of readdirSync(SRC).filter((n) => n.endsWith('.svg'))) {
  // each diagram at its own size (the viewBox), 3 device px
  const [, , w, h] = readFileSync(join(SRC, f), 'utf8').match(/viewBox="([^"]+)"/)[1].split(/\s+/).map(Number);
  const p = await (await b.newContext({ viewport: { width: Math.round(w), height: Math.round(h) }, deviceScaleFactor: 3 })).newPage();
  await p.goto(pathToFileURL(join(SRC, f)).href); await p.waitForTimeout(300);
  const out = resolve(HERE, '../diagrams', f.replace('.svg', '@3x.png')); await p.screenshot({ path: out, omitBackground: true }); console.log(out);
}
await b.close();
