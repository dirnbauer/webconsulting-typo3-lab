/**
 * hardware: film of the page /developer-tools/local-models/hardware, design of 2026-12-05. Film table:
 * docs/reports/2026-12-overhaul/wp10-developer-tools.md section 6, changed as listed in
 * films-f7-developer-tools-films.md (film worker F7).
 *
 * The owner decided on 2026-12-05 that no measurement is taken on his machines. Round 2 (planning thread): the
 * machine beats show our diagram of the four machines, one row outlined per beat; the opening and the job table are
 * the page itself (shots/hardware-960.png, 960 x 9171 CSS px at 3 device px), every number Apple's, NVIDIA's or a
 * named publisher's (Unsloth) as the page quotes it. Nothing claims a run of ours.
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/hardware/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const PAGE = `${FOOT}shots/hardware-960.png`;
// Our diagram of the four machines (Resources/Public/Images/DeveloperTools/hardware-four-machines.svg at 3x,
// 4320 x 2100). Shown whole: machine names 67 px in the source, about 27 px in the frame (scale 0.40).
// In the answer band the diagram sits on a canvas of its own colour with a 3 % margin, so the push-in reaches no text.
const DIAGRAM = 'packages/site_package/Build/Film/footage/developer-tools/diagrams/hardware-four-machines-band@3x.png';
// The band canvas: 4579 x 2234 px, the 4320 x 2100 diagram (3 px per SVG unit) placed at (129, 67).
const CW = 4579, CH = 2234, OX = 129, OY = 67;
/** The diagram with one machine's row outlined (rows of the SVG: y 104, 246, 388, 530, height 130). */
const machine = (y, head, anchor) => ({ image: DIAGRAM, crop: [0, 0, 1, 1], textPx: 67, focus: 'top', url: `${URL}#${anchor}`,
    highlight: [(OX + 24 * 3) / CW, (OY + y * 3) / CH, (1392 * 3) / CW, (130 * 3) / CH], label: { eyebrow: 'Hardware', head } });
const URL = `${LAB}/developer-tools/local-models/hardware/`;

export default Object.fromEntries([hubFilm({
    id: 'hardware',
    name: 'Hardware for local models',
    title: 'Hardware for local models',
    audience: 'Which machine runs which model, and which job each one suits.',
    page: 10681,
    slug: '/developer-tools/local-models/hardware',
    url: `https://${URL}`,
    accent: '#a3e635',
    music: 'focus',   // F5 round 7: a developer film; it shares 'focus' with the skill films, ai and agentic-skills ('calm' is for the client and editor films)
    maxSeconds: 75,
    newFilm: true,
    opening: {
        // Our diagram of the four machines: the page's comparison table runs past the page width in its last column.
        // The opening fills the whole frame (16:9): the diagram on a canvas of its own background colour, so no side is cut.
        picture: { image: DIAGRAM.replace('-band@3x', '-16x9@3x'), crop: [0, 0, 1, 1], textPx: 67, focus: 'top', url: `${URL}#compare` },
        say: 'Four machines, four jobs for local models.',
    },
    beats: [
        {
            chapter: 'Memory first',
            answer: [
                { image: DIAGRAM, crop: [0, 0, 1, 1], textPx: 67, focus: 'top', url: `${URL}#compare`,
                  label: { eyebrow: 'Hardware', head: 'What fits into the memory' } },
            ],
            say: 'It starts with memory: the model file plus room for the context must fit.',
        },
        {
            chapter: 'MacBook Pro, 128 GB',
            answer: [machine(388, 'MacBook Pro with M5 Max, 128 GB', 'macbook-pro')],
            say: 'The MacBook Pro with 128 gigabytes carries Qwen 4 as your coding agent\'s model. Unsloth published 69 to 91 tokens a second on it, depending on the build and the prompt.',
        },
        {
            chapter: 'Mac Studio, 256 GB',
            answer: [machine(104, 'Mac Studio with 256 GB', 'mac-studio')],
            say: 'The Mac Studio with 256 gigabytes holds the largest model alone, with room for long contexts.',
        },
        {
            chapter: 'Two DGX Sparks',
            answer: [machine(246, 'Two DGX Sparks with their cable', 'dgx-spark')],
            say: 'Two DGX Sparks joined by their cable are the always-on model server for a team.',
        },
        {
            chapter: 'Mac Pro with RTX 3090',
            answer: [machine(530, 'Mac Pro 5,1 with an RTX 3090', 'mac-pro')],
            say: 'And an old Mac Pro with an RTX 3090 becomes a CUDA test bench under Linux.',
        },
        {
            chapter: 'Which machine for which job',
            answer: [
                // The table's first two columns only (hardware-jobs-two-columns.png: hardware-960.png x 0-1679, y 14550-15444 (recaptured after WP17 round 4), on a
                // white canvas of the band's aspect; the third column runs past the page width). Rows 41 px.
                { image: `${FOOT}shots/hardware-jobs-two-columns.png`, crop: [0, 0, 1, 1], textPx: 41, focus: 'left', url: `${URL}#which-machine`,
                  label: { eyebrow: 'Hardware', head: 'Which machine for which job' } },
            ],
            say: 'The page sets each job beside the machine that suits it.',
        },
    ],
    close: {
        line: 'ollama run qwen4 --verbose',
        // The close shows the public address, not the local one the captures were made on.
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'Measure your own machine the same way.',
    },
})]);
