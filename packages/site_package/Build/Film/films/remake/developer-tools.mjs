/**
 * developer-tools: the overview film of the section "Developer tools" (page /developer-tools), design of
 * 2026-12-05. Film table: docs/reports/2026-12-overhaul/wp10-developer-tools.md section 6, with the changes
 * listed in films-f7-developer-tools-films.md (film worker F7).
 *
 * Evidence: footage/developer-tools/ (manifest.json)
 *   shots/overview-960.png        the section page at 960 x 3275 CSS px, 3 device px (capture/page-shots.mjs)
 *   diagrams/*@3x.png             our three diagrams of the section (Resources/Public/Images/DeveloperTools/*.svg at 3x)
 *   ../qwen-4-35b/raw/…           the real Ollama run on this MacBook Pro M1 Max 64 GB (see that folder)
 * Pictures of OpenIDEA and T3 Code come from the screenshots the owner allowed (footage/openidea-t3-idea/shots,
 * footage/t3-code/shots); until they exist the beat shows our diagram and the application picture is pending.
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/developer-tools/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const PAGE = `${FOOT}shots/overview-960.png`;

export default Object.fromEntries([hubFilm({
    id: 'developer-tools',
    name: 'Developer tools',
    title: 'Developer tools for TYPO3',
    audience: 'An editor that knows TYPO3, one desk for coding agents, and local models.',
    page: 10675,
    slug: '/developer-tools',
    url: `https://${LAB}/developer-tools/`,
    accent: '#a3e635',
    music: 'focus',   // F5 round 7: a developer film; it shares 'focus' with the skill films, ai and agentic-skills ('calm' is for the client and editor films)
    maxSeconds: 60,
    newFilm: true,
    opening: {
        // The three cards of the section page. Card title "OpenIDEA with t3-idea": 52 px
        // (measure-text.mjs shots/overview-960.png 0.04,0.2785,0.27,0.0095).
        picture: { image: PAGE, crop: [0, 0.2626, 1, 0.0733], textPx: 52, focus: 'top', url: `${LAB}/developer-tools/` },
        say: 'Three tools for TYPO3 developers: an editor that understands TypoScript, one desk for your coding agents, and models that run on your own machine.',
    },
    beats: [
        {
            chapter: 'OpenIDEA with t3-idea',
            answer: [
                // Box heading "OpenIDEA": 68 px (diagrams/openidea-t3-idea@3x.png 0.38,0.37,0.1,0.045).
                { image: `${FOOT}diagrams/openidea-t3-idea@3x.png`, crop: [0, 0.03, 1, 0.94], textPx: 68, focus: 'top', url: `${LAB}/developer-tools/openidea-t3-idea/`,
                  label: { eyebrow: 'Developer tools', head: 'OpenIDEA with t3-idea' } },
            ],
            say: 'OpenIDEA with Patrick Gaumond\'s t3-idea plugin: completion, navigation and checks for TypoScript, Fluid, labels and TCA.',
        },
        {
            chapter: 'T3 Code',
            answer: [
                // Box heading "Host computer": 67 px (diagrams/t3-code-remote@3x.png 0.06,0.37,0.13,0.045).
                { image: `${FOOT}diagrams/t3-code-remote@3x.png`, crop: [0, 0.03, 1, 0.94], textPx: 67, focus: 'top', url: `${LAB}/developer-tools/t3-code/`,
                  label: { eyebrow: 'Developer tools', head: 'T3 Code' } },
            ],
            say: 'T3 Code runs your coding agents side by side, one worktree per task, and shows the diff before anything is committed.',
        },
        {
            chapter: 'A local model',
            // The real run on this MacBook Pro M1 Max 64 GB (footage/qwen-4-35b/raw/50-ollama-run-tca.txt, verbatim).
            answer: {
                terminal: {
                    title: 'Terminal · MacBook Pro M1 Max 64 GB · Ollama 0.40.21',
                    source: 'packages/site_package/Build/Film/footage/qwen-4-35b/raw/50-ollama-run-tca.txt',
                    prompt: 'ollama run qwen4 --verbose --hidethinking "Write a TCA column of type select with renderType selectSingle for TYPO3 14."',
                    lines: [
                        ['muted', '…'],
                        "                'type' => 'select',",
                        "                'renderType' => 'selectSingle',",
                        "                'items' => [",
                        ['muted', '…'],
                        ['success', 'eval rate:            41.20 tokens/s'],
                    ],
                },
                focus: 'top',
                label: { eyebrow: 'Developer tools', head: 'Local models' },
            },
            say: 'And a local model answers TYPO3 questions without sending code anywhere. Check what it says.',
        },
        {
            chapter: 'The packages',
            answer: [
                // Row "typo3/cms-core 14.3.12": 41 px (shots/overview-960.png 0.02,0.4955,0.2,0.0055). The first two
                // columns; the third runs past the page's 960 px (the table scrolls on the page). F5 round 7: the
                // second column's ink ends at 0.8583 and the third's begins at 0.8764; the crop's right edge (0.874)
                // and the push-in around its centre (edge 0.861 at the end) stay in that gap, so no text is cut.
                { image: PAGE, crop: [0, 0.4766, 0.874, 0.1069], textPx: 41, focus: [0, 0.4766, 0.874, 0.1069], url: `${LAB}/developer-tools/#in-this-lab`,
                  label: { eyebrow: 'Developer tools', head: 'What in this lab matters' } },
            ],
            say: 'Each page names the packages of this lab the tools work with.',
        },
    ],
    close: {
        line: 'ollama run qwen4',
        address: `typo3-lab.webconsulting.at/developer-tools/`,
        say: 'Each tool installs on macOS, Windows and Linux. The steps are on the pages.',
    },
})]);
