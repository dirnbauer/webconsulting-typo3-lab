/**
 * skills-accessibility in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f1-skill-runs.md, round 2, "Final lines per film").
 *
 * Evidence: footage/skills-accessibility/
 *   raw/scan-f3.log, raw/report-f3.md, raw/accessibility-statement-draft-f3.de.md  the fixed typo3-wcag22-aa-agentic tooling (re-run 18:05 after the reseed; the first run: raw/scan.log, raw/report.md)
 *       against five lab pages (2026-12-05 14:41, read-only GET requests)
 *   raw/desiderio-lightbox-focus.patch, raw/focus/*  the focus fix in a Desiderio clone on the scratch site
 *       film-skills-design-system (removed); png/*-focused.png are its screenshots (1920 x 1080)
 *   png-hd/b3-focus.png  the focus answer page of build.py, re-rendered at 2.5 device px (_tools/capture-hd.mjs)
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 *
 * The final table has no ask on beat 5 and folds the statement into the close; a skill film's beat needs an
 * ask (R2) and the line no longer fits a 4 s close (round 2), so beat 5 uses the manifest's ask "Draft the
 * accessibility statement." and the close is the one all skill films share (changed on 2026-12-05 from
 * "Open source: clone the skills.").
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-accessibility/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const LAB_SCAN = 'Claude Code · the lab, 5 pages, read-only · 2026-12-05 18:05';
const FOCUS_SITE = 'scratch TYPO3 14.3.12 · Desiderio @ e0537cd9';

export default Object.fromEntries([skillFilm({
    slug: 'accessibility',
    name: 'Accessibility',
    audience: 'For developers who build sitepackage frontends for TYPO3 v14.',
    music: 'focus',
    opening: {
        // The report's first template finding with its file and line: what the opening line promises. (F5: the
        // focused image button, png/after-textmedia-focused.png, was the opening first; at full frame it read as a
        // product homepage, and the blind test could not relate it to accessibility.) textPx: the finding's path
        // line, measure-text.mjs png-hd/f3-report.png 0.11,0.78,0.8,0.035 → 65.
        picture: { image: `${FOOT}png-hd/f3-report.png`, crop: [0.08, 0.63, 0.84, 0.31], textPx: 65, title: 'report.md · rendered · 2026-12-05 18:06' },
        say: 'An accessibility report is useful when every finding names the template that causes it. Three skills get your coding agent there.',
    },
    beats: [
        {
            chapter: 'Scan and trace',
            ask: 'Which template causes each finding?',
            label: { eyebrow: 'typo3-wcag22-aa-agentic', head: 'Scan and trace' },
            answer: [
                {
                    // Playwright and axe-core on the lab's pages after its reseed, with the fixed skill (typo3-skills fixes-2026-12,
                    // 734d8cd): no dynamic states opened, the home page kept its result (57 s; the first run lost it at 60 s).
                    terminal: {
                        title: LAB_SCAN,
                        source: `${FOOT}raw/scan-f3.log`,
                        prompt: 'bash scripts/run-a11y.sh',
                        lines: [
                            GAP,
                            'Running 5 tests using 1 worker',
                            '',
                            ok('  ✓  1 [chromium-desktop] › tests/accessibility.spec.js:42:3 › WCAG 2.2 AA automated scan: / (57.0s)'),
                            ok('  ✓  2 [chromium-desktop] › tests/accessibility.spec.js:42:3 › WCAG 2.2 AA automated scan: /resources/ (2.4s)'),
                            ok('  ✓  3 [chromium-desktop] › tests/accessibility.spec.js:42:3 › WCAG 2.2 AA automated scan: /ai/agentic-skills/ (3.5s)'),
                            ok('  ✓  4 [chromium-desktop] › tests/accessibility.spec.js:42:3 › WCAG 2.2 AA automated scan: /content-types/content-editorial/ (3.8s)'),
                            ok('  ✓  5 [chromium-desktop] › tests/accessibility.spec.js:42:3 › WCAG 2.2 AA automated scan: /content-types/navigation-wayfinding/ (4.3s)'),
                            '',
                            '  5 passed (1.2m)',
                        ],
                    },
                },
                {
                    // The report the run wrote (raw/report-f3.md), rendered as the document a person reads
                    // (_tools/render-markdown.py → pages/f3-report.html → png-hd, 2.5 device px): the summary and
                    // the first template finding with its file and line. textPx: "Scanned URLs: 5", lines.py → 58.
                    image: `${FOOT}png-hd/f3-report.png`,
                    crop: [0.06, 0.02, 0.88, 0.96],
                    textPx: 58,
                    highlight: [0.1, 0.725, 0.82, 0.2],
                    title: 'report.md · rendered · 2026-12-05 18:06',
                    cue: 'template',
                },
            ],
            focus: 'top',
            say: 'The scan runs Playwright and axe-core on real pages and checks every template by file and line.',
        },
        {
            chapter: 'Fixed at the source',
            ask: 'Fix the missing focus styles.',
            label: { eyebrow: 'typo3-accessibility', head: 'Fixed at the source' },
            answer: [
                {
                    terminal: {
                        title: `${FOCUS_SITE} · 16-lightbox.css`,
                        source: `${FOOT}raw/desiderio-lightbox-focus.patch`,
                        lines: [
                            '--- a/Resources/Private/Css/desiderio/16-lightbox.css',
                            '+++ b/Resources/Private/Css/desiderio/16-lightbox.css',
                            dim('@@ -15,9 +15,12 @@'),
                            '     cursor: zoom-in;',
                            '     border-radius: inherit;',
                            ' }',
                            ok('+/* The trigger fills containers that clip their overflow (text & media, product'),
                            ok('+   gallery), so an outline drawn outside the button was cut off and keyboard focus'),
                            ok('+   was invisible. Draw it inside the button instead (typo3-accessibility: 3px). */'),
                            ' .d-lightbox:focus-visible {',
                            err('-    outline: 2px solid var(--ring);'),
                            err('-    outline-offset: 2px;'),
                            ok('+    outline: 3px solid var(--ring);'),
                            ok('+    outline-offset: -3px;'),
                            ' }',
                        ],
                    },
                },
                {
                    // Before and after on the same crop of the focused button, and the measurement (raw/focus/
                    // before.txt, raw/focus/after.json.gz): pixels changed on focus and the strongest contrast of the
                    // change. textPx: "5742 px · 5.21:1", measure-text.mjs png-hd/b3-focus.png 0.44,0.54,0.11,0.035 → 50.
                    // (png/before-textmedia-focused.png was tried first: at 1:1 it shows the whole page and the
                    // missing ring is not visible at that size.)
                    image: `${FOOT}png-hd/b3-focus.png`,
                    crop: [0.02, 0.17, 0.54, 0.48],
                    textPx: 50,
                    highlight: [0.43, 0.53, 0.125, 0.11],
                    title: `${FOCUS_SITE} · keyboard check of 223 focus targets`,
                    cue: 'now',
                },
            ],
            focus: 'right',
            say: 'The fix happens at the source: a clipped focus ring on image buttons now shows at five to one.',
        },
        {
            chapter: 'What a person checks',
            ask: 'What can only a person check?',
            label: { eyebrow: 'typo3-wcag22-aa-agentic', head: 'What a person checks' },
            answer: {
                // The report's checklist, in German (the skill writes it in German), rendered as a document.
                // textPx: the list items, lines.py png-hd/f3-checklist.png → 72.
                image: `${FOOT}png-hd/f3-checklist.png`,
                crop: [0.06, 0.02, 0.88, 0.5],
                textPx: 72,
                highlight: [0.1, 0.24, 0.82, 0.155],
                title: 'report.md · Required human review (German, the skill\'s default)',
            },
            focus: 'top',
            say: 'And it lists what only a person can verify: alt texts, the keyboard, a screen reader.',
        },
        {
            chapter: 'A drafted statement',
            ask: 'Draft the accessibility statement.',
            label: { eyebrow: 'typo3-wcag22-aa-agentic', head: 'A drafted statement' },
            answer: [
                {
                    // The drafted statement (German, the skill's only language), rendered as a document: scope and the status
                    // sentence the fixed generator writes once (raw/accessibility-statement-draft-f3.de.md). textPx: lines.py → 73.
                    image: `${FOOT}png-hd/f3-statement.png`,
                    crop: [0.06, 0.02, 0.88, 0.96],
                    textPx: 73,
                    highlight: [0.1, 0.645, 0.82, 0.1],
                    title: 'accessibility-statement-draft.de.md · German, the skill\'s default',
                },
                {
                    terminal: {
                        title: LAB_SCAN,
                        source: `${FOOT}raw/scan-f3.log`,
                        prompt: 'npm run a11y:statement',
                        lines: [
                            '',
                            '> typo3-wcag22-aa-a11y-tooling@1.0.0 a11y:statement',
                            '> node scripts/generate-statement.mjs --config .a11y/a11y.config.yml',
                            '',
                            ok('Statement draft written: .a11y/accessibility-statement-draft.de.md'),
                        ],
                    },
                    cue: 'drafted',
                },
            ],
            focus: 'top',
            say: 'WCAG 2.2 AA, traced to the source, with a statement drafted in German for this site.',
        },
    ],
    // The close every skill film shares (CLOSE_SAY in design-film.mjs).
})]);
