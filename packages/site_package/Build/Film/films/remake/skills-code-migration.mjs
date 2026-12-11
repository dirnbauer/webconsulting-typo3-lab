/**
 * skills-code-migration in the design of 2026-12-05, round 3 of the assembly (film worker F4): a new
 * run on a new subject, with the skills as they will be released (github.com/dirnbauer/typo3-skills, branch
 * fixes-2026-12 at 6095a84, cloned read-only to ~/projects/film-runs/_skills-f4).
 *
 * Subject: in2code/instagram 13.0.1 (GPL-2.0-or-later; newest release requires TYPO3 ^12.4 || ^13.4; public,
 * github.com/in2code-de/instagram at 10d5fe3), a plugin with a FlexForm, a page-module preview and a backend
 * form element. Scratch clone ~/projects/film-runs/skills-code-migration-2/instagram (origin removed, branch
 * film/v14, nothing pushed), tool project tools/ (TYPO3 13.4, Rector 2.9.3, typo3-rector, Fractor), scratch
 * TYPO3 14.3.12 in DDEV (film-code-migration, site14/, removed afterwards).
 *
 * Evidence: footage/skills-code-migration/raw/r3/ (every command recorded by capture/rec-f4.sh, which prints the
 * exact command it runs), shots-hd/r3-*.png (capture/site-shots-hd.mjs, jobs-r3*.json). The earlier subject
 * (powermail_cond, F2's run) stays in raw/ and png/; raw/r3/probe-glossary2/ holds the probe of jweiland/glossary2,
 * rejected because Fractor had nothing but formatting to change.
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-code-migration/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const SITE = 'film-code-migration.ddev.site';
const RUN = 'Claude Code · in2code/instagram';
const SCANNER = 'php ~/projects/film-runs/_skills-f4/typo3-skills/skills/typo3-upgrade-run/scripts/extension-scanner.php --root=../skills-code-migration/tools-v14 --path=instagram';

export default Object.fromEntries([skillFilm({
    slug: 'code-migration',
    name: 'Automated code migration',
    audience: 'For extension developers and agencies who move extensions to TYPO3 v14.',
    opening: {
        // The migrated plugin in the page module of TYPO3 14.3.12: its preview, the hand fix of beat 5.
        // F5 round 2 (planning thread's decision): the migrated plugin's form in the backend of 14.3.12 (the record's
        // Plugin tab with its fields), not the page module with the extension's "No feed found" notice.
        // F5 round 3: the record's General tab (the same capture job, shots-hd/r3-edit-general.png), cropped below the
        // tab bar: Type "Instagram", Header "Our Instagram". The Plugin tab's required fields are empty in the capture
        // (the scratch site had no Instagram app) and read as errors; the scratch project was removed after the run,
        // so a capture with them filled cannot be made without rebuilding it.
        // textPx: the field labels ("Type", "Header"), measure-text.mjs shots-hd/r3-edit-general.png 0.25,0.845,0.3,0.04 → 46.
        picture: { image: `${FOOT}shots-hd/r3-edit-general.png`, crop: [0.22, 0.5, 0.5, 0.5], textPx: 46, url: `${SITE}/typo3/record/edit · Instagram plugin · TYPO3 14.3.12` },
        say: 'An extension written for TYPO3 13 runs on 14.3: your coding agent migrates it in steps you can review.',
    },
    beats: [
        {
            chapter: 'What breaks',
            ask: 'What breaks if we move this to TYPO3 14?',
            label: { eyebrow: 'typo3-upgrade-run', head: 'The Extension Scanner of 14.3' },
            answer: {
                terminal: {
                    title: `${RUN} · scanner of 14.3.12`,
                    source: `${FOOT}raw/r3/01-scanner-before.txt`,
                    prompt: SCANNER,
                    lines: [
                        'Extension scanner (TYPO3 14.3.12, 23 Core matchers): 32 file(s) in 1 package(s); 10 strong, 4 weak, 1 known false positive(s), 0 parse error(s), 0 ignored file(s)',
                        GAP,
                        '  STRONG ~/projects/film-runs/skills-code-migration-2/instagram/Classes/Hooks/PageLayoutView/AbstractPreviewRenderer.php:67 Usage of class "TYPO3\\CMS\\Backend\\View\\PageLayoutView"',
                        GAP,
                        '  STRONG ~/projects/film-runs/skills-code-migration-2/instagram/Classes/Utility/BackendUtility.php:65 Use of static class method call "TYPO3\\CMS\\Core\\Utility\\GeneralUtility::_GET()"',
                        GAP,
                        '  FALSE+ ~/projects/film-runs/skills-code-migration-2/instagram/ext_localconf.php:12 Method "configurePlugin()" needs at least 5 arguments.',
                        '         configurePlugin() without $pluginType is valid since #105538 (fifth parameter optional in the installed Extbase); Core scanner false positive',
                    ],
                },
                highlight: { lines: [0, 0] },
            },
            focus: 'top',
            say: 'First the Extension Scanner of version 14: ten breaking changes, and one false alarm it marks as such.',
        },
        {
            chapter: 'Rector, until nothing is left',
            ask: 'Fix the deprecated PHP calls in Classes.',
            label: { eyebrow: 'typo3-rector', head: 'Until nothing is left' },
            answer: [
                {
                    // One of the 21 files: GeneralUtility::_GET(), removed in 14, becomes the request's query.
                    terminal: {
                        title: `${RUN} · Rector (git diff)`,
                        source: `${FOOT}raw/r3/02b-rector.diff`,
                        lines: [
                            dim('--- a/Classes/Utility/BackendUtility.php'),
                            dim('+++ b/Classes/Utility/BackendUtility.php'),
                            GAP,
                            err("-        if (GeneralUtility::_GET('route') !== null) {"),
                            err("-            $routePath = (string)GeneralUtility::_GET('route');"),
                            ok("+        if (($GLOBALS['TYPO3_REQUEST']->getQueryParams()['route'] ?? null) !== null) {"),
                            ok("+            $routePath = (string)($GLOBALS['TYPO3_REQUEST']->getQueryParams()['route'] ?? null);"),
                            GAP,
                            err('-            $getParameters = GeneralUtility::_GET();'),
                            ok("+            $getParameters = $GLOBALS['TYPO3_REQUEST']->getQueryParams();"),
                        ],
                    },
                },
                {
                    terminal: {
                        title: `${RUN} · Rector, two passes`,
                        source: `${FOOT}raw/r3/02-rector.txt`,
                        prompt: 'vendor/bin/rector process --dry-run --no-progress-bar --config rector-instagram.php',
                        lines: [
                            '',
                            '21 files with changes',
                            GAP,
                            '$ vendor/bin/rector process --no-progress-bar --config rector-instagram.php',
                            GAP,
                            ' [OK] 21 files have been changed by Rector',
                            'exit=0',
                            '$ vendor/bin/rector process --dry-run --no-progress-bar --config rector-instagram.php',
                            '',
                            '1 file with changes',
                            GAP,
                            '$ vendor/bin/rector process --no-progress-bar --config rector-instagram.php',
                            GAP,
                            ' [OK] 1 file has been changed by Rector',
                            'exit=0',
                            '$ vendor/bin/rector process --dry-run --no-progress-bar --config rector-instagram.php',
                            '',
                            ok(' [OK] Rector is done!'),
                        ],
                    },
                    highlight: { lines: [17, 17] },
                    cue: 'apply',
                },
            ],
            focus: 'top',
            say: 'Rector fixes deprecated PHP: dry run, read the diff, apply, and run again until it reports nothing left.',
        },
        {
            chapter: 'Fractor for the FlexForm',
            ask: 'Rector left the FlexForm alone.',
            label: { eyebrow: 'typo3-fractor', head: 'What Rector does not read' },
            answer: [
                {
                    terminal: {
                        title: `${RUN} · Fractor (git diff)`,
                        source: `${FOOT}raw/r3/03b-fractor.diff`,
                        lines: [
                            dim('--- a/Configuration/FlexForms/FlexFormPi1.xml'),
                            dim('+++ b/Configuration/FlexForms/FlexFormPi1.xml'),
                            GAP,
                            '                             <placeholder>12345678901234567</placeholder>',
                            err('-                            <eval>trim,required</eval>'),
                            ok('+                            <eval>trim</eval>'),
                            ok('+                            <required>1</required>'),
                            GAP,
                            '                         <label>Limit</label>',
                            '                         <config>',
                            err('-                            <type>input</type>'),
                            ok('+                            <type>number</type>'),
                            '                             <default>12</default>',
                            err('-                            <eval>trim,int</eval>'),
                            ok('+                            <eval>trim</eval>'),
                        ],
                    },
                },
                // The plugin's form in TYPO3 14.3.12: the required fields are marked, Limit is a number with a slider.
                // textPx: "App ID", measure-text.mjs shots-hd/r3-edit-plugin-tall.png 0.265,0.405,0.1,0.025 → 38.
                // F5: highlight on the first required field (its marker, label and the empty field with the extension's
                // placeholder): without it a pictures-only tester read the red fields as an error, not as "required".
                { image: `${FOOT}shots-hd/r3-edit-plugin-tall.png`, crop: [0.24, 0.395, 0.66, 0.37], textPx: 38, highlight: [0.25, 0.408, 0.452, 0.058], url: `${SITE}/typo3/record/edit · Instagram plugin · TYPO3 14.3.12`, cue: 'required' },
            ],
            focus: 'top',
            say: 'Fractor does the same for what Rector does not read: here the FlexForm, with required fields and a number field.',
        },
        {
            chapter: 'By hand, then running',
            ask: 'Make this extension work with TYPO3 14.',
            label: { eyebrow: 'typo3-extension-upgrade', head: 'By hand, then running' },
            answer: [
                {
                    // Neither tool replaces the removed tt_content_drawItem hook: the agent registers a preview
                    // renderer and the FlexForm through registerPlugin() (raw/r3/09-hand-fix.diff, commits f29a91f, 216e7c4).
                    terminal: {
                        title: `${RUN} · the hand fix (git diff)`,
                        source: `${FOOT}raw/r3/09-hand-fix.diff`,
                        lines: [
                            dim('--- a/Configuration/TCA/Overrides/tt_content.php'),
                            dim('+++ b/Configuration/TCA/Overrides/tt_content.php'),
                            GAP,
                            err("-ExtensionUtility::registerPlugin('instagram', 'Pi1', 'Instagram');"),
                            ok('+$pluginSignature = ExtensionUtility::registerPlugin('),
                            GAP,
                            ok("+    'FILE:EXT:instagram/Configuration/FlexForms/FlexFormPi1.xml'"),
                            ok('+);'),
                            ok("+$GLOBALS['TCA']['tt_content']['types'][$pluginSignature]['previewRenderer'] ="),
                            ok('+    \\In2code\\Instagram\\Preview\\Pi1PreviewRenderer::class;'),
                            GAP,
                            err('-ExtensionManagementUtility::addPiFlexFormValue('),
                        ],
                    },
                },
                {
                    terminal: {
                        title: `${RUN} · scanner after the fix`,
                        source: `${FOOT}raw/r3/07-scanner-after-hand-fix.txt`,
                        prompt: SCANNER,
                        lines: [
                            'Extension scanner (TYPO3 14.3.12, 23 Core matchers): 31 file(s) in 1 package(s); 0 strong, 1 weak, 1 known false positive(s), 0 parse error(s), 0 ignored file(s)',
                        ],
                    },
                    highlight: { lines: [0, 0] },
                    cue: 'nothing',
                },
                // The plugin in the page module of TYPO3 14.3.12, rendered by the new preview renderer (no feed is
                // imported: the scratch site has no Instagram account). textPx: as the opening → 36.
                // F5 round 2: the plugin's form on 14.3.12 instead of the page module ("No feed found": no Instagram
                // account on the scratch site). textPx: "Our Instagram", as the opening → 86.
                // F5 round 3: the General tab, as the opening. textPx: the field labels → 46.
                { image: `${FOOT}shots-hd/r3-edit-general.png`, crop: [0.22, 0.47, 0.56, 0.485], textPx: 46, url: `${SITE}/typo3/record/edit · Instagram plugin · TYPO3 14.3.12`, cue: 'runs' },
            ],
            focus: 'top',
            say: 'What no tool does, the agent fixes by hand: the page-module preview. Nothing strong is left, and the plugin runs on 14.3.',
        },
    ],
})]);
