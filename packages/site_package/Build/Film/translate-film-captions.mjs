#!/usr/bin/env node
/**
 * Build selectable captions and timestamped transcript translations from the
 * site's translation memories, after render-films.mjs has produced the film.
 * node translate-film-captions.mjs --film=visual-editor --languages=de,zh,hu
 * Fails before writing when a narration line has no translation.
 */
import {existsSync, readdirSync, readFileSync, writeFileSync, statSync} from 'node:fs';
import {dirname, resolve} from 'node:path';
import {fileURLToPath} from 'node:url';
import {fits, wrapCaption} from './lib/captions.mjs';

const arg = name => process.argv.find(value => value.startsWith(`--${name}=`))?.split('=').slice(1).join('=');
const id = arg('film');
const languages = (arg('languages') ?? 'de,zh,hu').split(',');
if (!id || !/^[a-z0-9-]+$/.test(id) || languages.some(language => !/^[a-z]{2}$/.test(language) || language === 'en')) {
    throw new Error('Provide a film id and two-letter target languages, for example --film=visual-editor --languages=de,zh,hu.');
}
const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const target = resolve(root, 'Resources/Private/Fixtures/Films', id);
const memoryRoot = resolve(root, 'Resources/Private/Data/Translations/desiderio');
const manifest = JSON.parse(readFileSync(resolve(target, 'film.json'), 'utf8'));
if (manifest.captions.burnedIn) throw new Error('Selectable translations require a render without burned-in captions.');
if (!manifest.vtt.endsWith('.en.vtt')) throw new Error('English captions must have the .en.vtt suffix.');
const english = readFileSync(resolve(target, manifest.vtt), 'utf8');
const blocks = english.trim().split(/\r?\n\r?\n/).slice(1).map(block => block.split(/\r?\n/));
// A film in the design of 2026-12-05 has several cues per line (film.json captions.cueLines): each cue is
// translated on its own, and a line's transcript is its cues' translations in order. Older films: one cue a line.
const cueLines = manifest.captions.cueLines ?? manifest.transcript.map((_, index) => index);
if (blocks.length !== cueLines.length) throw new Error('Caption cues and transcript do not match.');
const cueText = block => block.slice(2).join(' ');
for (const [index, line] of manifest.transcript.entries()) {
    const text = blocks.filter((_, cue) => cueLines[cue] === index).map(cueText).join(' ');
    if (text !== line.text) throw new Error(`Caption cues of line ${index + 1} differ from its transcript.`);
}
const split = Boolean(manifest.captions.cueLines);
const escape = text => text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;');
const transcript = texts => manifest.transcript.map((line, index) => `<p><strong>${escape(line.at)}</strong> ${escape(texts[index])}</p>`).join('');
const sourceTexts = manifest.transcript.map(line => line.text);
const sourceTranscript = transcript(sourceTexts);
const output = [];
for (const language of [...new Set(languages)]) {
    const path = resolve(memoryRoot, `${language}.json`);
    const raw = readFileSync(path, 'utf8');
    const memory = JSON.parse(raw);
    // Topic fragments in <language>.d/ count as memory too; a new transcript still goes to the main file.
    const fragments = resolve(memoryRoot, `${language}.d`);
    const known = {...memory.strings};
    for (const name of existsSync(fragments) ? readdirSync(fragments).filter(file => file.endsWith('.json')).sort() : []) {
        Object.assign(known, JSON.parse(readFileSync(resolve(fragments, name), 'utf8')).strings);
    }
    const lookup = source => {
        const translated = known[source];
        if (typeof translated !== 'string' || translated.trim() === '') throw new Error(`${language}: missing translation for ${source}`);
        return translated;
    };
    const cues = blocks.map(block => lookup(cueText(block)));
    const joiner = language === 'zh' ? '' : ' ';
    const texts = split
        ? sourceTexts.map((_, index) => cues.filter((_, cue) => cueLines[cue] === index).join(joiner))
        : sourceTexts.map(lookup);
    for (const [index, cue] of (split ? cues : []).entries()) {
        if (!fits(cue)) throw new Error(`${language}: cue ${index + 1} is longer than two lines of 42 characters: ${cue}`);
    }
    const translatedTranscript = transcript(texts);
    if (known[sourceTranscript] && known[sourceTranscript] !== translatedTranscript) {
        throw new Error(`${language}: transcript already has a different translation; reconcile the memory first.`);
    }
    const ending = raw.match(/\n[ \t]*}\s*\n}\s*$/);
    if (!ending) throw new Error(`${path}: unexpected memory layout.`);
    const updated = known[sourceTranscript] ? raw : raw.slice(0, ending.index)
        + `,\n  ${JSON.stringify(sourceTranscript)}: ${JSON.stringify(translatedTranscript)}` + ending[0];
    output.push({language, path, memory: updated, texts, cues});
}
// Keep line breaks readable without changing cue timing or narration speed.
// Chinese breaks between characters, but a Latin word or number (TYPO3, v14, 14.3) stays whole,
// no line starts with a space and closing punctuation never starts a line.
function wrap(text, language) {
    const cjk = language === 'zh';
    const width = cjk ? 24 : 48;
    const units = cjk ? (text.match(/[A-Za-z0-9][\w.\-/:+#@'’]*|\s+|./gu) ?? []) : text.split(/\s+/);
    const separator = cjk ? '' : ' ';
    const lines = [''];
    for (const unit of units) {
        const index = lines.length - 1;
        const space = cjk && /^\s+$/.test(unit);
        if (space && lines[index] === '') continue;
        const candidate = lines[index] ? lines[index] + separator + unit : unit;
        const closing = cjk && /^[，。、；：！？）」』”’》]$/.test(unit);
        if (candidate.length > width && lines[index] && !closing) lines.push(space ? '' : unit);
        else lines[index] = candidate;
    }
    return lines.map((line) => line.trimEnd()).filter((line) => line !== '').join('\n');
}
const tracks = {en: manifest.vtt};
for (const item of [{language: 'en', texts: sourceTexts, cues: blocks.map(cueText)}, ...output]) {
    const name = manifest.vtt.replace(/\.en\.vtt$/, `.${item.language}.vtt`);
    const cues = blocks.map((block, index) => `${block[0]}\n${block[1]}\n${split ? wrapCaption(item.cues[index]).join('\n') : wrap(item.texts[index], item.language)}\n`);
    writeFileSync(resolve(target, name), `WEBVTT - ${manifest.title} (${item.language})\n\n${cues.join('\n')}`);
    tracks[item.language] = name;
}
for (const item of output) writeFileSync(item.path, item.memory);
manifest.captionTracks = tracks;
manifest.captions.languages = Object.keys(tracks);
manifest.bytes.vtt = statSync(resolve(target, manifest.vtt)).size;
manifest.bytes.captionTracks = Object.fromEntries(Object.entries(tracks).map(([language, name]) => [language, statSync(resolve(target, name)).size]));
writeFileSync(resolve(target, 'film.json'), JSON.stringify(manifest, null, 2) + '\n');
console.log(`${id}: ${Object.keys(tracks).join(', ')} captions and translated transcripts, ${blocks.length} cues each.`);
