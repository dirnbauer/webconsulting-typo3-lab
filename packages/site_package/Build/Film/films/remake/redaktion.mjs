/**
 * redaktion (Typewright) in the design of 2026-12-05 (films F6, round 2; plan 2026-12-05-film-remake.md, section 4.4;
 * report docs/reports/2026-12-overhaul/films-f6-hub-films.md). The film id, the fixture folder and the audio folder
 * keep the old name, like the seed command's markers.
 *
 * The app's screens are German. Typewright has no English interface (2.5.1: `<html lang="de">`, every interface
 * string German, no language setting), so the film uses the fifteen captures that exist: the packaged app 2.4.0 with
 * the lab's demo content, taken by hand on 2026-11-08 (commit 91814ea9), the same files as the product page's tabs
 * (Resources/Public/Images/Redaktion/typewright-fNN-*.webp). The film says so: the first app picture's label, the
 * description and the alternative text. Our own labels carry the English meaning of each screen.
 *
 * Every app capture is shown at its full width (crop x 0 to 1, scale 0.90; round 3): any narrower window cut the app's
 * sidebar at the frame's left edge. The top of each window is chosen so that no line is cut at the top or bottom edge.
 * The captures are 1920 x 1238: the film shows them at 0.90 to 0.97, so only text of about 25 px in the capture
 * reaches 24 px in the frame. Headings and the content typed into fields do (27 to 52 px); interface labels, the
 * language tabs' counts, the save bar and the alternative-text fields do not (12 to 22 px). Lines whose evidence is
 * such small text were changed to what the picture does show, or dropped (the report lists them). Where the voice
 * points at a layout or at pictures, not at text, the part says `evidence: 'visual'`.
 *
 * English pictures: the opening (the lab's product page, footage/redaktion/capture.mjs --only=page) and TYPO3's
 * workspace module (capture.mjs --only=workspace through footage/_tools/with-film-admin.sh).
 */

import { HOST, hubFilm } from './design-film.mjs';

const APP = 'packages/site_package/Resources/Public/Images/Redaktion/';
const FOOT = 'packages/site_package/Build/Film/footage/redaktion/shots/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const TITLE = 'Typewright 2.4.0 · macOS · German interface · TYPO3 lab demo content';
const app = (file, head, extra = {}) => ({ image: APP + file, title: TITLE, label: { eyebrow: 'Typewright', head }, ...extra });

export default Object.fromEntries([hubFilm({
    id: 'redaktion',
    name: 'Typewright',
    title: 'Typewright: TYPO3 content, written on your Mac',
    audience: 'For editors and content teams on TYPO3 sites.',
    page: 8447,
    slug: '/software/typewright',
    url: `${HOST}/software/typewright/`,
    // The page's hero is a header page element: the film goes right after it (as before).
    placements: [{ slug: '/software/typewright', after: { header: 'Write now. Publish when you are ready.' } }],
    maxSeconds: 90,
    accent: '#5eead4',
    palette: ['#2c5a52', '#7c5cff', '#c7863f'],
    music: 'calm',
    description: '<p>The Mac app for TYPO3 editors: pages and elements, TYPO3\'s element wizard, every field, translation, media, news and review before publishing. The app\'s screens show version 2.4.0 with its German interface. Narrated, with selectable captions.</p>',
    alt: 'Overview film, {duration} seconds: Typewright, a Mac app for TYPO3 editors. The screens show the app\'s version 2.4.0 '
        + 'with its German interface and the lab\'s demo content: the page tree with elements as cards, TYPO3\'s element wizard, '
        + 'a form with a heading being typed, a translation, the media library, a news article with its images and video, and the '
        + 'review of waiting changes, then TYPO3\'s workspace module. Narrated, with selectable captions.',
    opening: {
        // The lab's English product page: "Typewright: a calm Mac workspace for TYPO3 content", "Write now. Publish
        // when you are ready." 59 px; the line under it 31 px (typewright-page.png 0.02,0.71,0.5,0.03) × 0.971 = 30.1 px.
        picture: { image: `${FOOT}typewright-page.png`, crop: [0, 0.25, 0.6, 0.55], textPx: 31, url: `${LAB}/software/typewright/` },
        say: 'Typewright is a Mac app for TYPO3 editors. Write, translate and prepare whole pages, and TYPO3 still decides what goes live.',
    },
    beats: [
        {
            chapter: 'Pages and elements',
            // f01: the page tree and the page "Desiderio" with its elements as cards, thumbnails beside them. The voice
            // points at the layout; the page title "Desiderio" is 27 px (typewright-f01 0.405,0.305,0.08,0.035) × 0.97.
            answer: app('typewright-f01-400d1845.webp', 'Page tree, elements as cards',
                { crop: [0, 0.0, 1, 0.757], evidence: 'visual',
                    // The push-in grows around a point a fifth from the left, so the sidebar's labels keep their margin (round 3).
                    focus: [0, 0.2, 0.4, 0.4], label: { eyebrow: 'Typewright 2.4.0, German interface', head: 'Page tree, elements as cards' } }),
            say: 'It shows your pages the way TYPO3 builds them: the page tree, and each element as a card.',
        },
        {
            chapter: 'Add an element',
            // f03: TYPO3's new-element wizard in the app, the site's groups on the left with their counts, element
            // types on the right. The voice points at the dialog and its groups (a layout).
            answer: app('typewright-f03-1f6e07a7.webp', "TYPO3's element wizard", { crop: [0, 0.012, 1, 0.757], evidence: 'visual', focus: 'top' }),
            say: "New elements come from TYPO3's own wizard, in the groups your site defines.",
        },
        {
            chapter: 'Every field',
            // f07: an element's form, the heading being typed ("Every pair of block types in 100 blocks", the demo
            // content is English): 47 px (typewright-f07 0.43,0.265,0.3,0.05) × 0.97 = 45.6 px; the rich-text field below.
            answer: app('typewright-f07-ab188d61.webp', 'Every field of an element', { crop: [0, 0.12, 1, 0.757], textPx: 47, focus: 'top' }),
            say: 'Every field TYPO3 defines is there, and you type straight into it.',
        },
        {
            chapter: 'Translate',
            // f14: the German translation of a heading being written in the same form: "Layouts für Artikel und
            // Textseiten" 47 px (typewright-f14 0.43,0.46,0.4,0.05) × 0.97. The English original under the field is
            // 17 px and is not what the voice points at.
            answer: app('typewright-f14-8755aed8.webp', 'Translating into German, field by field', { crop: [0, 0.196, 1, 0.757], textPx: 47, focus: 'top' }),
            say: 'Translations are written in the same form, field by field.',
        },
        {
            chapter: 'Media',
            // f11: the media library, TYPO3's fileadmin folders on the left and the files as pictures. "Medien" 41 px;
            // the voice points at the folders and the pictures (a layout).
            answer: app('typewright-f11-3a746b71.webp', 'The media library: folders and files', { crop: [0, 0.0, 1, 0.757], evidence: 'visual', focus: 'left' }),
            say: 'The media library shows the folders and files TYPO3 already has.',
        },
        {
            chapter: 'News',
            answer: [
                // f10: a news article in the app, "Desiderio 2.6 adds theme presets per page": 48 px
                // (typewright-f10 0.43,0.495,0.5,0.05) × 0.97 = 46.6 px.
                app('typewright-f10-07891631.webp', 'A news article', { crop: [0, 0.243, 1, 0.757], textPx: 48, focus: 'top' }),
                // f09: the media of a news article: two images and a video (the thumbnails are the evidence).
                app('typewright-f09-15a37282.webp', 'Its images and its video', { crop: [0, 0.243, 1, 0.757], evidence: 'visual', focus: 'top', cue: 'images' }),
            ],
            say: 'News articles get their text, images and videos in one window.',
        },
        {
            chapter: 'Review, then publish',
            answer: [
                // f15: the app's review page, "33 Änderungen warten" ("33 changes waiting"): 32 px
                // (typewright-f15 0.19,0.405,0.25,0.04) × 0.97 = 31.1 px; the list of waiting changes below it.
                app('typewright-f15-fffcf204.webp', 'Review: 33 changes waiting', { crop: [0, 0.1, 1, 0.757], textPx: 32, focus: 'top' }),
                // TYPO3's workspace module (English) with two changes of the Typewright page waiting in "Typewright
                // Tests": rows 38 px (workspace-review.png 0.5,0.705,0.1,0.025) × 0.818 = 31.1 px. Round 3: from the search field to the
                // second change, nothing cut at the frame's edges.
                {
                    image: `${FOOT}workspace-review.png`, crop: [0.432, 0.5, 0.55, 0.342], textPx: 38, focus: 'top', cue: 'typo3',
                    title: `${LAB}/typo3 · Publish · workspace "Typewright Tests"`,
                    label: { eyebrow: 'In TYPO3', head: 'Changes waiting to be published' },
                },
            ],
            say: 'Before anything goes live, every change waits for review, and TYPO3 publishes it.',
        },
    ],
    close: { line: `${HOST}/software/typewright/`, promptSign: false, address: 'webconsulting.at', say: 'Typewright, by webconsulting. Ask us for a demonstration.' },
})]);
