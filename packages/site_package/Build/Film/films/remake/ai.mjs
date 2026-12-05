/**
 * ai in the design of 2026-12-05: texts of plan 2026-12-05-film-remake.md, section 4.2 (films F6,
 * docs/reports/2026-12-overhaul/films-f6-hub-films.md).
 *
 * Every picture is a capture of this lab on 2026-12-05 (TYPO3 14.3.12; nr-mcp-agent 0.40.0 on nr-llm 0.55.2,
 * skillflow 1.10.3, skillspector 1.2.6, mcp_server 0.9.8, abilities 1.3.2), made by
 *
 *   footage/_tools/with-film-admin.sh node footage/ai/capture.mjs     (backend, one-run English admin)
 *   node footage/ai/capture.mjs --only=llms,hub                        (visitor)
 *   node footage/agentic-skills/capture.mjs --only=hub                 (the skills hub's groups)
 *
 * The chat's pictures are one real request through the lab's configured provider ("GPT-5 mini"): the ask,
 * the chat's own restatement and the "Approval required" card. Approving was never sent; no page was made.
 * The skill result in a terminal is the code-migration film's Extension Scanner run, referenced from its
 * specification (films/remake/skills-code-migration.mjs), not copied.
 *
 * Each picture: `crop` (fractions of the source) and `textPx` (measure-text.mjs; the rectangle measured is in
 * the comment), checked against coverGeometry so that the text the voice points at is at least 24 px.
 */

import { HOST, hubFilm } from './design-film.mjs';
import codeMigration from './skills-code-migration.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/ai/shots/';
const SKILLS = 'packages/site_package/Build/Film/footage/agentic-skills/shots/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const BACKEND = `${LAB}/typo3`;

const pic = (image, head, eyebrow, extra = {}) => ({ image: FOOT + image, label: { eyebrow, head }, ...extra });

/** The Extension Scanner of TYPO3 14.3.12 on in2code/instagram, as the code-migration film shows it. */
const scanner = Object.values(codeMigration)[0].scenes.find((scene) => scene.chapter === 'What breaks').answer;
const scannerPart = Array.isArray(scanner) ? scanner[0] : scanner;

export default Object.fromEntries([hubFilm({
    id: 'ai',
    name: 'AI tools',
    title: 'AI for TYPO3, with people in charge',
    audience: 'For TYPO3 teams: editors, developers and the agents they let in.',
    page: 2229,
    slug: '/ai',
    url: `${HOST}/ai/`,
    accent: '#c4b5fd',
    palette: ['#7c5cff', '#2c5a52', '#c7863f'],
    // The `focus` bed, not the hub default `calm`, on purpose: `focus` was written for films about AI tools that people
    // stay in control of; the two films for developers (ai, agentic-skills) and the skill films share it.
    music: 'focus',
    opening: {
        // The chat's approval card. "The following change is waiting for your approval": 41 px
        // (measure-text.mjs chat-proposal.png 0.22,0.32,0.28,0.03) × 0.726 = 29.8 px.
        picture: { image: `${FOOT}chat-proposal.png`, crop: [0.197, 0.279, 0.64, 0.484], textPx: 41, title: `${BACKEND} · AI Chat` },
        say: 'AI can write for your TYPO3 site, review it and act on it. In this lab a person approves every change.',
    },
    beats: [
        {
            chapter: 'For editors',
            answer: [
                // The ask and the chat's restatement, "I'll create a new hidden page … Shall I proceed?": 44 px
                // (0.235,0.125,0.6,0.03) × 0.606 = 26.6 px. Round 3: from the restatement down, the chat's title bar and the ask above it out of the window
                // (they were cut at the left edge); the card's empty right part is cut, no text.
                pic('chat-proposal.png', 'AI chat: a page, proposed', 'For editors',
                    { crop: [0.197, 0.112, 0.76, 0.58], textPx: 44, focus: 'top', title: `${BACKEND} · AI Chat · nr-mcp-agent by Netresearch` }),
                // "Create new page as draft" and Cancel: the button text 40 px (0.23,0.645,0.12,0.03) × 0.714 = 28.6 px.
                pic('chat-proposal.png', 'Nothing saved before approval', 'For editors',
                    { crop: [0.197, 0.272, 0.645, 0.49], textPx: 40, focus: 'bottom', cue: 'nothing', highlight: [0.225, 0.64, 0.22, 0.05], title: `${BACKEND} · AI Chat · Approval required` }),
            ],
            say: 'For editors: the AI chat proposes a page and waits. Nothing is saved until someone approves it.',
        },
        {
            chapter: 'Review and checks',
            answer: [
                // Skill run #12: typo3-seo on page 1070 in the workspace "Staging". The row "Workspace Staging":
                // 35 px (0.6,0.555,0.05,0.035) × 0.938 = 32.8 px.
                pic('skillflow-report.png', 'Skillflow: a review of a draft', 'Review and checks',
                    { crop: [0.432, 0.285, 0.488, 0.37], textPx: 35, focus: 'top', title: `${BACKEND} · Skills · Skill run #12` }),
                // php-modernization with its five findings ("Destructive command", "Autonomy prompt", …): the
                // finding titles 35 px (0.43,0.325,0.12,0.02) × 0.928 = 32.5 px. Round 3: the window holds the skill's
                // row and its first finding, between the sidebar and the licence column (both were cut at the frame's edges).
                pic('skillspector-skill.png', 'Skillspector: one skill checked', 'Review and checks',
                    { crop: [0.163, 0.195, 0.388, 0.333], textPx: 35, focus: 'left', cue: 'skillspector', title: `${BACKEND} · Skills Inspector · php-modernization` }),
            ],
            say: 'Skillflow runs review skills on a draft before it is published, and Skillspector checks each skill before it may run.',
        },
        {
            chapter: 'For developers',
            answer: [
                // "12 groups, 3 or 4 skills each" and two rows of groups; the group names 36 px
                // (agentic-skills hub-groups.png 0.04,0.325,0.15,0.05) × 0.703 = 25.3 px.
                { image: `${SKILLS}hub-groups.png`, crop: [0.02, 0.112, 0.96, 0.833], textPx: 36, focus: 'top', url: `${LAB}/ai/agentic-skills/`, label: { eyebrow: 'For developers', head: 'Agentic skills' } },
                // One skill's result: the Extension Scanner run of the code-migration film (typo3-extension-upgrade).
                { ...scannerPart, cue: 'teach', label: { eyebrow: 'For developers', head: 'One skill, one result' } },
            ],
            say: 'For developers: 61 agentic skills teach coding agents how TYPO3 work is done.',
        },
        {
            chapter: 'For agents',
            answer: [
                // The MCP server's tool list (69 tools; recaptured 21:00, 3 device px), cropped below the row of
                // tabs: the "Connection check: Warning" badge (right for a local DDEV address) stays out of the picture, and the
                // count is in the label. Recaptured in a 1120 px window (the narrowest where every
                // effect badge fits; at 1024 px one was cut by the page). Descriptions 35 px (mcp-tools.png 0.45,0.61,0.16,0.016) × 0.689 = 24.1 px.
                pic('mcp-tools.png', 'MCP server: 69 tools', 'For agents from outside',
                    { crop: [0.234, 0.492, 0.746, 0.455], textPx: 35, focus: 'top', title: `${BACKEND} · MCP Server · Tools` }),
                // Abilities with risk tier, scopes and surfaces. Ability rows 33 px (0.21,0.715,0.1,0.03) × 0.891 = 29.4 px;
                // round 3: the window ends before the third row and after "Side effects" (both were cut).
                pic('abilities-registry.png', 'Abilities registry', 'For agents from outside',
                    { crop: [0.197, 0.5, 0.505, 0.394], textPx: 33, focus: 'top', cue: 'abilities', title: `${BACKEND} · Abilities registry` }),
                // The site's llms.txt in a 680 px window with a 28 px margin (round 3: the browser's 8 px margin put the text at the
                // frame's edge). A line with ascenders and descenders 35 px (llms-txt.png
                // 0.04,0.35,0.7,0.025) × 0.847 = 29.6 px; the window ends between lines.
                pic('llms-txt.png', 'llms.txt', 'For agents from outside',
                    { crop: [0, 0.048, 1, 0.592], textPx: 35, focus: 'top', cue: 'llms', url: `${LAB}/llms.txt` }),
            ],
            say: 'For agents from outside: the MCP server and the Abilities registry open TYPO3 within rules you set, and llms.txt tells them what the site holds.',
        },
        {
            chapter: 'Eleven tools',
            // The /ai/ hub at 3 device px: the badge "11 AI tools" 27 px (0.025,0.435,0.06,0.025) × 0.957 = 25.8 px,
            // the heading "AI in TYPO3, with people in charge" 120 px; wide enough for the whole line under it.
            answer: pic('ai-hub-top.png', 'Eleven AI tools', 'AI tools', { crop: [0, 0.4, 0.5, 0.3], textPx: 27, focus: 'left', highlight: [0.02, 0.43, 0.07, 0.04], url: `${LAB}/ai/` }),
            say: 'Eleven tools, one rule: people stay in charge.',
        },
    ],
    // The lab's own download line (/downloads/: curl … install.txt, then bash install.txt).
    // No download is offered any more (owner, 2026-12-05): the close types the lab's address.
    close: { line: `${HOST}/ai/`, promptSign: false, address: 'webconsulting.at', say: 'Try them in the lab, or ask us for a demonstration.' },
})]);
