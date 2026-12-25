/**
 * powermail in the design of 2026-12-05 (remake of 2026-12-12; the old film is films/features.mjs, id `powermail`).
 *
 * One outcome: editors build their own forms. The pattern of every remake: the opening says who the film is for
 * and what they get, each beat is a question in the viewer's words (the label) with the real screen that answers
 * it, the close says where to try it. Facts and numbers are those of /desiderio/extensions/powermail on 2026-12-12
 * ("six working demo forms", errors at the field and a second check on the server, steps, Friendly Captcha
 * bypassed in the Development context, light and dark mode).
 *
 * Pictures, all reused, none captured for this remake:
 *   - four Styleguide screenshots of the lab's Powermail forms (vendor/webconsulting/desiderio, 2026-11-22),
 *   - the Powermail Studio form list of the lab-overview remake (footage/lab-overview/shots/, 2026-12-05).
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in the
 * comment). Not in films/remake/index.mjs yet: preview with
 *
 *   node render-films.mjs --remake --spec=packages/site_package/Build/Film/films/remake/powermail.mjs --film=powermail --review
 */

import { HOST, hubFilm, shot } from './design-film.mjs';

const FORMS = `${HOST}/desiderio/extensions/powermail/`;
const OVERVIEW = 'packages/site_package/Build/Film/footage/lab-overview/shots/';

/** A beat's label: the viewer's question, at most eight words. */
const question = (head) => ({ eyebrow: 'Powermail', head });

export default Object.fromEntries([hubFilm({
    id: 'powermail',
    name: 'Powermail',
    title: 'Forms your editors build themselves',
    audience: 'For editors and site owners on TYPO3 v14.',
    page: 1076,
    slug: '/desiderio/extensions/powermail',
    url: `${HOST}/desiderio/extensions/powermail/`,
    accent: '#fdba74',
    palette: ['#e08a36', '#2c5a52', '#4a57ff'],
    maxSeconds: 60,
    opening: {
        // The four-step project request, first step filled in. Step names ("Contact"): 30 px
        // (measure-text.mjs …multistep-c566b100.webp 0.28,0.243,0.07,0.03) at 1:1.
        picture: { image: shot('Frontend/frontend-feature-powermail-multistep-c566b100.webp'), crop: [0.15, 0.02, 0.7, 0.547], textPx: 30, focus: 'top', url: FORMS },
        say: 'For editors: forms you build yourself in TYPO3, without a developer.',
    },
    beats: [
        {
            chapter: 'Where do I build a form?',
            // Powermail Studio, the lab's backend module for Powermail forms: the rows from the second form on (the
            // first row carries a record lock with a person's name). Form names 35 px (powermail-studio.png
            // 0.235,0.548,0.1,0.016) × 0.833 = 29.2 px.
            answer: { image: `${OVERVIEW}powermail-studio.png`, crop: [0.2, 0.54, 0.54, 0.268], textPx: 35, url: `${HOST}/typo3 · Powermail Studio` },
            focus: 'top',
            label: question('Where do I build a form?'),
            say: 'You build every form in the TYPO3 backend. Each form shows its pages, its fields and where it is used.',
        },
        {
            chapter: 'What if a visitor skips a field?',
            // One field filled in, three required fields left empty: each outlined in red with its message under it. The voice points at the red
            // outlines; the message "Please complete this field." is 23 px at 1:1 (measure-text.mjs
            // …validation-6627fca3.webp 0.27,0.452,0.13,0.026), 1 px under the 24 px rule: a closer capture is open.
            answer: { image: shot('Frontend/frontend-feature-powermail-validation-6627fca3.webp'), crop: [0.2, 0.283, 0.6, 0.468], evidence: 'visual', highlight: [0.272, 0.39, 0.456, 0.09], url: FORMS },
            focus: 'top',
            label: question('What if a visitor skips a field?'),
            say: 'Each error shows at its field. The server checks everything again when the form is sent.',
        },
        {
            chapter: 'What about long forms and spam?',
            // The last of four steps: the step indicator, the consent box and "Protected against spam". "I agree that this
            // request may be processed.": 26 px (measure-text.mjs …final-step-9ef1ac9c.webp 0.295,0.57,0.2,0.028) at 1:1;
            // "Protected against spam": 30 px (0.3,0.665,0.13,0.035).
            answer: { image: shot('Frontend/frontend-feature-powermail-final-step-9ef1ac9c.webp'), crop: [0.2, 0.293, 0.6, 0.462], textPx: 26, url: FORMS },
            focus: 'top',
            label: question('What about long forms and spam?'),
            say: { show: 'A long form comes in short steps, and Friendly Captcha guards the last one. On a test site like this one, the check is switched off.', say: 'A long form comes in short steps, and Friendly Cap-chuh guards the last one. On a test site like this one, the check is switched off.' },
        },
        {
            chapter: 'Will it look like my site?',
            // The contact form in dark mode. Field values ("lena.brandt@example.com"): 27 px
            // (measure-text.mjs …dark-mode-7effb58c.webp 0.28,0.32,0.14,0.03) at 1:1.
            answer: { image: shot('Frontend/frontend-feature-powermail-dark-mode-7effb58c.webp'), crop: [0.2, 0.03, 0.6, 0.46], textPx: 27, url: FORMS },
            focus: 'top',
            label: question('Will it look like my site?'),
            say: 'Every field follows your theme, in light and dark mode.',
        },
    ],
    // The close types the film's page in the lab; "six working demo forms" is the page's own number.
    close: { line: `${HOST}/desiderio/extensions/powermail/`, promptSign: false, address: 'webconsulting.at', say: 'Try the six demo forms yourself.' },
})]);
