/**
 * skills-v14-development in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f2-skill-runs.md, 9.7), assembled by F4 (films-f4-assembly.md).
 *
 * Evidence: footage/skills-v14-development/ (manifest.json, "f4").
 *   raw/code/RecentPagesController.php, raw/51-api-lookup.txt   beat 2: the controller and the grep of the installed source
 *   raw/57-lookup-page-title.txt                                  beat 3: the skill's local lookup (fixed skill, anonymous cache)
 *   raw/60-clean-fixed-skill.raw.txt                              beat 5: ddev start and install-v14 with the fixed skill
 *   shots-hd/*.png   the scratch TYPO3 14.3.12 (film-skills-v14-development, rebuilt by F4 from
 *                    ~/projects/film-runs/skills-v14-development/clean with the same fixed .ddev, transcript
 *                    clean/rebuild-f4.txt) at 1440 x 810 CSS px, 3 device px (capture/site-shots-hd.mjs, jobs-v14.json)
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-v14-development/';
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const HOST = 'v14.film-skills-v14-development.ddev.site';

export default Object.fromEntries([skillFilm({
    slug: 'v14-development',
    name: 'TYPO3 v14 development',
    audience: 'For TYPO3 developers who want current v14 code, not answers from older versions.',
    opening: {
        // The new module in the running TYPO3 14.3.12 backend, the list filtered to "elements".
        // The whole backend, 1100 x 619 CSS px at 4 device px (jobs-v14-narrow.json). textPx: the heading
        // "Recent pages", measure-text.mjs shots-hd/released-module-filtered.png 0.513,0.365,0.15,0.06 → 85.
        picture: { image: `${FOOT}shots-hd/released-module-filtered.png`, crop: [0, 0, 1, 1], textPx: 85, url: `${HOST}/typo3/module/content/recent-pages` },
        say: 'Coding agents still write TYPO3 code from old memory. These four skills make them write version 14.',
    },
    beats: [
        {
            chapter: 'Checked against the source',
            ask: 'Write a backend controller.',
            label: { eyebrow: 'typo3-v14-reference', head: 'Checked against the source' },
            answer: [
                {
                    terminal: {
                        title: 'Claude Code · film_v14_demo · Classes/Controller/RecentPagesController.php',
                        source: `${FOOT}raw/code/RecentPagesController.php`,
                        lines: [
                            '#[AsController]',
                            'final readonly class RecentPagesController',
                            '{',
                            '    public function __construct(',
                            '        private ModuleTemplateFactory $moduleTemplateFactory,',
                            '        private ConnectionPool $connectionPool,',
                            '        private PageRenderer $pageRenderer,',
                            '    ) {}',
                            GAP,
                            '        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(\'pages\');',
                            '        $pages = $queryBuilder',
                            '            ->select(\'uid\', \'title\', \'tstamp\')',
                            '            ->from(\'pages\')',
                            '            ->where($queryBuilder->expr()->eq(',
                            '                \'sys_language_uid\',',
                            '                $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)',
                            '            ))',
                        ],
                    },
                },
                {
                    // Every API grepped in the installed 14.3.12 source before it was used.
                    terminal: {
                        title: 'Claude Code · vendor/typo3 of TYPO3 14.3.12 (re-run by F4)',
                        source: `${FOOT}raw/f4/51-api-lookup-rerun.txt`,
                        prompt: 'grep -n "class AsController" cms-backend/Classes/Attribute/AsController.php',
                        lines: [
                            '24:class AsController',
                            'exit=0',
                            '$ grep -n "public function create" cms-backend/Classes/Template/ModuleTemplateFactory.php',
                            '48:    public function create(ServerRequestInterface $request): ModuleTemplate',
                            'exit=0',
                            '$ grep -nE "public function (assignMultiple|renderResponse|setTitle)" cms-backend/Classes/Template/ModuleTemplate.php',
                            '113:    public function assignMultiple(array $values): self',
                            '132:    public function renderResponse(string $templateFileName = \'\'): ResponseInterface',
                            '203:    public function setTitle(string $title, string $context = \'\'): self',
                            'exit=0',
                            '$ grep -n "public function loadJavaScriptModule" cms-core/Classes/Page/PageRenderer.php',
                            '783:    public function loadJavaScriptModule(string $specifier): void',
                            'exit=0',
                            '$ grep -n "public function createNamedParameter" cms-core/Classes/Database/Query/QueryBuilder.php',
                            '994:    public function createNamedParameter(',
                        ],
                    },
                    highlight: { lines: [13, 14] },
                    cue: 'source',
                },
            ],
            focus: 'top',
            say: 'They check every API against the installed version 14 source before they use it: a controller, its template, a query.',
        },
        {
            chapter: 'Looked up, not remembered',
            ask: 'Which TypoScript key sets the page title?',
            label: { eyebrow: 'typo3-typoscript-ref', head: 'Looked up locally' },
            answer: {
                terminal: {
                    title: 'Claude Code · typo3-typoscript-ref · TYPO3 14, docs 14.3, local cache',
                    source: `${FOOT}raw/f4/57-lookup-page-title-rerun.txt`,
                    prompt: '~/projects/film-runs/_skills-f2/typo3-skills/skills/typo3-typoscript-ref/scripts/lookup.sh "page title"',
                    lines: [
                        'TYPO3 version: 14',
                        'Docs version: 14.3',
                        GAP,
                        '--- toplevelobjects/config.md (grep match) ---',
                        GAP,
                        '### pageTitle',
                        '',
                        '| Property | Value |',
                        '|----------|-------|',
                        '| Type | stdWrap |',
                        '',
                        'stdWrap for the page title. This option will be executed *after* all',
                        'other processing options like Properties of \'config\'.',
                    ],
                },
                highlight: { lines: [5, 9] },
            },
            focus: 'top',
            say: 'TypoScript, TSconfig and Fluid are looked up locally, for the version you run.',
        },
        {
            chapter: 'A Web Component in the backend',
            ask: 'Make this module\'s list a Web Component.',
            label: { eyebrow: 'typo3-v14-reference', head: 'A Lit element in the backend' },
            answer: [
                // The module as it opens: ten pages (1100 x 619 CSS px at 4 device px, so the whole table fits the
                // band). textPx: a row, measure-text.mjs shots-hd/released-module-filtered.png 0.52,0.615,0.15,0.04 → 38.
                { image: `${FOOT}shots-hd/released-module.png`, crop: [0.505, 0.41, 0.48, 0.416], textPx: 38, url: `${HOST}/typo3/module/content/recent-pages` },
                // F5: the element itself, between the two module pictures (a pictures-only tester could not tell from
                // the two lists that anything was a Web Component). The run's file, raw/code/page-filter.js, verbatim.
                {
                    terminal: {
                        title: 'Claude Code · film_v14_demo · Resources/Public/JavaScript/page-filter.js',
                        source: `${FOOT}raw/code/page-filter.js`,
                        lines: [
                            "import { LitElement, html } from 'lit';",
                            GAP,
                            'export class FilmPageFilter extends LitElement {',
                            GAP,
                            '  render() {',
                            '    return html`',
                            '      <label class="form-label" for="film-page-filter">${this.label}</label>',
                            GAP,
                            "customElements.define('film-page-filter', FilmPageFilter);",
                        ],
                    },
                    highlight: { lines: [0, 2] },
                    cue: 'Components',
                },
                // Typed "elements": the Lit element narrows the list to six.
                { image: `${FOOT}shots-hd/released-module-filtered.png`, crop: [0.505, 0.41, 0.48, 0.416], textPx: 38, url: `${HOST}/typo3/module/content/recent-pages`, cue: 'instead' },
            ],
            focus: 'top',
            say: 'Backend modules are built as Web Components with Lit, instead of jQuery-era scripts.',
        },
        {
            chapter: 'TYPO3 14 in DDEV',
            ask: 'Start a TYPO3 14 for this.',
            label: { eyebrow: 'typo3-ddev', head: 'TYPO3 14 in DDEV' },
            answer: [
                // Camino, the v14 theme, answering on the new instance. textPx: the headline,
                // measure-text.mjs shots-hd/camino.png 0.03,0.33,0.4,0.08 → 91.
                { image: `${FOOT}shots-hd/released-camino-wide.png`, crop: [0, 0, 1, 0.55], textPx: 91, url: `${HOST}/camino/` },
                {
                    // Round 3: run with the skills as they will be released (typo3-ddev of branch fixes-2026-12,
                    // 0a703bb, in ~/projects/film-runs/_skills-f4): the templates copied (raw/f4/60-released-setup.txt),
                    // the release's repair script, ddev start, ddev install-v14 (the release's install-v14 ends on
                    // its own 200 checks). Exact commands (capture/rec-f4.sh of skills-code-migration).
                    terminal: {
                        title: 'Claude Code · film_v14_demo · typo3-ddev as released (1.1.0)',
                        source: `${FOOT}raw/f4/60-released-ddev.txt`,
                        prompt: '~/projects/film-runs/_skills-f4/typo3-skills/skills/typo3-ddev/scripts/webconsulting-fix-ddev-v14.sh .',
                        lines: [
                            GAP,
                            '16 repair(s) applied; next: ddev restart && ddev install-v14',
                            'exit=0',
                            '$ ddev start',
                            GAP,
                            '\x1b[32mSuccessfully started film-skills-v14-development\x1b[0m',
                            GAP,
                            'exit=0',
                            '$ ddev install-v14',
                            GAP,
                            '✓ Congratulations - TYPO3 Setup is done.',
                            GAP,
                            ok('✅ TYPO3 CMS 14.3.12 (Application Context: Production) - PHP 8.2.32 installed in /var/www/html/v14'),
                            '   Backend:  https://v14.film-skills-v14-development.ddev.site/typo3/ (200)',
                            '   Frontend: https://v14.film-skills-v14-development.ddev.site/camino/ (200, Camino)',
                            'exit=0',
                        ],
                    },
                    highlight: { lines: [12, 14] },
                    cue: 'starts',
                },
            ],
            focus: 'left',
            say: 'And the agent starts TYPO3 in DDEV, so every other skill can check its work on a running site.',
        },
    ],
})]);
