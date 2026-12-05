/**
 * skills-content-modelling in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f1-skill-runs.md, round 2, "Final lines per film").
 *
 * Evidence: footage/skills-content-modelling/ (scratch DDEV project film-skills-content-modelling, TYPO3
 * 14.3.12, Content Blocks 2.4, news 14.1; removed after the run). Terminals are lines copied verbatim from
 * raw/ (the file is named in `source`; a gap is a whole-line "…"; footage/_tools/verify-film-lines.mjs
 * checks it). The backend screenshots of the scratch site are 1920 x 1080 with 13–16 px text: they serve
 * only where the voice points at no text (`evidence: 'visual'`); the wizard picture needs a new capture.
 *
 * Sources shown in the film's page description (round 2, "Attribution"):
 *   City data © GeoNames (geonames.org), CC BY 4.0, via the datasets/world-cities project.
 *   News texts: the TYPO3 Core changelog 12.0–14.3, © TYPO3 contributors, GPL-2.0-or-later.
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-content-modelling/';
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const SCRATCH = 'scratch TYPO3 14.3.12';

export default Object.fromEntries([skillFilm({
    slug: 'content-modelling',
    name: 'Content modelling and data',
    audience: 'For developers and integrators who model content in TYPO3 v14.',
    music: 'focus',
    description: '<p>For developers and integrators who model content in TYPO3 v14. Narrated, with selectable captions.</p>'
        + '<p>City data © GeoNames (geonames.org), licensed under CC BY 4.0 (creativecommons.org/licenses/by/4.0/). Taken from the '
        + 'datasets/world-cities project; six countries selected and turned into a page tree for this film. News texts: the TYPO3 '
        + 'Core changelog 12.0–14.3, © TYPO3 contributors, GPL-2.0-or-later (github.com/TYPO3/typo3); shortened and imported as '
        + 'news for this film.</p>',
    opening: {
        // The saved Teaser in the page module of the scratch site (rebuilt by F3, 3 device px): headline, image,
        // link text. The opening's voice names no text on it.
        picture: { image: `${FOOT}png/f3-page-module.png`, evidence: 'visual', title: `${SCRATCH} · page module` },
        say: 'New content types, imported records and translations, and not one broken relation: four skills for the data side of TYPO3 version 14.',
    },
    beats: [
        {
            chapter: 'One config file',
            ask: 'A teaser: headline, image and link.',
            label: { eyebrow: 'typo3-content-blocks', head: 'One config file' },
            answer: [
                {
                    // The whole content type, as the run wrote it (raw/teaser-content-block/config.yaml).
                    terminal: {
                        title: `${SCRATCH} · film/teaser · config.yaml`,
                        source: `${FOOT}raw/teaser-content-block/config.yaml`,
                        lines: [
                            'name: film/teaser',
                            'typeName: film_teaser',
                            GAP,
                            'fields:',
                            '  -',
                            '    identifier: header',
                            '    useExistingField: true',
                            '  -',
                            '    identifier: image',
                            '    type: File',
                            GAP,
                            '  -',
                            '    identifier: link',
                            '    type: Link',
                            GAP,
                            '  -',
                            '    identifier: link_text',
                            '    type: Text',
                        ],
                    },
                },
                {
                    // The editor's content wizard with the new Teaser (rebuilt scratch site, 3 device px; the labels of
                    // the kickstart, as in the run). textPx: its description line, lines.py png/f3-wizard.png → 35.
                    image: `${FOOT}png/f3-wizard.png`,
                    crop: [0.115, 0.1, 0.465, 0.36],
                    textPx: 35,
                    highlight: [0.31, 0.335, 0.25, 0.07],
                    title: `${SCRATCH} · New Page Content`,
                    cue: 'wizard',
                },
            ],
            focus: 'top',
            say: 'Ask for a teaser element. The agent defines it in one config file, and it is in the editor\'s wizard at once.',
        },
        {
            chapter: 'Records through the DataHandler',
            ask: 'Build a page tree from this spreadsheet.',
            label: { eyebrow: 'typo3-datahandler', head: 'A page tree' },
            answer: [
                {
                    // The page tree the import built: country > region > city (rebuilt scratch site, 3 device px).
                    // textPx: the page titles, lines.py png/f3-pagetree.png → 48.
                    image: `${FOOT}png/f3-pagetree.png`,
                    crop: [0.27, 0.5, 0.3, 0.42],
                    textPx: 48,
                    title: `${SCRATCH} · page tree · GeoNames cities, CC BY 4.0`,
                },
                {
                    terminal: {
                        title: 'Claude Code · scratch TYPO3 · GeoNames cities, CC BY 4.0',
                        source: `${FOOT}raw/import.transcript.txt`,
                        prompt: 'ddev exec php scripts/import-pages.php cities.csv 1',
                        lines: [
                            'read 490 rows from cities.csv',
                            'Austria       70 pages (country uid 2)',
                            'Switzerland  116 pages (country uid 72)',
                            'Czechia      138 pages (country uid 188)',
                            'Hungary      163 pages (country uid 326)',
                            'Slovenia      19 pages (country uid 489)',
                            'Slovakia      70 pages (country uid 508)',
                            ok('created 576 pages, DataHandler errors: 0'),
                            dim('$ ddev exec vendor/bin/typo3 referenceindex:update --check'),
                            GAP,
                            'Update index of table pages',
                            GAP,
                            ' 577/577 [] 100%',
                            GAP,
                            ' [WARNING] 586 records from 25 tables were checked/updated. Updates: 3          ',
                        ],
                    },
                    highlight: { lines: [7, 7] },
                    cue: 'DataHandler',
                },
            ],
            focus: 'top',
            say: '576 pages from a spreadsheet go through the DataHandler, so the reference index and the page tree stay right.',
        },
        {
            chapter: 'Labels, not field names',
            ask: 'Editors see raw field names.',
            label: { eyebrow: 'typo3-translations', head: 'Labels, not field names' },
            answer: [
                {
                    // The Teaser's form with the kickstart's labels: field names (rebuilt scratch site, 3 device px).
                    // textPx: the field labels, lines.py png/f3-labels-before.png → 35.
                    image: `${FOOT}png/f3-labels-before.png`,
                    crop: [0.19, 0.45, 0.5, 0.52],
                    textPx: 35,
                    title: `${SCRATCH} · Teaser · labels.xlf of the kickstart`,
                },
                {
                    // The same form with the labels the run wrote (raw/labels.diff, XLIFF 2.0).
                    image: `${FOOT}png/f3-labels-after.png`,
                    crop: [0.19, 0.45, 0.5, 0.52],
                    textPx: 35,
                    title: `${SCRATCH} · Teaser · labels.xlf, XLIFF 2.0`,
                    cue: 'real',
                },
                {
                    terminal: {
                        title: `Claude Code · ${SCRATCH}`,
                        source: `${FOOT}raw/labels.transcript.txt`,
                        prompt: 'for f in packages/film_site/ContentBlocks/ContentElements/teaser/language/*.xlf; do echo "$f duplicate ids: $(grep -o "unit id=\\"[^\\"]*\\"" $f | sort | uniq -d | wc -l | tr -d " ")"; done',
                        lines: [
                            'packages/film_site/ContentBlocks/ContentElements/teaser/language/de.labels.xlf duplicate ids: 0',
                            'packages/film_site/ContentBlocks/ContentElements/teaser/language/labels.xlf duplicate ids: 0',
                        ],
                    },
                    cue: 'duplicate',
                },
            ],
            focus: 'top',
            say: 'It fixes labels and XLIFF files: real labels instead of field names, and no duplicate ids.',
        },
        {
            chapter: 'A tagged archive',
            ask: 'Tag our news archive.',
            label: { eyebrow: 'typo3-news-tags', head: 'A tagged archive' },
            answer: [
                {
                    // One of the 1,255 news with its tags (rebuilt scratch site, 3 device px). textPx: the tag names,
                    // lines.py png/f3-news-tags.png → 36.
                    image: `${FOOT}png/f3-news-tags.png`,
                    crop: [0.24, 0.45, 0.42, 0.5],
                    textPx: 36,
                    title: `${SCRATCH} · a news record · Tags`,
                },
                {
                    terminal: {
                        title: 'Claude Code · scratch TYPO3 · 1,255 news',
                        source: `${FOOT}raw/news.transcript.txt`,
                        prompt: 'ddev exec vendor/bin/typo3 filmsite:news:assign-tags --reset --force',
                        lines: [
                            GAP,
                            'Storage PID: 578   Limit: 1500   Tags catalogue: 55   Per-news: 5..10   Mode: WRITE',
                            'Reset done.',
                            'Created 55 new tag(s) via DataHandler.',
                            'Loaded 1255 news rows.',
                            GAP,
                            '  total news           1255  ',
                            '  min                  0     ',
                            '  p25                  3     ',
                            '  median               5     ',
                            '  p75                  7     ',
                            '  max                  10    ',
                            '  avg                  5.12  ',
                            '  unmatched (0 tags)   4     ',
                            '  MM rows inserted     6422  ',
                            GAP,
                            ok(' [OK] Tagged 1255 news with 6422 MM rows.                                       '),
                        ],
                    },
                    highlight: { lines: [6, 13] },
                    cue: 'hand',
                },
            ],
            focus: 'top',
            say: 'And it tags a news archive too large to tag by hand: 1,251 of 1,255 articles.',
        },
    ],
})]);
