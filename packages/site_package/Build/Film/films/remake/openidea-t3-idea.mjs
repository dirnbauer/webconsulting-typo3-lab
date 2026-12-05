/**
 * openidea-t3-idea: film of the page /developer-tools/openidea-t3-idea, design of 2026-12-05. Interim form
 * (film plan section 7; planning thread, 2026-12-05): built from what needs nobody's screen, the page, the
 * README Patrick Gaumond publishes, the plugin's manifest as installed on this Mac, and Homebrew's record of
 * the cask. Film table: wp10-developer-tools.md section 6, rewritten as listed in films-f7-developer-tools-films.md.
 *
 * Evidence: footage/openidea-t3-idea-f7/
 *   shots/openidea-960.png        the page at 960 CSS px, 3 device px (developer-tools/capture/page-shots.mjs)
 *   shots/readme-*.png            sections of github.com/gaumondp/t3-idea README (developer-tools/capture/readme-sections.mjs, 3 device px)
 *   raw/01-plugin-toml.txt        read from the installed plugin folder of OpenIDEA (T3-Idea 0.1.1)
 *   raw/02-brew-info.txt          `brew info --cask l0ng-ai/tap/openidea` on this Mac
 *   t3-idea-README.md             the README as fetched on 2026-12-05
 *
 * `screenshot:` on a beat names the OpenIDEA screenshot (shot list A, films-f7-shot-list.md) that replaces or
 * joins its picture when the owner's screenshots exist; the voice line stays true with either picture.
 */

import { hubFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/openidea-t3-idea-f7/';
const LAB = 'webconsulting-typo3-lab.ddev.site';
const URL = `${LAB}/developer-tools/openidea-t3-idea/`;
const README = 'github.com/gaumondp/t3-idea';
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const label = (head) => ({ eyebrow: 'OpenIDEA with T3-Idea', head });
const readme = (file, head, extra = {}) => ({ image: `${FOOT}shots/${file}`, textPx: 60, focus: 'top', url: README, label: label(head), ...extra });

export default Object.fromEntries([hubFilm({
    id: 'openidea-t3-idea',
    name: 'OpenIDEA with T3-Idea',
    title: 'OpenIDEA with T3-Idea',
    audience: 'An editor that knows TypoScript, Fluid, labels and TCA.',
    page: 10676,
    slug: '/developer-tools/openidea-t3-idea',
    url: `https://${URL}`,
    accent: '#a3e635',
    music: 'focus',
    maxSeconds: 90,
    newFilm: true,
    opening: {
        // The page's section "What OpenIDEA is" with our diagram. Heading 88 px, text 46 px
        // (shots/openidea-960.png, tools/lines.py 0.02,0.14,0.5,0.06).
        picture: { image: `${FOOT}shots/openidea-960.png`, crop: [0, 0.1397, 1, 0.0711], textPx: 88, focus: 'top', url: `${URL}#openidea` },
        say: 'OpenIDEA is an open-source editor; Patrick Gaumond\'s T3-Idea plugin teaches it TYPO3.',
    },
    beats: [
        {
            chapter: 'TypoScript and TSconfig',
            screenshot: 'A 01 (problem marker at the unclosed block), A 02 (object type completion)',
            // Each crop has the answer band's aspect (1728 × 843), so exactly the crop is shown;
            // a little blank above and below, for the 3 % push-in.
            // README sections captured at 1100 CSS px, 4 device px, 130 px margins (readme-sections.mjs, VIEW_W=1100
            // DPR=4 MARGIN=130): text 60 px (tools/lines.py). Heading to the end of "Problems", whole bullets only.
            answer: readme('readme-typoscript-and-tsconfig.png', 'TypoScript and TSconfig', { crop: [0.0254, 0.0186, 0.9493, 0.7356] }),
            say: 'For TypoScript and TSconfig its README lists completion of object types, go to definition, and problems such as an unclosed block.',
        },
        {
            chapter: 'Fluid',
            screenshot: 'A 05 (go to the partial), A 06 (ViewHelper)',
            // Heading to the end of "Problems", whole bullets.
            answer: readme('readme-fluid.png', 'Fluid', { crop: [0.0254, 0.0169, 0.9493, 0.666] }),
            say: 'In Fluid templates it completes ViewHelpers and jumps to partials, layouts and sections.',
        },
        {
            chapter: 'XLIFF labels',
            screenshot: 'A 07 (missing label key), A 08 (missing translation)',
            // The whole section with its heading. The section is shorter than the band's aspect needs, so its canvas
            // was extended downward with the page's white (readme-labels-xliff-padded.png: the capture
            // readme-labels-xliff-.png, 3412 x 1044, on a 3412 x 1500 white canvas; no content changed).
            answer: readme('readme-labels-xliff-padded.png', 'XLIFF labels', { crop: [0.055, 0.006, 0.89, 0.987] }),
            say: 'For labels it shows every translation, and finds the ones a language is missing.',
        },
        {
            chapter: 'TCA and Services.yaml',
            screenshot: 'A 09 (TCA hover or completion), A 10 (tag to attribute)',
            // The whole section.
            answer: readme('readme-tca-services-yaml-and-php.png', 'TCA, Services.yaml and PHP', { crop: [0.0073, 0.0349, 0.9853, 0.9535] }),
            say: 'In TCA and Services.yaml it completes keys, and moves a service tag to a PHP attribute.',
        },
        {
            chapter: 'Two permissions',
            screenshot: 'A 11 (Settings › Plugins › T3-Idea)',
            answer: {
                terminal: {
                    title: 'Terminal · the installed plugin folder of T3-Idea 0.1.1 (read only)',
                    source: `${FOOT}raw/01-plugin-toml.txt`,
                    prompt: 'sed -n "/^\\[capabilities\\]/,/^\\[contributes.settings\\]/p" plugin.toml',
                    lines: [
                        '[capabilities]',
                        ok('required = ["project.read", "events"]'),
                        '',
                        '[capabilities.reasons]',
                        '"project.read" = "Reads the TYPO3 extensions of the open project (composer.json, TypoScript, Fluid, labels, TCA, Services.yaml) to build its indexes."',
                        '"events" = "Rebuilds those indexes in the background when a file opens or files change, so the editor never waits for them."',
                    ],
                },
                highlight: { lines: [1, 1] },
            },
            say: 'Its manifest asks for two permissions only: read the project, and react to file changes. No network.',
        },
        {
            chapter: 'Thank you, Patrick',
            // The card's heading "Thank you, Patrick Gaumond" 88 px; the body 50 px (as the opening, closer).
            answer: { image: `${FOOT}shots/openidea-960.png`, crop: [0.15, 0.0711, 0.7, 0.0559], textPx: 50, focus: 'top', url: URL, label: label('Thank you, Patrick Gaumond') },
            say: 'Built by Patrick Gaumond and shared under Apache 2.0. Thank you, Patrick.',
        },
        {
            chapter: 'Install',
            answer: {
                terminal: {
                    title: 'Terminal · Homebrew on this Mac',
                    source: `${FOOT}raw/02-brew-info.txt`,
                    prompt: 'brew info --cask l0ng-ai/tap/openidea',
                    lines: [
                        ok('==> openidea (OpenIDEA): 0.1.57 (auto updates)'),
                        'IDE inspired by IntelliJ IDEA, rebuilt in Rust',
                        'https://openidea.sh/',
                        dim('…'),
                        '==> Apps',
                        'OpenIDEA.app',
                    ],
                },
                focus: 'top',
            },
            say: 'Install OpenIDEA, then T3-Idea from its plugin list.',
        },
    ],
    close: {
        line: 'brew install --cask l0ng-ai/tap/openidea',
        // The close shows the public address, not the local one the captures were made on.
        address: URL.replace(LAB, 'typo3-lab.webconsulting.at'),
        say: 'Windows and Linux: see the page.',
    },
})]);
