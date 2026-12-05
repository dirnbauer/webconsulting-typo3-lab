/**
 * skills-proven-site-upgrade in the design of 2026-12-05: the final lines of the proof run of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f2-skill-runs.md, 9.4 and 9.7), assembled by F4 (films-f4-assembly.md).
 *
 * The run: scratch DDEV project film-upgrade-proof (~/projects/film-upgrade-proof, removed after the run; folder
 * kept, read-only here), TYPO3 13.4.40 → 14.3.12, harness t3u 2.1.0 with typo3-upgrade-run.patch applied before
 * anything was sealed.
 * Evidence: footage/skills-proven-site-upgrade/ (manifest.json, "f4").
 *   raw/proof/09a, 09, 20, 30           F2's transcripts of the proof run
 *   raw/proof/06-07-selftest-seal.txt   = cat raw/proof/06-selftest.txt raw/proof/07-seal.txt (F4)
 *   shots/home-desktop-13.4.40.png, shots/home-desktop-14.3.12.png   the home page, desktop, as the harness captured
 *       it before and after (copied by F4 from ~/projects/film-upgrade-proof/.typo3-update/decisions/evidence/,
 *       the evidence of acceptance APR-005)
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-proven-site-upgrade/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const SITE = 'film-upgrade-proof.ddev.site';
const RUN = 'Claude Code · film-upgrade-proof';

export default Object.fromEntries([skillFilm({
    slug: 'proven-site-upgrade',
    name: 'Proven site upgrade',
    audience: 'For agencies who upgrade client sites and have to show nothing broke.',
    opening: {
        // The upgraded site on TYPO3 14.3.12. textPx: the heading "Deliver business value, upgraded with proof",
        // measure-text.mjs shots/home-desktop-14.3.12.png 0.16,0.505,0.27,0.02 → 28.
        picture: { image: `${FOOT}shots/home-desktop-14.3.12.png`, crop: [0, 0.39, 1, 0.49], textPx: 28, url: `${SITE}/ · TYPO3 14.3.12` },
        say: 'An upgrade is done when nothing changed that nobody accepted. Four skills let your coding agent prove it.',
    },
    beats: [
        {
            chapter: 'A read-only preflight',
            ask: 'Start the discovery for our site update.',
            label: { eyebrow: 'typo3-upgrade-intake', head: 'A read-only preflight' },
            answer: [
                {
                    terminal: {
                        // The node's evidence file as the agent wrote it (the harness keeps it as
                        // .typo3-update/nodes/intake/preflight.txt; no recorder). One of its commands cannot have run as
                        // written ("ddev mysql -e \"select … from pages / tt_content / sys_file\""): it and its three
                        // result lines are left out. The site is gone, so nothing here could be run again.
                        title: `${RUN} · the preflight evidence`,
                        source: `${FOOT}raw/proof/09a-intake-preflight.txt`,
                        lines: [
                            '## 1 Repository and runtime',
                            GAP,
                            '$ ddev exec vendor/bin/typo3 --version',
                            'TYPO3 CMS 13.4.40 (Application Context: Production) - PHP 8.3.32',
                            '',
                            '## 2 Database and files',
                            GAP,
                            '$ find public/fileadmin -type f -not -path "*/_processed_/*" | wc -l',
                            '87',
                            GAP,
                            '## 3 Sites, languages, URLs',
                            GAP,
                            '$ curl -s -o /dev/null -w \'%{http_code}\' https://film-upgrade-proof.ddev.site/da/',
                            err('404'),
                            '$ curl -s -o /dev/null -w \'%{http_code}\' https://film-upgrade-proof.ddev.site/sitemap.xml',
                            err('404'),
                        ],
                    },
                },
                {
                    terminal: {
                        title: `${RUN} · the graph after the preflight`,
                        source: `${FOOT}raw/proof/09-intake-close.txt`,
                        prompt: 't3u node-close --node intake --outcome pass --evidence nodes/intake/evidence.md',
                        lines: [
                            ok('[t3u] ✓ Node intake closed as pass; 1 route(s) activated.'),
                            '[t3u] ✓ intake: pass',
                            '$ t3u graph-next',
                            '[t3u] · project-identity -> typo3-upgrade-intake [machine-load]',
                            '[t3u] · dataset-freshness -> typo3-upgrade-intake [ddev-stateful, machine-load]',
                            '[t3u] · extension-inventory -> typo3-upgrade-intake [machine-load]',
                            '[t3u] · url-discovery -> typo3-upgrade-intake [browser-proof, machine-load]',
                            '[t3u] · backend-group-model-decision -> typo3-backend-rights [machine-load]',
                            '[t3u] · structured-data-inventory -> typo3-structured-data [browser-proof, machine-load]',
                            '[t3u] · webmcp-inventory -> typo3-webmcp [browser-proof, machine-load]',
                            '[t3u] ✓ 7 node(s) ready',
                        ],
                    },
                    highlight: { lines: [0, 0] },
                    cue: 'extensions',
                },
            ],
            focus: 'top',
            say: 'First a read-only preflight: repository, runtime, database, files, extensions and risks.',
        },
        {
            chapter: 'The sealed baseline',
            ask: 'Capture the site before we touch it.',
            label: { eyebrow: 'typo3-upgrade-baseline', head: 'Shot twice, then sealed' },
            answer: [
                // The untouched site on 13.4.40, one of the 360 captures of Baseline A. textPx: the hero headline,
                // measure-text.mjs shots/home-desktop-13.4.40.png 0.3,0.135,0.4,0.025 → 38.
                { image: `${FOOT}shots/home-desktop-13.4.40.png`, crop: [0.05, 0, 0.9, 0.39], textPx: 38, url: `${SITE}/ · TYPO3 13.4.40 · Baseline A` },
                {
                    terminal: {
                        title: `${RUN} · self-test and seal`,
                        source: `${FOOT}raw/proof/06-07-selftest-seal.txt`,
                        prompt: 't3u selftest-determinism --fresh-browser',
                        lines: [
                            GAP,
                            '[t3u] → self-test pass A',
                            GAP,
                            '[t3u] → stage 3 complete: 360 screenshot(s)',
                            '[t3u] → self-test pass B (fresh browser)',
                            GAP,
                            '[t3u] → stage 3 complete: 360 screenshot(s)',
                            ok('[t3u] ✓ Determinism proven over 360 captures. Comparisons are now permitted. Pass B was promoted to the unsealed Baseline A capture.'),
                            GAP,
                            '$ t3u seal-baseline --id A-original',
                            ok('[t3u] ✓ Baseline A-original sealed: 961 files, SHA256SUMS c4261bf61ed10371…'),
                        ],
                    },
                    highlight: { lines: [7, 10] },
                    cue: 'twice',
                },
            ],
            focus: 'top',
            say: 'Then the untouched site is shot twice until both match, then sealed as the baseline.',
        },
        {
            chapter: 'Step by step to 14.3',
            ask: 'Update this project to 14.3 in DDEV.',
            label: { eyebrow: 'typo3-upgrade-run', head: 'Step by step to 14.3' },
            // Round 3: the skills as they will be released (typo3-upgrade-run/-migration daf10fe, typo3-project-upgrade
            // ec88b71) run database:updateschema before extension:setup on a 13.4 database and replace the root
            // template's static include by the site set. The run met both problems first (extension:setup failed,
            // the frontend answered 500); the beat shows the steps the released skills prescribe, as the run
            // performed them in loop 140 (raw/proof/20-loop140.txt, written by step.sh, which prints the exact command).
            answer: [
                {
                    terminal: {
                        title: `${RUN} · loop 140, rung-14 · schema first`,
                        source: `${FOOT}raw/proof/20-loop140.txt`,
                        lines: [
                            '## iteration 2, d: recovery: extension:setup logs in the CLI user before it migrates; schema first with typo3-console',
                            '$ ddev composer require -W --no-interaction helhum/typo3-console:^9 && ddev mutagen sync && ddev exec vendor/bin/typo3 database:updateschema \'*.add,*.change\'',
                            GAP,
                            'The following database schema updates were performed:',
                            '+---------------+---------+',
                            '| Type          | Updates |',
                            '+---------------+---------+',
                            '| Add fields    | 17      |',
                            '| Add tables    | 2       |',
                            '| Change fields | 329     |',
                            '+---------------+---------+',
                            'exit=0  [13 s]',
                        ],
                    },
                },
                {
                    terminal: {
                        title: `${RUN} · loop 140, rung-14 · extension setup and wizards`,
                        source: `${FOOT}raw/proof/20-loop140.txt`,
                        lines: [
                            '## iteration 2, e: extension setup, upgrade wizards to a fixed point, reference index',
                            '$ ddev exec vendor/bin/typo3 extension:setup && ddev exec vendor/bin/typo3 upgrade:run --no-interaction && ddev exec vendor/bin/typo3 upgrade:list && ddev exec vendor/bin/typo3 referenceindex:update && ddev exec vendor/bin/typo3 cache:flush',
                            ' [OK] Extension(s) "core, extbase, fluid, install, backend, frontend, dashboard,',
                            '      fluid_styled_content, filelist, impexp, form, seo, sys_note, belog,       ',
                            '      beuser, extensionmanager, felogin, info, reactions, recycler,             ',
                            '      rte_ckeditor, tstemplate, viewpage, webhooks, bootstrap_package,          ',
                            '      typo3_console" successfully set up.                                       ',
                            GAP,
                            ok(' [OK] No wizards available.                                                     '),
                        ],
                    },
                    cue: 'step',
                },
                {
                    terminal: {
                        title: `${RUN} · loop 140, rung-14 · the site set, then the checks`,
                        source: `${FOOT}raw/proof/20-loop140.txt`,
                        lines: [
                            '## iteration 3: the site set bootstrap-package/full instead of the root template\'s static include (constants stay, one is conditional)',
                            GAP,
                            '$ ddev exec vendor/bin/typo3 --version | grep \'TYPO3 CMS\'; for u in / /de/ /content-examples/form-elements/forms /typo3/; do echo "$u $(curl -sk -o /dev/null -w \'%{http_code}\' https://film-upgrade-proof.ddev.site$u)"; done; echo "<form> on the form page: $(curl -sk https://film-upgrade-proof.ddev.site/content-examples/form-elements/forms | grep -c \'<form\')"; ddev exec vendor/bin/typo3 upgrade:list | tail -1',
                            'TYPO3 CMS 14.3.12 (Application Context: Production)',
                            ok('/ 200'),
                            ok('/de/ 200'),
                            ok('/content-examples/form-elements/forms 200'),
                            ok('/typo3/ 200'),
                        ],
                    },
                    highlight: { lines: [3, 7] },
                    cue: 'step',
                },
            ],
            focus: 'top',
            say: 'The agent upgrades the site from version 12 or 13 to 14.3 in DDEV, step by step.',
        },
        {
            chapter: 'Nothing unexplained',
            ask: 'Is it done?',
            label: { eyebrow: 'typo3-upgrade-closure', head: 'Nothing unexplained' },
            answer: [
                // Round 3: the footer of the home page, desktop, before (Baseline A, 13.4.40, left) and after (14.3.12,
                // right), side by side at 1:1 and bottom-aligned (capture/footer-pair.sh): the band above is 40 px
                // taller and the social icons are reversed, accepted as Bootstrap Package 16 (APR-005). The voice
                // points at the difference, not at a text.
                // F5: the same pair with a band above each half naming it (capture/footer-pair-labelled.py; the captures
                // themselves unchanged): two blind testers could not tell which side was before and which after.
                // textPx: the band's labels, measure-text.mjs shots/footer-before-after-labelled.png 0.01,0.01,0.45,0.075 → 36.
                // F5 round 2: labels per picture (the label band, then each picture's window title), so the verdict
                // can carry what "declared" means: differences recorded and accepted before the compare (APR-005 here).
                { image: `${FOOT}shots/footer-before-after-labelled.png`, crop: [0, 0, 1, 1], textPx: 36, url: `${SITE}/ · footer · 13.4.40 (Baseline A) | 14.3.12`, label: { eyebrow: 'typo3-upgrade-closure', head: 'Nothing unexplained' } },
                {
                    terminal: {
                        title: `${RUN} · final compare-all, loop 140`,
                        source: `${FOOT}raw/proof/30-compare-all-final.txt`,
                        prompt: 't3u compare-all --loop 140 --before .typo3-update/baseline/A-original --after .typo3-update/captures/after',
                        lines: [
                            '[t3u] ✓ HTTP/metadata: 1/80 identical, 0 different, 79 declared, 0 missing',
                            '[t3u] ✓ DOM: 0/80 identical, 80 declared',
                            '[t3u] ✓ Visual: 0/360 identical, 0 different, 360 declared, 0 error(s)',
                            '[t3u] ✓ Loop gate: green',
                            ok('[t3u] ✓ HTTP, DOM and visual proof identical; loop gate green'),
                            'exit=0',
                        ],
                    },
                    highlight: { lines: [2, 4] },
                    label: { eyebrow: 'declared', head: 'differences accepted before the compare' },
                    cue: 'three',
                },
            ],
            focus: 'top',
            say: 'At the end it compares every page with the baseline: three hundred and sixty screenshots, nothing unexplained.',
        },
    ],
    close: { say: 'It never refreshes the baseline to make a difference disappear. Open source: clone the skills.' },
})]);
