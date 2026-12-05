/**
 * skills-editor-experience in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f1-skill-runs.md, round 2, "Final lines per film").
 *
 * Evidence: footage/skills-editor-experience/ (scratch DDEV project film-skills-editor-experience, TYPO3
 * 14.3.12, visual-editor 1.12.0, workspaces, records-list-types 2.0.3, news 14.1.3; removed after the run).
 * Screenshots are 1920 x 1080 and cannot be taken again; they serve where the text the voice points at is
 * large enough (the headline on the page, 27 px) or the voice points at no text (the record views). Terminal
 * lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-editor-experience/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const SCRATCH = 'scratch TYPO3 14.3.12';

export default Object.fromEntries([skillFilm({
    slug: 'editor-experience',
    name: 'Editor experience',
    audience: 'For integrators who set up editing in TYPO3 v14.',
    music: 'focus',   // F5 round 2: the skill films' bed (factory default); 'calm' had no stated reason (consistency of the twelve)
    opening: {
        // The non-admin editor in the Visual Editor, the headline typed on the page ("Save 1 change").
        // textPx: the headline, measure-text.mjs png/ve-saved.png 0.315,0.35,0.2,0.045 → 27 (same text and size).
        picture: { image: `${FOOT}png/ve-typed.png`, textPx: 27, title: `${SCRATCH} · Visual Editor · editor` },
        say: 'Editors want to click into the page and type. Four skills let your coding agent set that up in TYPO3 version 14.',
    },
    beats: [
        {
            chapter: 'Typing on the page',
            ask: 'Editors want to type on the page.',
            label: { eyebrow: 'typo3-visual-editor', head: 'Typing on the page' },
            answer: [
                {
                    // The page template prepared for the Visual Editor (raw/visual-editor.diff).
                    terminal: {
                        title: `${SCRATCH} · Visual Editor`,
                        source: `${FOOT}raw/visual-editor.diff`,
                        lines: [
                            dim('@@ -1,17 +1,14 @@'),
                            GAP,
                            err('-page.10.20 = CONTENT'),
                            err('-page.10.20 {'),
                            GAP,
                            err('-}'),
                            '\\ No newline at end of file',
                            ok('+page.20 = PAGEVIEW'),
                            ok('+page.20 {'),
                            ok('+    paths.10 = EXT:film_site/Resources/Private/Templates/'),
                            ok('+    dataProcessing.10 = page-content'),
                            ok('+}'),
                            GAP,
                            ok('+    <f:render.contentArea contentArea="{content.main}" />'),
                        ],
                    },
                },
                {
                    // Saved: "1 change saved". textPx: the headline the editor typed, measure-text.mjs
                    // png/ve-saved.png 0.315,0.35,0.2,0.045 → 27.
                    image: `${FOOT}png/ve-saved.png`,
                    crop: [0.31, 0.2, 0.68, 0.75],
                    textPx: 27,
                    focus: [0.31, 0.34, 0.42, 0.08],
                    title: `${SCRATCH} · Visual Editor · editor`,
                    cue: 'click',
                },
                {
                    terminal: {
                        title: `Claude Code · ${SCRATCH}`,
                        source: `${FOOT}raw/ve.transcript.txt`,
                        prompt: 'ddev mysql -e "SELECT uid, header, FROM_UNIXTIME(tstamp) AS saved, t3ver_wsid FROM tt_content WHERE uid=1; SELECT h.uid, h.tablename, h.recuid, u.username, FROM_UNIXTIME(h.tstamp) AS at FROM sys_history h JOIN be_users u ON u.uid=h.userid WHERE h.tablename=\'tt_content\' ORDER BY h.uid"',
                        lines: [
                            'uid\theader\tsaved\tt3ver_wsid',
                            '1\tEditors type right on the page\t2026-12-05 14:21:19\t0',
                            'uid\ttablename\trecuid\tusername\tat',
                            '5\ttt_content\t1\teditor\t2026-12-05 14:20:37',
                            '6\ttt_content\t1\teditor\t2026-12-05 14:20:58',
                            '7\ttt_content\t1\teditor\t2026-12-05 14:21:19',
                        ],
                    },
                    highlight: { lines: [1, 1] },
                    cue: 'record',
                },
            ],
            focus: 'top',
            say: 'Templates are prepared for the Visual Editor: click the headline, type, save. The record is updated.',
        },
        {
            chapter: 'A launch date',
            ask: 'Prepare content for a launch date.',
            label: { eyebrow: 'typo3-workspaces', head: 'A launch date' },
            answer: [
                {
                    // The Publish module of workspace "Launch" in the rebuilt scratch site (3 device px): the changed
                    // headline, "Ready to publish". textPx: the row, lines.py png/f3-publish-module.png → 34.
                    image: `${FOOT}png/f3-publish-module.png`,
                    crop: [0.355, 0.4, 0.475, 0.22],
                    textPx: 34,
                    highlight: [0.742, 0.545, 0.06, 0.05],
                    title: `${SCRATCH} · Publish · workspace "Launch"`,
                },
                {
                    // The run of 14:21–14:26: the version waits in the workspace, the live page is unchanged; after
                    // the launch date the autopublish command publishes it.
                    terminal: {
                        title: `Claude Code · ${SCRATCH} · publish at 14:25:50`,
                        source: `${FOOT}raw/ws.transcript.txt`,
                        prompt: 'ddev mysql -e "SELECT uid, header, t3ver_wsid AS workspace, t3ver_stage AS stage FROM tt_content WHERE t3ver_wsid=1"',
                        lines: [
                            'uid\theader\tworkspace\tstage',
                            '2\tLaunch day: the new website is live\t1\t-10',
                            dim('$ curl -sk https://film-skills-editor-experience.ddev.site/ | grep -o -E "Editors type right on the page|Launch day: the new website is live"'),
                            'Editors type right on the page',
                            GAP,
                            dim('$ ddev exec vendor/bin/typo3 workspace:autopublish'),
                            '',
                            ok(' [OK] Published 1 workspaces.                                                   '),
                            '',
                            GAP,
                            dim('$ curl -sk https://film-skills-editor-experience.ddev.site/ | grep -o -E "Editors type right on the page|Launch day: the new website is live"'),
                            'Launch day: the new website is live',
                        ],
                    },
                    cue: 'published',
                },
            ],
            focus: 'top',
            say: 'Content is prepared in a workspace, reviewed, and published on its launch date.',
        },
        {
            chapter: 'Record views',
            ask: 'The Records module is a plain table.',
            label: { eyebrow: 'typo3-records-list-types', head: 'Record views' },
            answer: [
                // The same 23 news as cards (now with their teaser text), as a timeline and as teasers: Records List
                // Types 2.0.4 from its fix branch and the fixed skill's TSconfig (typo3-skills fixes-2026-12, 42ec71e),
                // rebuilt scratch site, 3 device px. textPx: a card title, lines.py png/f3-records-grid.png → 42.
                { image: `${FOOT}png/f3-records-grid.png`, crop: [0.425, 0.3, 0.56, 0.45], textPx: 42, title: `${SCRATCH} · Records · Grid view · Records List Types 2.0.4` },
                { image: `${FOOT}png/f3-records-timeline.png`, crop: [0.425, 0.3, 0.56, 0.45], textPx: 36, title: `${SCRATCH} · Records · Timeline view`, cue: 'timeline' },
                { image: `${FOOT}png/f3-records-teaser.png`, crop: [0.425, 0.3, 0.56, 0.45], textPx: 42, title: `${SCRATCH} · Records · Teaser view`, cue: 'teasers' },
                {
                    // The site package's TSconfig as the fixed skill writes it: the view is appended with addToList, and
                    // the site package requires the extension so this loads after the extension's own defaults.
                    terminal: {
                        title: 'packages/film_site/Configuration/page.tsconfig',
                        source: `${FOOT}raw/records-f3.transcript.txt`,
                        prompt: 'cat packages/film_site/Configuration/page.tsconfig',
                        lines: [
                            'mod.web_list.viewMode {',
                            '    default = grid',
                            '    allowed := addToList(timeline)',
                            '',
                            '    types.timeline {',
                            '        label = Timeline',
                            '        icon = actions-calendar',
                            '        template = TimelineView',
                            GAP,
                            'mod.web_list.gridView.cols = 3',
                            'mod.web_list.gridView.table.tx_news_domain_model_news {',
                            '    titleField = title',
                            '    descriptionField = teaser',
                        ],
                    },
                    highlight: { lines: [2, 2] },
                    cue: 'TSconfig',
                },
            ],
            focus: 'right',
            say: 'Records appear as cards, a timeline or teasers, set in TSconfig, with nothing in the core patched.',
        },
        {
            chapter: 'An editor plugin',
            ask: 'Add a timestamp button to the editor.',
            label: { eyebrow: 'typo3-ckeditor5', head: 'An editor plugin' },
            answer: [
                {
                    // The record form in the rebuilt scratch site (3 device px): the "Timestamp" button in the toolbar,
                    // the time it inserted. textPx: the text line, measure-text.mjs png/f3-rte-timestamp.png
                    // 0.21,0.6,0.3,0.035 → 35.
                    image: `${FOOT}png/f3-rte-timestamp.png`,
                    crop: [0.2, 0.5, 0.5, 0.16],
                    textPx: 35,
                    highlight: [0.358, 0.53, 0.085, 0.05],
                    title: `${SCRATCH} · record form · CKEditor 5`,
                },
                {
                    terminal: {
                        title: `${SCRATCH} · RTE preset Film.yaml`,
                        source: `${FOOT}raw/film_site/Configuration/RTE/Film.yaml`,
                        lines: [
                            'editor:',
                            '  config:',
                            '    importModules:',
                            '      - { module: \'@film/film-site/ckeditor/timestamp.js\', exports: [\'Timestamp\'] }',
                            '    toolbar:',
                            '      items:',
                            '        - bold',
                            GAP,
                            '        - timestamp',
                        ],
                    },
                    cue: 'preset',
                },
                {
                    // The saved text of the rebuilt site: the button pressed at 16:00 and at 16:06, both saved.
                    terminal: {
                        title: `Claude Code · ${SCRATCH} · rebuilt 2026-12-05`,
                        source: `${FOOT}raw/rebuild-f3.transcript.txt`,
                        prompt: 'ddev mysql -e "SELECT uid, t3ver_wsid, bodytext FROM tt_content"',
                        lines: [
                            'uid\tt3ver_wsid\tbodytext',
                            '1\t0\t<p>This website is made with <a href="https://typo3.org" target="_blank">TYPO3</a>. Updated: 2026-12-05 16:00 Updated: 2026-12-05 16:06</p>',
                            GAP,
                        ],
                    },
                    cue: 'time',
                },
            ],
            focus: 'top',
            say: 'And the rich-text editor gets its own preset and plugins: here a button that inserts the time.',
        },
    ],
})]);
