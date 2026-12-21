/**
 * addresses: film of the page /desiderio/extensions/addresses/ (2026-12-20). What visitors and editors get from tt_address and
 * EXT:solr with the Desiderio templates, on the 299 sample addresses of the demo.
 *
 * Every statement is on that page or on the pages below it; the result counts (299, 51, 32) are the ones the search
 * answered when the pictures were taken. The opening hours are those of the sample address "Ulmotal School": the
 * field in the backend, the English and the German page.
 *
 * Pictures: footage/addresses/capture.mjs (2026-12-20); it prints each `textPx` with its rectangle.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/addresses/shots/';
const URL = `${HOST}/desiderio/extensions/addresses/`;
const pic = (name, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'top', url: `${URL}search/`, ...extra });
const label = (head) => ({ eyebrow: 'Addresses', head });

export default Object.fromEntries([hubFilm({
    id: 'addresses',
    name: 'Address directory with search',
    header: 'Address directory',
    title: 'An address directory people can search',
    audience: 'For associations, chambers and companies with many contacts in TYPO3.',
    page: 10948,
    slug: '/desiderio/extensions/addresses',
    url: URL,
    accent: '#f5c98b',
    music: 'focus',
    newFilm: true,
    description: '<p>Search 299 sample addresses and narrow the results with seven filters. The film also shows how one line in the backend becomes opening hours in the language of the page, and the search for the whole website.</p><p>People, companies and telephone numbers are invented. The cities are real.</p>',
    opening: {
        picture: pic('opening', { textPx: 40 }),
        say: 'Keep companies and contact people in TYPO3, and let visitors search them. This demo has 299 invented addresses.',
    },
    beats: [
        {
            chapter: 'Filters',
            answer: [
                pic('search', { textPx: 41, label: label('299 addresses') }),
                pic('two-industries', { textPx: 41, label: label('Retail and Education: 51'), cue: 'choose', lockFrame: true }),
                pic('saturday', { textPx: 41, label: label('Open on Saturday: 32'), cue: 'Add', lockFrame: true }),
            ],
            say: 'Seven filters narrow the results. Choose Retail and Education, and 51 addresses stay. Add open on Saturday, and 32 are left.',
        },
        {
            chapter: 'Without JavaScript',
            answer: pic('saturday', { textPx: 41, highlight: [0.274, 0.207, 0.699, 0.218], label: label('Filters in use') }),
            say: 'Filters in use stand above the results. Remove them one by one. All of this works without JavaScript.',
        },
        {
            chapter: 'Opening hours',
            answer: [
                pic('hours-field', { textPx: 36, url: 'TYPO3 backend · Address', label: label('One rule per line') }),
                pic('hours-en', { textPx: 41, url: `${URL}directory/ulmotal-school/`, label: label('The English page'), cue: 'page' }),
                pic('hours-de', { textPx: 41, url: `${HOST}/de/desiderio/extensions/addresses/directory/ulmotal-school/`, label: label('The German page'), cue: 'visitor', lockFrame: true }),
            ],
            say: 'Editors type opening hours as short rules. The page shows the day names in the language of the visitor. The Saturday filter reads the same field.',
        },
        {
            chapter: 'One search',
            answer: [
                pic('site-search', { textPx: 40, url: `${HOST}/search/`, label: label('One search for everything') }),
                pic('type-events', { textPx: 40, focus: 'left', url: `${HOST}/search/`, label: label('Filters for events'), cue: 'pick' }),
                pic('type-jobs', { textPx: 40, focus: 'left', url: `${HOST}/search/`, label: label('Filters for jobs'), cue: 'filters', lockFrame: true }),
            ],
            say: 'One search covers the whole website: addresses, events, jobs, glossary, news and pages. Pick a type, and the filters of that type appear.',
        },
    ],
    close: { line: URL, promptSign: false, address: 'webconsulting.at', say: 'Try it, and search for heat pump.' },
})]);
