/**
 * desiderio in the design of 2026-12-05 (remake of 2026-12-12; the old film: films/features.mjs, id desiderio).
 *
 * One outcome: finished TYPO3 pages from one design system, without template work. Every fact and number is what
 * /features/desiderio/ and /content-types/ say on 2026-12-12 (244 elements, 10 groups, 15 presets, free under
 * GPL-2.0-or-later, no licence key, no locked features, the repository github.com/dirnbauer/desiderio).
 *
 * Pictures, all visitor captures of this lab in English:
 *
 *   node packages/site_package/Build/Film/footage/desiderio/capture.mjs     (hero, groups, cost; 3 device px, 2026-12-12)
 *   footage/lab-overview/shots/themes-row.png                               (reused: lab-overview's capture of 2026-12-05)
 *
 * The beats are questions in the viewer's words. A hub film has no typed ask, so each question is the label's
 * head in the top band (gap: the design has no "question" part for films without a coding agent).
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in
 * the comment), so that the text the voice points at is at least 24 px in the frame.
 */

import { HOST, hubFilm, shot } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/desiderio/shots/';
const THEMES = 'packages/site_package/Build/Film/footage/lab-overview/shots/themes-row.png';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const PAGE = `${LAB}/features/desiderio/`;

const ask = (head) => ({ eyebrow: 'Desiderio', head });

export default Object.fromEntries([hubFilm({
    id: 'desiderio',
    name: 'Desiderio',
    title: 'Finished TYPO3 pages, without template work',
    audience: 'For TYPO3 teams who build pages for clients.',
    page: 1073,
    slug: '/features/desiderio',
    url: `${HOST}/features/desiderio/`,
    accent: '#9fb4ff',
    palette: ['#4a57ff', '#7c5cff', '#2c5a52'],
    maxSeconds: 60,
    opening: {
        // The page's first screen, 16:9 because the opening is full frame: "Build finished TYPO3 pages from one design
        // system". The line under the headline, "Desiderio brings shadcn/ui to TYPO3 v14 as 244 elements in 10 groups …":
        // 59 px (page-hero.png 0.15,0.69,0.7,0.055) × 0.604 = 35.6 px; the headline far larger.
        picture: { image: `${FOOT}page-hero.png`, crop: [0, 0, 1, 1], textPx: 59, focus: 'bottom', url: PAGE },
        say: 'For TYPO3 teams: build finished pages from one design system, without template work.',
    },
    beats: [
        {
            chapter: 'What can editors choose from?',
            label: ask('What can editors choose from?'),
            answer: [
                // /content-types/, "Find an element by what you need": the first row of the ten groups. Group names,
                // "Heroes and page intros": 53 px (content-groups.png 0.04,0.75,0.25,0.05) × 0.543 = 28.8 px.
                { image: `${FOOT}content-groups.png`, crop: [0, 0.18, 1, 0.82], textPx: 53, focus: 'bottom', url: `${LAB}/content-types/`, label: ask('What can editors choose from?') },
                // The content wizard, where editors pick: the Styleguide's screenshot (2560 px wide) holds its group
                // names at 20 px and its element titles at 24 px, and no window of it reaches 24 px in the frame
                // without cutting a column.
                {
                    pending: 'a closer capture of the content wizard (capture-backend.mjs, English admin, 3 device px): the Desiderio groups and two columns of elements',
                    was: shot('Backend/feature-desiderio-content-wizard-f80cbefc.webp'),
                    label: ask('What can editors choose from?'),
                    cue: 'pricing',
                },
            ],
            say: 'Editors choose from 244 finished elements in ten groups, from heroes to pricing tables, charts and forms.',
        },
        {
            chapter: 'How do I change the look?',
            label: ask('How do I change the look?'),
            // One whole row of preset cards on /themes/ (footage/lab-overview/capture.mjs --only=themes, 2026-12-05;
            // the page still shows these cards today). Preset names, "Mist dashboard", "Aurora": 32 px
            // (themes-row.png 0.05,0.03,0.2,0.05) × 0.815 = 26.1 px.
            answer: { image: THEMES, crop: [0, 0, 1, 1], textPx: 32, focus: 'top', url: `${LAB}/themes/`, label: ask('How do I change the look?') },
            say: 'Pick one of 15 presets in the site settings. Colours, fonts, corners and icons change together, and every page follows without a rebuild.',
        },
        {
            chapter: 'What does it cost?',
            label: ask('What does it cost?'),
            // The page's own question, opened: "Nothing. Desiderio and Innesto are free under GPL-2.0-or-later, with no
            // licence key and no locked features." The answer's first line: 41 px (faq-cost.png 0.18,0.44,0.62,0.05)
            // × 0.799 = 32.8 px. The window starts and ends between questions.
            answer: {
                image: `${FOOT}faq-cost.png`, crop: [0.16, 0.12, 0.68, 0.68], textPx: 41, focus: 'top',
                highlight: [0.17, 0.43, 0.66, 0.12], url: PAGE, label: ask('What does it cost?'),
            },
            say: 'Nothing. Desiderio is free under the GPL, with no licence key and no locked features.',
        },
    ],
    // Where to get it: the repository the page's install steps name; the steps themselves are on the lab's page.
    close: { line: 'github.com/dirnbauer/desiderio', promptSign: false, address: `${HOST}/features/desiderio/`, say: 'Get it on GitHub. The install steps are in the lab.' },
})]);
