/**
 * downloads: film of the page /desiderio/extensions/downloads/ (2026-12-20). A public file next to the files for members, the
 * signed link of Secure Downloads, and what happens when somebody else opens a copied link.
 *
 * Every statement is on that page. The refused link is real: one demo account copied it, another one opened it and
 * got 403 with the page "No access with this account"; a visitor without a login reached the login page. Both accounts are deleted.
 *
 * Pictures: footage/downloads/capture.mjs (2026-12-20); it prints each `textPx` with its rectangle.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/downloads/shots/';
const URL = `${HOST}/desiderio/extensions/downloads/`;
const pic = (name, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'top', url: `${URL}members/`, ...extra });
const label = (head) => ({ eyebrow: 'Downloads', head });

export default Object.fromEntries([hubFilm({
    id: 'downloads',
    name: 'Protected downloads',
    title: 'Files only for those who may have them',
    audience: 'For websites that offer files to members or customers.',
    page: 10994,
    slug: '/desiderio/extensions/downloads',
    url: URL,
    accent: '#86d7c9',
    music: 'focus',
    newFilm: true,
    description: '<p>Compare a public file with files for members and see what happens when somebody passes on a link.</p><p>The refused link in the film is real: one demo account copied it, another one opened it.</p>',
    opening: {
        picture: pic('opening', { textPx: 44 }),
        say: 'A login protects a page, but not the files on it. Whoever knows the address of a file can open it.',
    },
    beats: [
        {
            chapter: 'Public file',
            answer: pic('public', { textPx: 35, url: `${URL}public/`, label: label('A file for everybody') }),
            say: 'For a public file, that is fine. The link works without a login and does not expire.',
        },
        {
            chapter: 'Files for members',
            answer: pic('members', { textPx: 44, label: label('Files for members') }),
            say: 'The files for members lie outside the web directory. The web server has no address for them.',
        },
        {
            chapter: 'The signed link',
            answer: pic('signed', { textPx: 59, url: URL, label: label('What the link carries') }),
            say: 'Secure Downloads checks a signed link instead. It carries the file, the member and the expiry time.',
        },
        {
            chapter: 'A copied link',
            answer: [
                pic('denied', { textPx: 59, url: `${HOST}/securedl/…`, label: label('Another member: refused') }),
                pic('login', { textPx: 43, url: `${HOST}/desiderio/extensions/login/form/`, label: label('Without a login'), cue: 'visitor', lockFrame: true }),
            ],
            say: 'If another member opens a copied link, access is denied. A visitor without a login is sent to the login page.',
        },
        {
            chapter: 'One more group',
            answer: [
                pic('group', { textPx: 59, label: label('A list for one group') }),
                pic('table', { textPx: 41, url: URL, highlight: [0.007, 0.418, 0.986, 0.133], label: label('Who gets which file'), cue: 'project' }),
            ],
            say: 'Editors decide who sees a list. On this page, a second list appears only for the project team.',
        },
        {
            chapter: 'Expiry',
            answer: pic('expires', { textPx: 48, url: URL, label: label('How long a link works') }),
            say: 'A copied link also stops working after a while. On the sample page, that takes about a day.',
        },
    ],
    close: { line: URL, promptSign: false, address: 'webconsulting.at', say: 'Open both pages and compare the links.' },
})]);
