/**
 * The film design of 2026-12-05 (docs/plans/2026-12-05-film-remake.md, section 6), as numbers and checks.
 *
 * A film in this design says `format: 2` and has three kinds of scene, built by film.html:
 *
 *   opening     frame 0 is the film's strongest real picture, full frame, under a 55 % veil; the title
 *               bottom left (96 px, at most two lines), one audience line, on skill films the clients line.
 *               The voice starts at 0.3 s, the title is gone by 2.8 s, the picture stays as the first beat.
 *   askAnswer   the ask types into the top band (34 px mono, 36 characters a second, at most 1.2 s and 44
 *               characters), holds 0.3 s and shrinks to a chip; the label stands right in the same band. The
 *               answer (real pictures, clips or terminal outputs) fills the answer band (78 % of the frame
 *               height, the safe width) with the rectangle that holds its evidence, never above 1:1 of the
 *               capture, and the text the voice points at is at least 24 px tall; it holds at least 2.5 s
 *               and as long as its voice plus 0.4 s. Hub films leave the ask out. No answer: the builder throws.
 *
 * The frame in three bands (plan section 6, "Frame layout"): top 8 % (86 px) ask chip and label, then the
 * answer band (843 px), then the caption area (bottom 14 %).
 *   close       at most 4 s: the install or clone line types in the centre, the address under it; the film
 *               ends 0.3 s after the last word.
 *
 * Everything here is pure (no DOM, no ffmpeg), so lib/timeline.mjs, film.html, render-films.mjs and
 * Tests/JavaScript/FilmDesign.test.mjs share one definition.
 */

export const FRAME = { width: 1920, height: 1080 };
/** Safe area: 5 % on every side; the bottom 14 % is the caption area (no label, no evidence). */
export const SAFE = { left: 96, top: 54, right: 1824, bottom: 1026, captionTop: 929 };
export const ASK = { at: 200, cps: 36, maxMs: 1200, maxChars: 44, hold: 300, shrink: 300, px: 34, chipPx: 24 };
/** The three bands: the top band (ask chip, label), the answer band, the caption area. */
export const BAND = { top: 0, height: 86 };
export const AREA = { x: 96, y: 86, w: 1728, h: 843 };
/** Readable text (plan section 6, "Pictures are read"): the text the voice points at, in the frame. */
export const TEXT = { minPx: 24, terminalMinPx: 30, terminalMaxPx: 52 };
/**
 * In a terminal the command is the quiet part and the result the loud part (plan section 6, "What a person
 * would look at"): a command (the prompt, and every line that starts with "$ ") is set at 24 px, dimmed; a
 * command longer than two lines shows its first line and an ellipsis line (the whole command stays in the
 * transcript). The result is set from 52 px down to 30 px as before.
 */
export const COMMAND = { px: 24, maxLines: 2 };
/** The montage's dissolve: the next picture starts 360 ms before its time and is complete 160 ms after. */
export const DISSOLVE = { lead: 360, tail: 160 };
export const OPENING = { voiceAt: 300, titleIn: 300, titleGone: 2800, veil: 0.55, blur: 8, sharpen: 400, minFirstBeat: 2500, titlePx: 96, audiencePx: 36, clientsPx: 28 };
export const ANSWER = { minShare: 0.78, minHold: 2500, voicePad: 400, partMin: 1200, push: 1.03 };
export const LABEL = { minPx: 36, leavesAfter: 2200 };
export const CLOSE = { maxMs: 4000, minMs: 1500, tail: 300, fade: 200, typeAt: 200, linePx: 40 };
export const SOUND = { integrated: -16, tolerance: 0.5, truePeak: -1.5, music: -22, duck: 12, attack: 250, release: 400 };
export const CLIENTS = 'Claude Code · Codex · Cursor · Gemini';
/** Pause between two lines of one scene (as in lib/timeline.mjs). */
export const GAP = 380;

/** The height of an answer's picture: the smallest whole pixel count that is 78 % of the frame. */
export const ANSWER_VIEW_HEIGHT = AREA.h;

/** A structural fault of a film specification: the film cannot be built. */
export class FilmSpecError extends Error {
    constructor(message) {
        super(message);
        this.name = 'FilmSpecError';
    }
}

/** How long an ask types (ms). Longer asks are shortened in the text, never sped up. */
export function askMs(text) {
    const chars = [...String(text ?? '')].length;
    const ms = Math.round((chars * 1000) / ASK.cps);
    if (chars > ASK.maxChars || ms > ASK.maxMs) {
        throw new FilmSpecError(`ask "${text}" has ${chars} characters and takes ${ms} ms to type at ${ASK.cps} characters a second; `
            + `at most ${ASK.maxChars} characters and ${ASK.maxMs} ms (${Math.floor((ASK.maxMs * ASK.cps) / 1000)} characters). Shorten the text.`);
    }
    return ms;
}

const KINDS = ['image', 'clip', 'terminal'];

/**
 * The answer parts of a beat, as an array. Throws when a beat has no real answer: an answer is an image
 * (a still from the footage cache or a screenshot in the lab), a clip (recorded footage) or a terminal
 * with the lines a real run printed. A `pending` note does not count.
 */
export function answersOf(scene, where = 'beat') {
    const list = scene.answer == null ? [] : Array.isArray(scene.answer) ? scene.answer : [scene.answer];
    if (!list.length) {
        throw new FilmSpecError(`${where}: no answer${scene.pending ? ` (pending: ${scene.pending})` : ''}. A beat without a real result `
            + 'cannot be built; record the run, or cut the beat.');
    }
    list.forEach((part, i) => {
        if (part?.pending) throw new FilmSpecError(`${where}, answer ${i + 1}: pending (${part.pending}); it cannot be built until it is captured`);
        const kinds = KINDS.filter((kind) => part?.[kind] != null);
        if (kinds.length !== 1) throw new FilmSpecError(`${where}, answer ${i + 1}: needs exactly one of image, clip or terminal`);
        if (part.terminal && !(Array.isArray(part.terminal.lines) && part.terminal.lines.length)) {
            throw new FilmSpecError(`${where}, answer ${i + 1}: a terminal answer needs the lines the run printed`);
        }
    });
    const highlights = list.filter((part) => part.highlight != null).length + (scene.highlight != null ? 1 : 0);
    if (highlights > 1) throw new FilmSpecError(`${where}: ${highlights} highlights; one per beat at most`);
    return list;
}

/** Drops the beats that have no answer yet (render-films.mjs --skip-unanswered, silent review cuts only). */
export function withoutUnanswered(spec) {
    const skipped = [];
    const scenes = spec.scenes.map((scene) => ({ ...scene })).filter((scene, index) => {
        if (scene.type !== 'askAnswer') return true;
        const list = scene.answer == null ? [] : Array.isArray(scene.answer) ? scene.answer : [scene.answer];
        const ready = list.filter((part) => !part.pending);
        // A picture still to be captured leaves the beat; the beat stays when another picture is ready.
        list.filter((part) => part.pending).forEach((part) => skipped.push({ index, chapter: scene.chapter ?? null, picture: part.label?.head ?? part.image ?? part.clip ?? null, pending: part.pending }));
        if (ready.length) {
            if (ready.length < list.length) scene.answer = Array.isArray(scene.answer) ? ready : ready[0];
            return true;
        }
        if (!list.length) skipped.push({ index, chapter: scene.chapter ?? null, ask: scene.ask ?? null, pending: scene.pending ?? null, say: scene.say ?? null });
        return false;
    });
    return { spec: { ...spec, scenes }, skipped };
}

/** Checks a format-2 specification before anything is built. Throws FilmSpecError. */
export function validateDesignSpec(spec, id = spec.name ?? 'film') {
    if (spec.format !== 2) throw new FilmSpecError(`${id}: not a format-2 film`);
    if (!(spec.maxSeconds > 0)) throw new FilmSpecError(`${id}: maxSeconds is required (R4)`);
    const scenes = spec.scenes ?? [];
    if (scenes[0]?.type !== 'opening') throw new FilmSpecError(`${id}: the first scene must be the opening (R1)`);
    if (scenes.at(-1)?.type !== 'close') throw new FilmSpecError(`${id}: the last scene must be the close (R6)`);
    if (scenes.filter((scene) => scene.type === 'opening').length !== 1 || scenes.filter((scene) => scene.type === 'close').length !== 1) {
        throw new FilmSpecError(`${id}: exactly one opening and one close`);
    }
    const opening = scenes[0];
    if (!opening.title) throw new FilmSpecError(`${id}: the opening needs a title`);
    if (!opening.audience) throw new FilmSpecError(`${id}: the opening needs an audience line (R1: who it is for)`);
    answersOf({ answer: opening.picture, highlight: opening.highlight }, `${id}: opening picture`);
    textDeclared(opening.picture, `${id}: opening picture`);
    if (spec.kind === 'skill' && opening.clients === false) throw new FilmSpecError(`${id}: skill films name the clients (R8)`);
    scenes.forEach((scene, index) => {
        if (!['opening', 'askAnswer', 'close'].includes(scene.type)) throw new FilmSpecError(`${id}: scene ${index + 1} has type ${scene.type}; format 2 knows opening, askAnswer and close`);
        if (scene.type === 'askAnswer') {
            answersOf(scene, `${id}: beat ${index}${scene.chapter ? ` (${scene.chapter})` : ''}`).forEach((part, i) => textDeclared(part, `${id}: beat ${index}, picture ${i + 1}`));
            if (scene.ask != null) askMs(scene.ask);
            const parts = Array.isArray(scene.answer) ? scene.answer : [scene.answer];
            if (scene.focus == null && scene.highlight == null && !parts.every((part) => part.focus != null || part.highlight != null)) {
                throw new FilmSpecError(`${id}: beat ${index}${scene.chapter ? ` (${scene.chapter})` : ''}: declare where the evidence is (focus: left, right, top, bottom or [x, y, w, h]; or a highlight), on the beat or on every picture (R5)`);
            }
            if (spec.kind === 'skill' && scene.ask == null) throw new FilmSpecError(`${id}: beat ${index}: a skill film's beat starts with what you ask (R2)`);
        }
    });
    const close = scenes.at(-1);
    if (!close.line || !close.address) throw new FilmSpecError(`${id}: the close needs the install line and the address`);
    return true;
}

/**
 * A screenshot or clip states the size of the text the voice points at, in the source's own pixels
 * (`textPx`, measured with measure-text.mjs), or says that the voice points at no text (`evidence: 'visual'`:
 * a colour, a layout, a photograph).
 */
function textDeclared(part, where) {
    if (part.terminal) return;
    if (part.evidence === 'visual') return;
    if (!(part.textPx > 0)) throw new FilmSpecError(`${where}: state textPx (the height of the text the voice points at, in source pixels; measure-text.mjs) or evidence: 'visual'`);
}

/**
 * How a picture fills an area: the scale `s` (frame px per source px) and the visible region of the source
 * (vx, vy, vw, vh in source px). The evidence rectangle `crop` (fractions) is shown whole and as large as the
 * area allows; the picture around it fills the rest of the area (no margins), centred on the rectangle; the scale never goes above 1 (1:1 device pixels of the capture where the
 * push-in starts; the specified push adds 3 % over the beat), so a small crop shows more of its surroundings
 * instead of being enlarged.
 * `upscale` is true when even the whole picture is smaller than the area at that scale.
 */
export function coverGeometry({ width, height }, crop = [0, 0, 1, 1], area = AREA, push = 1) {
    const [fx, fy, fw, fh] = crop;
    const cw = fw * width;
    const ch = fh * height;
    const cap = 1 / push;
    // The whole evidence rectangle is in view; the picture around it fills the rest of the area.
    let s = Math.min(area.w / cw, area.h / ch, cap);
    // The whole picture must still cover the area.
    const least = Math.max(area.w / width, area.h / height);
    const upscale = least > cap + 1e-9;
    s = Math.max(s, least);
    const vw = area.w / s;
    const vh = area.h / s;
    const cx = (fx + fw / 2) * width;
    const cy = (fy + fh / 2) * height;
    const vx = Math.min(Math.max(0, cx - vw / 2), Math.max(0, width - vw));
    const vy = Math.min(Math.max(0, cy - vh / 2), Math.max(0, height - vh));
    return { s, vx, vy, vw, vh, upscale };
}

/** The readability rule: the declared text at the picture's scale, and no enlargement beyond 1:1. */
export function readabilityProblems(part, geometry, name = 'picture') {
    const out = [];
    if (geometry.upscale) out.push(`${name}: the capture is too small to fill the answer area without enlarging it beyond 1:1; needs a closer capture`);
    if (part.textPx > 0 && part.textPx * geometry.s < TEXT.minPx) {
        out.push(`${name}: its text is ${(part.textPx * geometry.s).toFixed(1)} px in the frame (${part.textPx} px in the source × ${geometry.s.toFixed(3)}); at least ${TEXT.minPx} px. Crop closer or capture closer`);
    }
    return out;
}

const plain = (text) => String(text).toLowerCase().replace(/[^a-z0-9]/g, '');

/** Scene time of the first word after `after` that starts with `needle`, in the lines of a scene. */
export function cueIn(lines, needle, fallback, after = -1) {
    const pattern = plain(needle);
    for (const line of lines) {
        const word = line.words.find((w) => line.at + w.start > after && plain(w.word).startsWith(pattern));
        if (word) return line.at + word.start;
    }
    return fallback;
}

/** Places the lines of a scene one after another from `from`; returns where the last one ends. */
function placeLines(own, from) {
    let cursor = from;
    for (const line of own) {
        line.at = Math.round(cursor);
        cursor = line.at + line.duration + GAP;
    }
    return own.length ? cursor - GAP : from;
}

/** Where a line's speech ends (a take's `end` when it ends on a fragment). */
const speechEnd = (line) => line.at + (line.end ?? line.duration);

/**
 * Times of a format-2 film. `lines` come from lib/timeline.mjs (measured takes or estimates). Returns the
 * scenes with start, end and, for beats, `answerAt` and the times of their parts; the film's duration;
 * and the timing problems, each marked `estimated` when it rests on a line that has no take yet.
 */
export function designTimeline(spec, lines) {
    const problems = [];
    const problem = (check, message, involved) => problems.push({ check, message, estimated: involved.some((line) => !line.measured) });
    let t = 0;
    let lastSpeech = 0;
    const scenes = [];
    spec.scenes.forEach((scene, index) => {
        const own = lines.filter((line) => line.scene === index);
        if (scene.type === 'opening') {
            const voiceEnd = placeLines(own, OPENING.voiceAt);
            const end = Math.max(OPENING.titleGone + OPENING.minFirstBeat, voiceEnd + ANSWER.voicePad);
            scenes.push({ ...scene, index, start: 0, end, answerAt: 0, parts: [{ at: 0, end }], lines: own });
            lastSpeech = own.length ? Math.max(...own.map(speechEnd)) : 0;
            t = end;
            return;
        }
        if (scene.type === 'askAnswer') {
            const parts = answersOf(scene, `beat ${index}`);
            const start = t;
            const typing = scene.ask != null ? askMs(scene.ask) : null;
            const answerAt = typing == null ? start : start + ASK.at + typing + ASK.hold;
            const voiceFrom = scene.voiceAt === 'ask' ? start + OPENING.voiceAt : answerAt;
            const voiceEnd = placeLines(own, Math.max(voiceFrom, own.length ? lastSpeech + GAP : 0));
            let end = Math.round(Math.max(answerAt + ANSWER.minHold, voiceEnd + ANSWER.voicePad, answerAt + parts.length * ANSWER.partMin));
            // Parts: the first with the answer, the others at their cue word or evenly. A picture whose cue
            // comes less than 1.2 s after the one before waits; the beat grows so the last one holds 1.2 s.
            let after = -1;
            const times = parts.map((part, i) => {
                if (i === 0) return answerAt;
                const even = answerAt + ((end - answerAt) * i) / parts.length;
                const at = part.cue ? cueIn(own, part.cue, even, after) - DISSOLVE.tail : even;
                after = at;
                return Math.round(at);
            });
            for (let i = 1; i < times.length; i++) times[i] = Math.max(times[i], times[i - 1] + ANSWER.partMin);
            end = Math.max(end, times.at(-1) + ANSWER.partMin);
            const timed = parts.map((part, i) => ({ at: times[i], end: i + 1 < parts.length ? times[i + 1] : end }));
            timed.forEach((part, i) => {
                if (part.end - part.at < ANSWER.partMin) {
                    problem('part-min', `beat ${index}${scene.chapter ? ` (${scene.chapter})` : ''}: picture ${i + 1} holds ${part.end - part.at} ms, `
                        + `under ${ANSWER.partMin} ms`, own);
                }
            });
            scenes.push({ ...scene, index, start, end, answerAt, parts: timed, lines: own });
            if (own.length) lastSpeech = Math.max(...own.map(speechEnd));
            t = end;
            return;
        }
        if (scene.type === 'close') {
            let start = t;
            const total = own.reduce((sum, line) => sum + line.duration, 0) + Math.max(0, own.length - 1) * GAP;
            // The voice starts with the close. When it is longer than the close may be, the close starts at the
            // sentence boundary inside the first line that makes it fit: the first sentence is said over the
            // last beat's picture, and the cut still falls between two sentences.
            let offset = 0;
            if (own.length && total + CLOSE.tail > CLOSE.maxMs) {
                const first = own[0];
                const boundaries = first.words.slice(0, -1).map((word, i) => (/[.!?:]$/.test(word.word) ? first.words[i + 1].start : null)).filter((b) => b != null);
                offset = boundaries.find((b) => total - b + CLOSE.tail <= CLOSE.maxMs) ?? 0;
            }
            if (offset) {
                const earliest = lastSpeech + GAP + offset;
                if (earliest > start) {
                    start = earliest;
                    scenes.at(-1).end = start;
                    scenes.at(-1).parts.at(-1).end = start;
                }
            }
            // A short line waits, so the close still has 1.5 s for its line to type and the film still ends
            // 0.3 s after the last word.
            const wait = offset ? 0 : Math.max(0, CLOSE.minMs - CLOSE.tail - total);
            const voiceEnd = placeLines(own, start - offset + wait);
            const lastWord = own.length ? Math.max(...own.map(speechEnd)) : start;
            const end = Math.round(own.length ? lastWord + CLOSE.tail : start + CLOSE.minMs);
            if (end - start > CLOSE.maxMs) {
                problem('close-length', `the close runs ${end - start} ms; at most ${CLOSE.maxMs} ms (R6). Shorten its line`
                    + `${offset ? '' : ' or start it with a short sentence that can be said over the last beat'}.`, own);
            }
            scenes.push({ ...scene, index, start, end, voiceAt: start - offset, voiceEnd, lines: own });
            t = end;
        }
    });
    const duration = t;
    const last = lines.length ? Math.max(...lines.map(speechEnd)) : 0;
    if (spec.maxSeconds && duration > spec.maxSeconds * 1000) {
        problem('max-seconds', `${(duration / 1000).toFixed(1)} s is over the film's cap of ${spec.maxSeconds} s (R4)`, lines);
    }
    const tail = tailProblem(duration, last);
    if (tail) problem('tail', tail, lines);
    return { duration, scenes, problems };
}

/** A silent hold at the end longer than the close's 0.3 s (one frame of rounding allowed). */
export function tailProblem(duration, lastWordEnd, limit = CLOSE.tail) {
    const hold = duration - lastWordEnd;
    return hold > limit + 34 ? `the film holds ${hold} ms after the last word; at most ${limit} ms (R6)` : null;
}

/** Rectangles are {x, y, w, h} in frame pixels. */
export function overlaps(a, b) {
    return a.x < b.x + b.w && b.x < a.x + a.w && a.y < b.y + b.h && b.y < a.y + a.h;
}

/** A rectangle scaled by `s` around the point (ox, oy), as the push-in does to everything in the picture. */
export function scaleRect(r, s, ox, oy) {
    return { x: ox + (r.x - ox) * s, y: oy + (r.y - oy) * s, w: r.w * s, h: r.h * s };
}

/**
 * Where the label goes: one line in the top band, right-aligned to the safe area, vertically centred in the
 * band. `w`, `h` are its size.
 */
export function placeLabel({ w, h }) {
    return { x: SAFE.right - w, y: Math.round(BAND.top + (BAND.height - h) / 2) };
}

/** Where the ask chip ends: the left of the top band, vertically centred, `w` × `h` after shrinking. */
export function placeChip({ w, h }) {
    return { x: SAFE.left, y: Math.round(BAND.top + (BAND.height - h) / 2), w, h };
}

/**
 * The label rules (R5): inside the top band and the safe width (so never over the answer, never in the
 * captions), clear of the ask chip, no text under 36 px. Returns the problems as strings.
 */
export function labelProblems({ rect, fontSizes = [], chip = null, name = 'label' }) {
    const out = [];
    if (rect.y < BAND.top - 0.5 || rect.y + rect.h > BAND.top + BAND.height + 0.5) out.push(`${name} leaves the top band (${Math.round(rect.y)}–${Math.round(rect.y + rect.h)} px; the band is ${BAND.top}–${BAND.top + BAND.height} px) and would lie over the answer`);
    if (rect.x < SAFE.left - 0.5 || rect.x + rect.w > SAFE.right + 0.5) out.push(`${name} leaves the safe width`);
    if (chip && overlaps(rect, chip)) out.push(`${name} overlaps the ask chip; shorten the label or the ask`);
    const small = fontSizes.filter((px) => px < LABEL.minPx);
    if (small.length) out.push(`${name} has text at ${Math.min(...small)} px; at least ${LABEL.minPx} px`);
    return out;
}

/** The answer rule (R2): its picture is at least 78 % of the frame height. */
export function answerHeightProblem(height, name = 'answer') {
    return height + 0.5 < ANSWER.minShare * FRAME.height
        ? `${name} is ${Math.round(height)} px high, ${((100 * height) / FRAME.height).toFixed(1)} % of the frame; at least ${ANSWER.minShare * 100} %`
        : null;
}

/** The sound rule (R7), measured after AAC encoding. */
export function soundProblems({ integrated, truePeak }) {
    const out = [];
    if (!Number.isFinite(integrated) || Math.abs(integrated - SOUND.integrated) > SOUND.tolerance) {
        out.push(`loudness ${integrated} LUFS; target ${SOUND.integrated} ± ${SOUND.tolerance} LUFS`);
    }
    if (Number.isNaN(truePeak) || truePeak > SOUND.truePeak) out.push(`true peak ${truePeak} dBTP; at most ${SOUND.truePeak} dBTP`);
    return out;
}

/** Splits problems into those that fail the render and those that rest on estimated line lengths. */
export function verdict(problems) {
    return { failing: problems.filter((p) => !p.estimated), estimated: problems.filter((p) => p.estimated) };
}

/** Whether a terminal line is a command ("$ …"): set quietly at COMMAND.px. */
export function isCommandLine(line) {
    const text = typeof line === 'string' ? line : Array.isArray(line) ? line[1] : line?.text;
    return /^\$ /.test(String(text ?? ''));
}

/**
 * A command as shown: whole when it takes at most two lines (`lines`, measured in the frame; by default
 * estimated from `perLine` characters a line), else its first `perLine` characters and an ellipsis line.
 */
export function shownCommand(text, perLine, lines = Math.ceil([...String(text)].length / Math.max(1, perLine))) {
    if (lines <= COMMAND.maxLines) return [String(text)];
    return [[...String(text)].slice(0, Math.max(1, perLine)).join(''), '…'];
}

/**
 * The window titles in the top band for the pictures of a beat. `parts` are { title, at, end } in film time;
 * the beat's label holds the band for LABEL.leavesAfter from `labelAt`. Each picture shows its own title once
 * the label has left (a picture without a title keeps the title before it); a title shorter than 600 ms on
 * screen is left out. Returns [{ title, from, to }].
 */
export function windowTitles(parts, labelAt, { labelled = true } = {}) {
    const free = labelled ? labelAt + LABEL.leavesAfter : -Infinity;
    const out = [];
    let last = '';
    parts.forEach((part) => {
        const title = part.title || last;
        last = title;
        const from = Math.max(part.at, free);
        if (!title || part.end - from <= 600) return;
        const before = out.at(-1);
        if (before && before.title === title && before.to >= from) before.to = part.end;
        else out.push({ title, from, to: part.end });
    });
    return out;
}
