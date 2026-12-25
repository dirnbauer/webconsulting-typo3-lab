import assert from 'node:assert/strict';
import test from 'node:test';
import { CUES, alignWords, captionCues, cueProblems, fits, wrapCaption } from '../../packages/site_package/Build/Film/lib/captions.mjs';

/** A take's words at a steady pace, as narration.json has them (ms relative to the take). */
const take = (say, at, step = 400) => ({
    at,
    duration: say.split(/\s+/).length * step,
    words: say.split(/\s+/).map((word, i) => ({ word, start: i * step, end: i * step + step - 60 })),
});

test('a caption wraps into even lines of at most 42 characters', () => {
    const lines = wrapCaption('The scan runs Playwright and axe-core on real pages and checks every template.');
    assert.equal(lines.length, 2);
    assert.ok(lines.every((line) => line.length <= CUES.lineChars));
    assert.ok(Math.abs(lines[0].length - lines[1].length) < 12, lines.join(' / '));
    assert.deepEqual(wrapCaption('Open source: clone the skills.'), ['Open source: clone the skills.']);
    assert.equal(fits('x '.repeat(43).trim()), false);
    // Chinese counts two columns a character and keeps a Latin word whole.
    const zh = wrapCaption('扫描在真实页面上运行 Playwright 和 axe-core，并按文件和行号检查每个模板。');
    assert.ok(zh.length <= 2 && zh.every((line) => !line.startsWith('，') && !line.startsWith('。')), zh.join(' / '));
    assert.ok(zh.join('').includes('axe-core'));
});

test('shown words are aligned with spoken words that differ', () => {
    const map = alignWords('WCAG 2.2 AA, traced to the source.'.split(' '), 'W C A G 2.2 AA, traced to the source.'.split(' '));
    assert.deepEqual(map[0], [0, 3]);
    assert.deepEqual(map[1], [4, 4]);
    const typo3 = alignWords('set that up in TYPO3 version 14.'.split(' '), 'set that up in typo three version 14.'.split(' '));
    assert.deepEqual(typo3[4], [4, 5]);
    assert.deepEqual(typo3[5], [6, 6]);
});

test('a long line is split at its punctuation into cues that fit, last at least a second and follow the words', () => {
    const show = 'New content types, imported records and translations, and not one broken relation: four skills for the data side of TYPO3 version 14.';
    const say = show.replace('TYPO3', 'typo three');
    const line = { show, ...take(say, 300) };
    const cues = captionCues([line, { show: 'Open source.', ...take('Open source.', line.at + line.duration + 1500) }], 60000);
    assert.deepEqual(cueProblems(cues), []);
    assert.ok(cues.length >= 3, cues.map((cue) => cue.text).join(' | '));
    assert.equal(cues.filter((cue) => cue.line === 0).map((cue) => cue.text).join(' '), show);
    assert.ok(cues.every((cue) => fits(cue.text) && cue.end - cue.start >= CUES.minMs));
    assert.ok(cues[0].text.endsWith(',') || cues[0].text.endsWith(':'), cues[0].text);
    // "TYPO3" is shown while "typo three" is spoken.
    const last = cues.filter((cue) => cue.line === 0).at(-1);
    assert.ok(last.text.includes('TYPO3') && last.start <= last.words[0] && last.end >= last.words[1]);
    assert.equal(cues[0].start, 300 - CUES.lead);
});

test('a short line stays one cue; cues never overlap', () => {
    const a = { show: 'Content is prepared.', ...take('Content is prepared.', 300) };
    const b = { show: 'Open source.', ...take('Open source.', a.at + a.duration + 100) };
    const cues = captionCues([a, b], 5000);
    assert.equal(cues.length, 2);
    assert.ok(cues[0].end <= cues[1].start);
    assert.deepEqual(cueProblems([{ text: 'x', start: 0, end: 500 }]), ['cue 1 ("x"): 500 ms, under 1000 ms']);
});

test('a split that is only wanted never leaves a fragment', () => {
    const show = 'For your own search: Apache Solr, from indexing and facets to finding why a queue is stuck.';
    const cues = captionCues([{ show, ...take(show, 300) }], 60000);
    assert.deepEqual(cues.map((cue) => cue.text), ['For your own search:', 'Apache Solr, from indexing and facets to finding why a queue is stuck.']);
    assert.deepEqual(cueProblems(cues), []);
});

test('a split without punctuation never falls inside a name', () => {
    const show = "Recipes and measurements by people like Mia's AI Lab make the bigger models runnable. Thank you, Mia.";
    const cues = captionCues([{ show, ...take(show, 300) }], 60000);
    assert.equal(cues.map((cue) => cue.text).join(' '), show);
    assert.ok(cues.every((cue) => !/(Mia's|AI)$/.test(cue.text)), cues.map((cue) => cue.text).join(' | '));
    assert.deepEqual(cueProblems(cues), []);
});

test('two adjacent phonetic names stay in their own sentences', () => {
    const map = alignWords('from shadcn/ui. Innesto imports'.split(' '), 'from Shad C N. In nesto imports'.split(' '));
    assert.deepEqual(map, [[0, 0], [1, 3], [4, 5], [6, 6]]);
});
