# Loop 140: review of the differences (typo3-upgrade-closure, visual-classify)

Comparison: Baseline A-original (13.4.40, Bootstrap Package 15.0.4) against after (14.3.12, Bootstrap
Package 16.0.1), compare-all of loop 140: HTTP 79 of 80 different, DOM 80 of 80, pixels 360 of 360.

One cause per class, each checked on the normalised DOM of all 80 pages (simulation of
declared-changes.mjs over every pair: 76 explained by class rules, 4 by URL-scoped whole-document rules).

| Class | Cause | Rule ids | Decision |
|---|---|---|---|
| HTTP Cache-Control max-age 85850 → 31535735 | Core 14 default page cache lifetime one year (CacheLifetimeCalculator::defaultCacheTimeout) | none | restored: config.cache_period = 86400 (loop 140 iteration 4) |
| Core 14 output | favicon URL with mtime, no CSS/JS concatenation (#108055), rel="noopener" without noreferrer, referrerpolicy on media iframes | DC-001, 004, 005, 009, 010, 013, 021 | declared (APR-001) |
| Bootstrap Package 16 markup | new font/icon/theme CSS, no x-ua-compatible, cookie-consent "" for false, social order, empty footer navigation, no rel prev/next, lightbox attributes, background-image CSS moved to the body end, pagination route URLs, page icons in the breadcrumb | DC-002, 003, 006, 007, 008, 011, 012, 014–019, 022–025, 028+ | declared (APR-002) |
| Signed form values | HMAC-SHA256 instead of SHA1 (#106307), random honeypot names in the form state | DC-026, 027 (whole document: forms, login) | declared (APR-003) |
| Pre-existing error | /content-examples/form-elements/search showed "Oops, an error occurred!" before the upgrade too; only the random request id differs | DC-020 (whole document) | pre-existing, declared (APR-004) |
| Pixels on all 40 visual URLs | the footer meta band is 40 px (42 px on some pages) taller, from the empty footer-navigation section; the social icons are reversed. Layout, content, colours otherwise as before (home-footer-13.4.40.png / -14.3.12.png) | whole document per visual URL | declared (APR-005) |

Decided by the planning thread on the owner's behalf (instruction of 2026-12-05: "declare what is an
intended change of the new theme version"); recorded by the film worker F2.

## After iteration 4

The final comparison still listed `Cache-Control` on 79 pages, now within the restored one day: before
`max-age=85850`, after `max-age=86257`. The value is the remaining lifetime of the cached page (86400 s
minus its age), so it depends on when each capture hit the cache. Declared as a timing class, limited to
values of at most one day on both sides (APR-006).
