/**
 * skills-release-open-source in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f2-skill-runs.md, 9.7), assembled by F4 (films-f4-assembly.md).
 *
 * The release preparation of Powermail Studio 0.1.0 as the run produced it in its scratch clone
 * (~/projects/film-runs/skills-release-open-source/webcon_forms at fb41540; origin removed, nothing pushed,
 * tagged or published), and the Core patch prepared in a shallow Core clone (nothing sent). Nothing here is
 * captured from the lab.
 *
 * Evidence: footage/skills-release-open-source/ (manifest.json, "f4").
 *   raw/02, 03, 10, 12, 24, 0001-*.patch   F2's transcripts
 *   raw/40-41-core-test-red-green.txt      = cat raw/40-core-test-red.txt raw/41-core-test-green.txt (F4)
 *   raw/f4/docs-rendered/                  the manual as render-guides wrote it in the clone
 *                                          (Documentation-GENERATED-temp, copied unchanged)
 *   shots-hd/docs-*.png                    those pages opened offline, 1440 x 810 CSS px at 3 device px (capture/docs-hd.mjs)
 *   png-hd/b5-supply-chain.png             F2's answer page of the skill's checklist (build.py over raw/20-24), at 2.5 device px
 * Terminal lines are verbatim (`source`); a gap is a whole-line "…" (footage/_tools/verify-film-lines.mjs).
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-release-open-source/';
const ok = (text) => ['success', text];
const err = (text) => ['error', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');
const STUDIO = 'Claude Code · Powermail Studio 0.1.0';
const DOCS = 'Powermail Studio manual · render-guides, docs.typo3.org theme';

export default Object.fromEntries([skillFilm({
    slug: 'release-open-source',
    name: 'Release and open source',
    audience: 'For extension authors who publish on TER, Packagist and docs.typo3.org.',
    opening: {
        // The rendered manual: the "Site settings" page. textPx: the heading, measure-text.mjs
        // shots-hd/docs-configuration.png 0.31,0.36,0.25,0.05 → 98.
        picture: { image: `${FOOT}shots-hd/docs-configuration.png`, crop: [0, 0, 1, 1], textPx: 98, title: `${DOCS} · Site settings` },
        say: 'Shipping an extension takes more than code. Four skills let your coding agent prepare the release, the documentation and the supply chain.',
    },
    beats: [
        {
            chapter: 'The first release',
            ask: 'Prepare the first public release.',
            label: { eyebrow: 'typo3-initial-release', head: 'The checks before the tag' },
            answer: [
                {
                    terminal: {
                        title: `${STUDIO} · the checks before the tag`,
                        // Run again by F4 on a copy of 7ca31e0 (before the labels were added): F2's transcript had
                        // dropped a line of the first grep and printed counts the diff loop as shown cannot print.
                        source: `${FOOT}raw/f4/03-release-triage-rerun.txt`,
                        prompt: 'grep -rn "0\\.1\\.0\\|version" composer.json CHANGELOG.md README.md Documentation/ | grep -iv "xml version"',
                        lines: [
                            'composer.json:59:            "version": "0.1.0",',
                            'CHANGELOG.md:3:## 0.1.0 — unreleased',
                            GAP,
                            '$ for f in $(find . -name "de.*.xlf"); do echo "$f: $(diff <(grep -o "id=\\"[^\\"]*\\"" ${f/de./} | sort) <(grep -o "id=\\"[^\\"]*\\"" $f | sort) | grep -c "^<") English unit ids without German"; done',
                            './Configuration/Sets/PowermailStudio/de.labels.xlf: 0 English unit ids without German',
                            ['warning', './Resources/Private/Language/de.messages.xlf: 12 English unit ids without German'],
                            './Resources/Private/Language/Modules/de.studio.xlf: 0 English unit ids without German',
                        ],
                    },
                },
                {
                    // What still blocks it: Powermail Studio needs in2code/powermail ^14.3, which is not on Packagist.
                    terminal: {
                        title: `${STUDIO} · a fresh clone, public Packagist only`,
                        source: `${FOOT}raw/02-composer-install-public.txt`,
                        prompt: 'composer install   # a fresh clone, public Packagist only',
                        lines: [
                            GAP,
                            err('Your requirements could not be resolved to an installable set of packages.'),
                            '  Problem 1',
                            '    - Root composer.json requires in2code/powermail ^14.3, found in2code/powermail[dev-functional-testing, dev-master, dev-eap, dev-typo3-v09, dev-typo3-v10, dev-typo3-v11, dev-typo3-v12, dev-typo3-v13, dev-l10n_master, dev-bugfix/behaviour-tests, dev-bugfix/48_lostform-content, dev-bugfix/1414_ally-multistep, 3.2.0, ..., 3.22.1, 4.0.0, ..., 4.4.0, 5.0.0, ..., 5.6.0, 6.0.0, 6.1.0, 6.2.0, 7.0.0, ..., 7.5.1, 8.0.0, ..., 8.5.2, 9.0.0, 9.0.1, 9.0.2, 10.0.0, ..., 10.9.3, 11.0.0, 11.0.1, 11.1.0, 11.2.0, 12.0.0, ..., 12.6.1, 13.0.0, ..., 13.4.0] but it does not match the constraint.',
                            'exit=2',
                        ],
                    },
                    highlight: { lines: [1, 3] },
                    cue: 'blocks',
                },
            ],
            focus: 'top',
            say: 'It prepares the first release: version strings, labels, the checks before the tag, and what still blocks it.',
        },
        {
            chapter: 'Documentation',
            ask: 'Write the documentation.',
            label: { eyebrow: 'typo3-docs', head: 'Renders on docs.typo3.org' },
            answer: [
                // The start page: extension key, package name, version 0.1.0, licence. textPx: "Version: 0.1.0",
                // measure-text.mjs shots-hd/docs-index.png 0.31,0.51,0.2,0.025 → 40.
                { image: `${FOOT}shots-hd/docs-index.png`, crop: [0.3, 0.33, 0.6, 0.3], textPx: 40, title: `${DOCS} · Index` },
                {
                    // The guides.xml the run wrote (raw/f4/guides.xml, copied from the clone at adc235d).
                    terminal: {
                        title: `${STUDIO} · Documentation/guides.xml @ adc235d`,
                        source: `${FOOT}raw/f4/guides.xml`,
                        lines: [
                            '<?xml version="1.0" encoding="UTF-8"?>',
                            '<guides xmlns="https://www.phpdoc.org/guides" links-are-relative="true" default-code-language="php">',
                            '    <extension class="\\T3Docs\\Typo3DocsTheme\\DependencyInjection\\Typo3DocsThemeExtension"',
                            '               typo3-core-preferred="14.3"',
                            '               interlink-shortcode="webconsulting/powermail-studio"',
                            '    />',
                            '    <project title="Powermail Studio" version="0.1" release="0.1.0"/>',
                            '</guides>',
                        ],
                    },
                    cue: 'guides',
                },
                {
                    terminal: {
                        title: `${STUDIO} · typo3-docs, render-guides`,
                        // Run again by F4 on a copy of adc235d with the scripts' real path (F2's transcript showed
                        // "scripts/validate_docs.sh .").
                        source: `${FOOT}raw/f4/12-render-rerun.txt`,
                        prompt: '~/projects/film-runs/_skills-f2/typo3-skills/skills/typo3-docs/scripts/validate_docs.sh .',
                        lines: [
                            GAP,
                            'Validation summary:',
                            '  RST files:        4',
                            '  Warnings: 0',
                            '',
                            '✅ Documentation validation complete',
                            GAP,
                            '$ ~/projects/film-runs/_skills-f2/typo3-skills/skills/typo3-docs/scripts/render_docs.sh .',
                            GAP,
                            ok('✅ Documentation rendered successfully!'),
                        ],
                    },
                    highlight: { lines: [9, 9] },
                },
            ],
            focus: 'top',
            say: 'It writes documentation that renders on docs.typo3.org, and generates guides.xml instead of typing it.',
        },
        {
            chapter: 'Into the Core',
            ask: 'I found a bug in the Core.',
            label: { eyebrow: 'typo3-core-contributions', head: 'Test, patch, Change-Id' },
            answer: [
                {
                    terminal: {
                        title: 'Claude Code · TYPO3 Core main @ 1e000b27 (shallow clone) · the test without and with the fix',
                        source: `${FOOT}raw/40-41-core-test-red-green.txt`,
                        prompt: 'Build/Scripts/runTests.sh -s unit typo3/sysext/install/Tests/Unit/ExtensionScanner/Php/Matcher/MethodArgumentRequiredStaticMatcherTest.php   # the test, without the fix',
                        lines: [
                            GAP,
                            "+        'message' => 'Method \"configurePlugin()\" needs at least 5 arguments.',",
                            GAP,
                            err('FAILURES!'),
                            err('Tests: 11, Assertions: 22, Failures: 2.'),
                            GAP,
                            '$ Build/Scripts/runTests.sh -s unit typo3/sysext/install/Tests/Unit/ExtensionScanner/Php/Matcher/MethodArgumentRequiredStaticMatcherTest.php   # with the fix',
                            GAP,
                            ok('OK (11 tests, 22 assertions)'),
                        ],
                    },
                },
                {
                    terminal: {
                        title: 'Claude Code · TYPO3 Core · the prepared patch (git format-patch), not sent',
                        source: `${FOOT}raw/0001-BUGFIX-Allow-configurePlugin-without-pluginType.patch`,
                        lines: [
                            'Subject: [PATCH] [BUGFIX] Allow configurePlugin() without pluginType',
                            GAP,
                            'Resolves: #<forge issue, not filed>',
                            'Releases: main, 14.3',
                            'Change-Id: I3b9d8ae4d2dd3cca02bf362c2b1728f3a3c20ca5',
                            GAP,
                            err("-    'TYPO3\\CMS\\Extbase\\Utility\\ExtensionUtility::configurePlugin' => ["),
                            err("-        'numberOfMandatoryArguments' => 5,"),
                            err("-        'maximumNumberOfArguments' => 5,"),
                        ],
                    },
                    highlight: { lines: [4, 4] },
                    cue: 'patch',
                },
            ],
            focus: 'top',
            say: 'It knows the way into the TYPO3 Core: failing test, patch, Change-Id.',
        },
        {
            chapter: 'The supply chain',
            ask: 'Is our build safe?',
            label: { eyebrow: 'enterprise-readiness', head: 'The supply chain' },
            answer: [
                // The skill's checklist as the run counted it: 0 of 14 before, 11 after (the status column is
                // outside the crop: Control, Before, After are what the voice points at). textPx: a row,
                // measure-text.mjs png-hd/b5-supply-chain.png 0.025,0.19,0.15,0.035 → 42.
                // Round 3: the same page rendered in a 1100 x 1000 CSS px window at 3 device px (capture/page-narrow.mjs
                // of skills-upgrade-planning), so its rows are larger: textPx 50, measure-text.mjs
                // png-hd/b5-supply-chain-1100.png 0.04,0.165,0.14,0.025 → 50. The first seven controls; the status column is in.
                { image: `${FOOT}png-hd/b5-supply-chain-1100.png`, crop: [0, 0, 0.975, 0.5], textPx: 50, title: 'enterprise-readiness · Powermail Studio · 11 of 14 controls after the fixes, 0 before', highlight: [0.03, 0.368, 0.94, 0.042] },
                {
                    terminal: {
                        title: `${STUDIO} · .github/workflows`,
                        // Run again by F4 in the clone (fb41540): F2's transcript showed "grep -rhn", whose output has
                        // line numbers; this command prints the grouped list.
                        source: `${FOOT}raw/f4/24-pinned-rerun.txt`,
                        prompt: 'grep -rhoE "uses: [^ ]+ # [^ ]+" .github/workflows | sort | uniq -c',
                        lines: [
                            '   1 uses: actions/attest-build-provenance@4d101475d8b20a2381f78447822ac1eab6504dd8 # v4.2.2',
                            '   4 uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1',
                            '   1 uses: actions/dependency-review-action@bbc44d14a204704ccc493733616cd1e93a0321ec # v5.0.1',
                            '   1 uses: anchore/sbom-action@dfcb83b97731532d72be422cbc51ee64adb6fd56 # v0.24.4',
                            '   1 uses: ossf/scorecard-action@23f22cd43608bae7a1f1fa2603d7314dee9538a5 # v2.6.0',
                            '   1 uses: shivammathur/setup-php@eb7c497e18156a6bbabfef1d3a82760b9eda3962 # 2.40.0',
                            '   4 uses: step-security/harden-runner@a0aec960f8e7f7f2a0335a089fb53d28a4bedeab # v2.24.0',
                            'exit=0',
                            '$ grep -rhE "uses: [^@]+@[0-9a-f]{40} #" .github/workflows | wc -l',
                            ok('      13'),
                        ],
                    },
                    cue: 'provenance',
                },
            ],
            focus: 'top',
            say: 'And it checks the supply chain: pinned actions, build provenance, quality gates.',
        },
    ],
})]);
