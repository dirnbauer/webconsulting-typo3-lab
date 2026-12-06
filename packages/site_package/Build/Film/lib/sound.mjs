/**
 * The soundtrack of a film in the design of 2026-12-05 (R7; plan section 6, Sound):
 *
 *   - the voice lines at their times, the voice alone brought to -16 LUFS;
 *   - the music bed alone at -22 LUFS, ducked by 12 dB under the voice (250 ms attack, 400 ms release);
 *   - the whole fades out over the last 200 ms (the film ends 0.3 s after the last word);
 *   - loudness and true peak are measured on the AAC-encoded result, and a second (and third) pass
 *     corrects the gain and the limiter when they miss -16 ± 0.5 LUFS or -1.5 dBTP.
 *
 * Films of the old design keep their own mix in render-films.mjs (score()), untouched.
 * The pure parts (expressions, parsing, the correction step) are tested in Tests/JavaScript/FilmSound.test.mjs.
 */

import { spawnSync } from 'node:child_process';
import { existsSync, unlinkSync } from 'node:fs';
import { SOUND, CLOSE } from './design.mjs';
import { audioArgs } from './encode.mjs';

const dB = (gain) => 10 ** (gain / 20);

/**
 * The ducking envelope as an ffmpeg `volume` expression (linear gain, eval=frame): 1 outside speech,
 * 10^(-duck/20) under it; it starts to go down `attack` ms before a line (so the first word is never
 * masked) and comes back over `release` ms after it. `spans` are [startMs, endMs] of the voice lines.
 */
export function duckExpression(spans, { duck = SOUND.duck, attack = SOUND.attack, release = SOUND.release } = {}) {
    if (!spans.length) return '1';
    const depth = (1 - dB(-duck)).toFixed(5);
    const one = ([a, b]) => {
        const s = a / 1000;
        const e = b / 1000;
        return `min(clip((t-${(s - attack / 1000).toFixed(3)})/${(attack / 1000).toFixed(3)},0,1),clip((${(e + release / 1000).toFixed(3)}-t)/${(release / 1000).toFixed(3)},0,1))`;
    };
    // A balanced tree of max(): ffmpeg's expression parser recurses per nesting level, and a five-minute film has
    // over a hundred lines.
    const tree = (terms) => (terms.length === 1 ? terms[0] : `max(${tree(terms.slice(0, Math.ceil(terms.length / 2)))},${tree(terms.slice(Math.ceil(terms.length / 2)))})`);
    const envelope = tree(spans.map(one));
    return `1-${depth}*${envelope}`;
}

/** Integrated loudness and true peak from ffmpeg's ebur128 summary (stderr). */
export function parseLoudness(report) {
    const integrated = [...report.matchAll(/I:\s+(-?[0-9.]+|-inf) LUFS/g)].pop()?.[1];
    const peak = report.match(/True peak:\s*\n\s*Peak:\s+(-?[0-9.]+|-inf) dBFS/)?.[1];
    const num = (v) => (v == null ? NaN : v === '-inf' ? -Infinity : Number(v));
    return { integrated: num(integrated), truePeak: num(peak) };
}

/** Measures a file's audio (after AAC encoding, when the file is the encoded film). */
export function measure(file) {
    const result = spawnSync('ffmpeg', ['-hide_banner', '-nostats', '-i', file, '-map', '0:a:0', '-af', 'ebur128=peak=true:framelog=quiet', '-f', 'null', '-'], { encoding: 'utf8' });
    const loud = parseLoudness(result.stderr);
    if (!Number.isFinite(loud.integrated)) throw new Error(`No loudness for ${file}`);
    return loud;
}

/**
 * Trailing silence of a file's audio (ms): from the last silence that runs into the end. The floor is -70 dBFS:
 * the lab's bed (lib/music.mjs) rings out to silence by design (its last 0.5 s under -50 dBFS on its own), so
 * only sound that has really stopped counts as silence.
 */
export function trailingSilence(file, durationMs, floor = -70) {
    const report = spawnSync('ffmpeg', ['-hide_banner', '-nostats', '-i', file, '-map', '0:a:0', '-af', `silencedetect=n=${floor}dB:d=0.05`, '-f', 'null', '-'], { encoding: 'utf8' }).stderr;
    const starts = [...report.matchAll(/silence_start: (-?[0-9.]+)/g)].map((m) => Number(m[1]) * 1000);
    const ends = [...report.matchAll(/silence_end: (-?[0-9.]+)/g)].map((m) => Number(m[1]) * 1000);
    const last = starts.at(-1);
    if (last == null) return 0;
    const closed = ends.length === starts.length && ends.at(-1) < durationMs - 40;
    return closed ? 0 : Math.max(0, Math.round(durationMs - last));
}

/**
 * The next pass's settings after a measurement: gain moves by the loudness error, the limiter's ceiling
 * comes down by the true-peak overshoot plus a margin. Returns null when the measurement is on target.
 */
export function correction({ integrated, truePeak }, { gain, ceiling }) {
    const loud = Math.abs(integrated - SOUND.integrated) > SOUND.tolerance;
    const peak = truePeak > SOUND.truePeak;
    if (!loud && !peak) return null;
    return {
        gain: gain + (SOUND.integrated - integrated),
        ceiling: peak ? ceiling - (truePeak - SOUND.truePeak) - 0.3 : ceiling,
    };
}

function run(args) {
    const result = spawnSync('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', ...args], { encoding: 'utf8' });
    if (result.status !== 0) throw new Error(`ffmpeg failed: ${result.stderr}`);
}

function lufs(file) {
    return measure(file).integrated;
}

/**
 * Mixes and encodes the soundtrack. `lines`: [{ file, at, duration, end? }] (ms, film time); `spans`: [[startMs,
 * endMs]] of speech for the ducking (default: the lines); `music`: a bed file (lib/music.mjs) or null; `duration`: the film (ms); `picture`: the picture-only MP4 to mux with, or null for an M4A;
 * `out`: the output file; `work`: a scratch file prefix. Returns { integrated, truePeak, passes, gain,
 * ceiling, tail } and, with `stems`, the voice and the bed alone (`stems.voice`, `stems.music`, WAV, before the final
 * gain). Throws when three passes do not reach the target.
 */
export function mixDesign({ lines, spans: speech = null, music = null, musicAt = 0, duration, picture = null, out, work, bitrate, stems = false }) {
    const seconds = duration / 1000;
    const voiceWav = `${work}-voice.wav`;
    const mixWav = `${work}-mix.wav`;
    const inputs = lines.flatMap((line) => ['-i', line.file]);
    const voices = lines.map((line, i) => `[${i}:a]aformat=sample_rates=44100:channel_layouts=stereo,${line.end ? `atrim=0:${line.end / 1000},afade=t=out:st=${(line.end - 30) / 1000}:d=0.03,` : ''}adelay=${line.at}|${line.at}[v${i}]`);
    const voiceMix = `${lines.map((_, i) => `[v${i}]`).join('')}amix=inputs=${lines.length}:normalize=0,apad,atrim=0:${seconds}`;
    run([...inputs, '-filter_complex', `${voices.join(';')};${voiceMix}[out]`, '-map', '[out]', '-ar', '44100', voiceWav]);
    // The voice alone at -16 LUFS.
    const voiceGain = SOUND.integrated - lufs(voiceWav);
    const parts = ['-i', voiceWav];
    let graph = `[0:a]volume=${voiceGain.toFixed(2)}dB[voice]`;
    if (music && existsSync(music)) {
        const musicGain = SOUND.music - lufs(music);
        // `spans` (ms): where the voice speaks, when the lines do not say it (one separated voice track for a whole film).
        const spans = speech ?? lines.map((line) => [line.at, line.at + (line.end ?? line.duration)]);
        parts.push('-i', music);
        // musicAt (ms, a film's own option, default 0): the bed enters that far into the film, so a film longer than the
        // bed's audible part does not end in its fade-out. With 0 the filter is the same as before.
        const bedIn = musicAt > 0 ? `atrim=0:${seconds - musicAt / 1000},adelay=${musicAt}|${musicAt}` : `atrim=0:${seconds}`;
        const fadeIn = musicAt > 0 ? musicAt / 1000 : 0;
        graph += `;[1:a]aformat=sample_rates=44100:channel_layouts=stereo,${bedIn},volume=${musicGain.toFixed(2)}dB,`
            + `volume='${duckExpression(spans)}':eval=frame,afade=t=in:st=${fadeIn}:d=0.3,apad=whole_dur=${seconds}[music]`
            + ';[voice][music]amix=inputs=2:normalize=0:duration=first[mixed]';
    } else {
        graph += ';[voice]anull[mixed]';
    }
    graph += `;[mixed]atrim=0:${seconds},afade=t=out:st=${Math.max(0, seconds - CLOSE.fade / 1000)}:d=${CLOSE.fade / 1000}[out]`;
    run([...parts, '-filter_complex', graph, '-map', '[out]', '-ar', '44100', mixWav]);
    // stems: the voice and the bed alone, through the same graph (the other one silenced), for measurements.
    const stemFiles = stems ? { voice: `${work}-stem-voice.wav`, music: `${work}-stem-music.wav` } : null;
    if (stemFiles) {
        run([...parts, '-filter_complex', graph.replace('[voice][music]amix', '[voice]volume=0[silent];[silent][music]amix'), '-map', '[out]', '-ar', '44100', stemFiles.music]);
        run([...parts, '-filter_complex', graph.replace('[voice][music]amix', '[music]volume=0[quiet];[voice][quiet]amix'), '-map', '[out]', '-ar', '44100', stemFiles.voice]);
    }
    let settings = { gain: SOUND.integrated - lufs(mixWav), ceiling: -2 };
    let measured = null;
    let used = settings;
    let passes = 0;
    for (; passes < 3; passes++) {
        used = settings;
        const af = `volume=${settings.gain.toFixed(2)}dB,alimiter=limit=${dB(settings.ceiling).toFixed(4)}:level=false:attack=5:release=50`;
        const encode = picture
            ? ['-i', picture, '-i', mixWav, '-map', '0:v', '-map', '1:a', '-c:v', 'copy', '-af', af, ...audioArgs(bitrate), '-movflags', '+faststart', '-t', String(seconds), out]
            : ['-i', mixWav, '-af', af, ...audioArgs(bitrate), '-t', String(seconds), out];
        run(encode);
        measured = measure(out);
        const next = correction(measured, settings);
        if (!next) break;
        settings = next;
    }
    for (const file of [voiceWav, mixWav]) if (existsSync(file)) unlinkSync(file);
    return { ...measured, passes: Math.min(passes + 1, 3), ...used, tail: trailingSilence(out, duration), ...(stemFiles ? { stems: stemFiles } : {}) };
}
