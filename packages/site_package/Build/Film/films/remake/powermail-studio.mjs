/**
 * powermail-studio: film of the page /extensions/powermail-studio/ (2026-12-23). What an editor gets from the backend
 * module: the list of forms, a new form from a template, a field added and moved, a rule, the preview, and the
 * ordinary Powermail record behind it. The film `powermail` is about the forms visitors see.
 *
 * Pictures: footage/powermail-studio/capture.mjs (2026-12-23, powermail_studio 0.1.1), the demo form "Contact form".
 * The capture saves nothing, so the lab's form has no field "Company name".
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/powermail-studio/shots/';
const pic = (name, head, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'left', url: 'TYPO3 backend · Powermail Studio', label: { eyebrow: 'Powermail Studio', head }, ...extra });

export default Object.fromEntries([hubFilm({
    id: 'powermail-studio',
    name: 'Powermail Studio',
    title: 'Build Powermail forms in one view',
    audience: 'For editors who look after forms in TYPO3.',
    page: 10824,
    slug: '/extensions/powermail-studio',
    url: `${HOST}/features/powermail-studio/`,
    accent: '#fdba74',
    music: 'focus',
    newFilm: true,
    description: '<p>Follow a contact form through the editor: pick a template, add and move a field, write a rule and check the preview in the design of the site.</p><p>The film shows the module in this lab. The result is a standard Powermail form.</p>',
    opening: {
        // The voice points at the three columns, not at a text.
        picture: { image: `${FOOT}opening.png`, evidence: 'visual', focus: 'top', url: 'TYPO3 backend · Powermail Studio' },
        say: 'A Powermail form is made of many records. Powermail Studio shows them as one form, in one view.',
    },
    beats: [
        {
            chapter: 'All forms',
            answer: pic('overview', 'All forms of the site', { textPx: 34, focus: 'top' }),
            say: 'The overview lists every form on the site, and the pages where each one is used.',
        },
        {
            chapter: 'A new form',
            answer: pic('new', 'Start from a template', { textPx: 36, focus: 'top' }),
            say: 'Start with an empty form, or choose one of six templates.',
        },
        {
            chapter: 'Fields',
            answer: [
                pic('types', 'Add a field', { textPx: 33 }),
                pic('added', 'Give it a name', { textPx: 34, cue: 'name', lockFrame: true }),
                pic('moved', 'Move it into place', { textPx: 34, cue: 'move', lockFrame: true }),
            ],
            say: 'Pick a field type and give the field a name. Then move it into place, with the mouse or the keyboard.',
        },
        {
            chapter: 'Rules',
            answer: pic('logic', 'Rules you can read', { textPx: 35, highlight: [0.03, 0.278, 0.975, 0.305] }),
            say: 'Rules read like sentences. This one shows the company name when the topic is Sales.',
        },
        {
            chapter: 'Preview',
            answer: pic('preview', 'In the design of your site', { textPx: 38 }),
            say: 'The preview shows the form in the design of your site, right next to its settings.',
        },
        {
            chapter: 'Still Powermail',
            answer: pic('record', 'A standard Powermail form', { textPx: 35, url: 'TYPO3 backend · Records', focus: 'top' }),
            say: 'It stays a standard Powermail form. You can still open it in the Records module.',
        },
    ],
    close: { line: 'github.com/dirnbauer/typo3-powermail-studio', promptSign: false, address: `${HOST}/features/powermail-studio/`, say: 'Powermail Studio is open source. Get it on GitHub.' },
})]);
