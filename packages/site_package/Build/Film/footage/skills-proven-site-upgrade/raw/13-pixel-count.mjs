import { createRequire } from 'node:module'; import fs from 'node:fs';
const S = process.env.HOME + '/projects/film-runs/_skills-f2/typo3-skills/skills/typo3-upgrade-run/scripts/';
const { PNG } = createRequire(S + 'package.json')('pngjs');
const pm = (await import(S + 'node_modules/pixelmatch/index.js')).default;
const A = 'baseline/A-original/shots/', B = 'captures/after/shots/';
let same = 0, size = 0, diff = 0, missing = 0; const worst = [];
for (const f of fs.readdirSync(A).filter((n) => n.endsWith('.png'))) {
  if (!fs.existsSync(B + f)) { missing++; continue; }
  const a = PNG.sync.read(fs.readFileSync(A + f)), b = PNG.sync.read(fs.readFileSync(B + f));
  if (a.width !== b.width || a.height !== b.height) { size++; continue; }
  const n = pm(a.data, b.data, null, a.width, a.height, { threshold: 0 });
  if (n === 0) same++; else { diff++; worst.push([n, f]); }
}
worst.sort((x, y) => y[0] - x[0]);
console.log(`screenshots ${same + size + diff + missing}: identical ${same}, other height ${size}, same size but different pixels ${diff}, missing ${missing}`);
console.log('largest pixel differences:', worst.slice(0, 3).map(([n, f]) => `${f} ${n}px`).join(', '));
