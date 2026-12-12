/**
 * content-types in the design of 2026-12-05 (remake of 2026-12-12; the old film is `hub` in films/content-types.mjs).
 *
 * One outcome: pages built from finished elements. The opening says who it is for and what they get; each beat
 * is a question a first-time viewer asks, typed into the top band (`ask`), and the screen of the lab that
 * answers it. Every fact and number is on /content-types/ as of 2026-12-12: "All 244 elements, sorted into 10
 * groups", "Every element is finished and checked, with a backend preview, demo content and accessible markup.
 * Choose a group by what you need to build.", "Each group page shows all of its elements live, in its own theme
 * preset.", "244 elements, 15 theme presets and all integrations, under GPL-2.0. Paid plans add support, not
 * features."
 *
 * Pictures:
 *   new     footage/content-types/shots/hub-*.png: the hub page as a visitor sees it, 900 CSS px at 3 device px
 *           (2700 x 2280), by `node packages/site_package/Build/Film/footage/content-types/capture.mjs`.
 *   reused  stills/elements/<group>/NN-<element>.jpg in the film cache (capture-frontend.mjs --only=elements,
 *           1920 x 1080): one element per still, in the group's own theme preset. The window starts below the
 *           site's header (its menu changed since the stills were made) and shows the element alone, at 1:1.
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in the
 * comment). The element stills are `evidence: 'visual'`: the voice points at the layouts, not at a text.
 */

import { HOST, hubFilm } from './design-film.mjs';

const SHOTS = 'packages/site_package/Build/Film/footage/content-types/shots/';
const ELEMENTS = 'stills/elements/';
const PAGE = `${HOST}/content-types/`;

/** One element of a group page, without the site's header: 1766 x 864 px of the 1920 x 1080 still. */
const element = (group, file, head, extra = {}) => ({
    image: `${ELEMENTS}${group}/${file}.jpg`,
    crop: [0.04, 0.1, 0.92, 0.8],
    evidence: 'visual',
    focus: 'top',
    url: `${PAGE}${group}/`,
    label: { eyebrow: 'Content types', head },
    ...extra,
});

export default Object.fromEntries([hubFilm({
    id: 'content-types',
    name: 'Content types',
    title: 'Build pages from finished elements',
    audience: 'For TYPO3 editors and the agencies who build their sites.',
    page: 1093,
    slug: '/content-types',
    url: `${HOST}/content-types/`,
    accent: '#9fb4ff',
    palette: ['#4a57ff', '#c7863f', '#2c5a52'],
    music: 'calm',
    maxSeconds: 60,
    opening: {
        // The hub's first screen from under the site's header to the line under the headline; the window ends above the
        // section divider. "Every element is finished and
        // checked, …": 52 px (hub-top.png 0.02,0.61,0.76,0.04) x 0.711 = 37 px; the headline far larger.
        picture: { image: `${SHOTS}hub-top.png`, crop: [0, 0.13, 1, 0.666], textPx: 52, focus: 'left', url: PAGE },
        say: { show: 'For TYPO3 editors and agencies: 244 finished content elements to build your pages from.', say: 'For typo three editors and agencies: two hundred and forty-four finished content elements to build your pages from.' },
    },
    beats: [
        {
            chapter: 'What you can build',
            ask: 'What can I build with them?',
            answer: [
                element('hero-landing-intros', '16-heroproduct', 'A hero'),
                element('plans-pricing', '24-pricingthreetier', 'A pricing table', { cue: 'pricing' }),
                // From under the section divider (rows 110 to 112) to above the chart's legend (from row 958): rows 114 to 957.
                element('data-dashboards', '22-metricdashboard', 'A dashboard', { cue: 'dashboards', crop: [0.05, 0.1056, 0.9, 0.781] }),
            ],
            say: 'Whole pages. There are heroes, pricing tables and dashboards, each with a backend preview and demo content.',
        },
        {
            chapter: 'Ten groups',
            ask: 'How do I find the right one?',
            // All ten group cards in two pictures. The first six: Card texts, "21 heroes, including split, video,": 41 px (hub-groups.png
            // 0.04,0.46,0.26,0.025) x 0.64 = 26.2 px; the group names 54 px (0.04,0.41,0.25,0.04) x 0.64 = 34.6 px.
            // The second picture holds the other four cards (hub-groups-2.png, the same page scrolled on; same type sizes).
            answer: [
                { image: `${SHOTS}hub-groups.png`, crop: [0, 0.295, 1, 0.575], textPx: 41, focus: 'top', url: PAGE, label: { eyebrow: 'Content types', head: 'Ten groups' } },
                { image: `${SHOTS}hub-groups-2.png`, crop: [0, 0.21, 1, 0.575], textPx: 41, focus: 'top', url: PAGE, cue: 'choose', label: { eyebrow: 'Content types', head: 'Ten groups' } },
            ],
            say: 'The elements are sorted into ten groups. You choose a group by what you need to build.',
        },
        {
            chapter: 'Theme presets',
            ask: 'Will it match our design?',
            answer: [
                element('trust-social-proof', '25-testimonialwall', 'One preset'),
                // The window ends under the portraits (row 929) and above their captions (from row 952): rows 105 to 950.
                element('people-team', '25-team', 'Another preset', { cue: 'own', crop: [0.05, 0.097, 0.9, 0.783] }),
            ],
            say: 'Each group page shows its elements live, in its own theme preset. There are 15 presets.',
        },
        {
            chapter: 'Free package',
            ask: 'What does it cost?',
            // The page's closing banner. "244 elements, 15 theme presets and all integrations, under GPL-2.0. Paid plans":
            // 47 px (hub-free.png 0.02,0.325,0.68,0.035) x 0.64 = 30.1 px; the headline is outlined.
            answer: { image: `${SHOTS}hub-free.png`, crop: [0, 0.015, 1, 0.575], textPx: 47, focus: 'left', highlight: [0.02, 0.255, 0.635, 0.06], url: PAGE, label: { eyebrow: 'Content types', head: 'Free package' } },
            say: 'Nothing. All 244 elements are in the free package, and paid plans add support, not features.',
        },
    ],
    // Where to get it (R6): the page with the ten groups. No download is offered (owner, 2026-12-05): the close types the address.
    close: { line: `${HOST}/content-types/`, promptSign: false, address: 'webconsulting.at', say: 'Open the lab and pick a group.' },
})]);
