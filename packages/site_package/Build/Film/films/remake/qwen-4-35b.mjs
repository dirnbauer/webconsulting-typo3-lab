/**
 * qwen-4-35b: film of the page /developer-tools/local-models/qwen-4-35b (rewritten by WP17), design of
 * 2026-12-05. Film table: wp10-developer-tools.md section 6, rewritten as listed in
 * films-f7-developer-tools-films.md (film worker F7).
 *
 * Every number is the page's (with its source) or measured on this MacBook Pro, Apple M1 Max, 64 GB, on
 * 5 December 2026 (Ollama 0.40.21, qwen4; llama.cpp 1.1.1, unsloth UD-Q4_K_XL), under load from other work on
 * the machine (1-minute load 7 to 44, written in the transcripts).
 *
 * Evidence: footage/qwen-4-35b/
 *   shots/qwen-*.png                 regions of the page at 960 CSS px, 3 device px (developer-tools/capture/jobs-qwen.json)
 *   raw/10-ollama-show.txt           ollama list / ollama show after the pull
 *   raw/50-ollama-run-tca.txt        ollama run qwen4 --verbose with the page's first TYPO3 question, then ollama ps
 *   raw/52-core-tca-items.txt        the TYPO3 14.3.12 source that the answer is checked against
 *   raw/53-score-table.txt           the ten-question test set's scores (scores.json, testset.json, raw/testset/)
 *   raw/40-llama-bench.txt           llama-bench of the page's llama.cpp build
 *   raw/51-ollama-launch-claude.txt  ollama launch claude --model qwen4 in a scratch folder with a scratch HOME
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/qwen-4-35b/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/developer-tools/local-models/qwen-4-35b/`;
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const label = (head) => ({ eyebrow: 'Qwen 4 35B', head });
const MAC = 'MacBook Pro M1 Max 64 GB';

export default Object.fromEntries([hubFilm({
    id: 'qwen-4-35b',
    name: 'Qwen 4 35B',
    title: 'Qwen 4 35B on a laptop',
    audience: 'Run it locally for coding and TYPO3 questions, and check what it says.',
    page: 10680,
    slug: '/developer-tools/local-models/qwen-4-35b',
    url: `https://${URL}`,
    accent: '#a3e635',
    music: 'focus',   // F5 round 7: a developer film; it shares 'focus' with the skill films, ai and agentic-skills ('calm' is for the client and editor films)
    // The fact check of 2026-12-06 made two lines 2.2 s longer (73.9 s). The 'focus' bed is 75.05 s and falls below the
    // tail check's -50 dB from about 71.6 s, so the bed enters 2.3 s into the film (while the title leaves) and ends
    // where it ended under the old cut.
    musicAt: 2300,
    maxSeconds: 75,
    newFilm: true,
    opening: {
        // "The numbers at a glance" at 1280 CSS px (qwen-stats-1280.png), the section on a white 16:9 canvas so the opening
        // frame shows it whole (qwen-stats-16x9.png; re-captured 2026-12-06 after the fact check, capture script
        // footage/developer-tools/capture/qwen-shots-20261206.mjs). The figure "35 billion": 55 px.
        // The push-in goes to the two cards the voice names (parameters, context). Corrected 2026-12-06: Ollama's "35 GB"
        // is decimal gigabytes with the decimals cut off (format/bytes.go), not binary; the Mac's download is 35.9 GB
        // (the MLX build); the 37.0 GB the card showed until then belong to the GGUF build, which this Mac never ran.
        picture: { image: `${FOOT}shots/qwen-stats-16x9.png`, crop: [0, 0, 1, 1], textPx: 55, focus: [0.025, 0.275, 0.63, 0.33], url: URL },
        say: 'Qwen 4 35B: three billion active parameters per token, a million tokens of context, Apache 2.0.',
    },
    beats: [
        {
            chapter: 'Can my machine run it?',
            answer: [
                // The table "Can my machine run it?" at 960 CSS px with its cells wrapped (same text; on the page at 960 px
                // the table scrolls sideways), re-captured 2026-12-06. The crop is the table; the rule above it shows around it.
                // Rows 41 px (measure-text.mjs 0.03,0.475,0.4,0.045).
                { image: `${FOOT}shots/qwen-machines-band.png`, crop: [0, 0.385, 1, 0.585], textPx: 41, focus: [0.25, 0.42, 0.5, 0.5], url: `${URL}#machines`, label: label('Can my machine run it?') },
            ],
            say: 'What stays in memory, plus the context, must fit; the page does the sum for five machines.',
        },
        {
            chapter: 'One command',
            answer: [
                {
                    terminal: {
                        title: `Terminal · ${MAC} · Ollama 0.40.21`,
                        source: `${FOOT}raw/10-ollama-show.txt`,
                        prompt: 'ollama list',
                        lines: [
                            'NAME            ID              SIZE     MODIFIED       ',
                            ok('qwen4:latest    8669a5d169d3    35 GB    26 seconds ago    '),
                        ],
                        // ollama show (56.8B parameters, the n-gram embedding included) stays in the transcript only: the
                        // voice does not explain it, and testers read it against the "35B" of the name (F5 round 7).
                    },
                    focus: 'top',
                },
                {
                    terminal: {
                        title: `Terminal · ${MAC} · after the first answer`,
                        source: `${FOOT}raw/50-ollama-run-tca.txt`,
                        prompt: null,
                        lines: [
                            dim('$ ollama ps'),
                            'NAME            ID              SIZE     PROCESSOR    CONTEXT    RUNNER    UNTIL              ',
                            ok('qwen4:latest    8669a5d169d3    24 GB    100% GPU     16384      mlx       4 minutes from now    '),
                        ],
                    },
                    highlight: { lines: [2, 2] },
                    cue: 'memory',
                },
            ],
            say: 'With Ollama it is one command. It lists 35 gigabytes; on this 64-gigabyte MacBook Pro it took 24 in memory.',
        },
        {
            chapter: 'Ask, then check',
            answer: [
                {
                    terminal: {
                        title: `Terminal · ${MAC} · ollama run qwen4`,
                        source: `${FOOT}raw/50-ollama-run-tca.txt`,
                        prompt: 'ollama run qwen4 --verbose --hidethinking "Write a TCA column of type select with renderType selectSingle for TYPO3 14."',
                        lines: [
                            GAP,
                            "                'renderType' => 'selectSingle',",
                            "                'items' => [",
                            ok("                    ['', ''],"),
                            GAP,
                            'eval count:           7925 token(s)',
                            GAP,
                            'eval rate:            41.20 tokens/s',
                        ],
                    },
                    highlight: { lines: [3, 3] },
                },
                {
                    terminal: {
                        title: 'TYPO3 14.3.12 · the lab\'s DDEV container',
                        source: `${FOOT}raw/52-core-tca-items.txt`,
                        prompt: 'sed -n 1430,1432p vendor/typo3/cms-core/Classes/Configuration/Tca/TcaMigration.php',
                        lines: [
                            GAP,
                            "                            . 'the legacy way of defining \\'items\\'. Please switch to associated array keys: '",
                            ok("                            . 'label, value, icon, group, description.');"),
                        ],
                    },
                    focus: 'bottom',
                    cue: 'migrates',
                },
            ],
            say: 'Ask a TYPO3 question, then check: here it wrote the old item format, which TYPO3 14 only migrates.',
        },
        {
            chapter: 'Speed',
            answer: [
                // The speeds table, columns Hardware, Build and Result, cells wrapped at 958 CSS px (same text), re-captured
                // 2026-12-06 with the corrected lab rows, and again the same day after the lab's rows were split into one row
                // per prompt and day (ten rows, 2874 × 2061). The Who-measured and Date columns are left out: the whole table
                // cannot reach 24 px. The crop runs from the ink of the row the voice names first (Mac M5 Max, llama.cpp) to
                // the ink of the lab's last row (llama-bench), 20 px around it, not from rule to rule: with the rules the five
                // lab rows would be 1440 px tall and reach 23.4 px only. The table's full width sets the scale (0.601): 40 px
                // (measure-text.mjs 0.6,0.293,0.35,0.034, the M5 Max row's Result) become 24.05 px, as in the cut before.
                // A crop narrowed to the text would reach 24.5 px but leaves no margin for the push-in.
                { image: `${FOOT}shots/qwen-speeds-table.png`, crop: [0, 0.2916, 1, 0.6676], textPx: 40, focus: 'left', url: `${URL}#speeds`, label: label('Speeds, published and measured') },
            ],
            say: 'Unsloth published 91 tokens a second with llama.cpp on an M5 Max; our M1 Max wrote 40 to 45.',
        },
        {
            chapter: 'Ten TYPO3 questions',
            answer: {
                terminal: {
                    title: `Terminal · ${MAC} · the TYPO3 test set, three runs per question`,
                    source: `${FOOT}raw/53-score-table.txt`,
                    prompt: 'node score-table.mjs',
                    lines: [
                        'w R R   TCA select column with selectSingle',
                        'w w w   TypoScript PAGEVIEW',
                        'R R R   Fluid f:link.page',
                        'R R w   XLIFF 2 label file',
                        'w w R   Services.yaml entry versus PHP attribute',
                        'w w w   Site set setting',
                        'R w w   PSR-14 listener attribute',
                        'w w w   DataHandler call',
                        'w w w   Content Blocks definition',
                        'R w R   Console command registration',
                        'runs right: 11 of 30',
                        ok('questions right in at least 2 of 3 runs: 4 of 10'),
                    ],
                },
                highlight: { lines: [11, 11] },
            },
            say: 'Ten TYPO3 questions, three runs each: four right in most runs. PAGEVIEW, site sets and Content Blocks were not.',
        },
        {
            chapter: 'Your agent\'s model',
            answer: {
                terminal: {
                    title: `Terminal · ${MAC} · an empty scratch folder`,
                    source: `${FOOT}raw/51-ollama-launch-claude.txt`,
                    prompt: 'ollama launch claude --model qwen4 -y -- -p "Which TYPO3 14 TypoScript content object renders a page from Fluid templates? Answer in one sentence."',
                    lines: [
                        GAP,
                        ok('The **FLUIDTEMPLATE** content object — a `FLUIDTEMPLATE` cObject (with its `templateName` property) renders a page or content element through Fluid templates, and it remains the standard way to do so in TYPO3 14.'),
                    ],
                },
                focus: 'top',
            },
            say: 'As your coding agent\'s model, asked about TYPO3 14, it called FLUIDTEMPLATE the standard; the object made for pages is PAGEVIEW.',
        },
    ],
    close: {
        line: 'ollama run qwen4',
        // The close shows the public address, not the local one the captures were made on.
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'The steps are on the page.',
    },
})]);
