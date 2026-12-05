/**
 * inkling-small: film of the page /developer-tools/local-models/inkling-small (rewritten by WP17), design of
 * 2026-12-05. Film table: wp10-developer-tools.md section 6, rewritten as listed in
 * films-f7-developer-tools-films.md (film worker F7) after the owner's decision of 2026-12-05: no measurement on
 * his machines. Every picture is the page, our diagram, or the recipe's public repository page; every number is
 * the documentation's or a named person's published measurement, never ours.
 *
 * Evidence: footage/inkling-small/shots/ (developer-tools/capture/page-shots.mjs, 960 CSS px, 3 device px;
 * the page is too tall for one capture, so the lower parts are regions: jobs-ink2.json), our diagram
 * Resources/Public/Images/DeveloperTools/inkling-small-routes.svg at 3x.
 */

import { hubFilm } from './design-film.mjs';

const SHOTS = 'packages/site_package/Build/Film/footage/inkling-small/shots/';
const ROUTES = 'packages/site_package/Build/Film/footage/developer-tools/diagrams/inkling-small-routes@3x.png';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/developer-tools/local-models/inkling-small/`;
const RECIPE = 'github.com/MiaAI-Lab/Inkling-Small-NVFP4-Dual-DGX-Sparks';
const label = (head) => ({ eyebrow: 'Inkling Small', head });

export default Object.fromEntries([hubFilm({
    id: 'inkling-small',
    name: 'Inkling Small',
    title: 'Inkling Small on your desk',
    audience: 'What it takes to run it: a Mac Studio with 256 GB, or two DGX Sparks.',
    page: 10679,
    slug: '/developer-tools/local-models/inkling-small',
    url: `https://${URL}`,
    accent: '#a3e635',
    music: 'focus',   // F5 round 7: a developer film; it shares 'focus' with the skill films, ai and agentic-skills ('calm' is for the client and editor films)
    maxSeconds: 75,
    newFilm: true,
    opening: {
        // "The numbers at a glance". The figure "276 billion": 70 px (shots/inkling-960.png 0.05,0.0355,0.25,0.0035).
        picture: { image: `${SHOTS}inkling-960.png`, crop: [0, 0.03145, 1, 0.0243], textPx: 70, focus: 'top', url: URL },
        say: 'Inkling Small, the open model of Thinking Machines: 276 billion parameters, 12 billion of them active.',
    },
    beats: [
        {
            chapter: 'Two routes',
            answer: [
                // Headings "Mac Studio, 256 GB" and "Two DGX Sparks, 128 GB each": 65 and 68 px (tools/lines.py).
                { image: ROUTES, crop: [0.03, 0, 0.94, 0.47], textPx: 65, focus: 'top', url: `${URL}#machines`, label: label('Mac Studio') },
                { image: ROUTES, crop: [0.03, 0.523, 0.94, 0.42], textPx: 68, focus: 'top', url: `${URL}#machines`, label: label('Two DGX Sparks'), cue: 'two' },
            ],
            say: 'At four bits it needs 132 to 170 gigabytes: a Mac Studio with 256 gigabytes, or two DGX Sparks that share it over their cable.',
        },
        {
            chapter: 'Can my machine run it?',
            answer: [
                // Row "Mac Studio, 256 GB": 39 px (shots/inkling-960.png 0.02,0.07075,0.3,0.0006).
                { image: `${SHOTS}inkling-960.png`, crop: [0.015, 0.0679, 0.96, 0.0118], textPx: 39, focus: 'left', url: `${URL}#machines`, label: label('Can my machine run it?') },
            ],
            say: 'The page does the sum for each machine. One Spark or a laptop with 128 gigabytes is not enough.',
        },
        {
            chapter: 'On the Mac',
            answer: [
                // The model card's command: 43 px (shots/inkling-mac-step3.png 0.03,0.4515,0.7,0.0118).
                { image: `${SHOTS}inkling-mac-step3.png`, crop: [0, 0.35, 0.8, 0.15], textPx: 43, focus: 'left', url: `${URL}#install-mac`, label: label('Install on a Mac') },
            ],
            say: 'On the Mac Studio it is one mlx-vlm command, the one on the model card.',
        },
        {
            chapter: 'On two Sparks',
            answer: [
                // "Whose work this is. The recipe is published by Mia's AI Lab …": 47 px (shots/inkling-sparks.png 0.02,0.3893,0.48,0.016).
                { image: `${SHOTS}inkling-sparks.png`, crop: [0, 0.37, 0.52, 0.34], textPx: 47, focus: 'left', url: `${URL}#install-sparks`, label: label('Install on two DGX Sparks') },
                // The recipe's public repository page (github.com, 5 Dec 2026), title 31 px at 2 device px.
                { image: `${SHOTS}recipe-github-1100.png`, crop: [0, 0.04, 1, 0.42], evidence: 'visual', focus: 'top', url: RECIPE, label: label('Mia\'s AI Lab recipe'), cue: 'recipe' },
            ],
            say: 'On two Sparks, the recipe of Mia\'s AI Lab splits every layer across both, built on the runtime of keys.',
        },
        {
            chapter: 'Speeds others published',
            answer: [
                // Row "keys (drowzeys) … 23.9 tokens/s": 42 px (shots/inkling-speeds.png 0.02,0.3045,0.3,0.0118).
                // The table only; the sentence above it is left out.
                { image: `${SHOTS}inkling-speeds.png`, crop: [0, 0.255, 1, 0.22], textPx: 42, focus: 'left', url: `${URL}#speeds`, label: label('Speeds others have published') },
            ],
            say: 'keys measured about 24 tokens a second for open-ended work; Mia\'s AI Lab 34 for a single request.',
        },
        {
            chapter: 'Limits',
            answer: [
                // "llama.cpp and Ollama: no release runs Inkling Small …": 41 px (shots/inkling-limits.png 0.1,0.7008,0.6,0.0108).
                { image: `${SHOTS}inkling-limits.png`, crop: [0.02, 0.65, 0.96, 0.255], textPx: 41, focus: 'top', url: `${URL}#limits`, label: label('What does not work today') },
            ],
            say: 'It does not run in llama.cpp or Ollama yet.',
        },
    ],
    close: {
        // Step 2 of the page's Mac route; the recipe's clone line is too wide for the close.
        line: 'pip install -U mlx-vlm',
        // The close shows the public address, not the local one the captures were made on.
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'Every source is linked on the page.',
    },
})]);
