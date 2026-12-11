import assert from 'node:assert/strict';
import test from 'node:test';
import {
    ANSWER, ANSWER_VIEW_HEIGHT, AREA, BAND, CLOSE, FilmSpecError, SAFE, TEXT, answerHeightProblem, answersOf, askMs, coverGeometry, labelProblems,
    placeChip, placeLabel, readabilityProblems, soundProblems, tailProblem, validateDesignSpec, verdict, withoutUnanswered,
} from '../../packages/site_package/Build/Film/lib/design.mjs';
import { leadOf, tailOf, timeline } from '../../packages/site_package/Build/Film/lib/timeline.mjs';
import { films } from '../../packages/site_package/Build/Film/films/index.mjs';
import { remakes } from '../../packages/site_package/Build/Film/films/remake/index.mjs';

const image = { image: 'stills/example.png', focus: 'left', textPx: 30 };
const spec = (overrides = {}) => ({
    format: 2,
    kind: 'skill',
    name: 'Example',
    maxSeconds: 75,
    scenes: [
        { type: 'opening', title: 'Example', audience: 'For developers.', clients: true, picture: image, say: 'One two three four five six.' },
        { type: 'askAnswer', chapter: 'First', ask: 'Fix it.', answer: image, focus: 'left', say: 'It is fixed now.' },
        { type: 'close', line: 'git clone x', address: 'example.org', say: 'Clone it.' },
    ],
    ...overrides,
});

test('a beat without a real answer cannot be built', () => {
    assert.throws(() => answersOf({ answer: null, pending: 'the run' }), (error) => error instanceof FilmSpecError && /no answer \(pending: the run\)/.test(error.message));
    assert.throws(() => answersOf({ answer: [] }), /no answer/);
    assert.throws(() => answersOf({ answer: { url: 'only a url' } }), /exactly one of image, clip or terminal/);
    assert.throws(() => answersOf({ answer: { terminal: { lines: [] } } }), /lines the run printed/);
    assert.throws(() => answersOf({ answer: [{ ...image, highlight: [0, 0, 1, 1] }, { ...image, highlight: [0, 0, 1, 1] }] }), /one per beat/);
    assert.equal(answersOf({ answer: image }).length, 1);
    const broken = spec();
    broken.scenes[1] = { ...broken.scenes[1], answer: null };
    assert.throws(() => validateDesignSpec(broken), /no answer/);
    assert.throws(() => timeline(broken, null), /no answer/);
});

test('review cuts can leave unanswered beats out, and say which', () => {
    const draft = spec();
    draft.scenes.splice(2, 0, { type: 'askAnswer', chapter: 'Later', ask: 'Do more.', answer: null, pending: 'run 2', say: 'More.' });
    const { spec: cut, skipped } = withoutUnanswered(draft);
    assert.equal(cut.scenes.length, 3);
    assert.deepEqual(skipped.map((beat) => [beat.chapter, beat.pending]), [['Later', 'run 2']]);
    validateDesignSpec(cut);
});

test('a specification names its cap, opening, close, audience and the evidence of every beat', () => {
    assert.throws(() => validateDesignSpec(spec({ maxSeconds: undefined })), /maxSeconds/);
    const noFocus = spec();
    noFocus.scenes[1] = { ...noFocus.scenes[1], focus: undefined, answer: { image: 'stills/example.png', textPx: 30 } };
    assert.throws(() => validateDesignSpec(noFocus), /where the evidence is/);
    const noAsk = spec();
    noAsk.scenes[1] = { ...noAsk.scenes[1], ask: undefined };
    assert.throws(() => validateDesignSpec(noAsk), /starts with what you ask/);
    assert.doesNotThrow(() => validateDesignSpec({ ...noAsk, kind: 'hub' }));
    const noAudience = spec();
    noAudience.scenes[0] = { ...noAudience.scenes[0], audience: '' };
    assert.throws(() => validateDesignSpec(noAudience), /audience/);
});

test('asks type at 36 characters a second, at most 1.2 s and 44 characters; longer asks are refused, not sped up', () => {
    assert.equal(askMs('x'.repeat(36)), 1000);
    assert.equal(askMs('x'.repeat(43)), 1194);
    assert.throws(() => askMs('x'.repeat(44)), /1222 ms/, '44 characters take 1.22 s: the two limits meet at 43');
    assert.throws(() => askMs('x'.repeat(45)), /Shorten the text/);
});

test('the timeline: no start card, voice at 0.3 s, answers hold 2.5 s and their voice plus 0.4 s', () => {
    const film = spec();
    assert.equal(leadOf(film), 0);
    assert.equal(tailOf(film), 0);
    assert.equal(leadOf(films.ai), 1500, 'old films keep their start card');
    const tl = timeline(film, null);
    const [opening, beat, close] = tl.scenes;
    assert.equal(tl.lines[0].at, 300);
    assert.ok(opening.end >= 2800 + 2500);
    assert.equal(beat.answerAt, beat.start + 200 + askMs('Fix it.') + 300);
    assert.ok(beat.end - beat.answerAt >= ANSWER.minHold);
    assert.ok(beat.end - beat.answerAt >= tl.lines[1].duration + ANSWER.voicePad);
    assert.ok(tl.lines[1].at >= beat.answerAt, 'the voice belongs to the answer');
    assert.ok(close.end - close.start <= CLOSE.maxMs);
    assert.equal(tl.duration - (tl.lines[2].at + tl.lines[2].duration), CLOSE.tail, 'the film ends 0.3 s after the last word');
    assert.deepEqual(tl.problems, []);
});

test('a close line longer than the close starts at a sentence boundary over the last beat', () => {
    const film = spec();
    film.scenes[2] = { ...film.scenes[2], say: 'Open source. Clone the skills, and help us improve them.' };
    const tl = timeline(film, null);
    const close = tl.scenes[2];
    assert.ok(close.voiceAt < close.start, 'the first sentence is said before the close');
    assert.ok(close.end - close.start <= CLOSE.maxMs);
    const word = tl.lines[2].words.find((w) => tl.lines[2].at + w.start === close.start);
    assert.equal(word?.word, 'Clone', 'the cut falls between two sentences');
    film.scenes[2] = { ...film.scenes[2], say: 'Download the lab, start it with DDEV, and try it on your laptop.' };
    const long = timeline(film, null);
    assert.deepEqual(long.problems.map((p) => [p.check, p.estimated]), [['close-length', true]]);
});

test('hub pictures hold at least 1.2 s each; pictures come up on their cue word', () => {
    const hub = spec({ kind: 'hub' });
    hub.scenes[1] = { type: 'askAnswer', chapter: 'Tools', focus: 'top', answer: [image, { ...image, cue: 'b' }, { ...image, cue: 'c' }], say: 'a b c' };
    const tl = timeline(hub, null);
    const parts = tl.scenes[1].parts;
    for (const part of parts) assert.ok(part.end - part.at >= ANSWER.partMin, `${part.at}–${part.end}`);
    assert.deepEqual(tl.problems, []);
});

test('the cap and the end hold fail when measured, warn when they rest on estimates', () => {
    const film = spec({ maxSeconds: 5 });
    const estimated = timeline(film, null);
    assert.deepEqual(estimated.problems.map((p) => [p.check, p.estimated]), [['max-seconds', true]]);
    const takes = timeline(film, null).lines.map((line) => ({ say: line.say, duration: line.duration, file: 'x.mp3', words: line.words }));
    const measured = timeline(film, { lines: takes });
    assert.deepEqual(verdict(measured.problems).failing.map((p) => p.check), ['max-seconds']);
    assert.equal(tailProblem(10000, 9700), null);
    assert.match(tailProblem(10000, 9500), /holds 500 ms/);
});

test('the label is one line in the top band, right-aligned, clear of the chip, at 36 px or more', () => {
    const size = { w: 900, h: 56 };
    const spot = placeLabel(size);
    assert.equal(spot.x + size.w, SAFE.right);
    assert.ok(spot.y >= BAND.top && spot.y + size.h <= BAND.top + BAND.height);
    const rect = { ...spot, ...size };
    assert.deepEqual(labelProblems({ rect, fontSizes: [36, 36] }), []);
    const chip = placeChip({ w: 600, h: 40 });
    assert.equal(chip.x, SAFE.left);
    assert.deepEqual(labelProblems({ rect, chip }), []);
    assert.match(labelProblems({ rect, chip: placeChip({ w: 1000, h: 40 }) }).join(), /overlaps the ask chip/);
    assert.match(labelProblems({ rect: { ...rect, y: 60 } }).join(), /leaves the top band/);
    assert.match(labelProblems({ rect, fontSizes: [36, 22] }).join(), /text at 22 px/);
});

test('three bands: the top 8 %, the answer band of 78 %, the caption area', () => {
    assert.equal(BAND.height, Math.round(0.08 * 1080));
    assert.equal(AREA.y, BAND.top + BAND.height);
    assert.equal(AREA.y + AREA.h, SAFE.captionTop);
    assert.ok(AREA.h >= 0.78 * 1080);
    assert.equal(AREA.x, SAFE.left);
    assert.equal(AREA.x + AREA.w, SAFE.right);
});

test('a screenshot fills the answer band with its evidence, never above 1:1, and its text must reach 24 px', () => {
    const capture = { width: 2880, height: 1800 };
    // A small crop is not enlarged: the scale stops at 1 and the surroundings fill the band.
    const close = coverGeometry(capture, [0.4, 0.4, 0.2, 0.1]);
    assert.equal(close.s, 1);
    assert.equal(close.vw, AREA.w);
    assert.equal(close.vh, AREA.h);
    // A wide crop is shown whole (its width decides), and the picture around it fills the band: no margins.
    const wide = coverGeometry(capture, [0, 0, 1, 0.3]);
    assert.ok(Math.abs(wide.s - AREA.w / capture.width) < 1e-9);
    assert.ok(Math.abs(wide.vh - AREA.h / wide.s) < 1e-9 && wide.vh >= 0.3 * 1800);
    assert.ok(wide.vw <= capture.width && wide.vh <= capture.height);
    assert.equal(wide.upscale, false);
    // A capture smaller than the band cannot fill it without enlarging.
    assert.equal(coverGeometry({ width: 1280, height: 720 }).upscale, true);
    assert.match(readabilityProblems({ textPx: 22 }, close).join(), /22\.0 px in the frame/);
    assert.deepEqual(readabilityProblems({ textPx: TEXT.minPx }, close), []);
    assert.match(readabilityProblems({ textPx: 30 }, wide).join(), /18\.0 px in the frame/);
    assert.match(readabilityProblems({}, coverGeometry({ width: 1280, height: 720 })).join(), /needs a closer capture/);
});

test('a screenshot states the size of its text, or that the voice points at no text', () => {
    const film = spec();
    film.scenes[1] = { ...film.scenes[1], answer: { image: 'stills/example.png' } };
    assert.throws(() => validateDesignSpec(film), /state textPx/);
    film.scenes[1].answer = { image: 'stills/example.png', evidence: 'visual' };
    assert.doesNotThrow(() => validateDesignSpec(film));
    film.scenes[1].answer = { terminal: { lines: ['ok'] } };
    assert.doesNotThrow(() => validateDesignSpec(film));
});

test('a picture still to be captured leaves the review cut; it cannot be built in a film', () => {
    const hub = spec({ kind: 'hub' });
    hub.scenes[1] = { type: 'askAnswer', chapter: 'Tools', focus: 'top', answer: [image, { pending: 'a closer capture', label: { head: 'Solr' } }], say: 'a b' };
    assert.throws(() => validateDesignSpec(hub), /pending \(a closer capture\)/);
    const { spec: cut, skipped } = withoutUnanswered(hub);
    assert.equal(cut.scenes[1].answer.length, 1);
    assert.deepEqual(skipped.map((s) => [s.picture, s.pending]), [['Solr', 'a closer capture']]);
    assert.equal(hub.scenes[1].answer.length, 2, 'the specification itself is not changed');
});

test('answers are at least 78 % of the frame high', () => {
    assert.ok(ANSWER_VIEW_HEIGHT >= 0.78 * 1080);
    assert.equal(answerHeightProblem(ANSWER_VIEW_HEIGHT), null);
    assert.match(answerHeightProblem(841), /77\.9 %/);
});

test('loudness and true peak are checked against -16 LUFS and -1.5 dBTP', () => {
    assert.deepEqual(soundProblems({ integrated: -16.2, truePeak: -1.6 }), []);
    assert.match(soundProblems({ integrated: -17, truePeak: -1.6 }).join(), /loudness/);
    assert.match(soundProblems({ integrated: -16, truePeak: -1.2 }).join(), /true peak/);
    assert.equal(soundProblems({ integrated: NaN, truePeak: -Infinity }).length, 1);
});

test('the remade films are valid format-2 specifications with real answers or a pending note', () => {
    for (const [id, film] of Object.entries(remakes)) {
        const { spec: cut, skipped } = withoutUnanswered(film);
        validateDesignSpec(cut, id);
        for (const beat of skipped) assert.ok(beat.pending, `${id}: a missing answer is named, not invented`);
        assert.ok(film.audio.startsWith('remake/'), `${id}: its narration does not replace the old film's`);
        if (film.newFilm) {
            // A new film has no predecessor: it must not share its id with an old film it would silently replace.
            assert.equal(films[id], undefined, `${id}: marked as a new film, but an old film has this id`);
        } else {
            assert.ok(films[id], `${id}: the old film stays registered until the remake replaces it (or mark it newFilm)`);
            assert.notEqual(films[id].format, 2);
        }
    }
});
