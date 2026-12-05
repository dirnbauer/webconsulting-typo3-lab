/**
 * skills-design-system in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f1-skill-runs.md, round 2, "Final lines per film"). Replaces the proof
 * film of films-f0-design.md.
 *
 * Evidence:
 *   clip wp6e-shadcn-presets   the lab's pricing page switching shadcn presets and going dark, recorded in this
 *                              lab on 2026-12-04 (capture-frontend.mjs --only=clips; rebuildable after the reseed)
 *   footage/skills-design-system/
 *     raw/scan-entities.transcript.txt  the colour scan on the Desiderio clone at e0537cd9, matches counted with
 *                              and without HTML entities (run 2026-12-05 15:22 by the assembly worker, read-only)
 *     raw/styleguide.transcript.txt, raw/vite.transcript.txt, raw/icon-redraw.transcript.txt  scratch site
 *                              film-skills-design-system (TYPO3 14.3.12) and a clone of the lab repository
 *     png/styleguide-colours.png, png/home-built-assets.png  screenshots of the scratch site (removed)
 *     png-hd/b5-icon.png       the icon answer page, re-rendered at 2.5 device px (footage/_tools/capture-hd.mjs)
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-design-system/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const PRICING = 'webconsulting-typo3-lab.ddev.site/content-types/plans-pricing/';
const SCRATCH = 'scratch TYPO3 14.3.12 · Desiderio';

export default Object.fromEntries([skillFilm({
    slug: 'design-system',
    name: 'Design system and frontend',
    audience: 'For frontend developers who bring a design system into TYPO3 v14.',
    music: 'focus',   // F5: 'bright' has no bed (the beds are calm and focus); it rendered voice-only and failed the end-silence check
    opening: {
        // The pricing page switches midnight → marine → ember → bloom (clip time 0.9 to 6.9 s). The voice points
        // at the colours switching, not at a text; the recorded pointer is left out. The runs report names the
        // style guide page or this clip; the style guide is beat 3's answer, so the opening takes the clip.
        picture: { clip: 'wp6e-shadcn-presets', segments: [[900, 6900, 1]], url: PRICING, evidence: 'visual', cursor: false },
        say: 'A design system only helps when it reaches the content elements. These four skills take it there.',
    },
    beats: [
        {
            chapter: 'Tokens, not colours',
            ask: 'Do our elements use hard-coded colours?',
            label: { eyebrow: 'typo3-shadcn-content-elements', head: 'Tokens, not colours' },
            answer: [
                {
                    // The skill's own audit, fixed (typo3-skills fixes-2026-12, 58c7984): it now counts raw colour
                    // literals itself and no longer counts HTML entities (raw/audit-f3.transcript.txt).
                    terminal: {
                        title: 'Claude Code · Desiderio @ e0537cd9 · typo3-shadcn-content-elements audit',
                        source: `${FOOT}raw/audit-f3.transcript.txt`,
                        prompt: 'php ~/projects/film-runs/_skills-f3/skills/typo3-shadcn-content-elements/scripts/audit-content-elements.php ~/projects/film-runs/skills-design-system/desiderio | jq .summary',
                        lines: [
                            '{',
                            '  "colourLiterals": 0,',
                            '  "elements": 244,',
                            '  "elementsWithColourLiterals": 0,',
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
                        ],
                    },
                    highlight: { lines: [1, 3] },
                },
                // The page switches to dark mode from the header's colour-scheme menu. The recording jumps from light
                // to dark in one frame (clip time 10,033 ms, mean luma 246 → 27): the clip is shown as two pictures,
                // so the switch is the design's picture-to-picture dissolve (360 + 160 ms) instead of a one-frame cut.
                { clip: 'wp6e-shadcn-presets', segments: [[8200, 10000, 1]], url: PRICING, cue: 'switch', evidence: 'visual' },
                { clip: 'wp6e-shadcn-presets', segments: [[10033, 12600, 1]], url: PRICING, cue: 'dark', evidence: 'visual' },
            ],
            focus: 'bottom',
            say: 'All 244 elements run on semantic tokens, not one raw colour. Switch the preset or go dark: every element follows.',
        },
        {
            chapter: 'A living style guide',
            ask: 'Build a style guide for this site.',
            label: { eyebrow: 'typo3-design-system-page', head: 'A living style guide' },
            answer: [
                {
                    // The page in the scratch site. textPx: the heading "Style guide",
                    // measure-text.mjs png/styleguide-colours.png 0.1,0.23,0.22,0.08 → 59.
                    image: `${FOOT}png/styleguide-colours.png`,
                    crop: [0.1, 0.2, 0.3, 0.12],
                    textPx: 59,
                    title: `${SCRATCH} · /style-guide`,
                },
                {
                    // The one-page PDF and the three downloads of the page (raw/styleguide.transcript.txt, the run's
                    // raw capture with its real host).
                    terminal: {
                        title: `Claude Code · ${SCRATCH}`,
                        source: `${FOOT}raw/styleguide.transcript.txt`,
                        prompt: 'pdfinfo styleguide/overview.pdf | grep -E "Pages|Page size"',
                        lines: [
                            'Pages:           1',
                            'Page size:       841.92 x 594.96 pts (A4)',
                            GAP,
                            dim("$ for u in $(grep -o -E 'href=\"[^\"]*(overview\\.pdf|design\\.md|tokens\\.json)[^\"]*\"' /tmp/f1-sg.html | sed -E 's/href=\"([^\"]*)\"/\\1/'); do curl -sk -o /dev/null -w \"%{http_code} %{size_download} bytes $(basename ${u%%\\?*})\\n\" \"https://film-skills-design-system.ddev.site$u\"; done"),
                            '200 48274 bytes overview.pdf',
                            '200 2605 bytes design.md',
                            '200 3468 bytes tokens.json',
                        ],
                    },
                    highlight: { lines: [4, 6] },
                    cue: 'design',
                },
            ],
            focus: 'top',
            say: 'The agent builds a living style-guide page in your site, with design.md, tokens.json and a one-page PDF.',
        },
        {
            chapter: 'The frontend build',
            ask: 'Set up the frontend build.',
            label: { eyebrow: 'typo3-vite', head: 'The frontend build' },
            answer: [
                {
                    terminal: {
                        title: `Claude Code · ${SCRATCH} · vite 8.4.1`,
                        source: `${FOOT}raw/vite.transcript.txt`,
                        prompt: 'ddev exec npx vite build',
                        lines: [
                            GAP,
                            '✓ 10 modules transformed.',
                            GAP,
                            'public/_assets/vite/assets/Main-By114nsY.css                                     339.86 kB │ gzip: 52.50 kB',
                            'public/_assets/vite/assets/hljs-lite-CUuDNx_0.js                                  58.05 kB │ gzip: 19.00 kB',
                            'public/_assets/vite/assets/Components.entry-BhqdVhBv.js                          141.67 kB │ gzip: 42.35 kB',
                            '',
                            ok('✓ built in 212ms'),
                            GAP,
                            dim("$ for a in $(curl -sk https://film-skills-design-system.ddev.site/ | grep -o -E '/_assets/vite/assets/[A-Za-z.-]+-[A-Za-z0-9_-]{8}\\.(css|js)' | sort -u); do curl -sk -o /dev/null -w \"%{http_code} $a\\n\" https://film-skills-design-system.ddev.site$a; done"),
                            '200 /_assets/vite/assets/Components.entry-BhqdVhBv.js',
                            '200 /_assets/vite/assets/Main-By114nsY.css',
                        ],
                    },
                    highlight: { lines: [10, 11] },
                },
                // png/home-built-assets.png (the scratch home page after the build) was tried as a second
                // picture: an unstyled "Welcome to your default website" that shows nothing of the build.
            ],
            focus: 'top',
            say: 'It sets up Vite for the sitepackage, because TYPO3 version 14 no longer bundles frontend assets itself.',
        },
        {
            chapter: 'Icons in v14 style',
            ask: 'Our extension icon ignores dark mode.',
            label: { eyebrow: 'typo3-icon14', head: 'Icons in v14 style' },
            answer: [
                // The site package's Extension.svg before, then after, on light and dark surfaces (the page of
                // build.py, re-rendered at 2.5 device px), one row each: the four tiles together would bring the
                // page's text panel into the frame, cut at its edge. The voice points at the icons, not at a text.
                { image: `${FOOT}png-hd/b5-icon.png`, crop: [0.025, 0.13, 0.51, 0.34], evidence: 'visual', title: 'site_package · Resources/Public/Icons/Extension.svg' },
                { image: `${FOOT}png-hd/b5-icon.png`, crop: [0.025, 0.53, 0.51, 0.34], evidence: 'visual', cue: 'line' },
                {
                    // The skill's check on the two icons, run again at 15:48 on the stored files (the run's transcript
                    // shows its commands with placeholders).
                    terminal: {
                        title: 'Claude Code · site_package Extension.svg, before and after',
                        source: `${FOOT}raw/icon-check.transcript.txt`,
                        prompt: 'bash ~/projects/film-runs/_skills-f1/skills/typo3-icon14/scripts/verify-icon.sh site_package-Extension.before.svg module',
                        lines: [
                            'verify-icon: site_package-Extension.before.svg  (type: module)',
                            GAP,
                            '  ✗ no currentColor — the primary silhouette must use currentColor so it flips light/dark',
                            GAP,
                            err('RESULT: FAIL — fix the ✗ items before registering'),
                            dim('$ bash ~/projects/film-runs/_skills-f1/skills/typo3-icon14/scripts/verify-icon.sh site_package-Extension.after.svg module'),
                            'verify-icon: site_package-Extension.after.svg  (type: module)',
                            GAP,
                            '  ✓ uses currentColor',
                            GAP,
                            ok('RESULT: PASS'),
                        ],
                    },
                    highlight: { lines: [10, 10] },
                    cue: 'visible',
                },
            ],
            focus: 'left',
            say: 'And it redraws extension icons in the version 14 line style, visible in light and in dark mode.',
        },
    ],
})]);
