/**
 * lab-overview in the design of 2026-12-05: texts of plan 2026-12-05-film-remake.md, section 4.1.
 *
 * Proof film of the design (report films-f0-design.md). Every picture is a screenshot that exists in the
 * lab today (Desiderio's Styleguide, the webcon-templates overview fixtures, the hub still of
 * capture-frontend.mjs --only=skills). Numbers in the voice are today's values ([244], [15] in the plan).
 *
 * Each picture is cropped to the rectangle that holds its evidence (`crop`, fractions of the source) and
 * states the height of the text the voice points at in the source (`textPx`, measured with
 * measure-text.mjs; the rectangle measured is in the comment). Pictures whose text cannot reach 24 px at
 * 1:1 of the capture, or whose screens are German, are `pending` with what the production step must capture.
 */

import { HOST, hubFilm, shot } from './design-film.mjs';
import { CHAT } from '../hubs.mjs';

const TEMPLATES = 'vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/';
const LAB = 'webconsulting-typo3-lab.ddev.site';

const tool = (image, head, eyebrow, cue, extra = {}) => ({ image, url: extra.url ?? '', label: { eyebrow, head }, ...(cue ? { cue } : {}), ...extra });
/** A picture that cannot be shown readably from today's footage: what the production step captures. */
const closer = (head, eyebrow, cue, pending, was) => ({ pending, was, label: { eyebrow, head }, ...(cue ? { cue } : {}) });

export default Object.fromEntries([hubFilm({
    id: 'lab-overview',
    name: 'The webconsulting TYPO3 lab',
    title: 'Everything we build for TYPO3 v14',
    audience: 'One installation for agencies and their clients to click through, or download.',
    page: 2232,
    slug: '/resources',
    url: `${HOST}/`,
    accent: '#9fb4ff',
    palette: ['#4a57ff', '#7c5cff', '#2c5a52', '#c7863f'],
    music: 'bright',
    opening: {
        // Headline "Ship TYPO3 client sites": 94 px (rect 0.055,0.325,0.39,0.06).
        picture: { image: shot('Frontend/frontend-feature-desiderio-home-hero-b85b6c67.webp'), url: `${LAB}/`, textPx: 94 },
        say: 'Everything webconsulting builds for TYPO3 version 14 runs in one installation. Agencies and their clients can click through it, or download it.',
    },
    beats: [
        {
            chapter: 'Website tools',
            answer: [
                // Preset names, "Olive product system": 36 px (0.135,0.042,0.12,0.03). The first row of presets.
                tool(shot('Frontend/frontend-feature-desiderio-theme-presets-f63d31b0.webp'), 'Desiderio: elements and themes', 'Website tools', null,
                    { focus: 'top', crop: [0.12, 0, 0.76, 0.46], textPx: 36, url: `${LAB}/themes/` }),
                closer('Visual Editor', 'Website tools', 'editing',
                    'a closer capture of the Visual Editor on a page: toolbar and entries panel, text at least 24 px (today 19–21 px at 1:1)',
                    'Backend/feature-visual-editor-entries-936063d6.webp'),
                closer('Solr search', 'Website tools', 'search',
                    'a closer capture of the search suggestions: query and suggestions at least 24 px (today 20–22 px at 1:1)',
                    'Frontend/frontend-feature-solr-suggest-85633349.webp'),
                closer('Powermail forms', 'Website tools', 'forms',
                    'a closer capture of the form list: form titles at least 24 px (today 23 px at 1:1)',
                    'Backend/feature-powermail-form-overview-7d67b20d.webp'),
            ],
            say: 'Website tools: 244 content elements in 15 themes, editing on the page, search and forms.',
        },
        {
            chapter: 'AI tools',
            answer: [
                // "The following change is waiting for your approval": 28 px (0.26,0.437,0.3,0.032). The approval card.
                tool(CHAT.image, 'AI chat: approval required', 'AI tools', null, { focus: 'top', crop: [0.24, 0.38, 0.66, 0.45], textPx: 28, url: `${LAB}/typo3/` }),
                // Heading "12 groups, 3 or 4 skills each": 31 px (0.37,0.17,0.26,0.06); the group names are 22 px and are not what the voice reads.
                tool('stills/skills-hub-groups.png', 'Agentic skills', 'AI tools', 'skills', { focus: 'top', crop: [0.05, 0.15, 0.9, 0.75], textPx: 31, url: `${LAB}/ai/agentic-skills/` }),
                // Tool rows with their effect, "Return the MCP capability manifest…": 24 px (0.15,0.452,0.45,0.025); shown at 1:1.
                tool(shot('Backend/feature-mcp-server-tools-6e2c532a.webp'), 'MCP server', 'AI tools', 'safe', { focus: 'left', crop: [0, 0.4, 0.51, 0.4], textPx: 24, url: `${LAB}/typo3/` }),
            ],
            say: 'AI tools, with a person approving every change: a chat for editors, skills for coding agents, and safe access for agents from outside.',
        },
        {
            chapter: 'Software',
            answer: [
                // "15 sites at risk": 43 px (0.23,0.205,0.13,0.04).
                tool(shot('Frontend/frontend-feature-t3ops-overview-94f125f6.webp'), 'T3 Ops', 'Software', null, { focus: 'left', crop: [0.22, 0.12, 0.6, 0.4], textPx: 43, url: `${LAB}/software/t3-ops/` }),
                closer('Ledger', 'Software', 'ledger', 'an English capture of Ledger (today German: "Finanzplanung", R5)', 'Frontend/frontend-feature-ledger-overview-bac84103.webp'),
                closer('MedAtlas', 'Software', 'med', 'an English capture of MedAtlas (today German: "Lieferengpässe in Österreich", R5)', 'Frontend/frontend-feature-medatlas-statistics-dark-5dad0c48.webp'),
                // "€26,3 Mio." under "Current NPV": 43 px (0.2,0.268,0.09,0.036). The KPI cards.
                tool(shot('Frontend/frontend-feature-capexone-value-portfolio-451057e9.webp'), 'CapexOne Plus', 'Software', 'capex', { focus: 'top', crop: [0.19, 0.1, 0.79, 0.45], textPx: 43, url: `${LAB}/software/capexone/` }),
            ],
            say: 'Four products we build and run: T3 Ops for the fleet, Ledger for the books, MedAtlas for medicine shortages, CapexOne Plus for capital projects.',
        },
        {
            chapter: 'Templates',
            answer: [
                // Ten home pages side by side: the designs are the evidence, no text is read.
                tool(`${TEMPLATES}templates-contact-sheet-b7e184bb.webp`, 'Ten website templates', 'Templates', null, { focus: 'top', crop: [0, 0, 1, 0.56], evidence: 'visual', url: `${LAB}/templates/` }),
                // "Smiles. planned by hand": 216 px (0.08,0.3,0.6,0.15).
                tool(`${TEMPLATES}templates-home-odera-2258707f.webp`, 'Odera', 'Templates', 'each', { focus: 'left', crop: [0.05, 0.3, 0.9, 0.4], textPx: 216, url: 'odera.ddev.site/' }),
                // "THE CRANES AT KIELDRECHT": 27 px (0.1,0.285,0.2,0.04).
                tool(`${TEMPLATES}templates-home-halftone-1f97432e.webp`, 'Halftone', 'Templates', 'live', { focus: 'left', crop: [0, 0, 0.75, 0.6], textPx: 27, url: 'halftone.ddev.site/' }),
                // "The AI agent that works with you": 101 px (0.3,0.25,0.4,0.07).
                tool(`${TEMPLATES}templates-home-parley-3e2afe73.webp`, 'Parley', 'Templates', 'open', { focus: 'top', crop: [0.05, 0.03, 0.9, 0.6], textPx: 101, url: 'parley.ddev.site/' }),
            ],
            say: 'Ten website templates, each one a live site you can open.',
        },
        {
            chapter: 'Strategy',
            // "AI agents that work within TYPO3 permissions": 45 px (0.08,0.355,0.4,0.035). Headline and first cards.
            answer: tool(shot('Frontend/frontend-feature-strategy-hero-1c4f86e8.webp'), 'Strategy 2026–2030', 'Strategy', null, { focus: 'left', crop: [0.06, 0.27, 0.6, 0.32], textPx: 45, url: `${LAB}/typo3-v14-strategy/` }),
            say: 'And our strategy for a web where agents are visitors too.',
        },
    ],
    close: {
        line: 'ddev start',
        address: `${HOST}/downloads/`,
        say: 'Download the lab and try it on your laptop.',
    },
})]);
