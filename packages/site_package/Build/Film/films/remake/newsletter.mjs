import { HOST, hubFilm } from './design-film.mjs';

const url = HOST + '/features/newsletter/';
const shot = (name, head, cue) => ({
    image: 'packages/site_package/Build/Film/footage/newsletter/shots/' + name + '.png',
    focus: 'top', evidence: 'visual', url: 'TYPO3 · Newsletter', label: { eyebrow: 'Newsletter', head }, cue,
});

export default Object.fromEntries([hubFilm({
    id: 'newsletter', name: 'Newsletter', title: 'From pages to an inbox', page: 12160,
    slug: '/extensions/newsletter', url, newFilm: true, music: 'focus', accent: '#a4e7da',
    audience: 'For editors who publish news on the web and by email.',
    description: '<p>Follow one issue from the first draft to the final checks. See how a broken link stops the handover and how to fix it. The demo sends no email.</p>',
    opening: {
        picture: shot('name', 'Start an issue'),
        say: 'Your news is already in TYPO3. Here’s how to turn it into a newsletter.',
    },
    beats: [
        {
            chapter: 'Content',
            answer: [shot('section', 'Pages from the last 30 days'), shot('collected', 'Choose what to include', 'nine')],
            say: 'Choose a section and collect pages from the last thirty days. Here are nine stories. Untick any you want to leave out.',
        },
        {
            chapter: 'Editing',
            answer: [shot('draft', 'Review the suggested summary'), shot('accepted', 'The editor decides', 'accepts')],
            say: 'An editor can ask for a shorter summary. The draft stays separate until the editor accepts it.',
        },
        {
            chapter: 'Preview',
            answer: [shot('recipients', 'Choose a mailing list'), shot('mail-aurora', 'Light mode', 'preview'), shot('mail-dark', 'Dark mode', 'dark')],
            say: 'Choose a mailing list, then preview the same issue in light and dark mode.',
        },
        {
            chapter: 'Checks',
            answer: [shot('blocked', 'A broken link stops the issue'), shot('passed', 'Run the checks again', 'again'), shot('unsubscribe', 'Check the unsubscribe link', 'unsubscribe')],
            say: 'One broken link stops the issue. Correct the address and run the checks again. The unsubscribe link is checked too.',
        },
    ],
    close: { line: url, address: 'webconsulting.at', promptSign: false,
        say: 'After approval, Brevo handles delivery. Try the demo here. It sends nothing.' },
})]);
