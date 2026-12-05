/**
 * skills-design-system in the design of 2026-12-05: texts of plan 2026-12-05-film-remake.md, section 4.8.
 *
 * Proof film of the design (report films-f0-design.md). Its answers are footage that exists today:
 *   opening  the pricing page switching its shadcn preset (clip wp6e-shadcn-presets, recorded in this lab,
 *            capture-frontend.mjs --only=clips)
 *   beat 2   the real audit of the 244 Desiderio elements and the colour scan (terminal output of the run
 *            recorded for the single-skill film of 2026-11-04, git 995cd69, films/skill-films-b.mjs), then
 *            the same page going dark (same clip)
 * Beats 3 to 5 have no answer yet: their runs are still to be recorded (`pending`).
 */

import { skillFilm } from './design-film.mjs';

const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const PRICING = 'webconsulting-typo3-lab.ddev.site/content-types/plans-pricing/';

export default Object.fromEntries([skillFilm({
    slug: 'design-system',
    name: 'Design system and frontend',
    audience: 'For frontend developers who bring a design system into TYPO3 v14.',
    music: 'bright',
    opening: {
        // The page switches midnight → marine → ember → bloom (clip time 0.9 to 6.9 s).
        // The voice points at the colours switching, not at a text; the recorded pointer is left out (the
        // frames are clean: the arrow was drawn from footage.json's path).
        picture: { clip: 'wp6e-shadcn-presets', segments: [[900, 6900, 1]], url: PRICING, evidence: 'visual', cursor: false },
        say: 'A design system only helps when it reaches the content elements. These four skills take it there.',
    },
    beats: [
        {
            chapter: 'Tokens, not colours',
            ask: 'These elements have hard-coded colours.',
            label: { eyebrow: 'typo3-shadcn-content-elements', head: 'Tokens, not colours' },
            answer: [
                {
                    terminal: {
                        title: 'Claude Code · webconsulting-typo3-lab',
                        prompt: 'php ~/projects/typo3-skills/skills/typo3-shadcn-content-elements/scripts/audit-content-elements.php packages/desiderio | jq .summary',
                        lines: [
                            '{',
                            '  "elements": 244,',
                            '  "fieldsMissingDefaults": 0,',
                            '  "linkModelIssues": 0,',
                            '  "missingConfig": 0,',
                            '  "missingFrontend": 0,',
                            '  "missingIcon": 0,',
                            '  "missingLabels": 0,',
                            '  "missingPreview": 0,',
                            '  "templatesWithCollectionIssues": 27,',
                            '  "templatesWithUndeclaredTopFields": 227,',
                            '  "templatesWithUnusedTopFields": 0',
                            '}',
                            dim('$ cd packages/desiderio && rg -n "#[0-9a-fA-F]{3,8}\\b|rgba?\\(|hsla?\\(|hsl\\(|oklch\\(" ContentBlocks/ContentElements -g \'*.css\' -g \'*.html\' -g \'*.js\' -g \'*.svg\' | grep -vc \'&#\''),
                            ok('0'),
                        ],
                    },
                    // The colour scan and its result: no raw colour value left in any template.
                    highlight: { lines: [13, 14] },
                },
                // The same page goes dark from the header's colour-scheme menu (clip time 8.2 to 12.6 s).
                { clip: 'wp6e-shadcn-presets', segments: [[8200, 12600, 1]], url: PRICING, cue: 'switch', evidence: 'visual' },
            ],
            focus: 'bottom',
            say: 'shadcn/ui presets become Fluid content elements on semantic tokens. Switch the preset or go dark: every element follows.',
        },
        {
            chapter: 'A living style guide',
            ask: 'Build a style guide for this site.',
            answer: null,
            pending: 'a run of typo3-design-system-page in the lab: the style-guide page, design.md, tokens.json and the one-page PDF',
            say: 'The agent builds a living style-guide page in your site, with design.md, tokens.json and a one-page PDF.',
        },
        {
            chapter: 'The frontend build',
            ask: 'Set up the frontend build.',
            answer: null,
            pending: 'a run of typo3-vite: the Vite build output, one entry per element',
            say: 'It sets up Vite for the sitepackage, because TYPO3 version 14 no longer bundles frontend assets itself.',
        },
        {
            chapter: 'Icons in v14 style',
            ask: 'Our module icon vanishes in dark mode.',
            answer: null,
            pending: 'a run of the icon skill: the icons before and after, in light and in dark mode',
            say: 'And it redraws extension icons in the version 14 line style, visible in light and in dark mode.',
        },
    ],
})]);
