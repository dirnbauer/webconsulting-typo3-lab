/**
 * events: film of the page /desiderio/extensions/events/ (2026-12-20). What visitors and editors get from sf_event_mgt with the
 * Desiderio templates, on the 24 invented conferences of the demo.
 *
 * Every statement is on that page or on the pages below it: the filters with an address of their own, the month
 * calendar that becomes a list, the early-bird price that disappears, the waiting list, content elements in the
 * event record, up to five people in one registration with the event's own questions.
 *
 * Pictures: footage/events/capture.mjs (visitor pages, 2026-12-20); it prints each `textPx` with its rectangle.
 * The registration form is filled with invented details and was not sent.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/events/shots/';
const URL = `${HOST}/desiderio/extensions/events/`;
const pic = (name, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'top', url: URL, ...extra });
const label = (head) => ({ eyebrow: 'Events', head });

export default Object.fromEntries([hubFilm({
    id: 'events',
    name: 'Events and registration',
    title: 'Events with registration and a waiting list',
    audience: 'For editors who publish conferences, courses and trade fairs in TYPO3.',
    page: 10921,
    slug: '/desiderio/extensions/events',
    url: URL,
    accent: '#8fd3ff',
    music: 'bright',
    newFilm: true,
    description: '<p>Follow a conference from the list to the registration form: filters, calendar, prices, the waiting list, and travel and hotels on the same page.</p><p>The 24 conferences, venues and prices are invented. The cities are real.</p>',
    opening: {
        picture: pic('list', { textPx: 58, url: `${URL}list/` }),
        say: 'Publish conferences, courses and trade fairs in TYPO3, and take registrations. This demo has 24 invented conferences.',
    },
    beats: [
        {
            chapter: 'Filters',
            answer: [
                pic('filter-all', { textPx: 40, url: `${URL}list/`, label: label('Four filters') }),
                pic('filter-usa', { textPx: 40, url: `${URL}list/`, label: label('Conferences in the USA'), cue: 'choice', lockFrame: true }),
            ],
            say: 'Visitors filter by region, topic, format and attendance. Each choice has its own address, so it can be shared.',
        },
        {
            chapter: 'Calendar',
            answer: [
                pic('calendar', { evidence: 'visual', url: `${URL}calendar/2027/3/`, label: label('Month calendar') }),
                pic('calendar-narrow', { evidence: 'visual', url: `${URL}calendar/2027/3/`, label: label('On a narrow screen'), cue: 'narrow' }),
            ],
            say: 'The calendar shows one month. On a narrow screen it becomes a list of days.',
        },
        {
            chapter: 'Prices',
            answer: [
                pic('prices', { textPx: 41, url: `${URL}event/ai-paris-2027/`, label: label('Four ticket prices') }),
                pic('early-bird', { textPx: 35, focus: 'left', url: `${URL}event/ai-paris-2027/`, label: label('Early bird'), cue: 'early' }),
            ],
            say: 'One event can have several tickets. The early-bird price disappears after its last day, without any editing.',
        },
        {
            chapter: 'Waiting list',
            answer: pic('waiting', { textPx: 40, focus: 'left', url: `${URL}registration/ai-lisbon-2027/`, highlight: [0.021, 0.353, 0.671, 0.164], label: label('Fully booked') }),
            say: 'When all places are taken, the same form leads to the waiting list. If someone cancels, the next person moves up.',
        },
        {
            chapter: 'Travel and hotels',
            answer: [
                pic('travel', { textPx: 52, url: `${URL}event/ai-paris-2027/`, label: label('How to get there') }),
                pic('hotels', { textPx: 43, url: `${URL}event/ai-paris-2027/`, label: label('Hotels'), cue: 'hotels' }),
            ],
            say: 'Travel, hotels and food are normal content elements. Editors place them inside the event.',
        },
        {
            chapter: 'Registration',
            answer: pic('registration', { textPx: 37, focus: 'left', url: `${URL}registration/ai-austin-2027/`, label: label('Registration for a team') }),
            say: 'One registration covers up to five people here. An event can also ask its own questions, like this team name.',
        },
    ],
    close: { line: URL, promptSign: false, address: 'webconsulting.at', say: 'Open the list and pick a city.' },
})]);
