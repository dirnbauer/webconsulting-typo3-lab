/**
 * skills-testing-quality in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f2-skill-runs.md, 9.7), assembled by F4 (films-f4-assembly.md).
 *
 * Evidence: footage/skills-testing-quality/ (manifest.json, "f4").
 *   raw/61-fix.diff, raw/73-simplify.diff, raw/76-conformance-patched-macos.txt   F2's runs
 *   raw/72-74-unit-before-after.txt   = cat raw/72-unit-before.txt raw/74-unit-after.txt (F4, so one terminal
 *                                       shows both runs in order)
 *   raw/f4/   the same Playwright tests run again by F4 on the rebuilt scratch TYPO3 14.3.12 (the extension at
 *             film/testing-quality; for the red run page-filter.js at master, before the fix), with the HTML
 *             reporter: e2e-red-f4.txt, e2e-green-f4.txt, e2e-html-report-f4.txt and the reports report-red/,
 *             report-green/, report-journeys/ (opened offline by capture/reports-hd.mjs → shots-hd/report-*.png,
 *             1440 x 810 CSS px at 3 device px)
 *   shots-hd/module-kept.png   the module after leaving and coming back, the filter kept (capture/site-shots-hd.mjs,
 *             jobs-kept.json)
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-testing-quality/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const HOST = 'v14.film-skills-v14-development.ddev.site';
const STUDIO = 'Claude Code · Powermail Studio @ 7ca31e0';

export default Object.fromEntries([skillFilm({
    slug: 'testing-quality',
    name: 'Testing and quality',
    audience: 'For extension developers who want each bug to come back as a test, not as a bug.',
    opening: {
        // The fixed module: the editor came back and the filter still says "elements". textPx: the heading
        // "Recent pages", measure-text.mjs shots-hd/module-kept.png 0.39,0.27,0.12,0.04 → 67.
        picture: { image: `${FOOT}shots-hd/module-kept.png`, crop: [0.355, 0.08, 0.64, 0.62], textPx: 67, url: `${HOST}/typo3/module/content/recent-pages` },
        say: 'A bug that comes back should have been a test the first time. Four skills make your coding agent work that way.',
    },
    beats: [
        {
            chapter: 'The test first',
            // Shortened from "The filter forgets its value when I come back." (46 characters; the limit is 43).
            ask: 'The filter forgets its value on return.',
            label: { eyebrow: 'typo3-testing', head: 'Red, the fix, green' },
            answer: [
                // The failing test in Playwright's report: Expected "elements", Received "". textPx: the
                // "Expected:" line, measure-text.mjs shots-hd/report-red-test.png 0.175,0.405,0.12,0.022 → 36.
                { image: `${FOOT}shots-hd/report-red-test.png`, crop: [0.16, 0.17, 0.5, 0.434], textPx: 36, title: 'Playwright report · before the fix (raw/f4/report-red)', highlight: [0.172, 0.409, 0.13, 0.034] },
                {
                    terminal: {
                        title: 'Claude Code · film_v14_demo · the fix (git diff)',
                        source: `${FOOT}raw/61-fix.diff`,
                        lines: [
                            dim('--- a/Resources/Public/JavaScript/page-filter.js'),
                            dim('+++ b/Resources/Public/JavaScript/page-filter.js'),
                            GAP,
                            ok("+import Persistent from '@typo3/backend/storage/persistent.js';"),
                            ok('+'),
                            ok("+const KEY = 'filmV14Demo.recentPages.filter';"),
                            GAP,
                            err("-    this.query = '';"),
                            ok("+    // The editor's last query, kept in the backend user's settings (uc)."),
                            ok("+    this.query = Persistent.get(KEY) ?? '';"),
                            ok('+  }'),
                            ok('+'),
                            ok('+  onInput(event) {'),
                            ok('+    this.query = event.target.value;'),
                            ok('+    clearTimeout(this.saveTimer);'),
                            ok('+    this.saveTimer = setTimeout(() => Persistent.set(KEY, this.query), 300);'),
                        ],
                    },
                    cue: 'fix',
                },
                // The same test after the fix. textPx: the test's row, measure-text.mjs shots-hd/report-green.png
                // 0.18,0.17,0.3,0.03 → 46.
                { image: `${FOOT}shots-hd/report-green.png`, crop: [0.16, 0, 0.68, 0.25], textPx: 46, title: 'Playwright report · after the fix (raw/f4/report-green)', cue: 'green' },
            ],
            focus: 'top',
            say: 'A reported bug becomes a failing test first. Then comes the fix, and the test turns green.',
        },
        {
            chapter: 'Journeys in the browser',
            ask: 'Test the editor\'s journey.',
            label: { eyebrow: 'typo3-playwright', head: 'Journeys in the browser' },
            // The four tests: the menu entry, the filter by pointer and by keyboard, the kept filter: 4 passed.
            // textPx: a test title, measure-text.mjs shots-hd/report-journeys.png 0.18,0.17,0.3,0.03 → 46.
            answer: { image: `${FOOT}shots-hd/report-journeys.png`, crop: [0.16, 0, 0.68, 0.5], textPx: 46, title: 'Playwright report · 4 passed (raw/f4/report-journeys)' },
            focus: 'top',
            say: 'Playwright journeys cover what a unit test cannot: the menu, the filter by mouse and by keyboard.',
        },
        {
            chapter: 'Ready for TER?',
            ask: 'Is this extension ready for TER?',
            label: { eyebrow: 'typo3-conformance', head: 'Scored against the standards' },
            answer: {
                // Round 3: the skill as it will be released (typo3-conformance 5d3ddb0 of fixes-2026-12: the
                // webconsulting wrapper), in the clone at 73226b8: the same 74/100. (Given "powermail_studio" from
                // the parent folder it fails to write its report: first command in the transcript, not shown.)
                terminal: {
                    title: `${STUDIO} · typo3-conformance as released (1.1.0)`,
                    source: `${FOOT}raw/f4/76-conformance-released.txt`,
                    prompt: '~/projects/film-runs/_skills-f4/typo3-skills/skills/typo3-conformance/scripts/webconsulting-check-conformance.sh .',
                    lines: [
                        GAP,
                        '  File Structure:       18/18',
                        '  Documentation:        10/10',
                        '  Coding Standards:     18/18',
                        '  PHP Architecture:     10/18',
                        '  Testing Standards:    8/16',
                        '  Baseline Hygiene:     10/10',
                        '  Best Practices:       10/10',
                        '',
                        '  \x1b[0;34mTotal Score:          74/100\x1b[0m',
                        '',
                        '\x1b[1;33m⚠ GOOD conformance level (some improvements recommended)\x1b[0m',
                    ],
                },
                highlight: { lines: [9, 9] },
            },
            focus: 'top',
            say: 'The extension is scored against TYPO3\'s standards: seventy-four of a hundred, every finding listed.',
        },
        {
            chapter: 'Simpler, and the same',
            ask: 'Simplify this class.',
            label: { eyebrow: 'typo3-simplify', head: 'Simpler, and the same' },
            answer: [
                {
                    terminal: {
                        title: `${STUDIO} · Classes/Domain/MetaProvider.php (git diff)`,
                        source: `${FOOT}raw/73-simplify.diff`,
                        lines: [
                            dim('--- a/Classes/Domain/MetaProvider.php'),
                            dim('+++ b/Classes/Domain/MetaProvider.php'),
                            GAP,
                            err("-        $items = Cast::listOfMaps(Cast::map(Cast::map(Cast::map(Cast::map($GLOBALS['TCA'][FormRepository::FIELD] ?? [])['columns'] ?? [])['validation'] ?? [])['config'] ?? [])['items'] ?? []);"),
                            ok("+        $items = Cast::listOfMaps(self::columnConfig(FormRepository::FIELD, 'validation')['items'] ?? []);"),
                            GAP,
                            err("-        return isset(Cast::map(Cast::map($GLOBALS['TCA'][FormRepository::RULE] ?? [])['columns'] ?? [])['tx_webconjev_decision']);"),
                            ok("+        return isset(self::columns(FormRepository::RULE)['tx_webconjev_decision']);"),
                        ],
                    },
                },
                {
                    terminal: {
                        title: `${STUDIO} · unit suite at 7ca31e0, then at 73226b8`,
                        // Run again by F4: first in a copy of 7ca31e0 (before), then in the clone at 73226b8 (after).
                        source: `${FOOT}raw/f4/72-74-unit-rerun.txt`,
                        prompt: 'vendor/bin/phpunit --bootstrap vendor/autoload.php Tests/Unit',
                        lines: [
                            GAP,
                            ok('OK (131 tests, 459 assertions)'),
                            'exit=0',
                            '$ vendor/bin/phpunit --bootstrap vendor/autoload.php Tests/Unit',
                            GAP,
                            ok('OK (131 tests, 459 assertions)'),
                            'exit=0',
                        ],
                    },
                    highlight: { lines: [5, 5] },
                    cue: 'proof',
                },
            ],
            focus: 'top',
            say: 'And the code is simplified, with proof: the same hundred and thirty-one tests pass.',
        },
    ],
})]);
