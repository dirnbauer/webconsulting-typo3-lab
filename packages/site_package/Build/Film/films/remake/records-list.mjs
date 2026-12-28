/**
 * records-list in the design of 2026-12-05 (remake of 2026-12-12; the old film is films/features.mjs, id records-list).
 *
 * One outcome: an editor finds a record faster, because each table gets the view that suits it. The facts are
 * those of the lab's page /features/records-list/ on 2026-12-12 (photo cards for news, the Canvas view with its
 * relation lines, the compact view, "Each editor's choice is remembered for the next visit", "Register a view in
 * Page TSconfig", "New views without PHP", open source).
 *
 * Every picture is a screenshot of the Records module of this lab from Desiderio's Styleguide folder, the same
 * files the page showed until 2026-12-28 under "Six views of the same records" (grid, compact and catalogue of 2026-11-22,
 * 3272 × 2044 px; canvas V3 of 2026-12-27, 3060 × 1912 px, captured at 90 % zoom with adaptive Pill Shelf /
 * Compact Stack density, port-anchored channel routing and bottom Action Dock with relation jump pills).
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in
 * the comment). The canvas pictures point at the spatial layout and routed relation lines (`evidence: 'visual'`).
 */

import { HOST, hubFilm, shot } from './design-film.mjs';

const BACKEND = 'TYPO3 backend';
const GRID = shot('Backend/feature-records-list-grid-a479f78b.webp');
const CANVAS = shot('Backend/feature-records-list-canvas-29540d91.webp');
const COMPACT = shot('Backend/feature-records-list-compact-9beea1fe.webp');
const CATALOGUE = shot('Backend/feature-records-list-catalog-9c116153.webp');

const pic = (image, head, view, extra = {}) => ({ image, label: { eyebrow: 'Records module', head }, title: `${BACKEND} · Records · ${view}`, ...extra });

export default Object.fromEntries([hubFilm({
    id: 'records-list',
    name: 'Records List Types',
    title: 'The right view for every record',
    audience: 'Records List Types, an extension for the TYPO3 Records module. For editors.',
    page: 1069,
    slug: '/extensions/records-list',
    url: `${HOST}/features/records-list/`,
    accent: '#86efac',
    palette: ['#2c5a52', '#4a57ff', '#c7863f'],
    music: 'calm',
    // R4: the cap of this film.
    maxSeconds: 60,
    opening: {
        // Grid view: two news records as photo cards, at 1:1. The card title "Ostereiersuche im Ort: alle Plätze
        // vergeben": 25 px (measure-text.mjs …grid….webp 0.254,0.255,0.17,0.022) × 1 = 25 px.
        picture: { image: GRID, crop: [0.1935, 0.235, 0.528, 0.39], textPx: 25, title: `${BACKEND} · Records · Grid view` },
        say: 'Records List Types lets TYPO3 editors choose how to see each table. Here are the news stories as photo cards.',
    },
    beats: [
        {
            chapter: 'Compact view',
            ask: 'What if the list is very long?',
            answer: [
                // The first rows of the news table, at 1:1 (the crop is as wide and high as the picture area, so nothing
                // around it shows). A row title: 25 px (…compact….webp 0.29,0.262,0.165,0.02) × 1. Ends under row 10.
                pic(COMPACT, 'Compact view: one line per record', 'Compact view',
                    { crop: [0.19, 0.1742, 0.528, 0.41], textPx: 25, focus: 'top' }),
                // The table without the page tree: the column heads and rows 1 to 16, scale 0.72 (a row title shows at
                // 18 px, 12 px at 1280). The crop has the proportions of the picture area (2400 × 1171 px of the source);
                // its right edge runs through the empty part of the rows, left of the action icons.
                pic(COMPACT, 'Many rows on one screen', 'Compact view',
                    { crop: [0.176, 0.2128, 0.7335, 0.5729], evidence: 'visual', focus: 'top', cue: 'screen' }),
            ],
            say: 'Compact view puts many rows on one screen. Each record takes one line, with its ID and its title.',
        },
        {
            chapter: 'Canvas view',
            ask: 'How are these records connected?',
            answer: [
                // Full Canvas V3 stage at 90 % zoom: Category & News Tag shelves, 20-card News stack, dock and controls.
                pic(CANVAS, 'Canvas view: adaptive tables at 90%', 'Canvas view',
                    { crop: [0.005, 0.315, 0.99, 0.675], evidence: 'visual', focus: 'top' }),
                // Selected news record with port-anchored teal/amber bus lines to Category and News Tag.
                pic(CANVAS, 'Lines link related records', 'Canvas view',
                    { crop: [0.025, 0.385, 0.56, 0.45], evidence: 'visual', focus: 'left', cue: 'Lines' }),
            ],
            say: 'Canvas view lays out each table as a board. Lines link related records.',
        },
        {
            chapter: 'Your own view',
            ask: 'Can we add a view of our own?',
            // Catalog, the example of a custom view: three whole cards with photo, title and teaser, from under the
            // table's bar down to the top of the next row. The title line "Plätze vergeben": 28 px
            // (…catalog….webp 0.227,0.497,0.09,0.02) × 0.904 = 25.3 px.
            answer: pic(CATALOGUE, 'Catalog: a custom view', 'Catalog',
                { crop: [0.197, 0.238, 0.584, 0.45], textPx: 28, focus: 'top' }),
            say: 'Yes. Catalog is a custom view: each record is a card with photo, title and teaser.',
        },
    ],
    // The page holds the install steps (two Composer packages); the close types its address, as the hub films do.
    close: { line: `${HOST}/features/records-list/`, promptSign: false, address: 'github.com/dirnbauer/typo3-records-list-types', say: 'Open source. The install steps are in the lab.' },
})]);
