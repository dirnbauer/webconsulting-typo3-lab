/**
 * docx-editor in the design of 2026-12-05 (remake of 2026-12-12; the old film is films/docx-editor.mjs, 125 s).
 *
 * One outcome: you edit Word documents inside TYPO3, and nothing reaches a page before your review.
 * Pattern of every remake: "For <audience>: <what they get>.", then each beat as the viewer's question and the
 * real screen that answers it, then the close. A hub film has no ask chip, so the question stands in the
 * beat's label (top band).
 *
 * Every picture is a live screenshot of this lab's backend that the film's page (/features/docx-editor,
 * "Word and TYPO3, in both directions") shows today, taken from Desiderio's Styleguide folder, in English.
 * Nothing was captured anew and nothing is drawn. The old film's clips (docx-filelist, docx-file-edit, …) are
 * no longer in ~/.cache/lab-films/footage/.
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in
 * the comment). Crops are chosen so that the text the voice points at is at least 24 px in the frame.
 *
 * Not in this film, on purpose (one outcome, R2): the conflict warning for a second editor and the import of a
 * long document as subpages. The Styleguide picture of the subpage import is 1696 px wide: too small to fill
 * the answer band without enlarging.
 */

import { HOST, hubFilm, shot } from './design-film.mjs';

const LAB = 'webconsulting-typo3-lab.ddev.site';
const BACKEND = `${LAB}/typo3`;
const EYEBROW = 'DOCX Editor';

const FILE_EDITOR = shot('Backend/feature-docx-editor-file-editor-d97eb528.webp');   // 2688 × 1680
const WORD_MENU = shot('Backend/feature-docx-editor-word-menu-ec67045e.webp');       // 1760 × 1100
const PAGE_IN_WORD = shot('Backend/feature-docx-editor-page-in-word-f0f618c5.webp'); // 2720 × 1700
const REVIEW = shot('Backend/feature-docx-editor-review-651b124b.webp');             // 2240 × 1400

const pic = (image, head, extra = {}) => ({ image, label: { eyebrow: EYEBROW, head }, ...extra });

export default Object.fromEntries([hubFilm({
    id: 'docx-editor',
    name: 'DOCX Editor',
    title: 'Word documents, edited inside TYPO3',
    audience: 'For editors who work with Word files and TYPO3 pages.',
    page: 2081,
    slug: '/features/docx-editor',
    url: `${HOST}/features/docx-editor/`,
    music: 'calm',
    maxSeconds: 60,
    alt: 'Film, {duration} seconds: DOCX Editor for TYPO3 v14. A Word file opens from the file list and is saved back. '
        + 'A page opens as a Word document, and a review lists what changed before the import. Narrated, with selectable captions.',
    opening: {
        // A Word file open in the backend: "Edit desiderio-target-groups.docx" 49 px
        // (measure-text.mjs …file-editor….webp 0.015,0.15,0.3,0.045), the document's heading 76 px (0.27,0.51,0.2,0.045).
        picture: { image: FILE_EDITOR, crop: [0, 0, 0.84, 0.66], textPx: 49, focus: 'top', title: `${BACKEND} · File list · Edit DOCX` },
        say: 'For editors: you edit Word documents inside TYPO3, and nothing reaches a page before you have reviewed it.',
    },
    beats: [
        {
            chapter: 'Can I edit a Word file in TYPO3?',
            // The same file, closer (× 0.87): buttons, file name, ruler and the document's first two headings.
            // File name 49 px in the source; the label "Save" is set in 24 px type (ink of its capital 17 px,
            // 0.094,0.08,0.025,0.03), so about 21 px type in the frame: the reviewer judges whether the button reads.
            answer: pic(FILE_EDITOR, 'Can I edit a Word file in TYPO3?',
                { crop: [0, 0.045, 0.74, 0.578], textPx: 49, focus: 'top', highlight: [0.073, 0.075, 0.075, 0.04], title: `${BACKEND} · File list · Edit DOCX` }),
            say: 'Open a Word file from the file list. It keeps the layout it has in Word, and Save writes it back to the same file.',
        },
        {
            chapter: 'Can I edit a web page in Word?',
            answer: [
                // The page module with the Word menu open: "Import Word document as subpages…" 24 px
                // (…word-menu….webp 0.48,0.315,0.27,0.045), shown 1:1.
                pic(WORD_MENU, 'Can I edit a web page in Word?',
                    { crop: [0.022, 0, 0.972, 0.758], textPx: 24, focus: 'top', highlight: [0.443, 0.172, 0.32, 0.205], title: `${BACKEND} · Page · Solutions` }),
                // The page "Solutions" as a Word document: each content element a framed block. Body text 38 px
                // (…page-in-word….webp 0.28,0.732,0.45,0.024), the element's heading 68 px.
                pic(PAGE_IN_WORD, 'The page as a Word document',
                    { crop: [0.172, 0.42, 0.675, 0.527], textPx: 38, focus: 'top', cue: 'opens', title: `${BACKEND} · Edit "Solutions" in Word` }),
            ],
            say: 'Every page has a Word menu. The page opens as a Word document, and each content element is a framed block you can edit.',
        },
        {
            chapter: 'What changes on my page?',
            // "Review changes before saving": the columns Element, Change and Details, 1:1. Detail text 24 px
            // (…review….webp 0.44,0.495,0.45,0.03). The Import column and the Import button are outside this window:
            // the whole dialog at 24 px needs a capture wider than 2240 px (see notes).
            answer: pic(REVIEW, 'What changes on my page?',
                { crop: [0.137, 0.264, 0.766, 0.596], textPx: 24, focus: 'top', highlight: [0.135, 0.445, 0.772, 0.145], title: `${BACKEND} · Review changes before saving` }),
            say: 'Before anything is imported, a review lists every element and what changed in Word.',
        },
    ],
    // Where to get it: the page's button "Get DOCX Editor" leads to this repository (the package is not on Packagist).
    close: { line: 'github.com/dirnbauer/typo3-docx', promptSign: false, address: `${HOST}/features/docx-editor/`, say: 'Open source. Get DOCX Editor on GitHub.' },
})]);
