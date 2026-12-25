/**
 * features (Website tools) in the design of 2026-12-05: the remake of the old overview film (films/index.mjs,
 * start card, hook, montage of 17 tools). One outcome: 17 tools an agency does not have to build.
 *
 * The pattern of every hub remake: the opening "For <audience>: <what they get>.", then the beats as the
 * viewer's question and the real screen that answers it, then the close with where to get it.
 *
 * Pictures:
 *   new, 2026-12-12 (visitor, 1060 CSS px; hub-top at 3 device px and 16:9, editing-section at 3 device px and 2.05:1):
 *     node packages/site_package/Build/Film/footage/features/capture.mjs
 *       hub-top.png          the first screen of /features/ ("17 website tools", the page's headline)
 *       editing-section.png  the page's section "Editing that saves editors clicks" with its first three cards
 *   reused from the lab-overview film (footage/lab-overview/capture.mjs, 2026-12-05), with its crops and measures:
 *     themes-row.png, solr-suggest.png, powermail-studio.png
 *
 * Every number in the voice is on /features/ today: "17 website tools", "244 ready-made elements".
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in
 * the comment), so that the text the voice points at is at least 24 px in the frame.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/features/shots/';
const TYPES = 'packages/site_package/Build/Film/footage/content-types/shots/';
const OVERVIEW = 'packages/site_package/Build/Film/footage/lab-overview/shots/';

const pic = (image, head, extra = {}) => ({ image, label: { eyebrow: 'Website tools', head }, ...extra });

export default Object.fromEntries([hubFilm({
    id: 'features',
    name: 'Website tools',
    // Not the page's own headline: that one stands in the opening picture already (blind test, 2026-12-12).
    title: '17 tools you do not have to build',
    audience: 'For TYPO3 agencies and editors.',
    page: 1068,
    slug: '/extensions',
    url: `${HOST}/features/`,
    accent: '#9fb4ff',
    palette: ['#4a57ff', '#2c5a52', '#c7863f'],
    music: 'calm',
    maxSeconds: 60,
    opening: {
        // The page's first screen: the badge "17 website tools", the headline, the line under it. That line,
        // "Design systems, editing, publishing, search, forms, …": 60 px at 3 device px (hub-top.png, 3180 x 1788) × 0.604 = 36.2 px.
        picture: { image: `${FOOT}hub-top.png`, crop: [0, 0, 1, 1], textPx: 60, url: `${HOST}/features/` },
        say: 'Explore 17 tools for building and editing TYPO3 sites. You can try each one in this lab.',
    },
    beats: [
        {
            chapter: 'Build pages',
            ask: 'How do I build pages faster?',
            // One whole row of theme preset cards on /themes/. Preset names "Mist dashboard", "Aurora": 32 px
            // (themes-row.png 0.05,0.03,0.2,0.05) × 0.815 = 26.1 px (measured for the lab-overview film).
            answer: [
                // First sentence: /content-types/, "All 244 elements, sorted into 10 groups" and "Every element is finished and
                // checked, ...": 52 px (content-types/shots/hub-top.png 0.02,0.61,0.76,0.04, measured for the content-types
                // film). The crop runs from above the breadcrumb to below the paragraph, 2700 x 1311 (2.06:1).
                pic(`${TYPES}hub-top.png`, 'Desiderio · 244 elements', { focus: 'top', crop: [0, 0.16, 1, 0.575], textPx: 52, url: `${HOST}/content-types/` }),
                // Second sentence: the theme preset cards.
                pic(`${OVERVIEW}themes-row.png`, 'Desiderio · theme presets', { focus: 'top', crop: [0, 0, 1, 1], textPx: 32, cue: 'preset', url: `${HOST}/themes/` }),
            ],
            // "244 ready-made elements ..., themed from the site settings" is on /features/; the start page: "choose colours and
            // type for all 244 content elements" and "Choose one of 15 presets in the site settings".
            say: 'Desiderio, the design system, brings 244 finished elements. One theme preset sets colours and fonts for all of them.',
        },
        {
            chapter: 'Editing',
            ask: 'How do editors save clicks?',
            // The section's own promise, "Work on the page, in the Records module, in Word files and on images, then publish
            // in one click.": 39 px (editing-section.png 0.18,0.15,0.64,0.045) × 0.906 = 35.3 px; the card titles 36 px
            // (0.05,0.80,0.2,0.045) × 0.906 = 32.6 px.
            // Fix round: the middle of the section, captured again at 3 device px (3180 x 1551). The crop holds the whole promise
            // line (x 0.18 to 0.82) and ends below the row of screenshots (y 0.69) and above the cards' labels (y 0.745), so no
            // text line of the page is cut. The promise line: 58 px at 3 device px (39 px measured at 2 device px).
            answer: pic(`${FOOT}editing-section.png`, 'Editing', { focus: 'top', crop: [0.14, 0, 0.72, 0.72], textPx: 58, url: `${HOST}/features/` }),
            say: 'Editors work on the page, in the Records module and in Word files. Then they publish in one click.',
        },
        {
            chapter: 'Search and forms',
            ask: 'How do visitors search and get in touch?',
            answer: [
                // The lab's search page, "acces" typed, Solr's suggestions open. The suggestions, "accessibility 54":
                // 27 px (solr-suggest.png 0.29,0.48,0.1,0.02) × 0.971 = 26.2 px (measured for the lab-overview film).
                pic(`${OVERVIEW}solr-suggest.png`, 'Solr search', { focus: 'top', crop: [0.29, 0.43, 0.64, 0.135], textPx: 27, url: `${HOST}/search/` }),
                // Powermail Studio, the rows from the second form on. Form names 35 px (powermail-studio.png
                // 0.235,0.548,0.1,0.016) × 0.807 = 28.3 px (measured for the lab-overview film).
                pic(`${OVERVIEW}powermail-studio.png`, 'Powermail forms', { focus: 'top', crop: [0.2, 0.54, 0.54, 0.268], textPx: 35, cue: 'editors', url: `${HOST}/typo3 · Powermail Studio` }),
            ],
            say: 'The Solr search finds your content fast. With Powermail, editors build the forms themselves.',
        },
    ],
    // No download is offered (owner, 2026-12-05): the close types the page's address.
    close: { line: `${HOST}/features/`, promptSign: false, address: 'webconsulting.at', say: 'Explore all 17 tools in the lab.' },
})]);
