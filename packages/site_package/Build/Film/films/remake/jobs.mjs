/**
 * jobs: film of the page /desiderio/extensions/jobs/ (2026-12-20). What visitors and editors get from the extension
 * jobapplications with the Desiderio templates, on the 40 invented jobs of the demo.
 *
 * Every statement is on that page or on the pages below it. The two salary pictures show the same two jobs on the
 * English and the German page: the amounts follow the notation of the language.
 *
 * Pictures: footage/jobs/capture.mjs (visitor pages, 2026-12-20); it prints each `textPx` with its rectangle. The
 * form was sent once with missing details to show the server's answer; nothing is stored or sent there.
 */

import { HOST, hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/jobs/shots/';
const URL = `${HOST}/desiderio/extensions/jobs/`;
const JOB = `${URL}detail/customer-support-remote-austria/`;
const pic = (name, extra = {}) => ({ image: `${FOOT}${name}.png`, focus: 'top', url: `${URL}list/`, ...extra });
const label = (head) => ({ eyebrow: 'Jobs', head });

export default Object.fromEntries([hubFilm({
    id: 'jobs',
    name: 'Jobs and applications',
    title: 'Job list, job page and application form',
    audience: 'For companies and associations that publish jobs in TYPO3.',
    page: 10934,
    slug: '/desiderio/extensions/jobs',
    url: URL,
    accent: '#9fb4ff',
    music: 'bright',
    newFilm: true,
    description: '<p>Filter the job list, open a job and see what the application form does when an entry is missing.</p><p>Employers, contact people and the 40 jobs are invented. The film shows an earlier version. The current form saves applications in TYPO3.</p>',
    opening: {
        picture: pic('opening', { textPx: 58 }),
        say: 'Publish jobs in TYPO3 and receive applications. This demo has 40 invented jobs of several employers.',
    },
    beats: [
        {
            chapter: 'Filters',
            answer: [
                pic('filters', { textPx: 30, label: label('Four filters') }),
                pic('filtered', { textPx: 70, label: label('Software development'), cue: 'location', lockFrame: true }),
            ],
            say: 'Visitors filter by department, career level, working time and location. The filters work without JavaScript.',
        },
        {
            chapter: 'Salary',
            answer: [
                pic('salary-en', { textPx: 38, label: label('Salaries in English') }),
                pic('salary-de', { textPx: 39, url: `${HOST}/de/desiderio/extensions/jobs/list/`, label: label('The same jobs in German'), cue: 'language', lockFrame: true }),
            ],
            say: 'The list shows employer, place and salary. Every language of the website writes the amounts in its own way.',
        },
        {
            chapter: 'The job page',
            answer: [
                pic('job', { textPx: 40, url: JOB, label: label('The page of a job') }),
                pic('contact', { textPx: 58, url: JOB, label: label('Contact person'), cue: 'contact' }),
            ],
            say: 'On the page of a job, a box with all facts stands next to the tasks. The contact person is right below.',
        },
        {
            chapter: 'The form helps',
            answer: pic('errors', { textPx: 39, focus: 'top', url: `${URL}apply/`, highlight: [0.03, 0.121, 0.9, 0.354], label: label('Errors at the top') }),
            say: 'If an entry is missing or wrong, the form names the field and links to it. The other entries stay.',
        },
        {
            chapter: 'Applications',
            answer: pic('demo', { textPx: 40, focus: 'left', url: `${URL}apply/`, label: label('What the demo does') }),
            say: 'Editors decide whether applications are stored and who receives an email. This form saves applications in TYPO3.',
        },
    ],
    close: { line: URL, promptSign: false, address: 'webconsulting.at', say: 'Open the list and look at a job.' },
})]);
