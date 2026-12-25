/**
 * Caption cues of a film in the design of 2026-12-05 (format 2), from the takes' word timings.
 *
 * A narration line is split into cues at its punctuation, so that every cue fits two lines of 42 characters
 * and stays at least a second on screen; each cue starts with its first word and ends with its last one.
 * The words of a take are the spoken text (`say`: "typo three", "W C A G"); a cue shows the caption text
 * (`show`: "TYPO3", "WCAG"): the two are aligned word by word, and a spoken run that differs takes the
 * place of the shown words between the matching ones.
 *
 * Old films keep one cue per line (render-films.mjs `captions`); nothing here is used for them.
 */

export const CUES = {
    lineChars: 42,   // characters per caption line
    lines: 2,        // lines per cue
    softChars: 64,   // a longer cue is split at a sentence, colon or comma when it can be (room for translations)
    minMs: 1000,     // the shortest cue
    minChars: 20,    // the shortest part a wanted (not needed) split may leave
    lead: 60,        // a cue starts this much before its first word (as the old cues did)
    tail: 240,       // the last cue of a line stays this much after its last word
};

/** Display width: a CJK or full-width character counts as two. */
export const width = (text) => [...text].reduce((sum, ch) => sum + (/[ᄀ-ᅟ⺀-꓏가-힣豈-﫿︰-﹏＀-｠￠-￦]/u.test(ch) ? 2 : 1), 0);

/**
 * Wrap a caption into lines of at most `lineChars` display columns. Latin text breaks between words; Chinese
 * between characters, but a Latin word or number (TYPO3, v14, 14.3) stays whole, no line starts with a space
 * and closing punctuation never starts a line.
 */
export function wrapCaption(caption, lineChars = CUES.lineChars) {
    const cjk = /[　-鿿＀-￯]/u.test(caption);
    const units = cjk ? (caption.match(/[A-Za-z0-9][\w.\-/:+#@'’]*|\s+|./gu) ?? []) : caption.split(/\s+/).filter(Boolean);
    const separator = cjk ? '' : ' ';
    const closing = (unit) => cjk && /^[，。、；：！？）」』”’》]$/u.test(unit);
    const rows = [[]];
    const text = (row) => row.join(separator).trim();
    for (const unit of units) {
        const row = rows[rows.length - 1];
        const space = cjk && /^\s+$/.test(unit);
        if (space && !row.length) continue;
        if (!row.length || width(text([...row, unit])) <= lineChars) row.push(unit);
        // Closing punctuation never starts a line: it takes the unit before it along.
        else if (closing(unit) && row.length > 1) rows.push([row.pop(), unit]);
        else rows.push(space ? [] : [unit]);
    }
    const greedy = rows.map(text).filter((line) => line !== '');
    if (greedy.length !== 2) return greedy;
    // Two lines: break where they are most even, so no line ends on a single word.
    let best = greedy;
    for (let k = 1; k < units.length; k++) {
        if (cjk && (/^\s+$/.test(units[k]) || closing(units[k]))) continue;
        const pair = [units.slice(0, k).join(separator).trim(), units.slice(k).join(separator).trim()];
        if (!pair[0] || !pair[1] || pair.some((line) => width(line) > lineChars)) continue;
        if (Math.max(...pair.map(width)) < Math.max(...best.map(width))) best = pair;
    }
    return best;
}

/** True when a caption fits the cue: at most two lines of 42 columns. */
export const fits = (text) => {
    const wrapped = wrapCaption(text);
    return wrapped.length <= CUES.lines && wrapped.every((line) => width(line) <= CUES.lineChars);
};

const norm = (word) => word.toLowerCase().replace(/[^\p{L}\p{N}]/gu, '');

/**
 * For every shown word the index of its first and last spoken word. Longest common subsequence of the
 * normalised words; a run of shown words without a match gets the spoken run between its neighbours.
 */
export function alignWords(shown, spoken) {
    const a = shown.map(norm);
    const b = spoken.map(norm);
    const table = Array.from({ length: a.length + 1 }, () => new Array(b.length + 1).fill(0));
    for (let i = a.length - 1; i >= 0; i--) {
        for (let j = b.length - 1; j >= 0; j--) {
            table[i][j] = a[i] && a[i] === b[j] ? table[i + 1][j + 1] + 1 : Math.max(table[i + 1][j], table[i][j + 1]);
        }
    }
    const match = new Array(a.length).fill(null);
    for (let i = 0, j = 0; i < a.length && j < b.length;) {
        if (a[i] && a[i] === b[j]) { match[i] = j; i++; j++; }
        else if (table[i + 1][j] >= table[i][j + 1]) i++;
        else j++;
    }
    const map = [];
    for (let i = 0; i < a.length;) {
        if (match[i] !== null) { map.push([match[i], match[i]]); i++; continue; }
        let k = i;
        while (k < a.length && match[k] === null) k++;
        const from = i === 0 ? 0 : match[i - 1] + 1;
        const to = k === a.length ? b.length - 1 : match[k] - 1;
        const first = Math.min(from, b.length - 1);
        const last = Math.max(first, Math.min(to, b.length - 1));
        // Adjacent phonetic names can straddle two sentences ("Shad C N. In nesto").
        // Keep their cues separate when both versions agree on the sentence break.
        const endsSentence = (word) => /[.!?]$/.test(word);
        const stops = spoken.slice(first, last).flatMap((word, n) => endsSentence(word) ? [first + n] : []);
        if (k === i + 2 && endsSentence(shown[i]) && stops.length === 1) {
            map.push([first, stops[0]], [stops[0] + 1, last]);
            i = k;
            continue;
        }
        for (; i < k; i++) map.push([first, last]);
    }
    return map;
}

/**
 * Where a line may be split, after a word: 3 sentence, 2 colon or semicolon, 1 comma or dash; 0.5 before a
 * word that opens a clause (only when the cue does not fit otherwise); 0 anywhere else (the last resort).
 */
const OPENERS = new Set(['and', 'when', 'which', 'because', 'so', 'while', 'with', 'where', 'but', 'or']);
const strength = (word, next = '') => (/[.!?]["”’)]?$/.test(word) ? 3 : /[:;]$/.test(word) ? 2 : /[,–—]$/.test(word) ? 1
    : OPENERS.has(next.toLowerCase()) ? 0.5 : 0);

/**
 * Split one line's shown words into segments [from, to] (inclusive word indices): a segment that does not fit,
 * or is longer than `softChars` and has a punctuation break, is split at its strongest break, nearest the middle;
 * a split whose part would be under `minMs` of speech is not taken.
 */
function segments(words, spanMs) {
    const text = (from, to) => words.slice(from, to + 1).join(' ');
    const split = (from, to) => {
        const whole = text(from, to);
        const needed = !fits(whole);
        if (!needed && whole.length <= CUES.softChars) return [[from, to]];
        let best = null;
        for (let k = from; k < to; k++) {
            const s = strength(words[k], words[k + 1]);
            if (s < 1 && !needed) continue;
            // A break without punctuation never falls inside a name ("Mia's AI | Lab").
            if (s === 0 && /^[A-Z]/.test(words[k]) && /^[A-Z]/.test(words[k + 1])) continue;
            // A split that is only wanted, not needed, never leaves a fragment ("Apache Solr," on its own).
            if (!needed && Math.min(text(from, k).length, text(k + 1, to).length) < CUES.minChars) continue;
            if (spanMs(from, k) < CUES.minMs || spanMs(k + 1, to) < CUES.minMs) continue;
            const balance = Math.abs(text(from, k).length - text(k + 1, to).length);
            if (!best || s > best.s || (s === best.s && balance < best.balance)) best = { k, s, balance };
        }
        if (!best) return [[from, to]];
        return [...split(from, best.k), ...split(best.k + 1, to)];
    };
    return split(0, words.length - 1);
}

/**
 * The cues of a film: [{ line, start, end, text }], times in film ms. `lines` are the timeline's lines
 * (`at`, `duration`, `show`, `words` with start/end relative to the take); `duration` is the film's length.
 */
export function captionCues(lines, duration) {
    const cues = [];
    for (const [index, line] of lines.entries()) {
        const shown = line.show.split(/\s+/).filter(Boolean);
        const spoken = line.words?.length ? line.words : [{ word: line.show, start: 0, end: line.duration }];
        const map = alignWords(shown, spoken.map((w) => w.word));
        const startOf = (i) => line.at + spoken[map[i][0]].start;
        const endOf = (i) => line.at + spoken[map[i][1]].end;
        const parts = segments(shown, (from, to) => endOf(to) - startOf(from));
        // Between two cues of a line: `lead` before the next word, but never before the last word has ended.
        const boundary = (n) => Math.max(endOf(parts[n][1]), Math.min(startOf(parts[n + 1][0]), startOf(parts[n + 1][0]) - CUES.lead));
        for (const [n, [from, to]] of parts.entries()) {
            cues.push({
                line: index,
                start: n === 0 ? Math.max(0, startOf(from) - CUES.lead) : boundary(n - 1),
                end: n === parts.length - 1 ? Math.min(duration, line.at + line.duration + CUES.tail) : boundary(n),
                text: shown.slice(from, to + 1).join(' '),
                words: [startOf(from), endOf(to)],
            });
        }
    }
    // A cue never runs into the next one, and stays at least `minMs` when there is room before the next.
    for (const [i, cue] of cues.entries()) {
        const next = cues[i + 1]?.start ?? duration;
        if (cue.end < cue.start + CUES.minMs) cue.end = Math.min(next, cue.start + CUES.minMs);
        cue.end = Math.min(cue.end, next);
    }
    return cues;
}

/** Problems of a set of cues: too long, too short, out of step with its words, overlapping. */
export function cueProblems(cues) {
    const problems = [];
    for (const [i, cue] of cues.entries()) {
        const name = `cue ${i + 1} ("${cue.text.slice(0, 40)}")`;
        if (!fits(cue.text)) problems.push(`${name}: more than ${CUES.lines} lines of ${CUES.lineChars} characters`);
        if (cue.end - cue.start < CUES.minMs) problems.push(`${name}: ${cue.end - cue.start} ms, under ${CUES.minMs} ms`);
        if (cue.words && (cue.start > cue.words[0] || cue.end < cue.words[1])) problems.push(`${name}: not on screen while its words are spoken`);
        if (i && cue.start < cues[i - 1].end) problems.push(`${name}: overlaps the cue before`);
    }
    return problems;
}
