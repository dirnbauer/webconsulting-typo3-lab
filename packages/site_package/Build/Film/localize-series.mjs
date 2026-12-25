/** Build the four selectable tracks and site translation fragments for the approved short films. */
import assert from 'node:assert/strict';
import { readFileSync, writeFileSync, statSync } from 'node:fs';
import { join } from 'node:path';
import { FILM, argument } from './lib/capture.mjs';
import { timeline } from './lib/timeline.mjs';
import { captionCues, cueProblems, fits, width, wrapCaption } from './lib/captions.mjs';
import films from './films/remake/review.mjs';

const read = file => JSON.parse(readFileSync(file, 'utf8'));
const write = (file, data) => writeFileSync(file, JSON.stringify(data, null, 2) + '\n');
const resources = join(FILM, '../../Resources/Private');
const languages = ['de', 'hu', 'zh'];
const texts = Object.fromEntries(languages.map(lang => [lang, read(join(FILM, 'films/remake/review.' + lang + '.json'))]));
const check = process.argv.includes('--check');
const selected = argument('film')?.split(',') ?? Object.keys(films);
const titles = {
    newsletter: { de: 'Newsletter im Überblick', hu: 'A hírlevél bemutatása', zh: '新闻通讯概览' },
    home: { de: 'TYPO3 Lab im Überblick', hu: 'A TYPO3 Lab bemutatása', zh: 'TYPO3 实验室概览' },
    'docx-editor': { de: 'DOCX Editor im Überblick', hu: 'A DOCX Editor bemutatása', zh: 'DOCX Editor 概览' },
    'how-we-earn': { de: 'Wie wir mit freier Software Geld verdienen', hu: 'Hogyan keresünk pénzt szabad szoftverrel?', zh: '我们如何通过自由软件获得收入' },
    'typo3-v14-strategy': { de: 'Unsere Strategie für TYPO3 v14', hu: 'Stratégiánk a TYPO3 v14-hez', zh: '我们的 TYPO3 v14 战略' },
};
const memories = Object.fromEntries(languages.map(lang => [lang, {}]));
const clock = ms => new Date(Math.round(ms)).toISOString().slice(11, 23);
const escape = s => s.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
const paragraph = s => '<p>' + escape(s) + '</p>';

// Keep each translated sentence group within the measured English take. Balance long
// groups around punctuation, with separate rules for Chinese and Latin word breaks.
function split(text, lang) {
    if (fits(text)) return [text];
    const candidates = [];
    for (let i = 1; i < text.length; i++) {
        if (lang === 'zh' ? !/[\u4e00-\u9fff，。！？、]/u.test(text[i-1]) || /^[，。、！？”]/u.test(text[i]) : text[i] !== ' ') continue;
        const left = text.slice(0, i).trim(), right = text.slice(i).trim();
        if (!left || !right) continue;
        const bias = /[。！？.!?]$/u.test(left) ? 28 : /[，,]$/u.test(left) ? 15 : 0;
        candidates.push({ left, right, score: Math.abs(width(left)-width(right)) - bias });
    }
    const best = candidates.sort((a,b) => a.score-b.score)[0];
    assert(best, text);
    return [...split(best.left, lang), ...split(best.right, lang)];
}

function track(en, localized, lang) {
    return localized.flatMap((text, line) => {
        const original = en.filter(c => c.line === line);
        const first = original[0].start, last = original.at(-1).end;
        const parts = split(text, lang);
        const total = parts.reduce((sum, p) => sum + width(p), 0);
        let start = first, used = 0;
        return parts.map((part, i) => {
            used += width(part);
            const end = Math.min(last - 1000 * (parts.length - i - 1), Math.max(start + 1000, Math.round(first + (last-first)*used/total)));
            const cue = { start, end, text: part };
            start = end;
            return cue;
        });
    });
}

// Keep the editorial copy alongside its English key when regenerating caption tracks.
const introductions = Object.fromEntries(languages.map(lang => [
    lang, read(join(resources, 'Data/Translations/desiderio', lang + '.d', 'short-films.json')).strings,
]));

for (const id of selected) {
    const spec = films[id];
    const folder = join(resources, 'Fixtures/Films', id);
    const manifestFile = join(folder, 'film.json');
    const manifest = check ? null : read(manifestFile);
    const { lines, duration } = timeline(spec, check ? null : read(join(FILM, 'audio', spec.audio, 'narration.json')));
    const en = captionCues(lines, duration);
    const transcript = list => list.map((text, i) => '<p><strong>' + manifest.transcript[i].at + '</strong> ' + escape(text) + '</p>').join('');
    const english = lines.map(l => l.show);
    if (!check) {
        assert.equal(manifest.duration, duration/1000, id);
        assert.deepEqual(manifest.transcript.map(l => l.text), english, id);
        manifest.captionTracks = { en: manifest.vtt };
        if (id === 'home') manifest.header = 'Desiderio in 100 seconds';
        manifest.description ??= paragraph(english[0]);
    }
    for (const language of languages) {
        const local = texts[language][id];
        assert.equal(local.length, lines.length, id);
        const cues = track(en, local, language);
        assert.deepEqual(cueProblems(cues), [], id + ' ' + language);
        if (check) continue;
        const name = manifest.vtt.replace(/\.en\.vtt$/, '.' + language + '.vtt');
        const body = cues.map(({ start, end, text }, i) => (i+1) + '\n' + clock(start) + ' --> ' + clock(end) + '\n' + wrapCaption(text).join('\n') + '\n');
        writeFileSync(join(folder, name), 'WEBVTT - ' + manifest.title + ' (' + language + ')\n\n' + body.join('\n'));
        manifest.captionTracks[language] = name;
        const memory = memories[language];
        if (id === 'home') {
            memory[manifest.header] = { de: 'Desiderio in 100 Sekunden', hu: 'Desiderio 100 másodpercben', zh: '100 秒了解 Desiderio' }[language];
        }
        if (titles[id]) memory[manifest.title] = titles[id][language];
        memory[transcript(english)] = transcript(local);
        // Match the link-neutral keys used by TYPO3's TranslationMemory.
        const key = text => text.replace(/\{\{page:[^}]+\}\}|t3:\/\/[^"]+/g, 't3://');
        const source = Object.keys(introductions[language]).find(text => key(text) === key(manifest.description));
        if (!source && manifest.description.includes('{{page:')) throw new Error(id + ': missing translated links');
        memory[source ?? manifest.description] = introductions[language][source] ?? paragraph(local[0]);
        memory[manifest.alt] = local[0];
    }
    if (check) continue;
    manifest.captions.languages = Object.keys(manifest.captionTracks);
    manifest.bytes.captionTracks = Object.fromEntries(Object.entries(manifest.captionTracks).map(([lang, name]) => [lang, statSync(join(folder, name)).size]));
    write(manifestFile, manifest);
}
// A partial build merges its entries into the existing translation fragments.
if (!check) {
    for (const language of languages) {
        write(join(resources, 'Data/Translations/desiderio', language + '.d', 'short-films.json'), {
            language, source: 'en', site: 'desiderio', strings: argument('film') ? { ...introductions[language], ...memories[language] } : memories[language],
        });
    }
}
console.log(selected.length + ' films checked in English, German, Hungarian and Chinese.');
