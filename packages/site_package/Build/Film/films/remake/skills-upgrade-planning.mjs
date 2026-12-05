/**
 * skills-upgrade-planning in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f2-skill-runs.md, 9.7), assembled by F4 (films-f4-assembly.md).
 *
 * The run: scratch DDEV project film-upgrade-demo (~/projects/film-upgrade-demo, removed after the run; folder
 * kept), TYPO3 13.4.40 with the Introduction Package → 14.3.12.
 * Evidence: footage/skills-upgrade-planning/ (manifest.json, "f4").
 *   raw/04, 12, 14, 16, 17, 20      F2's transcripts
 *   shots/home-desktop-13.4.40.png  the home page in the run's sealed Baseline A (copied by F4 from
 *                                   ~/projects/film-upgrade-demo/.typo3-update/baseline/A-original/shots/11866a0cc854c1d9.png)
 *   shots/home-desktop-14.3.12.png  the same capture id after rung-14 (…/captures/after/shots/11866a0cc854c1d9.png)
 *   png-hd/b4-rollback-1000.png     F2's answer page: the six attempts, times from each transcript's last line
 *                                   (build.py over raw/10-17), rendered by F4 in a narrower window
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-upgrade-planning/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const SITE = 'film-upgrade-demo.ddev.site';
const RUN = 'Claude Code · film-upgrade-demo';

export default Object.fromEntries([skillFilm({
    slug: 'upgrade-planning',
    name: 'Upgrade planning',
    audience: 'For agencies who plan and run LTS upgrades of client sites.',
    opening: {
        // The site to upgrade, on TYPO3 13.4.40, as the run sealed it in Baseline A. textPx: the hero headline,
        // measure-text.mjs shots/home-desktop-13.4.40.png 0.3,0.135,0.4,0.025 → 38.
        picture: { image: `${FOOT}shots/home-desktop-13.4.40.png`, crop: [0, 0, 1, 0.5], textPx: 38, url: `${SITE}/ · TYPO3 13.4.40` },
        say: 'How long will the upgrade take, and what if a step goes wrong? Four skills give your coding agent a plan before it touches the code.',
    },
    beats: [
        {
            chapter: 'The estimate',
            ask: 'How long will the upgrade to 14 take?',
            label: { eyebrow: 'typo3-upgrade-effort-model', head: 'A number per extension' },
            // The script's output is 150 characters wide: as a terminal it wraps into an unreadable table. F2's answer
            // page shows the same lines (raw/04, build.py) without wrapping; rendered by F4 in a 2300 x 900 CSS px window at
            // 2 device px (capture/page-narrow.mjs) and shown in two crops: extensions and versions, then
            // category, risk and hours. textPx: a row, measure-text.mjs png-hd/b2-estimate-2300.png 0.02,0.2456,0.2,0.025 → 42.
            answer: [
                { image: `${FOOT}png-hd/b2-estimate-2300.png`, crop: [0, 0.15, 0.575, 0.225], textPx: 42, title: `${RUN} · scripts/estimate.py` },
                { image: `${FOOT}png-hd/b2-estimate-2300.png`, crop: [0.338, 0.15, 0.482, 0.225], textPx: 42, title: `${RUN} · scripts/estimate.py`, cue: 'two', highlight: [0.755, 0.34, 0.06, 0.025] },
            ],
            focus: 'top',
            say: 'It estimates the upgrade per extension, from the lock file and each package\'s constraints: here two and a half to nine hours.',
        },
        {
            chapter: 'The project moves',
            ask: 'Move the project to the new LTS.',
            label: { eyebrow: 'typo3-project-upgrade', head: 'The project on the new LTS' },
            answer: [
                // Round 3: the same page after rung-14 on TYPO3 14.3.12, its middle (the opening shows the hero on
                // 13.4.40). textPx: "Deliver business value, upgraded with proof", measure-text.mjs
                // shots/home-desktop-14.3.12.png 0.16,0.505,0.27,0.02 → 28.
                // F5: the crop moved up to end above the page's own note "A note before the upgrade: Version 13.4.40 …"
                // (the demo content, unchanged by the upgrade); a pictures-only tester read it as the page still on 13.4.
                { image: `${FOOT}shots/home-desktop-14.3.12.png`, crop: [0, 0.3, 1, 0.28], textPx: 28, url: `${SITE}/ · TYPO3 14.3.12` },
                {
                    // The site set, as the run committed it (git show in the demo folder, F4, read-only). F2's
                    // transcript of this step printed its commands by hand (a printf shown with its newlines).
                    terminal: {
                        title: `${RUN} · on 13.4: the site set instead of the static include`,
                        source: `${FOOT}raw/f4/16-site-set-git.txt`,
                        prompt: 'git show --format="%h %s" 5da04ee -- config/sites/introduction/config.yaml',
                        lines: [
                            '5da04ee Site set bootstrap-package/full instead of the root template\'s static include (on 13.4)',
                            GAP,
                            ' rootPageId: 4',
                            ' websiteTitle: \'TYPO3 Introduction Package\'',
                            ok('+dependencies:'),
                            ok('+  - bootstrap-package/full'),
                        ],
                    },
                    cue: 'site',
                },
                {
                    terminal: {
                        title: `${RUN} · rung14.sh attempt 6, its log`,
                        // The log rung14.sh wrote (scripts/rung14.sh in ~/projects/film-runs/skills-upgrade-planning).
                        // Its "$ …" lines are the runner's own notes and not always what ran (quotes dropped, curl
                        // written to a file), and it filtered the output: so only its results are shown here.
                        source: `${FOOT}raw/17-rung14-attempt6.txt`,
                        lines: [
                            'Lock file operations: 8 installs, 29 updates, 7 removals',
                            GAP,
                            'The following database schema updates were performed:',
                            '+---------------+---------+',
                            '| Type          | Updates |',
                            '+---------------+---------+',
                            '| Add fields    | 17      |',
                            '| Add tables    | 2       |',
                            '| Change fields | 329     |',
                            '+---------------+---------+',
                            GAP,
                            ok(' [OK] No wizards available.                                                     '),
                            GAP,
                            ok('[attempt attempt6: checks passed after 29 s]'),
                        ],
                    },
                    highlight: { lines: [6, 8] },
                    cue: 'database',
                },
            ],
            focus: 'top',
            say: 'It moves the project itself to the new LTS: site configuration, TypoScript, stored content and database.',
        },
        {
            chapter: 'Behind a rollback point',
            ask: 'Run the next migration step.',
            label: { eyebrow: 'typo3-upgrade-migration', head: 'Behind a rollback point' },
            answer: [
                // The six attempts of rung-14: five rolled back in 31 to 42 s, the sixth passed in 29 s.
                // The page rendered in a 1000 x 860 CSS px window at 3 device px (capture/page-narrow.mjs), so the
                // table's text is large enough. textPx: a row, measure-text.mjs png-hd/b4-rollback-1000.png
                // 0.09,0.29,0.35,0.03 → 49.
                { image: `${FOOT}png-hd/b4-rollback-1000.png`, crop: [0.03, 0.255, 0.94, 0.6], textPx: 49, title: 'typo3-upgrade-migration · node rung-14 · each attempt behind a Git anchor and a DDEV snapshot' },
                {
                    // Attempt 4: the frontend answered 500; the rollback, in the run's own words.
                    terminal: {
                        title: `${RUN} · rung14.sh attempt 4, its log`,
                        // The runner's log (see beat 3): its own "$ curl" and "--version" notes are left out; the
                        // two git and snapshot commands below ran as shown (run() prints its arguments).
                        source: `${FOOT}raw/14-rung14-attempt4.txt`,
                        lines: [
                            '## checks',
                            GAP,
                            '## a check failed: roll back to 3568390 and rung14-attempt4-pre',
                            '$ git reset --hard 3568390',
                            'HEAD is now at 3568390 Contact form definition moved from EXT:introduction to fileadmin/form_definitions (before the package is removed)',
                            'exit=0',
                            GAP,
                            '$ ddev snapshot restore rung14-attempt4-pre',
                            '',
                            'Database snapshot rung14-attempt4-pre was restored in 7s',
                            'exit=0',
                            GAP,
                            ok('[attempt attempt4: rolled back after 41 s]'),
                        ],
                    },
                    highlight: { lines: [12, 12] },
                    cue: 'failed',
                },
            ],
            focus: 'left',
            say: 'Every step runs behind a rollback point, so a failed attempt costs minutes.',
        },
        {
            chapter: 'Where it stopped',
            ask: 'Where did this run stop?',
            label: { eyebrow: 'typo3-upgrade-retrospective', head: 'Done, open, wrong' },
            // Run again read-only by F4 in the demo folder: the harness's state and the project's history. F2's
            // transcript ended on the run's own summary ("# stopped at … done … open … wrong"), notes, not output.
            answer: {
                terminal: {
                    title: 'Claude Code · film-upgrade-demo · the harness state and the history, read-only',
                    source: `${FOOT}raw/f4/20-graph-status-rerun.txt`,
                    prompt: 'PATH=~/projects/film-runs/_skills-f2:$PATH t3u graph-status',
                    lines: [
                        '# Upgrade graph: active',
                        GAP,
                        'Ready: project-identity, dataset-freshness, extension-inventory, url-discovery, backend-group-model-decision, structured-data-inventory, webmcp-inventory',
                        GAP,
                        '- passed: 1',
                        '- pending: 64',
                        '- ready: 7',
                        GAP,
                        '$ git log --oneline',
                        '072e6ea rung-14: TYPO3 14.3, Bootstrap Package 16, without the Introduction Package',
                        '5da04ee Site set bootstrap-package/full instead of the root template\'s static include (on 13.4)',
                        '3568390 Contact form definition moved from EXT:introduction to fileadmin/form_definitions (before the package is removed)',
                        'a16615e TYPO3 13.4.40 with the Introduction Package 4.7.0 (scratch site of the upgrade films)',
                    ],
                },
                highlight: { lines: [4, 6] },
            },
            focus: 'top',
            say: 'And it reviews a run that stopped halfway: what was done, what is open, what went wrong.',
        },
    ],
})]);
