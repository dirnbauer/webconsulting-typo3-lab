/**
 * glossary: film of the page /desiderio/extensions/glossary/ (2026-12-20). What readers and editors get from dpn_glossary with
 * the Desiderio templates, on the 80 terms of the demo.
 *
 * Every statement is on that page or on the pages below it: the list from A to Z with letters switched off, the
 * term that opens by click, tap or keyboard without JavaScript, only the first mention, the page of a term, one
 * record per term, Chinese without spaces. The Hungarian picture shows what its voice line says: forms with an
 * ending ("oldalfában", "munkaterületen") open the explanation too.
 *
 * Pictures: footage/glossary/capture.mjs (2026-12-20); it prints each `textPx` with its rectangle. In `open` the
 * term was reached with Tab and opened with Enter.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/glossary/shots/';
const URL = `${HOST}/desiderio/extensions/glossary/`;
const pic = (name, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'top', url: `${URL}in-text/`, ...extra });
const label = (head) => ({ eyebrow: 'Glossary', head });

export default Object.fromEntries([hubFilm({
    id: 'glossary',
    name: 'Glossary of terms',
    title: 'Explain terms where they are read',
    audience: 'For editors whose texts need technical terms.',
    page: 10929,
    slug: '/desiderio/extensions/glossary',
    url: URL,
    accent: '#b9e6a5',
    music: 'calm',
    newFilm: true,
    description: '<p>A term in a text opens its own explanation, by click, tap or keyboard. The film also shows the list from A to Z, the page of a term and the record an editor fills in.</p><p>The demo has 80 terms about TYPO3, AI, accessibility and web development in four languages.</p>',
    opening: {
        picture: pic('opening', { textPx: 41 }),
        say: 'A glossary explains a term right where people read it. This demo has 80 terms in four languages.',
    },
    beats: [
        {
            chapter: 'A to Z',
            answer: pic('list', { textPx: 47, url: `${URL}terms/`, label: label('From A to Z') }),
            say: 'The list runs from A to Z. A letter without terms is switched off.',
        },
        {
            chapter: 'In the text',
            answer: [
                pic('text', { textPx: 43, label: label('Terms in running text') }),
                pic('open', { textPx: 41, label: label('A short explanation'), cue: 'click', lockFrame: true }),
            ],
            say: 'In an article, a term has a dotted underline. Click it, tap it or press Enter, and the explanation opens. This works without JavaScript.',
        },
        {
            chapter: 'First mention',
            answer: pic('rules', { textPx: 41, label: label('What is linked') }),
            say: 'Only the first mention on a page gets an explanation, so the text stays easy to read.',
        },
        {
            chapter: 'The page of a term',
            answer: pic('term', { textPx: 32, focus: 'left', url: `${URL}terms/page-tree/`, label: label('A page for each term') }),
            say: 'Each term has its own page, with a longer text, synonyms and related terms.',
        },
        {
            chapter: 'Languages',
            answer: [
                pic('chinese', { textPx: 44, url: `${HOST}/zh/desiderio/extensions/glossary/in-text/`, label: label('Chinese') }),
                pic('hungarian', { textPx: 38, url: `${HOST}/hu/desiderio/extensions/glossary/in-text/`, label: label('Hungarian'), cue: 'Hungarian' }),
            ],
            say: 'Terms are found in Chinese, which has no spaces between words, and in Hungarian, where words take endings.',
        },
        {
            chapter: 'For editors',
            answer: pic('record', { textPx: 33, focus: 'left', url: 'TYPO3 backend · Term', label: label('One record per term') }),
            say: 'Editors fill in one record per term: a short definition, synonyms and longer descriptions.',
        },
    ],
    close: { line: URL, promptSign: false, address: 'webconsulting.at', say: 'Open the article and try a term.' },
})]);
