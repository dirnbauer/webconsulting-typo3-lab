/**
 * agentic-skills in the design of 2026-12-05: texts of plan 2026-12-05-film-remake.md, section 4.3 (films F6,
 * docs/reports/2026-12-overhaul/films-f6-hub-films.md).
 *
 * Pictures:
 *   the hub page and the finder          node footage/agentic-skills/capture.mjs (visitor, 2 device px, 2026-12-05)
 *   the install run                      footage/agentic-skills/raw/02-install-project-only.txt: typo3-skills at
 *                                        a78913a (branch fixes-2026-12, cloned from ~/projects/skill-fixes/typo3-skills
 *                                        into ~/projects/film-runs/agentic-skills/), installed into the scratch project
 *                                        my-site next to it (a composer.json that requires typo3/cms-core ^14.3),
 *                                        `--project-only` so nothing reached the user's own client folders.
 *                                        No "Could not detect project root" in this run; the README's way (run in the
 *                                        clone itself) still prints it: raw/02b-install-readme-way.txt (a finding).
 *   the three results                    referenced from the skill films' specifications, not copied:
 *                                        skills-proven-site-upgrade (final compare-all), skills-accessibility (its
 *                                        opening: a template finding of the report), skills-release-open-source (the
 *                                        checks before the tag)
 *
 * Opening: the hub page's first screen, not a terminal (plan section 6). It is the one real picture that says
 * line 1 by itself: "Skills that teach your coding agent TYPO3 v14", "61 open-source skills for Claude Code,
 * Codex, Cursor and Gemini".
 */

import { HOST, SKILLS_CLONE, hubFilm } from './design-film.mjs';
import { SKILLS_REPO } from '../skill-film.mjs';
import accessibility from './skills-accessibility.mjs';
import provenSiteUpgrade from './skills-proven-site-upgrade.mjs';
import releaseOpenSource from './skills-release-open-source.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/agentic-skills/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');

const spec = (module) => Object.values(module)[0];
const chapter = (module, name) => spec(module).scenes.find((scene) => scene.chapter === name);
const parts = (scene) => [].concat(scene.answer);

/** The upgrade: the final compare-all of the proven-site-upgrade run (360 screenshots declared, loop gate green). */
const upgrade = parts(chapter(provenSiteUpgrade, 'Nothing unexplained')).find((part) => part.terminal);
/** Accessibility: the accessibility film's opening, a finding of the report with its template and line. */
const a11y = spec(accessibility).scenes.find((scene) => scene.type === 'opening').picture;
/** The release: the checks before the tag of Powermail Studio 0.1.0. */
const release = parts(chapter(releaseOpenSource, 'The first release'))[0];

export default Object.fromEntries([hubFilm({
    id: 'agentic-skills',
    name: 'Agentic skills',
    title: 'typo3-skills: TYPO3 work, done right',
    audience: 'For TYPO3 developers who work with a coding agent.',
    page: 8243,
    slug: '/ai/agentic-skills',
    url: `${HOST}/ai/agentic-skills/`,
    // After the superfeature box, the hub's second element (as the film of 2026-11-08).
    placements: [{ slug: '/ai/agentic-skills', after: { header: 'Start with the ten superfeature skills' } }],
    maxSeconds: 65,
    accent: '#c4b5fd',
    palette: ['#7c5cff', '#2c5a52', '#c7863f'],
    music: 'focus',
    opening: {
        // "A skill is a folder … 61 open-source skills for Claude Code, Codex, Cursor and Gemini.": 39 px
        // (measure-text.mjs hub-top.png 0.22,0.625,0.56,0.03) × 0.971 = 37.9 px.
        picture: { image: `${FOOT}shots/hub-top.png`, crop: [0.2, 0.39, 0.6, 0.3], textPx: 39, url: `${LAB}/ai/agentic-skills/` },
        say: 'Your coding agent knows TYPO3 in general. typo3-skills teaches it how experienced TYPO3 developers do the work.',
    },
    beats: [
        {
            chapter: 'One install',
            answer: {
                terminal: {
                    title: 'Terminal · ~/projects/film-runs/agentic-skills/my-site · typo3-skills @ a78913a',
                    source: `${FOOT}raw/02-install-project-only.txt`,
                    prompt: '../typo3-skills/install.sh --project-only',
                    lines: [
                        GAP,
                        // The run printed the absolute path; the film shows it from the home folder (no local user name in a public picture).
                        '→ Project root (from cwd): ~/projects/film-runs/agentic-skills/my-site',
                        GAP,
                        'Refreshed README/AGENTS/VENDORED inventories: 61 skills, 16 pinned Netresearch skills.',
                        GAP,
                        '→ Installing project-level skills...',
                        '  ✓ Generic agents (.agents/skills): 61 skills available',
                        '  ✓ Claude Code (.claude/skills): 61 skills available',
                        '  ✓ Cursor (.cursor/skills): 61 skills available',
                        '  ✓ Gemini CLI (.gemini/skills): 61 skills available',
                        '  ✓ Codex (.codex/skills): 61 skills available',
                        '  ✓ Windsurf (.windsurf/skills): 61 skills available',
                        GAP,
                        ok('Installation Complete!'),
                    ],
                },
                highlight: { lines: [7, 10] },
                label: { eyebrow: 'One clone, one script', head: 'install.sh' },
            },
            focus: 'top',
            say: '61 open-source skills in twelve groups, for Claude Code, Codex, Cursor and Gemini. One clone, one install script.',
        },
        {
            chapter: 'Whole jobs',
            answer: [
                // F5 round 4: the label says what "declared" means, as at the same verdict in skills-proven-site-upgrade
                // (both blind testers of the first render asked; planning thread's wording there).
                { ...upgrade, label: { eyebrow: 'typo3-upgrade-closure', head: 'declared: accepted before the compare' } },
                // Round 3: the window from "Summary" to the finding (the accessibility film's crop cut the heading at the top);
                // the finding's path 54 px (f3-report.png 0.1,0.83,0.5,0.03) × 0.536 = 28.9 px.
                { ...a11y, crop: [0.08, 0.455, 0.84, 0.31], textPx: 54, cue: 'accessibility', label: { eyebrow: 'typo3-wcag22-aa-agentic', head: 'A finding, with its template' } },
                // The run found what still blocks the release (12 German labels missing; powermail ^14.3 not on Packagist):
                // the label says "checked", and the report proposes a voice line that says so.
                { ...release, cue: 'release', label: { eyebrow: 'typo3-initial-release', head: 'A release, checked before the tag' } },
            ],
            focus: 'top',
            say: 'Each skill is a whole job: an upgrade checked screen by screen against the old site, an accessibility scan that names the template, a release checked before the tag.',
        },
        {
            chapter: 'Built on',
            answer: [
                // The Dev Companion diagram as the hub shows it (Benjamin Kott / TYPO3, MIT licence per his news.typo3.com
                // article, adapted; the credit is in the picture and in the source line). Round 3: from the two boxes down to the diagram's last line, the title above out of the window (the
                // window had cut the bottom boxes). "61 open agent skills for TYPO3 14": 43 px (hub-diagram.png 0.67,0.4,0.27,0.035) × 0.711 = 30.6 px.
                { image: `${FOOT}shots/hub-diagram.png`, crop: [0, 0.2, 1, 0.778], textPx: 43, focus: 'top', url: `${LAB}/ai/agentic-skills/ · diagram: Benjamin Kott / TYPO3, MIT, adapted`, label: { eyebrow: 'Built on', head: 'TYPO3 Dev Companion' } },
                // "Built on talks from the TYPO3 community", the first talk card: 32 px (hub-community.png
                // 0.56,0.515,0.25,0.035) × 0.794 = 25.4 px.
                { image: `${FOOT}shots/hub-community.png`, crop: [0.1, 0.12, 0.85, 0.68], textPx: 32, focus: 'top', cue: 'community', url: `${LAB}/ai/agentic-skills/`, label: { eyebrow: 'Built on', head: 'MTUG and TYPO3camp München' } },
            ],
            say: "They build on the TYPO3 Dev Companion's version-aware knowledge, and on what the community teaches at MTUG and TYPO3camp München.",
        },
        {
            chapter: 'Find a skill',
            answer: [
                // Round 3: recaptured in a 900 px window (3 device px) and shown at the page's full width, so no chip is cut at the
                // frame's edge; search, chips, filters and the count, ending above the first result. "upgrade" typed; the count "28 skills for 'upgrade'": 38 px (finder-1-search.png
                // 0.02,0.525,0.2,0.03) × 0.64 = 24.3 px.
                { image: `${FOOT}shots/finder-1-search.png`, crop: [0, 0.11, 1, 0.61], textPx: 38, focus: 'top', url: `${LAB}/ai/agentic-skills/find/`, label: { eyebrow: 'Find a skill', head: 'Search' } },
                // The group "Proven site upgrade" chosen: the chips 54 px (finder-2-group.png 0.13,0.322,0.19,0.025) × 0.64 = 34.6 px.
                { image: `${FOOT}shots/finder-2-group.png`, crop: [0, 0.11, 1, 0.61], textPx: 54, focus: 'top', cue: 'filter', url: `${LAB}/ai/agentic-skills/find/?…group:proven-site-upgrade`, label: { eyebrow: 'Find a skill', head: 'Filter by group' } },
                // The group's install line copied, in an 820 px window: the line 40 px (finder-3-copied.png 0.07,0.49,0.5,0.03)
                // and "Copied" 38 px, × 0.702 = 28.1 and 26.7 px; round 3: the page's full width, so its own margin keeps the push-in off the text.
                { image: `${FOOT}shots/finder-3-copied.png`, crop: [0, 0.2, 1, 0.527], textPx: 38, focus: 'right', cue: 'copy', highlight: [0.835, 0.475, 0.11, 0.14], url: `${LAB}/ai/agentic-skills/find/`, label: { eyebrow: 'Find a skill', head: 'Copy the install line' } },
            ],
            say: 'Find a skill in seconds: search, filter by group, copy the install line.',
        },
    ],
    // Plan: "Open source. Clone the skills, and tell us what to improve." runs 5.3 s on the estimate (the close may
    // run 4 s, its first sentence said over the last beat): one word less, listed in the report.
    close: { line: SKILLS_CLONE, address: SKILLS_REPO, say: 'Open source. Clone the skills, and help us improve them.' },
})]);
