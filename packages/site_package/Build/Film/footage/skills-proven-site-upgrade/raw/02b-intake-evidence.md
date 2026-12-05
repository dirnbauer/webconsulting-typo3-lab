# intake: evidence

Project: film-upgrade-demo (scratch DDEV project of the upgrade films), git HEAD a16615e on master, no remote,
one tracked change (.typo3-update/ itself). TYPO3 13.4.40, PHP 8.3.32, MariaDB 10.11. Nothing mutated.
Probe: nodes/intake/preflight.txt (sha256 22da9993a7d6bd7b…), commands and output of checklist items 1–4 and 9.

Dataset: the local database is the only source (no staging or live exists); 85 pages, 227 content
elements, latest change 2026-12-05 14:24:41; 85 sys_file rows, 89 files in fileadmin. Sentinel:
"upgraded with proof" on the home page. Backup: DDEV snapshot source-13.4.40 (MariaDB 10.11).

Findings and routes:
- Sitemap: /sitemap.xml 404 (EXT:seo not installed) → url-discovery returns findings → sitemap-recovery /
  degraded-discovery (page-tree fallback).
- /da/ answers 404 (Danish language enabled, root page not translated): a source fact, recorded for Baseline A.
- v14 blockers: bk2k/bootstrap-package 15.0.4 (16.0.1 declares ^14.3), typo3/cms-introduction 4.7.0
  (no stable v14 release; 5.0.x-dev declares ^14.3), typo3/minimal 13.4.0, the root constraint ^13.4.
- No typo3/cms-redirects, no spooner/deployer-information: dependency resolution branch activates.
- composer audit: no advisories; 1 abandoned package (doctrine/annotations).
- No credentials read; no secrets in the repository (config/system/additional.php is ignored, DDEV-generated).

Outcome: pass
