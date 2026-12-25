#!/usr/bin/env node
/**
 * Renders the overview films (film.html?film=<id>) to video.
 *
 *   node render-films.mjs --film=docx-editor                 # MP4, WebP poster, WebVTT, film.json
 *   node render-films.mjs --film=all                         # every film in films/index.mjs
 *   node render-films.mjs --film=docx-editor --stills=1500,9000   # PNG stills into <cache>/stills/
 *   node render-films.mjs --film=docx-editor --range=0,8000  # a quick test render into <cache>/out/
 *   node render-films.mjs --film=docx-editor --remix         # new soundtrack on the current picture
 *   node render-films.mjs --remake --film=home --refresh-picture  # refresh motion and preserve the approved format-2 poster
 *   node render-films.mjs --film=solr --refresh-picture    # redraw only (new screenshots); preserve audio, captions and copy
 *   node render-films.mjs --film=all --check-picture       # check unchanged timing/copy before redrawing
 *   node render-films.mjs --film=solr --remix --audio-bitrate=80k   # soundtrack at another AAC bitrate (default 112k)
 *   node render-films.mjs --list                             # ids, pages and lengths (warns over a film's `cap`)
 *   node render-films.mjs --spec=~/.cache/lab-films/specs/draft.mjs --film=draft --stills=3000
 *                                                            # a spec module not in films/index.mjs
 *
 * Films in the design of 2026-12-05 (films/remake/, `format: 2`; README.md):
 *   node render-films.mjs --remake --film=home --refresh-audio  # same picture, poster and caption tracks
 *   node render-films.mjs --remake --film=lab-overview --review        # checks, review stills, contact sheet
 *   node render-films.mjs --remake --film=lab-overview --silent        # + a silent picture cut, into the review folder
 *   node render-films.mjs --remake --film=skills-design-system --silent --skip-unanswered
 *                                                            # leaves out beats whose answer is still missing
 *   node render-films.mjs --remake --film=lab-overview                 # the film with its sound (R7), into Fixtures
 * Every render of such a film first writes $LAB_INTERNAL_DIR/film/reviews/<id>/stills/ (outside the public lab) (one still per beat at its
 * midpoint, the opening, the close), contact-sheet.png and checks.json, and fails on a check that does not
 * rest on an estimated line length: a beat without an answer, an answer under 78 % of the frame height, a
 * label on the highlight or in the caption area, label text under 36 px, a film over `maxSeconds`, a silent
 * hold over 0.3 s at the end, loudness or true peak off target after AAC encoding.
 *
 * --spec: a module whose default export is { id: spec } (standalone: it is
 * imported by node and by film.html, so it cannot import the films/ helpers by
 * relative path); it must sit under the lab root or the film cache, which the
 * page server serves. Drafts and test scenes, never a film that ships.
 *
 * Every motion in film.html is a paused animation or a function of the time,
 * so a frame is rendered by seeking, never by waiting: the output is the same
 * on every run. Frames go straight into ffmpeg through a pipe.
 *
 * Deliverables land in Resources/Private/Fixtures/Films/<id>/ with the film's
 * hash in their names (the seeder imports by file name and never re-imports a
 * name it has), next to film.json, which names them for the seeder.
 *
 * The soundtrack: each narration line (<cache>/audio/<id>/, from
 * narrate-kokoro.py) at the time film.html gives it, the music bed
 * (the film's `music`, synthesised by lib/music.mjs to the length it plays)
 * 15 LU under the voice and 10 % louder in the pauses, faded in and out, then
 * one measured gain to -16 LUFS and a limiter.
 * The start card is silent: the music starts with the scenes and fades out
 * where they end, while the closing card holds (lib/timeline.mjs LEAD, TAIL).
 */

import { spawn, spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { createReadStream, existsSync, mkdirSync, readFileSync, readdirSync, renameSync, rmSync, statSync, unlinkSync, writeFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { dirname, extname, join, normalize, relative, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { CACHE, FILM, LAB, argument, chromium, internal } from './lib/capture.mjs';
import { films as registry } from './films/index.mjs';
import { remakes } from './films/remake/index.mjs';
import { poster as renderPoster } from './lib/poster.mjs';
import { header, leadOf, tailOf, timeline as filmTimeline } from './lib/timeline.mjs';
import { CLOSE, soundProblems, verdict } from './lib/design.mjs';
import { mixDesign, trailingSilence } from './lib/sound.mjs';
import { bedFile } from './lib/music.mjs';
import { captionCues, cueProblems, wrapCaption } from './lib/captions.mjs';
import { pictureRefreshSource } from './lib/picture-refresh.mjs';
import { audioArgs, audioBitrate, intermediateArgs, webArgs } from './lib/encode.mjs';

const REFRESH_AUDIO = process.argv.includes('--refresh-audio');
if (REFRESH_AUDIO && ['refresh-picture', 'check-picture', 'silent', 'review', 'range', 'stills', 'spec', 'query', 'remix', 'list'].some(name => argument(name) !== undefined)) {
    throw new Error('--refresh-audio requires the complete, unchanged registered film');
}
const REFRESH_PICTURE = process.argv.includes('--refresh-picture') || process.argv.includes('--check-picture');
/** The design of 2026-12-05: films from films/remake/ (same ids as the old films, which stay in films/index.mjs). */
const REMAKE = process.argv.includes('--remake');
const SILENT = process.argv.includes('--silent');
const REVIEW_ONLY = process.argv.includes('--review');
const SKIP_UNANSWERED = process.argv.includes('--skip-unanswered');
const films = REMAKE ? remakes : registry;
if (REMAKE && REFRESH_PICTURE && (SILENT || REVIEW_ONLY || !argument('film') || argument('film') === 'all')) {
    throw new Error('Refresh published remakes by film id, without --silent or --review');
}
if (SKIP_UNANSWERED && !(SILENT || REVIEW_ONLY || process.argv.includes('--list'))) throw new Error('--skip-unanswered is for silent review cuts only (--silent or --review): a film that ships has an answer in every beat');
/** Review stills, contact sheets and silent cuts: with the review notes, outside the public lab (lib/capture.mjs internal()). */
const REVIEWS = (REMAKE && !REFRESH_AUDIO ? internal('film/reviews') : null);
// Independent renders must never share intermediate frame parts.
const OUT = REFRESH_PICTURE || REFRESH_AUDIO ? join(CACHE, 'out', `refresh-${process.pid}`) : join(CACHE, 'out');
if (REFRESH_PICTURE && ['remix', 'range', 'stills', 'spec', 'query'].some((name) => argument(name) !== undefined)) {
    throw new Error('--refresh-picture/--check-picture require the complete, unchanged registered film');
}
const STILLS = join(CACHE, 'stills');
const VOICE = join(CACHE, 'audio');
const TARGET = join(FILM, '../../Resources/Private/Fixtures/Films');
const MUSIC_DB = 15;
const BREAK_LIFT = 1.1;
const FPS = 30;
const SIZE = { width: 1920, height: 1080 };
/** x264 veryslow; mostly stills and slow camera moves, so 30 keeps UI text clean at a small size. */
const CRF = Number(argument('crf') ?? 30);
/** AAC bitrate of new soundtracks (--audio-bitrate=80k); lib/encode.mjs holds the default (112k, as committed). */
const AUDIO_BITRATE = audioBitrate(argument('audio-bitrate'));

const TYPES = { '.html': 'text/html', '.mjs': 'text/javascript', '.js': 'text/javascript', '.json': 'application/json', '.png': 'image/png', '.svg': 'image/svg+xml', '.jpg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2', '.css': 'text/css' };
// The lab at /, the film cache at /cache/.
const server = createServer((request, response) => {
    const path = normalize(decodeURIComponent(new URL(request.url, 'http://localhost').pathname));
    const [base, rest] = path.startsWith('/cache/') ? [CACHE, path.slice('/cache'.length)] : [LAB, path];
    const file = join(base, rest);
    if (!file.startsWith(base) || !existsSync(file) || statSync(file).isDirectory()) {
        response.writeHead(404).end();
        return;
    }
    response.writeHead(200, { 'Content-Type': TYPES[extname(file)] ?? 'application/octet-stream', 'Cache-Control': 'no-store' });
    createReadStream(file).pipe(response);
});
await new Promise((done) => server.listen(Number(process.env.FILM_PORT ?? 0), '127.0.0.1', done));
const base = `http://127.0.0.1:${server.address().port}`;
// An unregistered spec module (--spec), served from the lab or the cache.
const specFile = argument('spec') ? resolve(argument('spec').replace(/^~(?=\/)/, process.env.HOME)) : null;
let specUrl = '';
if (specFile) {
    const servedFrom = [[CACHE, '/cache'], [LAB, '']].find(([root]) => specFile.startsWith(root + '/'));
    if (!servedFrom) throw new Error(`--spec must sit under ${LAB} or ${CACHE}`);
    specUrl = servedFrom[1] + specFile.slice(servedFrom[0].length);
    Object.assign(films, (await import(pathToFileURL(specFile).href)).default);
}
const filmUrl = (id) => `${base}/packages/site_package/Build/Film/film.html?film=${id}${REMAKE ? '&remake=1' : ''}${SKIP_UNANSWERED ? '&skip-unanswered=1' : ''}${specUrl ? `&spec=${encodeURIComponent(specUrl)}` : ''}${argument('query') ? `&${argument('query')}` : ''}`;

function lufs(file) {
    const report = spawnSync('ffmpeg', ['-hide_banner', '-nostats', '-i', file, '-af', 'ebur128=framelog=quiet', '-f', 'null', '-'], { encoding: 'utf8' }).stderr;
    const match = [...report.matchAll(/I:\s+(-?[0-9.]+) LUFS/g)].pop();
    if (!match) throw new Error(`No loudness for ${file}`);
    return Number(match[1]);
}

/** RMS level (dBFS) of a file's audio over spans [startMs, endMs]. */
function levelOver(file, spans) {
    const raw = spawnSync('ffmpeg', ['-v', 'error', '-i', file, '-f', 'f32le', '-ac', '1', '-ar', '16000', '-'], { maxBuffer: 1 << 30 }).stdout;
    const mono = new Float32Array(raw.buffer.slice(raw.byteOffset, raw.byteOffset + raw.byteLength));
    let sum = 0;
    let n = 0;
    for (const [a, b] of spans) {
        for (let i = Math.floor(a * 16); i < Math.min(mono.length, Math.ceil(b * 16)); i++) {
            sum += mono[i] * mono[i];
            n++;
        }
    }
    return 10 * Math.log10(sum / Math.max(1, n) + 1e-20);
}

function ffmpeg(args, input) {
    return new Promise((done, fail) => {
        const child = spawn('ffmpeg', ['-hide_banner', '-loglevel', 'error', '-y', ...args], { stdio: [input ? 'pipe' : 'ignore', 'inherit', 'inherit'] });
        child.on('error', fail);
        child.on('close', (code) => (code === 0 ? done() : fail(new Error(`ffmpeg exited with ${code}`))));
        if (input) input(child.stdin);
    });
}

const vttTime = (ms) => {
    const h = Math.floor(ms / 3600000);
    const m = Math.floor((ms % 3600000) / 60000);
    const s = Math.floor((ms % 60000) / 1000);
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}.${String(Math.round(ms) % 1000).padStart(3, '0')}`;
};

/** m:ss, as the transcript prints it. */
const clock = (ms) => `${Math.floor(ms / 60000)}:${String(Math.floor(ms / 1000) % 60).padStart(2, '0')}`;

function captions(spec, lines, duration) {
    // The design of 2026-12-05: cues of at most two lines of 42 characters, timed by the takes' words (lib/captions.mjs).
    if (spec.format === 2) {
        const cues = captionCues(lines, duration).map((cue, i) => `${i + 1}\n${vttTime(cue.start)} --> ${vttTime(cue.end)}\n${wrapCaption(cue.text).join('\n')}\n`);
        return `WEBVTT - ${spec.name} (narration, English)\n\n${cues.join('\n')}`;
    }
    const cues = lines.map((line, i) => {
        const start = Math.max(0, line.at - 60);
        const end = Math.min(duration, line.at + line.duration + 240);
        return `${i + 1}\n${vttTime(start)} --> ${vttTime(end)}\n${line.show}\n`;
    });
    return `WEBVTT - ${spec.name} (narration, English)\n\n${cues.join('\n')}`;
}

/** Old takes in the private cache can have the same names as the new recordings. */
function approvedTakes(key) {
    const load = name => JSON.parse(readFileSync(join(FILM, 'audio', name, 'narration.json'), 'utf8'));
    const takes = load(key);
    const home = load('remake/home');
    const mentionsTypo3 = takes.lines.some(line => /typo(?:3| three)/i.test(line.say));
    if (!home.voice.startsWith('Kokoro ') || takes.voice !== home.voice || (mentionsTypo3 && takes.delivery.TYPO3 !== home.delivery.TYPO3)) {
        throw new Error(key + ': record the homepage voice with narrate-kokoro.py first');
    }
    for (const { file, sha256 } of takes.lines) {
        if (!sha256) continue;
        const path = join(VOICE, key, file);
        if (!existsSync(path) || createHash('sha256').update(readFileSync(path)).digest('hex') !== sha256) {
            throw new Error(key + '/' + file + ': missing or stale recording. Run narrate-kokoro.py for this cut.');
        }
    }
    return takes;
}

/** The soundtrack under the picture, when the voice lines are there. */
async function score(id, spec, mp4, timeline) {
    const { lines, duration, lead = 0, content = duration } = timeline;
    const end = duration / 1000;
    // The music runs with the scenes: from the end of the start card to the
    // end of the last scene, as if the cards were not there.
    const from = lead / 1000;
    const until = (lead + content) / 1000;
    const missing = lines.filter((line) => !line.measured || !existsSync(join(VOICE, id, line.file)));
    if (missing.length) throw new Error(id + ': missing or stale narration. Run narrate-kokoro.py before publishing.');
    // The lab's own bed (lib/music.mjs), exactly as long as the scenes: its last chord rings out where they end.
    const music = bedFile(OUT, spec.music ?? 'calm', until * 1000 - from * 1000);
    const voiceLufs = lines.reduce((sum, line) => sum + lufs(join(VOICE, id, line.file)), 0) / lines.length;
    const inputs = lines.flatMap((line) => ['-i', join(VOICE, id, line.file)]);
    // A take that ends on a stray fragment (narration.json `end`) is used up
    // to the end of its speech, with a 30 ms fade.
    const cut = (line, cuts) => (cuts && line.end ? `atrim=0:${line.end / 1000},afade=t=out:st=${(line.end - 30) / 1000}:d=0.03,` : '');
    const musicGain = existsSync(music) ? 10 ** ((voiceLufs - MUSIC_DB - lufs(music)) / 20) : 0;
    if (existsSync(music)) inputs.push('-i', music);
    else console.warn(`${id}: no music bed ${music}, voice only`);
    const graph = (cuts) => {
        const voices = lines.map((line, i) => `[${i}:a]aformat=sample_rates=44100:channel_layouts=stereo,${cut(line, cuts)}adelay=${line.at}|${line.at}[v${i}]`);
        const steps = [...voices, `${lines.map((_, i) => `[v${i}]`).join('')}amix=inputs=${lines.length}:normalize=0,apad[voice]`];
        if (!existsSync(music)) {
            steps[steps.length - 1] = steps[steps.length - 1].replace('[voice]', ',atrim=0:' + end + '[mix]');
            return steps.join(';');
        }
        const speaking = lines.map((line) => `between(t,${(line.at - 100) / 1000},${(line.at + line.duration + 150) / 1000})`).join('+');
        const volume = `${(musicGain * BREAK_LIFT).toFixed(5)}-${(musicGain * (BREAK_LIFT - 1)).toFixed(5)}*(${speaking})`;
        steps.push(`[${lines.length}:a]aformat=sample_rates=44100:channel_layouts=stereo,atrim=0:${until - from},adelay=${lead}|${lead},volume='${volume}':eval=frame,afade=t=in:st=${from}:d=1.2,afade=t=out:st=${Math.max(from, until - 2.4)}:d=2.4,apad=whole_dur=${end}[music]`);
        steps.push(`[music][voice]amix=inputs=2:normalize=0:duration=first,atrim=0:${end}[mix]`);
        return steps.join(';');
    };
    const raw = join(OUT, `${id}-soundtrack.wav`);
    // The level is measured on the takes as recorded: cutting a fragment off
    // never moves the gain of the whole film by a rounding step.
    await ffmpeg([...inputs, '-filter_complex', graph(false), '-map', '[mix]', '-ar', '44100', raw]);
    const gain = (-16 - lufs(raw)).toFixed(2);
    if (lines.some((line) => line.end)) await ffmpeg([...inputs, '-filter_complex', graph(true), '-map', '[mix]', '-ar', '44100', raw]);
    const scored = join(OUT, `${id}-scored.mp4`);
    await ffmpeg(['-i', mp4, '-i', raw, '-map', '0:v', '-map', '1:a', '-c:v', 'copy', '-af', `volume=${gain}dB,alimiter=limit=0.84:level=false`, ...audioArgs(AUDIO_BITRATE), '-movflags', '+faststart', '-t', String(end), scored]);
    unlinkSync(raw);
    renameSync(scored, mp4);
    console.log(`${id}: ${lines.length} lines + ${existsSync(music) ? spec.music : 'no music'}, ${gain} dB to -16 LUFS`);
    return true;
}

/**
 * The soundtrack of a film in the design of 2026-12-05 (lib/sound.mjs): measured after AAC encoding, and
 * the render fails when loudness, true peak or the end's silence miss the target. Every line needs its take.
 */
function designScore(id, spec, mp4, timeline) {
    const voices = join(VOICE, spec.audio ?? id);
    const missing = timeline.lines.filter((line) => !line.measured || !existsSync(join(voices, line.file)));
    if (missing.length) throw new Error(`${id}: ${missing.length} of ${timeline.lines.length} narration lines have no take; render a silent picture cut with --silent`);
    // The lab's own bed (lib/music.mjs), from musicAt to the film's end: its last chord rings out with the film.
    const music = bedFile(OUT, spec.music ?? 'calm', timeline.duration - (spec.musicAt ?? 0));
    const scored = join(OUT, `${id}-scored.mp4`);
    const result = mixDesign({
        lines: timeline.lines.map((line) => ({ ...line, file: join(voices, line.file) })),
        music,
        musicAt: spec.musicAt ?? 0,
        duration: timeline.duration,
        picture: mp4,
        out: scored,
        work: join(OUT, id),
        bitrate: AUDIO_BITRATE,
        stems: true,
    });
    // The bed under the voice while it speaks (both rendered alone through the same mix), measured, not assumed.
    const spans = timeline.lines.map((line) => [line.at, line.at + (line.end ?? line.duration)]);
    const under = levelOver(result.stems.voice, spans) - levelOver(result.stems.music, spans);
    // The end: the timeline ends the film 0.3 s after the last word (designTimeline `tail`). Measured on the sound,
    // the soundtrack may not fall silent before the voice does: the bed rings out to silence by design, and the
    // last word fades before its timestamp ends, so the voice's own trailing silence is the limit.
    const voiceTail = trailingSilence(result.stems.voice, timeline.duration, -50);
    for (const file of Object.values(result.stems)) unlinkSync(file);
    console.log(`${id}: the bed is ${under.toFixed(1)} dB under the voice during speech`);
    if (under < 12) throw new Error(`${id}: the bed is only ${under.toFixed(1)} dB under the voice during speech; at least 12`);
    const problems = [...soundProblems(result), ...(result.tail > Math.max(CLOSE.tail, voiceTail) + 50 ? [`${result.tail} ms of silence at the end; at most ${Math.max(CLOSE.tail, voiceTail)} ms (the voice's own end)`] : [])];
    console.log(`${id}: ${result.integrated} LUFS, true peak ${result.truePeak} dBTP after AAC, ${result.passes} pass(es), gain ${result.gain.toFixed(2)} dB, ceiling ${result.ceiling.toFixed(2)} dBFS`);
    if (problems.length) throw new Error(`${id}: sound check failed: ${problems.join('; ')}`);
    renameSync(scored, mp4);
    return true;
}

async function finish(id, spec, mp4, posterPng, timeline) {
    if (REFRESH_PICTURE) return refreshPicture(id, spec, mp4, posterPng, timeline);
    approvedTakes(spec.audio ?? id);
    // Format 2: several cues per line; `cueLines` names each cue's line, for translate-film-captions.mjs.
    const cues = spec.format === 2 ? captionCues(timeline.lines, timeline.duration) : null;
    if (cues && cueProblems(cues).length) throw new Error(`${id}: captions: ${cueProblems(cues).join('; ')}`);
    const sound = spec.format === 2 ? designScore(id, spec, mp4, timeline) : await score(id, spec, mp4, timeline);
    const target = join(TARGET, id);
    mkdirSync(target, { recursive: true });
    const hash = createHash('sha256').update(readFileSync(mp4)).digest('hex').slice(0, 8);
    for (const old of readdirSync(target).filter((name) => name.startsWith(`${id}-`))) unlinkSync(join(target, old));
    const names = { mp4: `${id}-${hash}.mp4`, poster: `${id}-poster-${hash}.webp`, vtt: `${id}-${hash}.en.vtt` };
    renameSync(mp4, join(target, names.mp4));
    const webp = spawnSync('cwebp', ['-quiet', '-q', '82', '-m', '6', '-resize', '1600', '0', posterPng, '-o', join(target, names.poster)]);
    if (webp.status !== 0) throw new Error(`cwebp failed: ${webp.stderr}`);
    writeFileSync(join(target, names.vtt), captions(spec, timeline.lines, timeline.duration));
    const size = (name) => statSync(join(target, name)).size;
    const seconds = Math.round(timeline.duration / 1000);
    const sub = spec.scenes.find((scene) => scene.type === 'title')?.sub ?? '';
    // Film introductions are edited independently of the narration and artwork.
    const manifestPath = join(target, 'film.json');
    const introduction = existsSync(manifestPath) ? JSON.parse(readFileSync(manifestPath, 'utf8')).description : null;
    const manifest = {
        id,
        page: spec.page,
        slug: spec.slug,
        // Where sitepackage:films:seed puts the film (plan 6.3); without it, the page of `slug`.
        ...(spec.placements ? { placements: spec.placements } : {}),
        title: spec.title ?? spec.name,
        header: header(spec, timeline.duration),
        description: introduction ?? spec.video?.description
            ?? `<p>${sub.replace(/[.\s]*$/, '.')} A narrated tour, recorded in this TYPO3 v14 lab, with English captions.</p>`,
        mp4: names.mp4,
        poster: names.poster,
        vtt: names.vtt,
        duration: Math.round(timeline.duration) / 1000,
        width: SIZE.width,
        height: SIZE.height,
        fps: FPS,
        sound,
        alt: spec.alt.replace('{duration}', String(seconds)),
        transcript: timeline.lines.map((line) => ({ at: clock(line.at), text: line.show })),
        captions: { language: 'en', label: 'English', burnedIn: spec.burnedInCaptions === true, ...(cues ? { cueLines: cues.map((cue) => cue.line) } : {}) },
        bytes: { mp4: size(names.mp4), poster: size(names.poster), vtt: size(names.vtt) },
        generator: 'packages/site_package/Build/Film/render-films.mjs',
    };
    writeFileSync(manifestPath, JSON.stringify(manifest, null, 2) + '\n');
    console.log(`${id}: ${names.mp4} ${(size(names.mp4) / 1024 / 1024).toFixed(2)} MB, ${manifest.duration} s`);
}

/** Refresh the picture without re-encoding audio or changing any caption language. */
async function refreshPicture(id, spec, mp4, posterPng, timeline) {
    const target = join(TARGET, id);
    const current = pictureRefreshSource(target, spec, timeline, captions(spec, timeline.lines, timeline.duration));
    const scored = join(OUT, `${id}-original-audio.mp4`);
    await ffmpeg(['-i', mp4, '-i', join(target, current.mp4), '-map', '0:v:0', '-map', '1:a:0', '-c', 'copy', '-movflags', '+faststart', scored]);
    const hash = createHash('sha256').update(readFileSync(scored)).digest('hex').slice(0, 8);
    const names = { mp4: `${id}-${hash}.mp4`, poster: REMAKE ? current.poster : `${id}-poster-${hash}.webp` };
    if (!REMAKE) {
        const webp = spawnSync('cwebp', ['-quiet', '-q', '82', '-m', '6', '-resize', '1600', '0', posterPng, '-o', join(target, names.poster)]);
        if (webp.status !== 0) throw new Error(`cwebp failed: ${webp.stderr}`);
    }
    renameSync(scored, join(target, names.mp4));
    const manifest = {
        ...current,
        ...names,
        captions: { ...current.captions, burnedIn: false },
        bytes: { ...current.bytes, mp4: statSync(join(target, names.mp4)).size, poster: statSync(join(target, names.poster)).size },
    };
    writeFileSync(join(target, 'film.json'), JSON.stringify(manifest, null, 2) + '\n');
    // Only replace picture assets; existing VTT tracks and their names stay intact.
    for (const field of ['mp4', 'poster']) {
        if (current[field] !== names[field]) unlinkSync(join(target, current[field]));
    }
    unlinkSync(mp4);
    console.log(`${id}: ${names.mp4}, original audio and all caption tracks preserved`);
}

/**
 * Review material of a film in the design of 2026-12-05: one still per beat at its midpoint, the opening and
 * the close (film/reviews/<id>/stills/ under LAB_INTERNAL_DIR), a contact sheet with the still names and times as labels (the host's
 * ffmpeg has no drawtext, so the sheet is laid out in the browser), checks.json. Throws on a failing check.
 */
async function review(browser, page, id, timeline) {
    const dir = join(REVIEWS, id);
    const stillsDir = join(dir, 'stills');
    rmSync(stillsDir, { recursive: true, force: true });
    mkdirSync(stillsDir, { recursive: true });
    const shots = [];
    for (const { name, at } of [...timeline.stills].sort((a, b) => a.at - b.at)) {
        await page.evaluate((time) => window.seek(time), at);
        const file = join(stillsDir, `${name}-${String(at).padStart(6, '0')}ms.png`);
        await page.screenshot({ path: file });
        shots.push({ file, name, at });
    }
    await contactSheet(browser, shots, join(dir, 'contact-sheet.png'), id, timeline);
    const { failing, estimated } = verdict(timeline.checks);
    const measured = timeline.lines.filter((line) => line.measured).length;
    writeFileSync(join(dir, 'checks.json'), JSON.stringify({
        id,
        duration: timeline.duration,
        maxSeconds: timeline.maxSeconds,
        lines: { total: timeline.lines.length, measured },
        failing,
        estimated,
        skipped: timeline.skipped,
        stills: shots.map(({ file, at }) => ({ file: relative(dir, file), at })),
    }, null, 2) + '\n');
    console.log(`${id}: ${shots.length} stills and contact-sheet.png in ${relative(LAB, dir)}/`);
    for (const problem of estimated) console.warn(`${id}: on estimated line lengths (${measured}/${timeline.lines.length} lines have takes): ${problem.check}: ${problem.message}`);
    for (const beat of timeline.skipped) console.warn(`${id}: left out, no answer yet: beat ${beat.index}${beat.chapter ? ` (${beat.chapter})` : ''}: ${beat.pending ?? ''}`);
    if (failing.length) throw new Error(`${id}: ${failing.length} check(s) failed:\n  ${failing.map((p) => `${p.check}: ${p.message}`).join('\n  ')}`);
}

async function contactSheet(browser, shots, file, id, timeline) {
    const page = await browser.newPage({ viewport: { width: 1920, height: 800 }, deviceScaleFactor: 1 });
    const time = (ms) => `${(ms / 1000).toFixed(2)} s`;
    // Review frames live outside the lab's HTTP root. Keep the private directory off the server.
    const tiles = shots.map(({ file: still, name, at }) => `<figure><img src="data:image/png;base64,${readFileSync(still).toString('base64')}"><figcaption><b>${name}</b><span>${time(at)}</span></figcaption></figure>`).join('');
    const notes = [
        `${(timeline.duration / 1000).toFixed(1)} s of at most ${timeline.maxSeconds} s`,
        `${timeline.lines.filter((line) => line.measured).length}/${timeline.lines.length} lines with takes`,
        ...(timeline.skipped.length ? [`left out (no answer yet): ${timeline.skipped.map((beat) => beat.chapter ?? beat.index).join(', ')}`] : []),
    ].join(' · ');
    await page.setContent(`<!doctype html><meta charset="utf-8"><style>
        body { margin: 0; padding: 28px; background: #111114; color: #eee; font: 18px/1.3 ui-sans-serif, system-ui, sans-serif; }
        h1 { margin: 0 0 6px; font-size: 26px; } p { margin: 0 0 22px; color: #aaa; }
        main { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        figure { margin: 0; } img { width: 100%; display: block; border-radius: 6px; border: 1px solid #333; }
        figcaption { display: flex; justify-content: space-between; gap: 12px; margin-top: 6px; font-family: ui-monospace, Menlo, monospace; font-size: 16px; }
        figcaption span { color: #9a9a9a; }</style><h1>${id}</h1><p>${notes}</p><main>${tiles}</main>`, { waitUntil: 'load' });
    await page.evaluate(() => Promise.all([...document.images].map((img) => img.decode())));
    await page.screenshot({ path: file, fullPage: true });
    await page.close();
}

async function open(browser, id) {
    const page = await browser.newPage({ viewport: SIZE, deviceScaleFactor: 1 });
    page.on('pageerror', (error) => console.error(`film.html (${id}): ${error.message}`));
    page.on('console', (message) => { if (message.type() === 'error') console.error(`film.html (${id}): ${message.text()}`); });
    await page.goto(filmUrl(id), { waitUntil: 'load' });
    // film.html may still be importing (a --spec module): wait for its promise to exist.
    await page.waitForFunction(() => window.ready !== undefined);
    const duration = await page.evaluate(() => window.ready);
    return { page, duration };
}

async function frames(pages, from, to, file, crf = 8, preset = 'veryfast') {
    const total = Math.round(((to - from) / 1000) * FPS);
    const per = Math.ceil(total / pages.length);
    const parts = [];
    const started = Date.now();
    await Promise.all(pages.map((worker, k) => {
        const first = k * per;
        const last = Math.min(total, first + per);
        if (first >= last) return null;
        // Named after the output: two renders at once (another film, another worker) never share a part.
        const part = `${file}.part-${k}.mp4`;
        parts[k] = part;
        // JPEG at 95: several times faster to grab than PNG, and invisible after the CRF 30 web encode.
        // The JPEGs are full-range BT.601: converted to limited-range BT.709 and tagged (lib/encode.mjs).
        return ffmpeg(intermediateArgs({ fps: FPS, crf, preset, output: part }), async (stdin) => {
            for (let frame = first; frame < last; frame++) {
                await worker.evaluate((time) => window.seek(time), from + (frame * 1000) / FPS);
                const image = await worker.screenshot({ type: 'jpeg', quality: 95 });
                if (!stdin.write(image)) await new Promise((done) => stdin.once('drain', done));
            }
            stdin.end();
        });
    }));
    const list = `${file}.parts.txt`;
    writeFileSync(list, parts.filter(Boolean).map((part) => `file '${part}'\n`).join(''));
    await ffmpeg(['-f', 'concat', '-safe', '0', '-i', list, '-c', 'copy', file]);
    parts.filter(Boolean).forEach((part) => unlinkSync(part));
    unlinkSync(list);
    console.log(`${total} frames in ${Math.round((Date.now() - started) / 1000)} s`);
}

mkdirSync(OUT, { recursive: true });
// Capture a complete frame after every seek, including layers outside the last scene.
const browser = await chromium.launch({ args: ['--disable-gpu', '--disable-threaded-animation', '--run-all-compositor-stages-before-draw'] });
const which = argument('film') ?? 'docx-editor';
const ids = which === 'all' ? Object.keys(films) : [...new Set(which.split(','))];
const workers = Number(argument('workers') ?? 4);
// During a picture batch, capture the next film while one preceding encode
// finishes. Keep at most one encoder; its errors are checked before publishing
// another film, and every queued encode finishes before the process exits.
let encoding = Promise.resolve(null);
async function finishEncoding() {
    const error = await encoding;
    if (error) throw error;
}

try {
    if (process.argv.includes('--list')) {
        for (const id of Object.keys(films)) {
            let opened;
            try {
                opened = await open(browser, id);
            } catch (error) {
                console.warn(`FAIL ${id}: ${error.message.split('\n')[0]}`);
                continue;
            }
            const { page } = opened;
            const timeline = await page.evaluate(() => window.TIMELINE);
            console.log(`${id.padEnd(28)} page ${String(films[id].page ?? '-').padEnd(6)} ${(timeline.duration / 1000).toFixed(1)} s, ${timeline.lines.length} lines, ${timeline.lines.filter((l) => l.measured).length} recorded`);
            if (timeline.design) for (const problem of timeline.checks) console.warn(`${problem.estimated ? 'estimate' : 'FAIL'} ${id}: ${problem.check}: ${problem.message}`);
            // `cap`: the longest the film may run, start card and end hold included (skill films: 50 s).
            if (films[id].cap && timeline.duration / 1000 > films[id].cap) console.warn(`WARNING ${id}: ${(timeline.duration / 1000).toFixed(1)} s is over its ${films[id].cap} s cap`);
            await page.close();
        }
    }
    for (const id of process.argv.includes('--list') ? [] : ids) {
        const spec = films[id];
        if (!spec) throw new Error(`No film ${id}`);
        // A bulk render can recreate scripted tours only. Keep real editor recordings intact.
        const manifestPath = join(TARGET, id, 'film.json');
        if (which === 'all' && existsSync(manifestPath)
            && JSON.parse(readFileSync(manifestPath, 'utf8')).source === 'recording') {
            console.log(`${id}: keeping the recorded walkthrough`);
            continue;
        }
        if (REFRESH_AUDIO) {
            const target = join(TARGET, id);
            const takes = approvedTakes(spec.audio ?? id);
            // Match film.html's scene-to-film clock, including legacy title cards.
            const scenes = filmTimeline(spec, takes);
            const lead = leadOf(spec);
            const cut = {
                lead, content: scenes.duration, duration: lead + scenes.duration + tailOf(spec),
                lines: scenes.lines.map(line => ({ ...line, at: line.at + lead })),
            };
            const current = pictureRefreshSource(target, spec, cut, captions(spec, cut.lines, cut.duration));
            if (cut.lines.some(line => !line.measured || !existsSync(join(VOICE, spec.audio ?? id, line.file)))) {
                throw new Error(id + ': missing or stale takes');
            }
            const picture = join(OUT, id + '.mp4');
            await ffmpeg(['-i', join(target, current.mp4), '-map', '0:v:0', '-c:v', 'copy', '-an', picture]);
            const sound = spec.format === 2 ? designScore(id, spec, picture, cut) : await score(id, spec, picture, cut);
            if (!sound) throw new Error(id + ': no soundtrack');
            const hash = createHash('sha256').update(readFileSync(picture)).digest('hex').slice(0, 8);
            const mp4 = id + '-' + hash + '.mp4';
            const updated = { ...current, mp4, bytes: { ...current.bytes, mp4: statSync(picture).size } };
            renameSync(picture, join(target, mp4));
            writeFileSync(manifestPath, JSON.stringify(updated, null, 2) + '\n');
            if (current.mp4 !== mp4) unlinkSync(join(target, current.mp4));
            console.log(id + ': ' + mp4);
            continue;
        }
        let { page, duration } = await open(browser, id);
        const timeline = await page.evaluate(() => window.TIMELINE);
        if (timeline.design && !argument('stills') && !argument('range')) {
            await review(browser, page, id, timeline);
            const untaken = timeline.lines.filter((line) => !line.measured).length;
            if (!SILENT && !REVIEW_ONLY && untaken) throw new Error(`${id}: ${untaken} of ${timeline.lines.length} lines have no take; render a silent picture cut with --silent`);
            if (REVIEW_ONLY) {
                await page.close();
                continue;
            }
            // Review finishes at the credits. Seeking that page back to frame zero can
            // leave stale compositor tiles over the opening title in the encoded film.
            if (!argument('remix')) {
                await page.close();
                ({ page } = await open(browser, id));
            }
            if (SILENT) {
                // The silent picture cut for the planning thread: into the review folder, never into Fixtures.
                console.log(`${id}: ${(duration / 1000).toFixed(1)} s, silent picture cut`);
                const pages = [page, ...(await Promise.all(Array.from({ length: workers - 1 }, () => open(browser, id).then((o) => o.page))))];
                const master = join(OUT, `${id}-master.mp4`);
                await frames(pages, 0, duration, master);
                await Promise.all(pages.slice(1).map((p) => p.close()));
                const cut = join(REVIEWS, id, `${id}-silent.mp4`);
                await ffmpeg(webArgs({ input: master, crf: CRF, output: cut }));
                unlinkSync(master);
                console.log(`${id}: ${relative(LAB, cut)} ${(statSync(cut).size / 1024 / 1024).toFixed(2)} MB`);
                await page.close();
                continue;
            }
        } else if (SILENT || REVIEW_ONLY) {
            throw new Error(`${id}: --silent and --review are for films in the design of 2026-12-05 (--remake)`);
        }
        if (REFRESH_PICTURE) {
            const current = JSON.parse(readFileSync(join(TARGET, id, 'film.json'), 'utf8'));
            // The bulk caption clean-up (--film=all) leaves clean films alone; a film
            // named on its own is redrawn (new screenshots, same audio and captions).
            if (current.captions.burnedIn === false && argument('film') === 'all') {
                console.log(`${id}: already clean, keeping all existing assets`);
                await page.close();
                continue;
            }
            pictureRefreshSource(join(TARGET, id), spec, timeline, captions(spec, timeline.lines, timeline.duration));
            const problems = await page.evaluate(() => ({
                burnedCaptions: document.querySelectorAll('.subtitle').length,
                missingImages: [...document.images].filter((img) => img.src && !img.naturalWidth).map((img) => img.src),
            }));
            if (problems.burnedCaptions || problems.missingImages.length) throw new Error(`${id}: invalid picture: ${JSON.stringify(problems)}`);
            if (process.argv.includes('--check-picture')) {
                console.log(`${id}: picture refresh safe; images loaded; no baked captions`);
                await page.close();
                continue;
            }
        }
        const stills = argument('stills');
        const range = argument('range')?.split(',').map(Number);
        if (stills) {
            mkdirSync(STILLS, { recursive: true });
            const times = stills === 'scenes' ? timeline.scenes.map((scene) => Math.round(scene.start + (scene.end - scene.start) * 0.62)) : stills.split(',').map(Number);
            for (const t of times) {
                await page.evaluate((time) => window.seek(time), t);
                const file = join(STILLS, `${id}-${t}.png`);
                await page.screenshot({ path: file });
                console.log(file);
            }
        } else if (range) {
            const pages = [page, ...(await Promise.all(Array.from({ length: workers - 1 }, () => open(browser, id).then((o) => o.page))))];
            const file = join(OUT, `${id}-range.mp4`);
            await frames(pages, range[0], Math.min(range[1], duration), file, 23, 'veryfast');
            await Promise.all(pages.slice(1).map((p) => p.close()));
            console.log(file);
        } else if (process.argv.includes('--remix')) {
            const target = join(TARGET, id);
            const current = readdirSync(target).find((name) => new RegExp(`^${id}-[0-9a-f]{8}\\.mp4$`).test(name));
            if (!current) throw new Error(`No rendered ${id} to remix.`);
            const mp4 = join(OUT, `${id}.mp4`);
            await ffmpeg(['-i', join(target, current), '-map', '0:v', '-c:v', 'copy', '-an', mp4]);
            const poster = join(OUT, `${id}-poster.png`);
            writeFileSync(poster, await renderPoster(page, id, header(spec, duration), false, duration / 1000));
            await finish(id, spec, mp4, poster, timeline);
        } else {
            console.log(`${id}: ${(duration / 1000).toFixed(1)} s, ${timeline.lines.length} lines`);
            const pages = [page, ...(await Promise.all(Array.from({ length: workers - 1 }, () => open(browser, id).then((o) => o.page))))];
            const master = join(OUT, `${id}-master.mp4`);
            await frames(pages, 0, duration, master);
            await Promise.all(pages.slice(1).map((p) => p.close()));
            const mp4 = join(OUT, `${id}.mp4`);
            const poster = join(OUT, `${id}-poster.png`);
            if (!(REMAKE && REFRESH_PICTURE)) writeFileSync(poster, await renderPoster(page, id, header(spec, duration), false, duration / 1000));
            await finishEncoding();
            encoding = (async () => {
                await ffmpeg(webArgs({ input: master, crf: CRF, output: mp4 }));
                await finish(id, spec, mp4, poster, timeline);
                if (REFRESH_PICTURE) unlinkSync(master);
            })().then(() => null, (error) => error);
            if (!REFRESH_PICTURE) await finishEncoding();
        }
        await page.close();
    }
} finally {
    try {
        await finishEncoding();
    } finally {
        await browser.close();
        server.close();
        if (REFRESH_AUDIO) rmSync(OUT, { recursive: true, force: true });
    }
}
