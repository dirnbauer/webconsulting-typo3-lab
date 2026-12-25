/**
 * Build a local screening room for the unvoiced December cuts. This reads the
 * same timeline as --silent. Never seed this output as a finished film.
 */
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { internal } from './lib/capture.mjs';
import { captionCues, cueProblems, wrapCaption } from './lib/captions.mjs';
import { validateDesignSpec } from './lib/design.mjs';
import { timeline } from './lib/timeline.mjs';
import films from './films/remake/review.mjs';
import translations from './films/remake/review.de.json' with { type: 'json' };

const checkOnly = process.argv.includes('--check');
const root = checkOnly ? null : internal('film/reviews');
const clock = ms => new Date(Math.round(ms)).toISOString().slice(11, 23);
const playlist = [];
const script = ['# Sprechertexte und deutsche Untertitel', '', 'Stumme Schnittfassung. Zeiten ohne vorliegende Sprachaufnahme sind geschätzt.', ''];
assert.deepEqual(Object.keys(films).sort(), Object.keys(translations).sort());

for (const id of Object.keys(translations)) {
    const spec = films[id];
    validateDesignSpec(spec, id);
    const audio = new URL('./audio/' + spec.audio + '/narration.json', import.meta.url);
    const { lines, problems, duration } = timeline(spec, existsSync(audio) ? JSON.parse(readFileSync(audio)) : null);
    assert.deepEqual(problems, [], id);
    assert.equal(lines.length, translations[id].length, id);
    const title = spec.scenes[0].title;
    const tracks = {};
    script.push('## ' + spec.name, '', title, '');
    for (const lang of ['en', 'de']) {
        const translated = lines.map((line, i) => {
            if (lang === 'en') return line;
            const show = translations[id][i];
            // Only estimated review timing. Do not mix German words with English word offsets.
            const tokens = show.split(/\s+/);
            const at = n => Math.round(n * line.duration / tokens.length);
            const words = tokens.map((word, j) => ({ word, start: at(j), end: at(j + 1) }));
            return { ...line, show, words };
        });
        const cues = captionCues(translated, duration);
        assert.deepEqual(cueProblems(cues), [], id + ' ' + lang);
        tracks[lang] = cues.map(({ start, end, text }) => [start, end, wrapCaption(text).join('\n')]);
    }
    if (checkOnly) continue;
    const dir = join(root, id);
    const checks = JSON.parse(readFileSync(join(dir, 'checks.json'), 'utf8'));
    assert.equal(checks.duration, duration, id + ' needs a fresh render');
    for (const field of ['skipped', 'failing', 'estimated']) assert.deepEqual(checks[field], [], id);
    const mp4 = id + '-silent.mp4';
    const seconds = Number(execFileSync('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', mp4], { cwd: dir }));
    assert(Math.abs(seconds * 1000 - duration) < 70, id + ' picture and text differ');
    for (const [lang, cues] of Object.entries(tracks)) {
        const body = cues.map(([a, b, text]) => clock(a) + ' --> ' + clock(b) + '\n' + text + '\n').join('\n');
        writeFileSync(join(dir, id + '.' + lang + '.vtt'), 'WEBVTT\n\n' + body);
    }
    // Keep a separate download with switchable subtitles. Never re-encode the picture.
    execFileSync('ffmpeg', ['-v', 'error', '-y', '-i', mp4, '-i', id + '.de.vtt', '-i', id + '.en.vtt',
        '-map', '0:v', '-map', '1:s', '-map', '2:s', '-c:v', 'copy', '-c:s', 'mov_text',
        '-metadata:s:s:0', 'language=deu', '-metadata:s:s:1', 'language=eng', '-disposition:s:0', 'default',
        '-movflags', '+faststart', id + '-review.mp4'], { cwd: dir });
    const chapters = lines.map((line, i) => {
        script.push('**' + clock(line.at).slice(3, 8) + '** ' + line.show, '', translations[id][i], '');
        const scene = spec.scenes[line.scene];
        return [line.at, scene.ask ?? scene.chapter ?? (i ? 'Abschluss' : 'Einstieg')];
    });
    playlist.push({ id, title, name: spec.name, duration, tracks, chapters });
}
console.log(Object.keys(films).length + ' film specifications and both subtitle tracks checked.');
if (!checkOnly) {
    const template = readFileSync(new URL('./review.html', import.meta.url), 'utf8');
    writeFileSync(join(root, 'index.html'), template.replace('/*PLAYLIST*/[]', () => JSON.stringify(playlist).replaceAll('<', '\\u003c')));
    writeFileSync(join(root, 'SPRECHERTEXTE.md'), script.join('\n'));
}
