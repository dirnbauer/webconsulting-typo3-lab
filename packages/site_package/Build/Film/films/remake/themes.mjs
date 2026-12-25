/**
 * themes in the design of 2026-12-05 (remake of 2026-12-12: "easier to understand on the first level").
 *
 * One outcome: a new look for a TYPO3 site without a rebuild. The pattern of every remake: the opening says who
 * the film is for and what they get, each beat is a question in the viewer's words (the label) and the real screen
 * that answers it, the close says where to try it.
 *
 * Every fact is what /themes/ says on 2026-12-12: 15 presets on one set of content, each with its own dark token
 * set, set for a whole site in the site settings or for one page and everything below it with the field "Theme
 * preset" in the page properties, no rebuild, and a preset of your own from the shadcn/ui create page.
 *
 * Every picture is a capture of this lab on 2026-12-12, a visitor's browser, made by
 *
 *   node packages/site_package/Build/Film/footage/themes/capture.mjs
 *
 * A preset is switched the way the site does it (the attribute data-shadcn-preset on the body), as
 * capture-frontend.mjs does for the old film's stills. Nothing of the old film's footage is reused: the start page
 * changed on 2026-12-12 and the old stills (1920 x 1080 at 1.25 device px) are too small to read in the answer band.
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in the
 * comment), or `evidence: 'visual'` where the voice points at the look and not at a text.
 *
 * Not in films/remake/index.mjs yet: preview with --spec=films/remake/themes.mjs.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/themes/shots/';

const pic = (image, head, extra = {}) => ({ image: FOOT + image, label: { eyebrow: 'Themes', head }, ...extra });

export default Object.fromEntries([hubFilm({
    id: 'themes',
    name: 'Themes',
    header: 'One page, three colour schemes',
    title: 'One theme preset, a new look',
    audience: 'For teams who want to change the look of their TYPO3 site.',
    page: 1311,
    slug: '/desiderio/themes',
    url: `${HOST}/themes/`,
    accent: '#f0abfc',
    palette: ['#a21caf', '#0f766e', '#c7863f'],
    music: 'bright',
    maxSeconds: 60,
    opening: {
        // The lab's start page in the preset Ember, 16:9 (1280 x 720 at 2 device px) so that the full frame cuts
        // nothing at the sides. The headline "TYPO3 the way we always wanted it": 134 px
        // (measure-text.mjs home-ember.png 0.25,0.3,0.5,0.12) × 0.75 = 100 px.
        picture: { image: `${FOOT}home-ember.png`, textPx: 134, url: `${HOST}/ · Ember` },
        say: 'For teams who want a new look for their TYPO3 site: one theme preset changes every page, and no content changes.',
    },
    beats: [
        {
            chapter: 'What does a theme preset change?',
            // Fix round of 2026-12-12 (blind test, fix 1): the change of look itself, right after the opening's
            // Ember. The lab's start page in Marine, at "Bloom" in Bloom; the label names the preset on screen.
            // The voice points at the look, not at a text.
            answer: [
                pic('home-marine-light.png', 'What does a theme preset change?', { evidence: 'visual', focus: 'left', label: { eyebrow: 'Preset: Marine', head: 'What does a theme preset change?' }, url: `${HOST}/ · Marine` }),
                pic('home-bloom-light.png', 'What does a theme preset change?', { evidence: 'visual', focus: 'left', cue: 'bloom', label: { eyebrow: 'Preset: Bloom', head: 'What does a theme preset change?' }, url: `${HOST}/ · Bloom` }),
            ],
            say: 'Colours, fonts and corners, all together. Here is the start page in Marine, and now in Bloom.',
        },
        {
            chapter: 'Does my content change?',
            // One pricing table of /content-types/plans-pricing/ in three presets: the voice points at the look, the
            // words stay where they are.
            answer: [
                pic('pricing-marine-light.png', 'Does my content change?', { label: { eyebrow: 'Preset: Marine', head: 'Does my content change?' }, evidence: 'visual', focus: 'bottom', url: `${HOST}/content-types/plans-pricing/ · Marine` }),
                pic('pricing-forest-light.png', 'Does my content change?', { label: { eyebrow: 'Preset: Forest', head: 'Does my content change?' }, evidence: 'visual', focus: 'bottom', cue: 'forest', url: `${HOST}/content-types/plans-pricing/ · Forest` }),
                pic('pricing-bloom-light.png', 'Does my content change?', { label: { eyebrow: 'Preset: Bloom', head: 'Does my content change?' }, evidence: 'visual', focus: 'bottom', cue: 'bloom', url: `${HOST}/content-types/plans-pricing/ · Bloom` }),
            ],
            say: 'No. This is one pricing table in Marine, then Forest, then Bloom. The words and the layout stay the same.',
        },
        {
            chapter: 'What about dark mode?',
            answer: [
                // The same pricing table in the preset Midnight, dark.
                pic('pricing-midnight-dark.png', 'What about dark mode?', { label: { eyebrow: 'Preset: Midnight', head: 'What about dark mode?' }, evidence: 'visual', focus: 'bottom', url: `${HOST}/content-types/plans-pricing/ · Midnight, dark` }),
                // The two cards of the first beat after the page was switched to dark: 30 px
                // (measure-text.mjs cards-dark.png 0.06,0.15,0.4,0.05) × 0.913 = 27.4 px.
                pic('cards-light.png', 'Light mode', { textPx: 30, focus: 'left', url: `${HOST}/themes/` }),
                pic('cards-dark.png', 'Dark mode', { textPx: 30, focus: 'left', url: `${HOST}/themes/ · dark` }),
            ],
            say: 'Every preset brings its own dark colours. Switch the page to dark, and each preset follows.',
        },
        {
            chapter: 'Where do I set it?',
            // /themes/, "A new theme needs no rebuild". The line "Every page has this field too. Set Theme preset in
            // the page properties, and all": 35 px (measure-text.mjs where.png 0.02,0.47,0.75,0.045) × 0.97 = 34 px.
            // Gap: the page says this in words; a capture of the two fields in the backend (site settings, page
            // properties) would answer the question with the screen itself (needs the one-run admin).
            // Fix round: where-field.png is where.png cut to the paragraph on the field (source rows 425 to 955, 1728 px
            // wide, shown 1:1) and set on the page's own background colour (#f5f5f5) to the band's 1728 x 843; the
            // paragraph on design tokens is out. No pixel of the page is changed; the margin above and below is added.
            answer: pic('where-field.png', 'Where do I set it?', { textPx: 35, focus: 'left', url: `${HOST}/themes/` }),
            say: 'Set Theme preset in the page properties, and all pages below follow.',
        },
    ],
    // Two sentences: the first is said over the last beat, so that the close stays within 4 s (R6).
    close: { line: `${HOST}/themes/`, promptSign: false, address: 'webconsulting.at', say: 'Try all 15 presets in the lab.' },
})]);
