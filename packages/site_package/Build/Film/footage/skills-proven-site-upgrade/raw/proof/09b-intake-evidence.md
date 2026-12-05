# intake: evidence

Project: film-upgrade-proof, the upgrade films' scratch site in its own DDEV project (TYPO3 13.4.40, PHP 8.3.32,
MariaDB 10.11), Git branch proof at the run's HEAD, no remote. Nothing mutated by this node.
Probe: nodes/intake/preflight.txt (sha256 9f36a77f47691917…).

Dataset: the only source is the local database (no staging or live): 85 pages, 227 content elements, 89 files;
sentinel "upgraded with proof" on the home page. Backup: DDEV snapshots source-13.4.40 and warmed-source.

Findings and routes:
- No XML sitemap: EXT:seo is installed, the site has none configured → page-tree discovery.
- /da/ answers 404 (Danish enabled, root page not translated): a source fact for Baseline A.
- v14 blockers: bk2k/bootstrap-package 15.0.4 (16.0.1 declares ^14.3); typo3/cms-introduction 4.7.0 has no v14
  release, and tt_content 146 (the contact form) loads its definition from EXT:introduction: migrate that data first.
- The root template (sys_template 3) includes the Bootstrap Package's static TypoScript: check it on 14.3.
- composer audit: no advisories; 1 abandoned package. No credentials read.

Outcome: pass
