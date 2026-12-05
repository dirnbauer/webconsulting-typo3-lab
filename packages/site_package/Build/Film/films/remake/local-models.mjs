/**
 * local-models: film of the page /developer-tools/local-models, design of 2026-12-05. Film table:
 * docs/reports/2026-12-overhaul/wp10-developer-tools.md section 6, changed as listed in
 * films-f7-developer-tools-films.md (film worker F7).
 *
 * Evidence: footage/local-models/ (manifest.json)
 *   shots/local-models-top-1280.png, local-models-needs-1280.png  the page at 1280 CSS px (regions), 3 device px: the
 *     hero with its cards, and "Memory first" with the diagram and "Then speed" whole (WP17 round 4, recaptured)
 *   shots/local-models-960.png      the page at 960 x 7948 CSS px (recaptured after WP17 round 4), 3 device px (developer-tools/capture/page-shots.mjs)
 *   ../developer-tools/diagrams/    our stack diagram at 3x
 *   ../qwen-4-35b/raw/              the Ollama runs on this MacBook Pro M1 Max 64 GB (5 Dec 2026)
 *   raw/nr-llm-*                    nr-llm in the lab's backend answering through Ollama (pending until captured)
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/local-models/';
const DIAGRAMS = 'packages/site_package/Build/Film/footage/developer-tools/diagrams/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const PAGE = `${FOOT}shots/local-models-960.png`;
const QWEN = 'packages/site_package/Build/Film/footage/qwen-4-35b/';

export default Object.fromEntries([hubFilm({
    id: 'local-models',
    name: 'Local models for TYPO3 work',
    title: 'Local models for TYPO3 work',
    audience: 'When a model on your own machine is worth it, and how TYPO3 uses it.',
    page: 10678,
    slug: '/developer-tools/local-models',
    url: `https://${LAB}/developer-tools/local-models/`,
    accent: '#a3e635',
    music: 'focus',   // F5 round 7: a developer film; it shares 'focus' with the skill films, ai and agentic-skills ('calm' is for the client and editor films)
    maxSeconds: 60,
    newFilm: true,
    opening: {
        // The page's hero and its three cards. Heading "Local models for TYPO3 work": 70 px, card titles 64 px
        // (shots/local-models-960.png, tools/lines.py 0.02,0.02,0.9,0.06).
        picture: { image: `${FOOT}shots/local-models-top-1280.png`, crop: [0, 0.1275, 1, 0.2825], textPx: 70, focus: 'top', url: `${LAB}/developer-tools/local-models/` },
        say: 'A model on your own machine keeps client code where it is, and no meter is running.',
    },
    beats: [
        {
            chapter: 'Memory first',
            answer: [
                // "As a rule of thumb, weights need parameters × bits per": 47 px (shots/local-models-960.png 0.015,0.2165,0.3,0.0022).
                { image: `${FOOT}shots/local-models-needs-1280.png`, crop: [0, 0.10667, 0.8809, 0.61111], textPx: 47, focus: 'left', url: `${LAB}/developer-tools/local-models/#needs`,
                  label: { eyebrow: 'Local models', head: 'What a model needs' } },
            ],
            say: 'First check the memory: parameters times bits per weight, divided by eight, plus room for the context.',
        },
        {
            chapter: 'A runtime and a model',
            // Ollama 0.40.21 and Qwen 4 on this MacBook Pro M1 Max 64 GB (footage/qwen-4-35b/raw, verbatim).
            answer: [
                {
                    terminal: {
                        title: 'Terminal · MacBook Pro M1 Max 64 GB · Ollama 0.40.21',
                        source: `${QWEN}raw/10-ollama-show.txt`,
                        prompt: 'ollama list',
                        lines: [
                            'NAME            ID              SIZE     MODIFIED       ',
                            ['success', 'qwen4:latest    8669a5d169d3    35 GB    26 seconds ago    '],
                        ],
                    },
                    focus: 'top',
                    label: { eyebrow: 'Local models', head: 'Ollama and Qwen 4 35B' },
                },
                {
                    terminal: {
                        title: 'Terminal · MacBook Pro M1 Max 64 GB · after the first answer',
                        source: `${QWEN}raw/50-ollama-run-tca.txt`,
                        prompt: null,
                        lines: [
                            ['muted', '$ ollama ps'],
                            'NAME            ID              SIZE     PROCESSOR    CONTEXT    RUNNER    UNTIL              ',
                            ['success', 'qwen4:latest    8669a5d169d3    24 GB    100% GPU     16384      mlx       4 minutes from now    '],
                        ],
                    },
                    highlight: { lines: [2, 2] },
                    cue: 'memory',
                    label: { eyebrow: 'Local models', head: 'In memory' },
                },
            ],
            say: 'Install a runtime and pull a model. Ollama lists Qwen 4 35B at 35 gigabytes; here it took 24 in memory.',
        },
        {
            chapter: 'nr-llm in TYPO3',
            // The lab's backend on 5 Dec 2026, English one-run admin (removed afterwards), 1440 x 900 CSS px at 2 device px
            // (capture/backend-shots.mjs; the provider form re-made at a 1000 x 900 window, 3 device px, so both columns and
            // their hints show whole, with a second one-run admin, removed afterwards): nr-llm 0.55.2's provider form with the adapter "Ollama (Local)" and the
            // configuration test of the AI chat's configuration answering through qwen4. Text 24 and 25 px, shown 1:1.
            // host.docker.internal had to be added to $GLOBALS['TYPO3_CONF_VARS']['HTTP']['allowed_hosts'] for the
            // capture (nr-vault's SSRF host filter), and was removed again.
            answer: [
                { image: `${FOOT}shots/nrllm-provider-ollama-narrow.png`, crop: [0.244, 0.405, 0.7533, 0.39], textPx: 35, focus: [0.25, 0.25, 0.5, 0.5], url: `${LAB}/typo3/`,
                  label: { eyebrow: 'Local models', head: 'nr-llm: an Ollama provider' } },
                { image: `${FOOT}shots/nrllm-config-test.png`, crop: [0.29, 0.32, 0.263, 0.36], textPx: 25, focus: 'top', url: `${LAB}/typo3/`,
                  label: { eyebrow: 'Local models', head: 'The AI chat\'s configuration, tested' }, cue: 'answers' },
            ],
            say: 'Point nr-llm in TYPO3 at it, and the AI chat\'s configuration answers through the local model.',
        },
        {
            chapter: 'Thank you, Mia',
            answer: [
                // Body line of the thank-you card: 50 px (shots/local-models-960.png 0.15,0.8025,0.6,0.0022).
                { image: PAGE, crop: [0, 0.7657, 0.8229, 0.04844], textPx: 50, focus: 'top', url: `${LAB}/developer-tools/local-models/#people`,
                  label: { eyebrow: 'Local models', head: 'The people behind it' } },
            ],
            say: 'Recipes and measurements by people like Mia\'s AI Lab make the bigger models runnable. Thank you, Mia.',
        },
    ],
    close: {
        line: 'curl -fsSL https://ollama.com/install.sh | sh',
        address: `typo3-lab.webconsulting.at/developer-tools/local-models/`,
        say: 'The steps are on the page.',
    },
})]);
