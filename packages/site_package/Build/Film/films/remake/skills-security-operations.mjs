/**
 * skills-security-operations in the design of 2026-12-05: the final lines of the runs of 2026-12-05
 * (docs/reports/2026-12-overhaul/films-f1-skill-runs.md, round 2, "Final lines per film").
 *
 * Every answer is evidence of a real run, stored in footage/skills-security-operations/ (manifest.json):
 *   terminals  lines copied verbatim from raw/*.txt and raw/*.diff (the file is named in `source`); a gap
 *              is a whole-line "…", never an edited line (footage/_tools/verify-film-lines.mjs checks it)
 *   pictures   the answer pages of build.py, re-rendered from pages/*.html at 2.5 device px per CSS px
 *              (footage/_tools/capture-hd.mjs → png-hd/), so a crop can show its text at 24 px or more
 * textPx is measured with measure-text.mjs on one line of the text the voice points at (rectangle in the
 * comment); docs/reports/2026-12-overhaul/films-f3-assembly.md lists every measurement.
 */

import { skillFilm } from './design-film.mjs';

const FOOT = 'packages/site_package/Build/Film/footage/skills-security-operations/';
const err = (text) => ['error', text];
const ok = (text) => ['success', text];
const dim = (text) => ['muted', text];
const GAP = dim('…');

export default Object.fromEntries([skillFilm({
    slug: 'security-operations',
    name: 'Security and operations',
    audience: 'For administrators and operators of TYPO3 v14 installations.',
    music: 'focus',
    opening: {
        // The rights audit of the lab (2026-12-05 13:53, read-only), the whole answer page: a crop cut the
        // groups table at an edge. textPx: "3 groups · 56 findings", measure-text.mjs png-hd/b3-rights.png
        // 0.025,0.5,0.42,0.1 → 146 (× 0.5 in the full frame).
        picture: { image: `${FOOT}png-hd/b3-rights.png`, crop: [0, 0, 1, 1], textPx: 146, title: 'the lab · typo3-backend-rights · audit-backend-rights.php' },
        say: 'Editors with exactly the rights they need, on an installation that is hardened and runs the right jobs: four skills for operators.',
    },
    beats: [
        {
            chapter: 'Hardening',
            ask: 'Harden this installation before go-live.',
            label: { eyebrow: 'typo3-security', head: 'Hardening' },
            answer: [
                {
                    // Before: the skill's checklist as a read-only check on a scratch TYPO3 14.3.12 (6 of 13 fail).
                    terminal: {
                        title: 'Claude Code · scratch TYPO3 14.3.12 · before',
                        source: `${FOOT}raw/hardening.transcript.txt`,
                        prompt: 'ddev exec php /dev/stdin < ../scripts/assess.php',
                        lines: [
                            err('FIX  SYS.trustedHostsPattern                                  .*.*'),
                            err('FIX  SYS.displayErrors                                        1'),
                            err('FIX  SYS.devIPmask                                            *'),
                            'ok   BE.debug                                                 false',
                            'ok   FE.debug                                                 false',
                            err('FIX  BE.lockSSL                                               false'),
                            err('FIX  BE.requireMfa                                            0'),
                            'ok   BE.installToolPassword set                               yes',
                            'ok   var/transient/ENABLE_INSTALL_TOOL                        absent',
                            err('FIX  feature security.frontend.enforceContentSecurityPolicy   false'),
                            'ok   feature security.system.enforceAllowedFileExtensions     true',
                            'ok   feature security.backend.enforceReferrer                 true',
                            'ok   BE.passwordPolicy                                        default',
                            '',
                            '6 of 13 checks need a fix',
                        ],
                    },
                },
                {
                    // The skill's checklist (13 checks, 6 failing before: raw/hardening.transcript.txt) after the values were
                    // written with TYPO3's ConfigurationManager; one picture per half of the sentence (plan section 6).
                    terminal: {
                        title: 'Claude Code · scratch TYPO3 14.3.12 · after',
                        source: `${FOOT}raw/hardening.transcript.txt`,
                        prompt: 'ddev exec php /dev/stdin < ../scripts/assess.php',
                        lines: [
                            'ok   SYS.trustedHostsPattern                                  film-skills-security-operations\\.ddev\\.site',
                            GAP,
                            'ok   BE.lockSSL                                               true',
                            'ok   BE.requireMfa                                            1',
                            GAP,
                            'ok   feature security.frontend.enforceContentSecurityPolicy   true',
                            GAP,
                            ok('0 of 13 checks need a fix'),
                            dim('$ ddev exec "curl -s -o /tmp/l.html -w \'HTTP %{http_code}\\n\' -H \'Host: evil.example\' http://localhost/typo3/ && grep -o \'trusted hosts pattern\' /tmp/l.html | head -1"'),
                            'HTTP 500',
                            'trusted hosts pattern',
                            dim('$ curl -skI https://film-skills-security-operations.ddev.site/ | grep -i \'^content-security-policy\' | cut -c1-96'),
                            'content-security-policy: default-src \'self\'; script-src \'self\' \'report-sample\'; style-src-attr \'',
                        ],
                    },
                    highlight: { lines: [7, 7] },
                    cue: 'two-factor',
                },
                {
                    // One of the five queries bound with createNamedParameter (raw/query.diff, a whole hunk).
                    terminal: {
                        title: 'Claude Code · query.diff · 1 of 5 queries',
                        source: `${FOOT}raw/query.diff`,
                        lines: [
                            '--- a/packages/site_package/Classes/Command/ConvertClassicTextCommand.php',
                            '+++ b/packages/site_package/Classes/Command/ConvertClassicTextCommand.php',
                            dim('@@ -187,7 +187,10 @@ final class ConvertClassicTextCommand extends Command'),
                            ' ',
                            '     private function pagePid(int $uid): int',
                            '     {',
                            err('-        return (int)$this->queryBuilder(\'pages\')->select(\'pid\')->from(\'pages\')->where(\'uid = \' . $uid)->executeQuery()->fetchOne();'),
                            ok('+        $queryBuilder = $this->queryBuilder(\'pages\');'),
                            ok('+        return (int)$queryBuilder->select(\'pid\')->from(\'pages\')'),
                            ok('+            ->where($queryBuilder->expr()->eq(\'uid\', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))'),
                            ok('+            ->executeQuery()->fetchOne();'),
                            '     }',
                        ],
                    },
                    cue: 'queries',
                },
            ],
            focus: 'top',
            say: 'The agent hardens TYPO3 version 14: trusted hosts, two-factor sign-in, a content security policy, queries with bound values.',
        },
        {
            chapter: 'Editor rights',
            ask: 'Audit our editor groups.',
            label: { eyebrow: 'typo3-backend-rights', head: 'Editor rights' },
            answer: {
                // The groups table of the lab's audit: three groups, 0 of 4 leaves, 56 findings.
                // textPx: "0 of 4", measure-text.mjs png-hd/b3-rights.png 0.315,0.19,0.045,0.03 → 41.
                image: `${FOOT}png-hd/b3-rights.png`,
                crop: [0.018, 0.09, 0.575, 0.5],
                textPx: 41,
                highlight: [0.025, 0.5, 0.42, 0.1],
                title: 'the lab · audit-backend-rights.php --pretty · 2026-12-05 13:53',
            },
            say: 'It audits editor groups and rights. Our own lab fails: three groups, no leaves, 56 findings.',
        },
        {
            chapter: 'Scheduler jobs',
            ask: 'Which Scheduler jobs are we missing?',
            label: { eyebrow: 'typo3-scheduler-jobs', head: 'Scheduler jobs' },
            answer: [
                {
                    // The baseline tasks the lab has no record of. textPx: the task names,
                    // measure-text.mjs png-hd/b4-scheduler.png 0.565,0.192,0.3,0.03 → 47.
                    image: `${FOOT}png-hd/b4-scheduler.png`,
                    crop: [0.555, 0.1, 0.43, 0.42],
                    textPx: 47,
                    title: 'the lab · audit-scheduler.php --pretty · 2026-12-05 13:53',
                },
                {
                    // The audit's findings, counted from its stored JSON (raw/scheduler-jq.transcript.txt).
                    terminal: {
                        title: 'jq over the audit of the lab · 2026-12-05 13:53',
                        source: `${FOOT}raw/scheduler-jq.transcript.txt`,
                        prompt: 'jq -r \'.findings[].code\' scheduler-audit.json | sort | uniq -c | sort -rn',
                        lines: [
                            '  13 solr-site-worker-missing',
                            '   8 task-late',
                            '   7 task-ungrouped',
                            dim('$ jq -r \'.findings[] | select(.code=="task-late") | "\\(.context.uid) \\(.context.task_type)"\' scheduler-audit.json'),
                            '2 ApacheSolrForTypo3\\Solr\\Task\\IndexQueueWorkerTask',
                            '3 ApacheSolrForTypo3\\Solr\\Task\\IndexQueueWorkerTask',
                            '4 ApacheSolrForTypo3\\Solr\\Task\\IndexQueueWorkerTask',
                            '7 ApacheSolrForTypo3\\Solr\\Task\\IndexQueueWorkerTask',
                            '8 ApacheSolrForTypo3\\Solr\\Task\\IndexQueueWorkerTask',
                            '9 ApacheSolrForTypo3\\Solr\\Task\\ReIndexTask',
                            '10 ApacheSolrForTypo3\\Solr\\Task\\IndexQueueWorkerTask',
                            '11 Webconsulting\\WebconTemplates\\Task\\DeleteOldFormSubmissionsTask',
                        ],
                    },
                    highlight: { lines: [1, 2] },
                    cue: 'eight',
                },
            ],
            focus: 'top',
            say: 'It finds Scheduler jobs that are missing, late or ungrouped: in our lab, eight late and seven without a group.',
        },
        {
            chapter: 'Conformance',
            ask: 'Score this project.',
            label: { eyebrow: 'typo3-site-conformance', head: 'Conformance' },
            answer: [
                {
                    // The fixed skill (typo3-skills fixes-2026-12, b301780) applies its own gate first: the lab is a
                    // DDEV project without a root Compose file, so the gold standard does not apply (exit 3).
                    terminal: {
                        title: 'Claude Code · webconsulting-typo3-lab (DDEV) · 2026-12-05 16:52',
                        source: `${FOOT}raw/site-conformance-f3.transcript.txt`,
                        prompt: 'PYTHON=~/projects/film-runs/.venv-f1/bin/python ~/projects/film-runs/_skills-f3/skills/typo3-site-conformance/scripts/webconsulting-check-site.sh .',
                        lines: [
                            'typo3-site-conformance gate: NOT APPLICABLE for .',
                            '  - no root Compose file (compose.yaml); a DDEV-only project is not in scope',
                            'No score. Report N/A, or run with --score-anyway and label the score as outside the gate.',
                        ],
                    },
                },
                {
                    // A scratch site the gate applies to: the same TYPO3 14.3 project with a root compose.yaml set
                    // up after the skill's rule families (pinned app/db/Valkey, ofelia via a socket proxy,
                    // env-driven secrets, AGENTS.md, README); no CI pipeline, so the supply-chain rules fail.
                    terminal: {
                        title: 'Claude Code · compose-project (scratch, root compose.yaml) · 16:52',
                        source: `${FOOT}raw/site-conformance-f3.transcript.txt`,
                        prompt: 'PYTHON=~/projects/film-runs/.venv-f1/bin/python ~/projects/film-runs/_skills-f3/skills/typo3-site-conformance/scripts/webconsulting-check-site.sh .',
                        lines: [
                            '',
                            '  TYPO3 14 Gold — conformance report (compose-project)',
                            GAP,
                            '  PASS     CI-IMG-003  error   app=ghcr.io/example/film-site:1.0.0 db pinned=True',
                            GAP,
                            '  FAIL     SC-001      error   composer audit wired into a build job',
                            '  FAIL     SC-002      error   trivy gate --exit-code 1 wired into a build job',
                            '  FAIL     SC-003      error   no SBOM generation in pipeline',
                            GAP,
                            '  PASS     DRO-004     error   cache requires auth',
                            GAP,
                            '  PASS     DRO-007     error   ofelia via socket-proxy, no direct sock',
                            GAP,
                            '  repo-scope score: 85%  (470/550 pts, 9 failing)',
                        ],
                    },
                    highlight: { lines: [13, 13] },
                    cue: 'Compose',
                },
            ],
            focus: 'top',
            say: 'And it scores a project against a gold standard: our DDEV lab is out of scope, a Docker Compose site reaches 85 percent.',
        },
    ],
})]);
