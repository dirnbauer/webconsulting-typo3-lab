/**
 * t3-code: film of the page /developer-tools/t3-code, design of 2026-12-05. Interim form (film plan section 7;
 * planning thread, 2026-12-05): built from what needs nobody's screen, the page (which follows T3 Code's README
 * and user documentation), our diagram, and Homebrew's record of the cask on this Mac. Lines that only a
 * screen could prove (two threads running, a diff view, an approval on the phone) are rewritten to what the
 * documentation states. Film table: wp10-developer-tools.md section 6, rewritten as listed in
 * films-f7-developer-tools-films.md.
 *
 * Evidence: footage/t3-code-f7/
 *   shots/t3code-960.png      the page at 960 CSS px, 3 device px (developer-tools/capture/page-shots.mjs)
 *   raw/01-brew-info.txt      `brew info --cask t3-code` on this Mac
 * `screenshot:` names the T3 Code screenshot (shot list B, films-f7-shot-list.md, on the demo project
 * ~/projects/film-runs/dev-tools-demo) that replaces or joins the picture later; the line stays true.
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/t3-code-f7/';
const DIAGRAM = 'packages/site_package/Build/Film/footage/developer-tools/diagrams/t3-code-remote@3x.png';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/developer-tools/t3-code/`;
const PAGE = `${FOOT}shots/t3code-960.png`;
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const label = (head) => ({ eyebrow: 'T3 Code', head });

export default Object.fromEntries([hubFilm({
    id: 't3-code',
    name: 'T3 Code',
    title: 'T3 Code for TYPO3 work',
    audience: 'One desk for your coding agents, on desktop, web and phone.',
    page: 10677,
    slug: '/developer-tools/t3-code',
    url: `https://${URL}`,
    accent: '#a3e635',
    music: 'focus',
    maxSeconds: 90,
    newFilm: true,
    opening: {
        // "What T3 Code is" with our diagram. Heading 70 px, text 47 px (shots/t3code-960.png, tools/lines.py 0.02,0.1351,0.5,0.03).
        picture: { image: PAGE, crop: [0, 0.132, 1, 0.072], textPx: 70, focus: 'top', url: `${URL}#what` },
        say: 'T3 Code is one desk for the coding agents on your computer, and it uses the subscriptions you already have.',
    },
    beats: [
        {
            chapter: 'Install',
            answer: {
                terminal: {
                    title: 'Terminal · Homebrew on this Mac',
                    source: `${FOOT}raw/01-brew-info.txt`,
                    prompt: 'brew info --cask t3-code',
                    lines: [
                        ok('==> t3-code (T3 Code): 0.1.13 (auto updates)'),
                        'Minimal GUI for AI code agents',
                        'https://t3.codes/',
                        dim('…'),
                        '==> Requirements',
                        'Required: macOS >= 13',
                        '==> Apps',
                        'T3 Code (Beta).app',
                    ],
                },
                focus: 'top',
            },
            say: 'On a Mac it is one Homebrew cask; Windows and Linux have their own installers.',
        },
        {
            chapter: 'A thread per task',
            screenshot: 'B 01, B 02 (two threads, each in its own worktree), B 03 (the diff)',
            // Steps 2 to 4 of "Work on a TYPO3 project with it" (the page is 2880 px wide, so the window is at most
            // 1405 px tall; this one ends between whole steps). Step headings 58 px (0.08,0.4843,0.6,0.012).
            answer: { image: PAGE, crop: [0, 0.4827, 1, 0.0555], textPx: 58, focus: 'left', url: URL, label: label('Work on a TYPO3 project') },
            say: 'Each task gets its own thread and its own Git worktree, so two agents never overwrite each other. You review the diff, then commit.',
        },
        {
            chapter: 'Permission modes',
            screenshot: 'B 06 (Supervised, an approval card)',
            // The same steps, step 3 highlighted; its heading 58 px.
            answer: { image: PAGE, crop: [0, 0.4827, 1, 0.0555], textPx: 58, focus: 'left', highlight: [0.025, 0.4995, 0.7, 0.0155], url: URL, label: label('Choose how much the agent may do alone') },
            say: 'In the mode called Supervised, the agent asks before commands and file changes. Use it where a command touches the database.',
        },
        {
            chapter: 'What is special',
            // The first four cards. Card titles 52 px (0.03,0.561,0.4,0.03).
            answer: { image: PAGE, crop: [0, 0.561, 1, 0.0496], textPx: 52, focus: 'top', url: `${URL}#why`, label: label('What is special, and why it helps') },
            say: 'No second bill for tokens, several agents on one task, and the same threads on desktop, web and phone.',
        },
        {
            chapter: 'Your phone',
            screenshot: 'B 08 (the phone app, no pairing code)',
            answer: [
                // Box heading "Phone app" in our diagram: 67 px class (diagrams/t3-code-remote@3x.png, as "Host computer").
                { image: DIAGRAM, crop: [0, 0.03, 1, 0.94], textPx: 67, focus: 'top', url: `${URL}#phone`, label: label('One host, three clients') },
                // "With T3 Connect, without port forwarding", step headings 45 px (0.08,0.6858,0.6,0.012).
                { image: PAGE, crop: [0, 0.683, 0.75, 0.0485], textPx: 45, focus: 'left', url: `${URL}#phone`, label: label('Connect your phone'), cue: 'sign' },
            ],
            say: 'Its documentation shows how to connect the phone app: turn on T3 Connect on the host and sign in on the phone.',
        },
        {
            chapter: 'Thank you, Theo',
            // The thank-you card. Body 50 px (0.15,0.0593,0.7,0.04).
            answer: { image: PAGE, crop: [0.15, 0.0593, 0.7, 0.0664], textPx: 50, focus: 'top', url: URL, label: label('Thank you, Theo') },
            say: 'Built in the open by Theo and the T3 Tools team, under the MIT licence. Thank you, Theo.',
        },
    ],
    close: {
        line: 'brew install --cask t3-code',
        // The close shows the public address, not the local one the captures were made on.
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'Windows and Linux: see the page.',
    },
})]);
