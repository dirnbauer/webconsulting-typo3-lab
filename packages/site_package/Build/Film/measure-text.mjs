#!/usr/bin/env node
/**
 * The height of a line of text in a picture, in the picture's own pixels: what a film specification states
 * as `textPx` for a screenshot answer (README.md, "Pictures are read").
 *
 *   node measure-text.mjs <image> <x>,<y>,<w>,<h>      # a rectangle (fractions of the picture) around ONE line
 *
 * It reads the rectangle as grey pixels (ffmpeg), takes the most common grey as the background and returns the
 * tallest run of rows that hold ink (pixels more than 60 grey levels off the background), gaps of up to two
 * rows bridged: from the top of the tallest letter to the bottom of the lowest. For a line with ascenders and
 * descenders that is about the font size; for capitals only, a little less (so the check errs on the safe side).
 */

import { spawnSync } from 'node:child_process';
import { pathToFileURL } from 'node:url';

export function pictureSize(file) {
    const out = spawnSync('ffprobe', ['-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'csv=p=0', file], { encoding: 'utf8' }).stdout.trim();
    const [width, height] = out.split(',').map(Number);
    if (!width || !height) throw new Error(`Cannot read the size of ${file}`);
    return { width, height };
}

/** Ink band height (px of the source) of the line inside `rect` (fractions). */
export function measureText(file, [fx, fy, fw, fh]) {
    const { width, height } = pictureSize(file);
    const x = Math.round(fx * width);
    const y = Math.round(fy * height);
    const w = Math.max(1, Math.round(fw * width));
    const h = Math.max(1, Math.round(fh * height));
    const raw = spawnSync('ffmpeg', ['-v', 'error', '-i', file, '-vf', `format=gray,crop=${w}:${h}:${x}:${y}`, '-frames:v', '1', '-f', 'rawvideo', '-'], { maxBuffer: 1 << 28 }).stdout;
    if (raw.length < w * h) throw new Error(`Cannot read ${file}`);
    const counts = new Array(256).fill(0);
    for (const v of raw) counts[v]++;
    const background = counts.indexOf(Math.max(...counts));
    const ink = [];
    for (let row = 0; row < h; row++) {
        let n = 0;
        for (let col = 0; col < w; col++) if (Math.abs(raw[row * w + col] - background) > 60) n++;
        ink.push(n > 0);
    }
    let best = 0;
    let start = -1;
    let gap = 0;
    for (let row = 0; row <= h; row++) {
        if (row < h && ink[row]) {
            if (start < 0) start = row;
            gap = 0;
        } else if (start >= 0) {
            gap++;
            if (gap > 2 || row === h) {
                best = Math.max(best, row - gap + 1 - start);
                start = -1;
                gap = 0;
            }
        }
    }
    return { textPx: best, width, height, background };
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    const [file, rect] = process.argv.slice(2);
    if (!file || !rect) {
        console.error('usage: node measure-text.mjs <image> <x>,<y>,<w>,<h>');
        process.exit(2);
    }
    console.log(JSON.stringify(measureText(file, rect.split(',').map(Number))));
}
