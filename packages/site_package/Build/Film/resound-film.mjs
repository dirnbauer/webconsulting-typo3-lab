#!/usr/bin/env node
/**
 * A new soundtrack for a finished film whose narration takes are no longer on this machine: the voice is
 * separated from the film's own soundtrack on this machine (Demucs, two stems; nothing is uploaded), silenced
 * between the caption cues so that no residue of the old music stays in the pauses, and mixed with the lab's
 * own bed (lib/music.mjs) by lib/sound.mjs (-16 LUFS, bed -22 LUFS ducked 12 dB under the voice). The picture
 * stream is copied, not encoded again.
 *
 *   DEMUCS_PYTHON=<python with demucs> node resound-film.mjs --film=solr
 *   node resound-film.mjs --film=usability-slogans/long --bed=calm --music-at=0
 *   node resound-film.mjs --film=solr --dry-run          # measure and write the new film into the work folder only
 *
 * A film that still has its takes is re-mixed by render-films.mjs (--remix, or --remake --remix) instead.
 *
 * The bed and where it starts come from the film's spec (films/index.mjs: `music`, after the start card);
 * --bed and --music-at (ms) override them. Every bed is measured by check-music.mjs's checkBed() first.
 * The result is measured as the films' music design asks: integrated loudness of the whole film against the
 * old one (within 1 LU), and the bed's level during speech at least 12 dB under the voice (from the voice and
 * the bed rendered alone through the same mix). A film that misses either is not replaced.
 *
 * On success the film gets a new file name by its content hash, the poster takes the same hash, film.json is
 * updated (mp4, poster, bytes), the old files go; the caption files keep their names and content (the voice
 * and its timing do not change). Measurements go to <cache>/resound/report.json.
 */

import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, renameSync, rmSync, statSync, unlinkSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { CACHE, FILM, argument } from './lib/capture.mjs';
import { bedFile, synthesise } from './lib/music.mjs';
import { measure, mixDesign } from './lib/sound.mjs';
import { leadOf } from './lib/timeline.mjs';
import { checkBed } from './check-music.mjs';
import { films as registry } from './films/index.mjs';

const FILMS = join(FILM, '../../Resources/Private/Fixtures/Films');
const folder = argument('film');
if (!folder || !/^[a-z0-9-]+(\/[a-z0-9-]+)?$/.test(folder)) throw new Error('Name a film folder: --film=solr or --film=usability-slogans/long');
const dryRun = process.argv.includes('--dry-run');
const target = join(FILMS, folder);
const manifest = JSON.parse(readFileSync(join(target, 'film.json'), 'utf8'));
const spec = registry[manifest.id];
const bed = argument('bed') ?? spec?.music;
if (!bed) throw new Error(`${folder}: no music bed in the spec; pass --bed`);
const musicAt = Number(argument('music-at') ?? (spec ? leadOf(spec) + (spec.musicAt ?? 0) : 0));
const work = join(CACHE, 'resound', folder.replace('/', '-'));
mkdirSync(work, { recursive: true });

const run = (command, args) => {
    const result = spawnSync(command, args, { encoding: 'utf8', maxBuffer: 1 << 30 });
    if (result.status !== 0) throw new Error(`${command} ${args.slice(0, 6).join(' ')}: ${(result.stderr || '').slice(-800)}`);
    return result;
};
const videoMd5 = (file) => run('ffmpeg', ['-v', 'error', '-i', file, '-map', '0:v', '-c', 'copy', '-f', 'md5', '-']).stdout.trim();
const seconds = (text) => {
    const [h, m, s] = text.split(':');
    return Number(h) * 3600 + Number(m) * 60 + Number(s);
};

// Speech: the English caption cues.
const vtt = readFileSync(join(target, manifest.vtt), 'utf8');
const cues = [...vtt.matchAll(/(\d\d:\d\d:\d\d\.\d+) --> (\d\d:\d\d:\d\d\.\d+)/g)].map((m) => [seconds(m[1]) * 1000, seconds(m[2]) * 1000]);
if (!cues.length) throw new Error(`${folder}: no caption cues`);
const old = join(target, manifest.mp4);
const duration = Math.round(manifest.duration * 1000);

// 1. The voice, separated on this machine.
const source = join(work, 'source.wav');
const vocals = join(work, 'htdemucs', 'source', 'vocals.wav');
if (!existsSync(vocals)) {
    run('ffmpeg', ['-v', 'error', '-y', '-i', old, '-map', '0:a:0', '-ac', '2', '-ar', '44100', source]);
    const python = process.env.DEMUCS_PYTHON ?? 'python3';
    run(python, ['-m', 'demucs', '--two-stems=vocals', '-n', 'htdemucs', '-o', work, source]);
}

// 2. Silence between the cues (150 ms before a cue, 250 ms after it, 40 ms ramps).
const RATE = 44100;
const pcmBuffer = spawnSync('ffmpeg', ['-v', 'error', '-i', vocals, '-f', 'f32le', '-ac', '2', '-ar', String(RATE), '-'], { maxBuffer: 1 << 30 }).stdout;
const pcm = new Float32Array(pcmBuffer.buffer.slice(pcmBuffer.byteOffset, pcmBuffer.byteOffset + pcmBuffer.byteLength));
const open = cues.map(([a, b]) => [(a - 150) / 1000, (b + 250) / 1000]);
const ramp = 0.04;
const gateAt = (t) => {
    let g = 0;
    for (const [a, b] of open) {
        if (t < a - ramp || t > b + ramp) continue;
        const up = Math.min(1, Math.max(0, (t - (a - ramp)) / ramp));
        const down = Math.min(1, Math.max(0, (b + ramp - t) / ramp));
        g = Math.max(g, Math.min(up, down));
    }
    return 0.5 - 0.5 * Math.cos(Math.PI * g);
};
for (let s = 0; s < pcm.length / 2; s++) {
    const g = gateAt(s / RATE);
    pcm[2 * s] *= g;
    pcm[2 * s + 1] *= g;
}
const gatedRaw = join(work, 'voice-gated.f32');
const gated = join(work, 'voice-gated.wav');
writeFileSync(gatedRaw, Buffer.from(pcm.buffer));
run('ffmpeg', ['-v', 'error', '-y', '-f', 'f32le', '-ar', String(RATE), '-ac', '2', '-i', gatedRaw, '-c:a', 'pcm_f32le', gated]);
unlinkSync(gatedRaw);

// 3. The bed, measured before it is used.
const bedMs = duration - musicAt;
const bedCheck = checkBed(synthesise(bed, Math.round(bedMs) / 1000), { bed });
if (bedCheck.problems.length) throw new Error(`${folder}: the ${bed} bed of ${bedMs} ms fails: ${bedCheck.problems.join('; ')}`);
const music = bedFile(join(CACHE, 'out'), bed, bedMs);

// 4. Mix onto the unchanged picture.
const picture = join(work, 'picture.mp4');
run('ffmpeg', ['-v', 'error', '-y', '-i', old, '-map', '0:v', '-c:v', 'copy', '-an', picture]);
const out = join(work, 'new.mp4');
const result = mixDesign({ lines: [{ file: gated, at: 0, duration }], spans: cues, music, musicAt, duration, picture, out, work: join(work, 'mix'), stems: true });

// 5. Measurements.
const rmsOver = (file, spans) => {
    const buffer = spawnSync('ffmpeg', ['-v', 'error', '-i', file, '-f', 'f32le', '-ac', '1', '-ar', '16000', '-'], { maxBuffer: 1 << 30 }).stdout;
    const mono = new Float32Array(buffer.buffer.slice(buffer.byteOffset, buffer.byteOffset + buffer.byteLength));
    let sum = 0;
    let n = 0;
    for (const [a, b] of spans) {
        for (let s = Math.floor((a / 1000) * 16000); s < Math.min(mono.length, Math.ceil((b / 1000) * 16000)); s++) {
            sum += mono[s] * mono[s];
            n++;
        }
    }
    return 10 * Math.log10(sum / Math.max(1, n) + 1e-20);
};
const voiceDb = rmsOver(result.stems.voice, cues);
const bedDb = rmsOver(result.stems.music, cues);
const gaps = [];
for (let i = 0; i < cues.length; i++) {
    const from = i ? cues[i - 1][1] + 400 : 600;
    const to = cues[i][0] - 300;
    if (to - from > 300) gaps.push([from, to]);
}
const voiceInGapsDb = gaps.length ? rmsOver(result.stems.voice, gaps) : null;
// How much the separation left in the pauses before the gate (old music, as the voice stem carries it).
const separatedResidueDb = gaps.length ? rmsOver(vocals, gaps) - rmsOver(vocals, cues) : null;
const before = measure(old);
const report = {
    film: folder,
    bed,
    musicAt,
    narration: 'separated',
    oldIntegrated: before.integrated,
    newIntegrated: result.integrated,
    newTruePeak: result.truePeak,
    bedUnderVoiceDb: Number((voiceDb - bedDb).toFixed(1)),
    separatedResidueInPausesDb: separatedResidueDb == null ? null : Number(separatedResidueDb.toFixed(1)),
    voiceInPausesAfterGateDb: voiceInGapsDb == null ? null : Number((voiceInGapsDb - voiceDb).toFixed(1)),
    passes: result.passes,
    bedCheck: { sha256: bedCheck.sha256, integratedLufs: bedCheck.integratedLufs, centroidHz: bedCheck.centroidHz },
    pictureUnchanged: videoMd5(old) === videoMd5(out),
};
const problems = [];
if (Math.abs(report.newIntegrated - report.oldIntegrated) > 1) problems.push(`loudness ${report.newIntegrated} LUFS against ${report.oldIntegrated} before (within 1 LU)`);
if (report.bedUnderVoiceDb < 12) problems.push(`the bed is ${report.bedUnderVoiceDb} dB under the voice during speech (at least 12)`);
if (!report.pictureUnchanged) problems.push('the picture stream changed');
report.problems = problems;
for (const file of Object.values(result.stems)) rmSync(file, { force: true });

const reportFile = join(CACHE, 'resound', 'report.json');
const all = existsSync(reportFile) ? JSON.parse(readFileSync(reportFile, 'utf8')) : {};
all[folder] = { ...report, at: new Date().toISOString(), dryRun };
writeFileSync(reportFile, JSON.stringify(all, null, 2) + '\n');
console.log(JSON.stringify(report));
if (problems.length) {
    console.error(`${folder}: not replaced: ${problems.join('; ')}`);
    process.exit(1);
}
if (dryRun) process.exit(0);

// 6. New names by content hash; captions keep theirs.
const hash = createHash('sha256').update(readFileSync(out)).digest('hex').slice(0, 8);
const prefix = manifest.mp4.replace(/-[0-9a-f]{8}\.mp4$/, '');
const names = { mp4: `${prefix}-${hash}.mp4`, poster: `${prefix}-poster-${hash}.webp` };
renameSync(out, join(target, names.mp4));
if (manifest.poster !== names.poster) renameSync(join(target, manifest.poster), join(target, names.poster));
if (manifest.mp4 !== names.mp4) unlinkSync(old);
const updated = {
    ...manifest,
    ...names,
    bytes: { ...manifest.bytes, mp4: statSync(join(target, names.mp4)).size, poster: statSync(join(target, names.poster)).size },
};
writeFileSync(join(target, 'film.json'), JSON.stringify(updated, null, 2) + '\n');
rmSync(picture, { force: true });
console.log(`${folder}: ${names.mp4} (was ${manifest.mp4})`);
