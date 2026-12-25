/**
 * members: film of the page /desiderio/extensions/members/ (2026-12-20). Registration, confirmation, directory and profile of
 * the extension femanager with the Desiderio templates.
 *
 * Every statement is on that page or on the pages below it. Robin Sample is invented, the account is deleted, and
 * the forty members of the directory are sample data.
 *
 * Pictures: footage/members/capture.mjs (2026-12-20); it prints each `textPx` with its rectangle.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/members/shots/';
const URL = `${HOST}/desiderio/extensions/members/`;
const pic = (name, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'top', url: `${URL}register/`, ...extra });
const label = (head) => ({ eyebrow: 'Member area', head });

export default Object.fromEntries([hubFilm({
    id: 'members',
    name: 'Member area',
    title: 'Register, edit, find each other',
    audience: 'For associations and companies with a member area.',
    page: 10915,
    slug: '/desiderio/extensions/members',
    url: URL,
    accent: '#ffb3a1',
    music: 'calm',
    newFilm: true,
    description: '<p>Create an account, confirm it, search the member directory and look after your own details.</p><p>The account in the film and the forty members are invented. The demo sends no email.</p>',
    opening: {
        picture: pic('opening', { textPx: 52, url: URL }),
        say: 'In a member area, visitors create an account, confirm it and look after their own details.',
    },
    beats: [
        {
            chapter: 'Registration',
            answer: [
                pic('register', { textPx: 30, label: label('Create an account') }),
                pic('register-name', { textPx: 31, label: label('Name and terms of use'), cue: 'name', lockFrame: true }),
            ],
            say: 'The registration asks for a username, an email address, a password and your name.',
        },
        {
            chapter: 'Confirmation',
            answer: pic('mail', { textPx: 38, label: label('The confirmation email') }),
            say: 'Then a confirmation email arrives. This demo sends none. It shows the email on the page, and only to the person who sent the form.',
        },
        {
            chapter: 'One click',
            answer: pic('confirm', { textPx: 33, label: label('A button, not only a link') }),
            say: 'Some mail programs open every link to scan it. So only the button on the page confirms the account.',
        },
        {
            chapter: 'Directory',
            answer: [
                pic('directory', { textPx: 32, url: `${URL}directory/`, label: label('Forty sample members') }),
                pic('search', { textPx: 32, url: `${URL}directory/`, label: label('Search for a city'), cue: 'search', lockFrame: true }),
            ],
            say: 'Logged-in members see forty sample members. They search by name, company, city or postal code.',
        },
        {
            chapter: 'Profile',
            answer: [
                pic('profile', { textPx: 31, url: `${URL}profile/`, label: label('Your details') }),
                pic('delete', { textPx: 42, url: `${URL}profile/`, label: label('Delete the account'), cue: 'delete', lockFrame: true }),
            ],
            say: 'In the profile, members change their details and password. They can also delete their own account.',
        },
    ],
    close: { line: URL, promptSign: false, address: 'webconsulting.at', say: 'Create a demo account and try it.' },
})]);
