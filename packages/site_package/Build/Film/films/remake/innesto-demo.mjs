/**
 * innesto-demo: film of the page /innesto-demo/ (2026-12-19). What Innesto is, how a new element gets into
 * TYPO3, and why it holds up: one real run of innesto:add with the finishing pass, on the local lab.
 *
 * Evidence: footage/innesto-demo/ (capture.mjs names the run and makes the shots).
 *   Terminals quote the output of that run (kept with the private film records, film/footage/innesto-demo/raw/):
 *   01-innesto-add.txt, 02-finishing-pass.txt, 03-innesto-seed.txt. Lines are shortened, never reworded.
 *   Text heights measured with measure-text.mjs on the line the voice points at:
 *   bento-light.png heading 59 px (0.02,0.165,0.5,0.045); wizard.png "Bento Grid" 34 px (0.29,0.158,0.12,0.025);
 *   form.png "Eyebrow text" 35 px (0.2,0.53,0.2,0.022).
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/innesto-demo/shots/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/innesto-demo/`;
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const label = (head) => ({ eyebrow: 'Innesto', head });

export default Object.fromEntries([hubFilm({
    id: 'innesto-demo',
    name: 'Innesto demo',
    title: 'A new TYPO3 element in one run',
    audience: 'Innesto for TYPO3 developers and the editors who use their elements.',
    page: 1032,
    slug: '/desiderio/innesto/demo',
    url: `https://${URL}`,
    accent: '#9fb4ff',
    music: 'bright',
    maxSeconds: 75,
    newFilm: true,
    description: '<p>One command grafts a shadcn registry component onto TYPO3 as a content element. A finishing pass turns its React markup into Fluid with Desiderio components.</p><p>Editors then find the element in the content wizard and fill in its fields. It follows every preset and dark mode.</p>',
    opening: {
        picture: { image: `${FOOT}bento-light.png`, crop: [0, 0.12, 1, 0.6], textPx: 59, focus: 'top', url: URL },
        say: 'Innesto turns a shadcn component into a TYPO3 content element. This Bento Grid was made in one run.',
    },
    beats: [
        {
            chapter: 'One command',
            answer: {
                terminal: {
                    title: 'Terminal · DDEV',
                    prompt: 'vendor/bin/typo3 innesto:add magicui/bento-grid --key feature-bento',
                    lines: [
                        'Fetched "bento-grid" (registry:ui)',
                        dim(' * feature-bento/AI_PROMPT.md'),
                        ' * feature-bento/assets/frontend.css',
                        dim(' * …'),
                        ' * feature-bento/config.yaml',
                        dim(' * …'),
                        ' * feature-bento/templates/frontend.html',
                        ' * feature-bento/sources/bento-grid.tsx',
                        ok('[OK] Element "innesto/feature-bento" scaffolded.'),
                        'Registered "innesto/feature-bento" in the Innesto site set (…).',
                    ],
                },
                highlight: { lines: [8, 9] },
                focus: 'top',
            },
            label: label('Graft the component'),
            say: 'One command fetches the component, converts its styles to Desiderio’s design tokens and writes the content element.',
        },
        {
            chapter: 'The finishing pass',
            answer: {
                terminal: {
                    title: 'Claude Code · feature-bento',
                    prompt: 'claude -p "$(cat AI_PROMPT.md)" --permission-mode acceptEdits',
                    lines: [
                        'What I wrote (all in ContentBlocks/ContentElements/feature-bento/):',
                        '- config.yaml: an optional eyebrow, the existing header, and a feature_bento_items …',
                        '- templates/frontend.html: a list of cards inside the section and container wrappers, …',
                        '- assets/frontend.css: design tokens only. …',
                        '- templates/backend-preview.fluid.html: built like the case-studies preview. …',
                        '- library.json: demo data with five cards.',
                        dim('exit 0 after 204s'),
                    ],
                },
                focus: 'top',
            },
            label: label('React becomes Fluid'),
            say: 'Then Claude finishes it: the React markup becomes Fluid with Desiderio components, and the fields are modelled for editors. Here it took three and a half minutes.',
        },
        {
            chapter: 'Install',
            answer: {
                terminal: {
                    title: 'Terminal · DDEV',
                    prompt: 'vendor/bin/typo3 cache:flush && vendor/bin/typo3 extension:setup',
                    lines: [
                        ok('[OK] Extension(s) "core, scheduler, …, innesto, …" successfully set up.'),
                        dim('$ vendor/bin/typo3 innesto:seed 1032 --element feature-bento'),
                        'Queued feature-bento',
                        ok('[OK] Seeded 1 demo record(s) on page 1032 ("Innesto demo"); …'),
                    ],
                },
                highlight: { lines: [3, 3] },
                focus: 'top',
            },
            label: label('Install and seed'),
            say: 'Flush the caches, set up the extension, and the element is ready. One more command puts it on a page with demo content.',
        },
        {
            chapter: 'In the wizard',
            answer: { image: `${FOOT}wizard.png`, crop: [0, 0.02, 0.62, 0.3], textPx: 34, focus: 'top', url: `${LAB}/typo3/module/web/layout`, label: label('Found in the content wizard') },
            say: 'Editors find it in the content wizard, like any other element.',
        },
        {
            chapter: 'Fields for editors',
            answer: { image: `${FOOT}form.png`, crop: [0.2, 0.5, 0.64, 0.44], textPx: 35, focus: 'top', url: `${LAB}/typo3/record/edit`, label: label('Fields from config.yaml') },
            say: { show: 'Its fields come from one config.yaml: a heading, and feature cards with icon, text and link.', say: 'Its fields come from one config dot yaml: a heading, and feature cards with icon, text and link.' },
        },
        {
            chapter: 'Follows the theme',
            answer: [
                { image: `${FOOT}bento-light.png`, crop: [0, 0.12, 1, 0.6], evidence: 'visual', focus: 'top', url: URL, label: label('Light') },
                { image: `${FOOT}bento-dark.png`, crop: [0, 0.12, 1, 0.6], evidence: 'visual', focus: 'top', url: URL, label: label('Dark'), cue: 'dark' },
            ],
            say: 'It paints only with design tokens, so it follows every preset, and dark mode too.',
        },
    ],
    close: {
        line: 'innesto:add <registry>/<component> --ai',
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'Try the six examples on the demo page.',
    },
})]);
