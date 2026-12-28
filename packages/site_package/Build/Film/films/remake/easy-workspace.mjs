/**
 * easy-workspace in the design of 2026-12-05 (remake of 2026-12-12; the old film: films/features.mjs).
 *
 * One outcome: an editor reviews and publishes the page they are on, from the top bar. Every fact is from the
 * film's page as it reads on 2026-12-12 (/features/easy-workspace): the dropdown in the top bar, every change
 * selected at first, other languages under their own section, the unticked changes stay in the workspace,
 * open source on GitHub.
 *
 * Every picture is a live screenshot of this lab's backend from Desiderio's Styleguide folder, the same four
 * the page itself shows (editor "Webconsulting Editor", workspace "Staging", page "People & Team"). Nothing was
 * captured anew. The pictures are 2560 × 1600: at 1:1 the rows of the dropdown are 24 px, so every crop stays
 * within 1728 × 843 source pixels (0.675 × 0.527) and is shown at 1:1.
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in
 * the comment). A feature film has no factory of its own: hubFilm() carries it, and each beat has an `ask`
 * (the viewer's question), which the builder accepts on a hub film.
 */

import { HOST, hubFilm, shot } from './design-film.mjs';

const BACKEND = 'TYPO3 backend';
const SELECTION = shot('Backend/feature-easy-workspace-selection-440f2fe1.webp');
const LANGUAGES = shot('Backend/feature-easy-workspace-languages-23de7971.webp');
const TRANSLATE = shot('Backend/feature-easy-workspace-translate-f9f53a38.webp');
const PUBLISHED = shot('Backend/feature-easy-workspace-published-f5f8a356.webp');

export default Object.fromEntries([hubFilm({
    id: 'easy-workspace',
    name: 'Easy Workspace',
    title: 'Easy Workspace: publish the page you are on',
    audience: 'For TYPO3 editors who work in a workspace.',
    page: 1071,
    slug: '/extensions/easy-workspace',
    url: `${HOST}/features/easy-workspace/`,
    accent: '#86efac',
    palette: ['#2c5a52', '#c7863f', '#4a57ff'],
    maxSeconds: 60,
    opening: {
        // The dropdown open on "People & Team": the head and the first changes. A change's title
        // ("Build something meaningful with us"): 24 px (measure-text.mjs …selection… 0.555,0.286,0.175,0.026).
        picture: { image: SELECTION, crop: [0.495, 0.085, 0.36, 0.52], textPx: 24, focus: 'top', title: `${BACKEND} · Page · Easy Workspace` },
        say: 'For TYPO3 editors: review and publish the page you are on, without opening the Workspaces module.',
    },
    beats: [
        {
            chapter: 'Pending changes',
            ask: 'What is waiting on this page?',
            // "4 changes on this page" and the list under "English · in this view". The voice points at the list:
            // a change's title 24 px (…languages… 0.555,0.286,0.175,0.026). The head's count line is 22 px and
            // is not what the text size rests on.
            answer: { image: LANGUAGES, crop: [0.495, 0.085, 0.36, 0.52], textPx: 24, focus: 'top', title: `${BACKEND} · Easy Workspace · Staging` },
            say: 'A dropdown in the top bar lists every change that waits on this page.',
        },
        {
            chapter: 'Your choice',
            ask: 'What if one change is not ready?',
            // Two changes ticked, "Meet the people behind our work" unticked, the button reads "Publish 2 changes":
            // 24 px (…selection… 0.735,0.908,0.1,0.03).
            answer: { image: SELECTION, crop: [0.495, 0.425, 0.36, 0.525], textPx: 24, focus: 'bottom', highlight: [0.503, 0.57, 0.345, 0.092], title: `${BACKEND} · Easy Workspace · 2 of 4 selected` },
            say: 'Every change starts ticked. Untick what is not ready yet.',
        },
        {
            chapter: 'Other languages',
            ask: 'Do the translations go live too?',
            // "Translations · 1 change · not shown in English" with the German change, the button reads
            // "Publish 4 changes". "Translations": 24 px (…languages… 0.555,0.692,0.07,0.026).
            answer: { image: LANGUAGES, crop: [0.495, 0.425, 0.36, 0.525], textPx: 24, focus: 'bottom', highlight: [0.497, 0.68, 0.357, 0.19], title: `${BACKEND} · Easy Workspace · Translations` },
            say: 'Yes. Changes in other languages get their own section, and they publish with the rest.',
        },
        {
            chapter: 'Also translate',
            ask: 'Can it translate right after?',
            // "Also translate" block with language pills (DE, ZH, HU) and "Publish & translate (2)":
            // 24 px in the 2560x1600 capture, cropped at 1:1.
            answer: { image: TRANSLATE, crop: [0.54, 0.085, 0.39, 0.515], textPx: 24, focus: 'bottom', highlight: [0.555, 0.428, 0.362, 0.160], title: `${BACKEND} · Easy Workspace · Publish & translate` },
            say: 'With Autotranslate installed, tick Also translate, pick the languages and publish in one step.',
        },
        {
            chapter: 'After publishing',
            ask: 'What happens to the rest?',
            // After publishing two changes: "2 changes on this page", both unticked, still in the workspace.
            // A change's title ("Meet the people behind our work"): 24 px (…published… 0.555,0.286,0.16,0.026).
            answer: { image: PUBLISHED, crop: [0.495, 0.085, 0.36, 0.52], textPx: 24, focus: 'top', title: `${BACKEND} · Easy Workspace · after publishing` },
            say: 'Press Publish. What you left unticked stays in the workspace for later.',
        },
    ],
    // The page's "Get the code" link. No composer line: the page's install needs the repository added first.
    close: { line: 'github.com/dirnbauer/typo3-webcon-easy-workspace', promptSign: false, address: `${HOST}/features/easy-workspace/`, say: 'Free and open source. Get it on GitHub.' },
})]);
