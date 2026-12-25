import { HOST, hubFilm } from './design-film.mjs';

const url = HOST + '/desiderio/extensions/scorm/';
const picture = (name, path, head) => ({
    image: 'packages/site_package/Build/Film/footage/scorm/shots/' + name + '.png',
    focus: 'top', textPx: 42, url: url + path, label: { eyebrow: 'LMS3', head },
});

export default Object.fromEntries([hubFilm({
    id: 'scorm', name: 'LMS3 SCORM Player', title: 'Pause a lesson and come back',
    audience: 'For families, learners and course editors.',
    page: 12179, slug: '/desiderio/extensions/scorm', url, accent: '#86d7c9', music: 'focus', newFilm: true,
    description: '<p>Watch a family quiz and see how a course remembers your choices.</p>',
    opening: {
        picture: picture('opening', 'family/', 'Family quiz'),
        say: 'Would you post a photo if one child in it said no?',
    },
    beats: [
        {
            chapter: 'Family quiz', answer: picture('feedback', 'family/', 'Compare your answers'),
            say: 'Choose an answer together. The lesson explains what could happen next.',
        },
        {
            chapter: 'Bookmark', answer: picture('bookmark', 'procrastination/', 'Save and exit'),
            say: 'In the second course, tick a box and leave the lesson.',
        },
        {
            chapter: 'Resume', answer: picture('resume', 'procrastination/', 'Return to the same step'),
            say: 'Open it again in the same browser. Your choice is still there.',
        },
        {
            chapter: 'Quiz score', answer: picture('snack', 'snack-safety/', 'Snack Safety'),
            say: 'The third course turns office snack rules into a scored quiz.',
        },
    ],
    close: { line: url, promptSign: false, address: 'webconsulting.at', say: 'Try it as a guest, or sign in first.' },
})]);
