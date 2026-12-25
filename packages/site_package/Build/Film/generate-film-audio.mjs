#!/usr/bin/env node
/**
 * Narration for the overview films, through fal.ai (ElevenLabs text to speech). The music is not made here:
 * lib/music.mjs synthesises every bed from the repository alone (render-films.mjs calls it).
 *
 *   FAL_KEY=… node generate-film-audio.mjs --film=docx-editor --voice   # lines whose text changed
 *   FAL_KEY=… node generate-film-audio.mjs --film=all --voice
 *   FAL_KEY=… node generate-film-audio.mjs --film=docx-editor --voice --line=4 --force
 *   node generate-film-audio.mjs --film=all --check                      # what Whisper heard, where it differs
 *   node generate-film-audio.mjs --film=all --trim                       # where a take ends on a fragment, no API
 *
 * The lines come from the film specs (films/*.mjs) through lib/timeline.mjs:
 * `show` is the caption, `say` what the voice reads. Each line is a separate
 * take with word timestamps; Whisper transcribes it back (`heard`), so a
 * misread product name shows without listening. The takes stay in the film
 * cache (<cache>/audio/<id>/); audio/<id>/narration.json keeps the text,
 * lengths and word times, which film.html times the film by.
 *
 * The voice is an ElevenLabs library voice and imitates nobody.
 *
 * A take can end on a stray fragment: given the next line as context, the
 * voice starts that line's first sound ("s", "f") after a pause and the take
 * stops in the middle of it, which the film plays as a short hiss that
 * breaks off after the sentence. Every take is checked: when it ends that
 * way, narration.json gets `end`, where its speech ends, and the mix uses the
 * take up to there. `duration` stays the take's length, so the film's timing
 * and captions do not move.
 */

import { execFileSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, renameSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { CACHE, FILM, argument } from './lib/capture.mjs';
import { linesOf, timeline } from './lib/timeline.mjs';
import { films as registry } from './films/index.mjs';
import { remakes } from './films/remake/index.mjs';

const KEY = process.env.FAL_KEY;
const VOICE = 'George';
/** Unhurried, close and calm: the voice of the templates and Desiderio films. */
const DELIVERY = { stability: 0.62, similarity_boost: 0.78, style: 0.18, speed: 0.9 };
const TAKES = join(CACHE, 'audio');
const has = (name) => process.argv.includes(`--${name}`);
// --remake: the films of the design of 2026-12-05 (films/remake/); their narration lives under audio/remake/<id>/.
const films = has('remake') ? remakes : registry;
/** Where a film's narration and takes live: its `audio` key (remakes: 'remake/<id>'), else its id. */
const audioKey = (id) => films[id]?.audio ?? id;

function requireKey() {
    if (!KEY) {
        console.error('FAL_KEY is not set.');
        process.exit(1);
    }
}

async function fal(endpoint, input) {
    const response = await fetch(`https://fal.run/${endpoint}`, {
        method: 'POST',
        headers: { Authorization: `Key ${KEY}`, 'Content-Type': 'application/json' },
        body: JSON.stringify(input),
    });
    if (!response.ok) throw new Error(`${endpoint}: ${response.status} ${(await response.text()).slice(0, 300)}`);
    return response.json();
}

async function download(url, file) {
    const response = await fetch(url);
    if (!response.ok) throw new Error(`download ${url}: ${response.status}`);
    writeFileSync(file, Buffer.from(await response.arrayBuffer()));
}

const seconds = (file) => Number(execFileSync('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', file]).toString().trim());

/**
 * Where a take's speech ends when the take ends on a stray fragment, in ms,
 * or null. The take is read as 10 ms windows; sound is anything above
 * -60 dBFS, and pauses shorter than 120 ms belong to the word. A fragment is
 * a last stretch of sound shorter than 250 ms after a pause of 150 ms or
 * more: the speech ends 80 ms after the stretch before it. (The same check
 * as Desiderio's Build/Scripts/generate-film-audio.mjs.)
 */
function speechEnd(file) {
    const raw = execFileSync('ffmpeg', ['-v', 'error', '-i', file, '-f', 'f32le', '-ac', '1', '-ar', '44100', '-'], { maxBuffer: 1 << 28 });
    const samples = new Float32Array(raw.buffer, raw.byteOffset, raw.byteLength / 4);
    const step = 441;
    const sounding = [];
    for (let i = 0; i + step <= samples.length; i += step) {
        let sum = 0;
        for (let k = i; k < i + step; k++) sum += samples[k] * samples[k];
        sounding.push(10 * Math.log10(sum / step + 1e-18) > -60);
    }
    const stretches = [];
    sounding.forEach((on, i) => {
        const last = stretches[stretches.length - 1];
        if (!on) return;
        if (last && i - last[1] < 12) last[1] = i + 1;
        else stretches.push([i, i + 1]);
    });
    if (stretches.length < 2) return null;
    const [before, tail] = stretches.slice(-2);
    return tail[1] - tail[0] < 25 && tail[0] - before[1] >= 15 ? (before[1] + 8) * 10 : null;
}

/** Records `end` for every take of a film that ends on a fragment; touches nothing else. */
function trim(id) {
    const narration = readNarration(id);
    if (!narration) return console.log(`${id}: no narration`);
    for (const line of narration.lines) {
        delete line.end;
        if (!line.file || !line.duration || !existsSync(join(TAKES, audioKey(id), line.file))) continue;
        const end = speechEnd(join(TAKES, audioKey(id), line.file));
        if (end) {
            line.end = end;
            console.log(`${id} ${line.file}: speech to ${end} of ${line.duration} ms, then a fragment`);
        }
    }
    writeFileSync(narrationFile(id), JSON.stringify(narration, null, 2) + '\n');
}

/** ElevenLabs character alignment → [{word, start, end}] in ms from the line's start. */
function words(timestamps) {
    const out = [];
    for (const chunk of Array.isArray(timestamps) ? timestamps : [timestamps].filter(Boolean)) {
        const characters = chunk.characters ?? [];
        let current = null;
        characters.forEach((character, i) => {
            const start = Math.round((chunk.character_start_times_seconds?.[i] ?? 0) * 1000);
            const end = Math.round((chunk.character_end_times_seconds?.[i] ?? 0) * 1000);
            if (/\s/.test(character)) {
                if (current) out.push(current);
                current = null;
                return;
            }
            if (!current) current = { word: '', start, end };
            current.word += character;
            current.end = end;
        });
        if (current) out.push(current);
    }
    return out;
}

const narrationFile = (id) => join(FILM, 'audio', audioKey(id), 'narration.json');
function readNarration(id) {
    return existsSync(narrationFile(id)) ? JSON.parse(readFileSync(narrationFile(id), 'utf8')) : null;
}

async function voice(id) {
    const spec = films[id];
    const lines = linesOf(spec);
    const before = readNarration(id)?.lines ?? [];
    const only = argument('line') ? Number(argument('line')) : null;
    const dir = join(TAKES, audioKey(id));
    mkdirSync(dir, { recursive: true });
    // Scene insertion can overwrite a take before its new position is reached.
    // Keep the old audio in memory while renumbering the new sequence.
    const retainedAudio = new Map(before.filter((take) => existsSync(join(dir, take.file)))
        .map((take) => [take.file, readFileSync(join(dir, take.file))]));
    mkdirSync(join(FILM, 'audio', audioKey(id)), { recursive: true });
    const out = [];
    // Checkpoint each paid take so an interrupted batch can resume without buying it twice.
    function save() {
        const path = narrationFile(id);
        const pending = before.filter(take => !out.some(t => t.file === take.file));
        writeFileSync(path + '.tmp', JSON.stringify({ voice: VOICE, delivery: DELIVERY, lines: [...out, ...pending] }, null, 2) + '\n');
        renameSync(path + '.tmp', path);
    }
    let made = 0;
    for (const [index, line] of lines.entries()) {
        const file = `voice-${String(index + 1).padStart(2, '0')}.mp3`;
        const kept = before.find((take) => take.say === line.say && retainedAudio.has(take.file));
        const wanted = only ? only === index + 1 : true;
        if (kept && !(has('force') && wanted)) {
            if (kept.file !== file) writeFileSync(join(dir, file), retainedAudio.get(kept.file));
            out.push({ ...kept, show: line.show, file });
            continue;
        }
        if (!wanted) {
            out.push({ say: null, show: line.show, file, duration: 0, words: [], heard: '(not recorded)' });
            continue;
        }
        const result = await fal('fal-ai/elevenlabs/tts/multilingual-v2', {
            text: line.say,
            voice: VOICE,
            ...DELIVERY,
            language_code: 'en',
            timestamps: true,
            previous_text: lines[index - 1]?.say ?? null,
            next_text: lines[index + 1]?.say ?? null,
        });
        await download(result.audio.url, join(dir, file));
        const duration = Math.round(seconds(join(dir, file)) * 1000);
        const end = speechEnd(join(dir, file));
        let heard = '';
        try {
            heard = (await fal('fal-ai/whisper', { audio_url: result.audio.url, task: 'transcribe', language: 'en', chunk_level: 'none' })).text?.trim() ?? '';
        } catch (error) {
            heard = `(no transcript: ${error.message.slice(0, 80)})`;
        }
        out.push({ say: line.say, show: line.show, file, duration, ...(end ? { end } : {}), words: words(result.timestamps), heard });
        save();
        made++;
        console.log(`${id} ${file} ${duration} ms  ${line.say}\n${' '.repeat(id.length)}   heard: ${heard}`);
    }
    writeFileSync(narrationFile(id), JSON.stringify({ voice: VOICE, delivery: DELIVERY, lines: out }, null, 2) + '\n');
    const tl = timeline(spec, { lines: out });
    console.log(`${id}: ${made} new takes, ${lines.length} lines, film ${(tl.duration / 1000).toFixed(1)} s`);
}

/** Words Whisper heard differently from the script (case and punctuation aside). */
function check(id) {
    const narration = readNarration(id);
    if (!narration) return console.log(`${id}: no narration`);
    const plain = (text) => text.toLowerCase().replace(/[^a-z0-9 ]+/g, ' ').replace(/\s+/g, ' ').trim();
    for (const [i, line] of narration.lines.entries()) {
        if (line.heard && plain(line.heard) !== plain(line.say)) console.log(`${id} ${i + 1}: said  ${line.say}\n${' '.repeat(id.length)}    heard ${line.heard}`);
    }
}

const which = argument('film');
const ids = which === 'all' ? Object.keys(films) : which ? which.split(',') : [];

if (has('voice')) {
    const existing = ids.filter(id => readNarration(id)?.voice?.startsWith('Kokoro '));
    if (existing.length) {
        throw new Error('Use narrate-kokoro.py to refresh the homepage narration for ' + existing.join(', '));
    }
    requireKey();
    for (const id of ids) await voice(id);
}
if (has('check')) for (const id of ids) check(id);
if (has('trim')) for (const id of ids) trim(id);
