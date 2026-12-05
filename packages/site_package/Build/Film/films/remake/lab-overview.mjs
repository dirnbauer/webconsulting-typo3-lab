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

const TEMPLATES = 'vendor/webconsulting/webcon-templates/Resources/Private/Fixtures/Overview/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
/** Captures of films F6 (2026-12-05): footage/lab-overview/capture.mjs. */
const F6 = 'packages/site_package/Build/Film/footage/lab-overview/shots/';
// Edges (round 3): the window the film shows starts and ends in a margin, no half letters at the frame's edge.
const AI = 'packages/site_package/Build/Film/footage/ai/shots/';

const tool = (image, head, eyebrow, cue, extra = {}) => ({ image, url: extra.url ?? '', label: { eyebrow, head }, ...(cue ? { cue } : {}), ...extra });
/** A picture that cannot be shown readably from today's footage: what the production step captures. */
const closer = (head, eyebrow, cue, pending, was) => ({ pending, was, label: { eyebrow, head }, ...(cue ? { cue } : {}) });

export default Object.fromEntries([hubFilm({
    id: 'lab-overview',
    name: 'The webconsulting TYPO3 lab',
    title: 'Everything we build for TYPO3 v14',
    audience: 'One installation for agencies and their clients to click through.',
    page: 2232,
    slug: '/resources',
    url: `${HOST}/`,
    accent: '#9fb4ff',
    palette: ['#4a57ff', '#7c5cff', '#2c5a52', '#c7863f'],
    music: 'calm',   // F5 round 4: no 'bright' take was chosen; the hub films' default bed (calm-1), see films-f5-finish.md round 4
    opening: {
        // The live start page (footage/lab-overview/capture.mjs --only=home; the Styleguide screenshot showed an older
        // line under the headline). The line "244 finished content elements and 15 theme presets …": 39 px
        // (home-page.png 0.25,0.545,0.5,0.035) × 0.964 = 37.6 px; the headline far larger.
        picture: { image: `${F6}home-page.png`, crop: [0.15, 0.2, 0.7, 0.55], textPx: 39, url: `${LAB}/` },
        say: 'Everything webconsulting builds for TYPO3 version 14 runs in one installation. Agencies and their clients can click through all of it.',
    },
    beats: [
        {
            chapter: 'Website tools',
            answer: [
                // One whole row of preset cards, live /themes/ at 1060 CSS px (capture.mjs --only=themes): the Styleguide's shot showed a
                // row and a half. Preset names "Mist dashboard", "Aurora": 32 px (themes-row.png 0.05,0.03,0.2,0.05) × 0.815 = 26.1 px.
                tool(`${F6}themes-row.png`, 'Desiderio: elements and themes', 'Website tools', null,
                    { focus: 'top', crop: [0, 0, 1, 1], textPx: 32, url: `${LAB}/themes/` }),
                // The Visual Editor on the Desiderio start page, its headline clicked: selected, editable on the page, the element's
                // action bar below the site's sticky header (footage/lab-overview/capture.mjs --only=visual-editor through
                // with-film-admin.sh; recaptured 21:41 on visual_editor_enhancements 1.8.0 final, clone at c77bfad, which Composer
                // in the lab still reports as v1.7.0; visual_editor 1.12.0). The line under the headline, "244 finished content
                // elements and 15 theme presets …": 56 px (visual-editor-editing.png 0.35,0.808,0.5,0.025) × 0.6 = 33.6 px; the
                // window starts below the site's header and ends after that line.
                tool(`${F6}visual-editor-editing.png`, 'Visual Editor', 'Website tools', 'editing',
                    { focus: 'top', crop: [0.19, 0.33, 0.755, 0.57], textPx: 56, url: `${LAB}/typo3 · Edit · Desiderio` }),
                // The lab's search page, "acces" typed, Solr's suggestions open (footage/lab-overview/capture.mjs --only=solr,
                // 2 device px; recaptured 20:48 after WP21: words only). The suggestions, "accessibility 54": 27 px (solr-suggest.png
                // 0.29,0.48,0.1,0.02) × 0.971 = 26.2 px. The window ends above the second Top Result, so no row is cut at the edge.
                tool(`${F6}solr-suggest.png`, 'Solr search', 'Website tools', 'search',
                    { focus: 'top', crop: [0.29, 0.43, 0.64, 0.135], textPx: 27, url: `${LAB}/search/` }),
// Powermail Studio, the lab's own interface for Powermail forms (webcon_forms at ca944f7, powermail_studio
                // 0.1.0, powermail 14.3.0), labelled "Powermail forms". The rows from the second form on: the first row
                // carries a record lock with the owner's name. Form names 35 px (powermail-studio.png 0.235,0.548,0.1,0.016)
                // × 0.807 = 28.3 px.
                tool(`${F6}powermail-studio.png`, 'Powermail forms', 'Website tools', 'forms',
                    { focus: 'top', crop: [0.2, 0.54, 0.54, 0.268], textPx: 35, url: `${LAB}/typo3 · Powermail Studio` }),            ],
            say: 'Website tools: 244 content elements in 15 themes, editing on the page, search and forms.',
        },
        {
            chapter: 'AI tools',
            answer: [
                // The AI chat's approval card, captured today with one real request (footage/ai/capture.mjs --only=chat, as in
                // the ai film). "The following change is waiting for your approval": 41 px (chat-proposal.png 0.22,0.32,0.28,0.03) × 0.726.
                tool(`${AI}chat-proposal.png`, 'AI chat: approval required', 'AI tools', null, { focus: 'top', crop: [0.197, 0.279, 0.64, 0.484], textPx: 41, url: `${LAB}/typo3 · AI Chat` }),
                // The hub's twelve groups, captured into the repository (footage/agentic-skills/capture.mjs --only=hub, 2 device px)
                // instead of the film cache: group names 36 px (hub-groups.png 0.04,0.325,0.15,0.05) × 0.703 = 25.3 px.
                tool('packages/site_package/Build/Film/footage/agentic-skills/shots/hub-groups.png', 'Agentic skills', 'AI tools', 'skills', { focus: 'top', crop: [0.02, 0.112, 0.96, 0.833], textPx: 36, url: `${LAB}/ai/agentic-skills/` }),
                // The MCP server's Tools tab (69 tools), captured today (footage/ai/capture.mjs --only=mcp). Tool descriptions 35 px (0.39,0.66,0.27,0.035) × 0.75.
                // The MCP server's tool list (69 tools; recaptured 21:00, 3 device px), cropped below the row of
                // tabs: the "Connection check: Warning" badge (right for a local DDEV address) stays out of the picture, and the
                // count is in the label. Recaptured in a 1120 px window (every effect badge fits).
                // Descriptions 35 px (mcp-tools.png 0.45,0.61,0.16,0.016) × 0.689 = 24.1 px.
                tool(`${AI}mcp-tools.png`, 'MCP server: 69 tools', 'AI tools', 'safe', { focus: 'top', crop: [0.234, 0.492, 0.746, 0.455], textPx: 35, url: `${LAB}/typo3 · MCP Server · Tools` }),
            ],
            say: 'AI tools, with a person approving every change: a chat for editors, skills for coding agents, and safe access for agents from outside.',
        },
        {
            chapter: 'Software',
            answer: [
                // "15 sites at risk": 43 px (0.23,0.205,0.13,0.04) × 0.759. Round 3: inside the content, between the app's top bar
                // and the third inbox row (the sidebar was cut at the left edge).
                tool(shot('Frontend/frontend-feature-t3ops-overview-94f125f6.webp'), 'T3 Ops', 'Software', null, { focus: 'top', crop: [0.176, 0.065, 0.81, 0.61], textPx: 43, url: `${LAB}/software/t3-ops/` }),
                // Ledger and MedAtlas have no English interface (Ledger: German strings throughout ~/projects/ledger-demo;
                // MedAtlas: Austrian data, German screens), so the film shows the lab's English product pages with their
                // real content (capture.mjs --only=ledger,medatlas). "Less bookkeeping. More overview.": 89 px; the line
                // under it 40 px (ledger-page.png 0.2,0.585,0.6,0.035) × 0.971 = 38.8 px.
                tool(`${F6}ledger-page.png`, 'Ledger', 'Software', 'ledger', { focus: 'top', crop: [0.165, 0.197, 0.695, 0.603], textPx: 40, url: `${LAB}/software/ledger/` }),
                // "Every medicine in Austria and its supply status"; the line under it 38 px (medatlas-page.png 0.2,0.585,0.6,0.035).
                tool(`${F6}medatlas-page.png`, 'MedAtlas', 'Software', 'med', { focus: 'top', crop: [0.17, 0.23, 0.66, 0.6], textPx: 38, url: `${LAB}/software/medatlas/` }),
                // "€26,3 Mio." under "Current NPV": 43 px (0.2,0.268,0.09,0.036) × 0.723 = 31.1 px. The KPI cards; round 3: from the sidebar's edge to the picture's right edge, so content keeps about 40 px each side through the push-in.
                tool(shot('Frontend/frontend-feature-capexone-value-portfolio-451057e9.webp'), 'CapexOne Plus', 'Software', 'capex', { focus: 'top', crop: [0.17, 0.03, 0.83, 0.6], textPx: 43, url: `${LAB}/software/capex-one/` }),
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
                tool(`${TEMPLATES}templates-home-halftone-1f97432e.webp`, 'Halftone', 'Templates', 'live', { focus: 'left', crop: [0, 0.045, 0.773, 0.603], textPx: 27, url: 'halftone.ddev.site/' }),
                // "The AI agent that works with you": 101 px (0.3,0.25,0.4,0.07).
                tool(`${TEMPLATES}templates-home-parley-3e2afe73.webp`, 'Parley', 'Templates', 'open', { focus: 'top', crop: [0.05, 0.03, 0.9, 0.6], textPx: 101, url: 'parley.ddev.site/' }),
            ],
            say: 'Ten website templates, each one a live site you can open.',
        },
        {
            chapter: 'Strategy',
            // "AI agents that work within TYPO3 permissions": 45 px (0.08,0.355,0.4,0.035). Headline and first cards.
            answer: tool(shot('Frontend/frontend-feature-strategy-hero-1c4f86e8.webp'), 'Strategy 2026–2030', 'Strategy', null, { focus: 'left', crop: [0.055, 0.13, 0.89, 0.68], textPx: 45, url: `${LAB}/typo3-v14-strategy/` }),
            say: 'And our strategy for a web where agents are visitors too.',
        },
    ],
    close: {
        // No download is offered any more (owner, 2026-12-05): the close types the lab's address.
        line: HOST,
        promptSign: false,
        address: 'webconsulting.at',
        // Plan: "Download the lab and try it on your laptop." runs 4.5 s on the estimate and has no sentence boundary
        // the close could start at (R6, at most 4 s): two sentences, the first said over the strategy page.
        say: 'Click through the lab, or ask us for a demonstration.',
    },
})]);
