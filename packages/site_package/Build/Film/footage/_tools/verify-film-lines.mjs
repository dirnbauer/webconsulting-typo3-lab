#!/usr/bin/env node
/**
 * Checks the real-demo rule for the terminal answers of the remade films: every line a terminal shows is a
 * line of the evidence file it names (`terminal.source`), character for character, in the file's order; a
 * left-out stretch is marked by a whole "…" line; the prompt is a "$ " line of that file or a command of the
 * film's footage manifest.json.
 *
 *   node packages/site_package/Build/Film/footage/_tools/verify-film-lines.mjs [--film=skills-accessibility]
 *
 * Exits 1 when a line is not found, comes out of order, or a gap has no "…".
 */

import { existsSync, readFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const LAB = resolve(HERE, '../../../../../..');
const { remakes } = await import(pathToFileURL(join(LAB, 'packages/site_package/Build/Film/films/remake/index.mjs')).href);
const only = process.argv.find((arg) => arg.startsWith('--film='))?.split('=')[1];

const text = (line) => (typeof line === 'string' ? line : Array.isArray(line) ? line[1] : line.text);
let problems = 0;
let checked = 0;
for (const [id, spec] of Object.entries(remakes)) {
    if (only && id !== only) continue;
    const manifestFile = join(LAB, 'packages/site_package/Build/Film/footage', id, 'manifest.json');
    const commands = existsSync(manifestFile) ? JSON.parse(readFileSync(manifestFile, 'utf8')).beats.flatMap((beat) => beat.commands ?? []) : [];
    spec.scenes.forEach((scene, index) => {
        const parts = scene.type === 'opening' ? [scene.picture] : scene.answer == null ? [] : [scene.answer].flat();
        parts.filter((part) => part?.terminal).forEach((part, n) => {
            const where = `${id} scene ${index} part ${n + 1}`;
            const term = part.terminal;
            if (!term.source) { console.log(`${where}: no source named`); problems++; return; }
            const file = join(LAB, term.source);
            if (!existsSync(file)) { console.log(`${where}: ${term.source} missing`); problems++; return; }
            const src = readFileSync(file, 'utf8').split('\n');
            // Every shown line is a line of the source, in its order; a skipped stretch needs a "…" before the
            // next shown line. Search all matchings (a command can occur twice) and keep one without problems.
            const shown = term.lines.map(text);
            const starts = [];
            if (term.prompt != null) {
                src.forEach((line, p) => { if (line === `$ ${term.prompt}`) starts.push(p); });
                if (!starts.length && !commands.includes(term.prompt)) { console.log(`${where}: prompt not in ${term.source} nor in the manifest: ${term.prompt}`); problems++; }
            }
            if (!starts.length) starts.push(-1);
            const fits = (k, at, gapMarked) => {
                if (k === shown.length) return true;
                if (shown[k] === '…') return fits(k + 1, at, true);
                for (let next = src.indexOf(shown[k], at + 1); next >= 0; next = src.indexOf(shown[k], next + 1)) {
                    if (at >= 0 && next > at + 1 && !gapMarked) continue;
                    if (fits(k + 1, next, false)) return true;
                }
                return false;
            };
            checked += shown.filter((t) => t !== '…').length;
            const free = term.prompt == null;
            if (!starts.some((p) => fits(0, p, free || p < 0))) {
                const missing = shown.filter((t) => t !== '…' && !src.includes(t));
                console.log(`${where}: ${missing.length ? `not in the source: ${JSON.stringify(missing[0]).slice(0, 120)}` : `no reading of ${term.source} gives these lines in order with every gap marked "…"`}`);
                problems++;
            }
        });
    });
}
console.log(`${checked} terminal lines checked, ${problems} problem(s)`);
process.exit(problems ? 1 : 0);
